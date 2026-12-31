<?php

namespace App\Http\Controllers;

use App\Mail\OrderPaid;
use App\Mail\OrderReceived;
use App\Models\Order;
use App\Services\MercadoPago;
use App\Services\Shipping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class OrderController extends Controller
{
    public function store(Request $request, MercadoPago $mp, Shipping $shipping)
    {
        $data = $request->validate([
            'customer.first_name' => ['required', 'string', 'max:80'],
            'customer.last_name' => ['required', 'string', 'max:80'],
            'customer.email' => ['required', 'email', 'max:120'],
            'customer.phone' => ['nullable', 'string', 'max:30'],
            'customer.address_1' => ['required', 'string', 'max:150'],
            'customer.city' => ['required', 'string', 'max:80'],
            'customer.state' => ['required', 'string', 'max:80'],
            'customer.postcode' => ['required', 'string', 'max:10'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $response = $this->wordpress()->post('/wp-json/matecosmos/v1/orders', [
            'customer' => $data['customer'],
            'items' => $data['items'],
        ]);

        if ($response->failed()) {
            $status = $response->status() === 422 ? 422 : 502;

            return response()->json([
                'message' => $response->json('message') ?? 'No se pudo crear el pedido',
            ], $status);
        }

        $wc = $response->json();
        $customer = $data['customer'];

        // El envío se calcula en el servidor (microservicio Symfony): nunca se confía en el precio del navegador.
        $itemsCount = (int) collect($data['items'])->sum('quantity');

        try {
            $quote = $shipping->quote($customer['postcode'], (float) $wc['total'], $itemsCount);

            if ($quote['cost'] > 0) {
                $shippingResponse = $this->wordpress()->post("/wp-json/matecosmos/v1/orders/{$wc['id']}/shipping", [
                    'label' => $quote['label'],
                    'total' => $quote['cost'],
                ]);

                if ($shippingResponse->failed()) {
                    throw new \RuntimeException('WooCommerce no registró el envío: '.$shippingResponse->body());
                }

                $wc['total'] = $shippingResponse->json('total');
            }
        } catch (Throwable $e) {
            // No dejamos un pedido a medias en WooCommerce.
            $this->cancelWooOrder($wc['id']);
            Log::warning('No se pudo calcular el envío: '.$e->getMessage());

            return response()->json([
                'message' => $e instanceof InvalidArgumentException
                    ? $e->getMessage()
                    : 'No pudimos calcular el envío. Probá de nuevo en unos minutos',
            ], $e instanceof InvalidArgumentException ? 422 : 503);
        }

        $order = Order::create([
            'uuid' => (string) Str::uuid(),
            'wc_order_id' => $wc['id'],
            'status' => $wc['status'],
            'customer_name' => $customer['first_name'].' '.$customer['last_name'],
            'customer_email' => $customer['email'],
            'customer_phone' => $customer['phone'] ?? null,
            'shipping_address' => [
                'address_1' => $customer['address_1'],
                'city' => $customer['city'],
                'state' => $customer['state'],
                'postcode' => $customer['postcode'],
            ],
            'items' => $wc['items'],
            'total' => $wc['total'],
            'currency' => $wc['currency'],
            'shipping_total' => $quote['cost'],
            'shipping_label' => $quote['label'],
            'shipping_zone' => $quote['zone'],
        ]);

        // Si Mercado Pago falla, el pedido igual queda creado: el link de pago
        // se vuelve a intentar cuando se abre la página del pedido.
        $this->ensurePaymentLink($order, $mp);
        $this->sendMail($order, new OrderReceived($order->refresh()));

        return response()->json([
            'data' => [
                'id' => $order->id,
                'uuid' => $order->uuid,
                'wc_order_id' => $order->wc_order_id,
                'status' => $order->status,
                'total' => (float) $order->total,
                'currency' => $order->currency,
                'shipping_total' => (float) $order->shipping_total,
            ],
        ], 201);
    }

    public function show(string $uuid, MercadoPago $mp)
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();

        if ($order->status === 'pending') {
            $this->ensurePaymentLink($order, $mp);
            $this->syncPayment($order, $mp);
        }

        $isPaid = $order->status !== 'pending' && $order->status !== 'failed';

        return response()->json([
            'data' => [
                'uuid' => $order->uuid,
                'wc_order_id' => $order->wc_order_id,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'payment_url' => $isPaid ? null : $order->payment_url,
                'total' => (float) $order->total,
                'currency' => $order->currency,
                'items' => $order->items,
                'shipping_total' => (float) $order->shipping_total,
                'shipping_label' => $order->shipping_label,
            ],
        ]);
    }

    /** Un problema con el email nunca debe romper el pedido ni el pago. */
    private function sendMail(Order $order, $mailable): void
    {
        try {
            Mail::to($order->customer_email)->send($mailable);
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el email: '.$e->getMessage());
        }
    }

    private function wordpress()
    {
        return Http::baseUrl(config('services.woocommerce.base_url'))
            ->withHeaders(['X-Matecosmos-Token' => (string) config('services.woocommerce.order_token')])
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function cancelWooOrder(int $wcOrderId): void
    {
        try {
            $this->wordpress()->post("/wp-json/matecosmos/v1/orders/{$wcOrderId}/payment", [
                'result' => 'cancelled',
                'transaction_id' => '',
                'method' => 'Tienda',
            ]);
        } catch (Throwable $e) {
            Log::warning('No se pudo cancelar el pedido '.$wcOrderId.': '.$e->getMessage());
        }
    }

    private function ensurePaymentLink(Order $order, MercadoPago $mp): void
    {
        if ($order->payment_url) {
            return;
        }

        try {
            $preference = $mp->createPreference($order);
            $order->update([
                'mp_preference_id' => $preference['id'],
                'payment_url' => $preference['init_point'],
            ]);
        } catch (Throwable $e) {
            Log::warning('No se pudo crear el link de pago: '.$e->getMessage());
        }
    }

    /**
     * Consulta a Mercado Pago si el pedido ya se pagó y, si es así,
     * se lo avisa a WooCommerce. Se valida monto y moneda antes de marcarlo como pagado.
     */
    private function syncPayment(Order $order, MercadoPago $mp): void
    {
        if (! $order->payment_url) {
            return;
        }

        try {
            $payment = $mp->latestPayment($order);
        } catch (Throwable $e) {
            Log::warning($e->getMessage());

            return;
        }

        if (! $payment) {
            return;
        }

        $status = (string) ($payment['status'] ?? '');
        $order->payment_status = $status;
        $order->mp_payment_id = $payment['id'] ?? null;

        if ($status === 'approved') {
            $amountOk = abs((float) ($payment['transaction_amount'] ?? 0) - (float) $order->total) < 0.01;
            $currencyOk = ($payment['currency_id'] ?? null) === $order->currency;

            if (! $amountOk || ! $currencyOk) {
                Log::error("Pago {$payment['id']} no coincide con el pedido {$order->uuid}");
                $order->save();

                return;
            }

            $wp = $this->wordpress()->post("/wp-json/matecosmos/v1/orders/{$order->wc_order_id}/payment", [
                'result' => 'approved',
                'transaction_id' => (string) $payment['id'],
                'method' => 'Mercado Pago',
            ]);

            if ($wp->failed()) {
                Log::error('WooCommerce no registró el pago: '.$wp->body());
                $order->save();

                return;
            }

            // Solo una petición "gana" el cambio de pendiente a pagado y envía el email,
            // aunque el frontend consulte varias veces a la vez.
            $claimed = Order::whereKey($order->id)->where('status', 'pending')->update([
                'status' => $wp->json('status') ?? 'processing',
                'payment_status' => $status,
                'mp_payment_id' => $payment['id'] ?? null,
            ]);

            $order->refresh();

            if ($claimed) {
                $this->sendMail($order, new OrderPaid($order));
            }

            return;
        }

        $order->save();
    }
}
