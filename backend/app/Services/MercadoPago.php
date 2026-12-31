<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente mínimo de Mercado Pago (Checkout Pro).
 * Docs: https://www.mercadopago.com.ar/developers/es/reference
 */
class MercadoPago
{
    private function client(): PendingRequest
    {
        $token = (string) config('services.mercadopago.access_token');

        if ($token === '') {
            throw new RuntimeException('Falta MP_ACCESS_TOKEN en backend/.env');
        }

        return Http::baseUrl('https://api.mercadopago.com')
            ->withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    /**
     * Crea la "preferencia" de pago y devuelve ['id' => ..., 'init_point' => ...].
     */
    public function createPreference(Order $order): array
    {
        $items = collect($order->items)->map(function (array $line, int $i) use ($order) {
            $quantity = max(1, (int) $line['quantity']);

            return [
                'id' => (string) ($i + 1),
                'title' => mb_substr((string) $line['name'], 0, 250),
                'quantity' => $quantity,
                'unit_price' => round(((float) $line['total']) / $quantity, 2),
                'currency_id' => $order->currency,
            ];
        })->values()->all();

        if ((float) $order->shipping_total > 0) {
            $items[] = [
                'id' => 'envio',
                'title' => (string) ($order->shipping_label ?: 'Envío'),
                'quantity' => 1,
                'unit_price' => round((float) $order->shipping_total, 2),
                'currency_id' => $order->currency,
            ];
        }

        $payload = [
            'items' => $items,
            'external_reference' => $order->uuid,
            'statement_descriptor' => 'MATECOSMOS',
            'payer' => ['email' => $order->customer_email],
        ];

        // Mercado Pago solo acepta back_urls HTTPS (no localhost).
        // Si hay una URL pública (por ejemplo un túnel), volvemos automáticamente a la tienda.
        $publicUrl = rtrim((string) config('services.mercadopago.public_url'), '/');
        if (str_starts_with($publicUrl, 'https://')) {
            $back = $publicUrl.'/pedido/'.$order->uuid;
            $payload['back_urls'] = ['success' => $back, 'failure' => $back, 'pending' => $back];
            $payload['auto_return'] = 'approved';
        }

        $response = $this->client()->post('/checkout/preferences', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Mercado Pago rechazó la preferencia: '.$response->body());
        }

        return [
            'id' => $response->json('id'),
            'init_point' => $response->json('init_point'),
        ];
    }

    /**
     * Devuelve el pago más reciente asociado al pedido (o null si todavía no hay).
     */
    public function latestPayment(Order $order): ?array
    {
        $response = $this->client()->get('/v1/payments/search', [
            'external_reference' => $order->uuid,
            'sort' => 'date_created',
            'criteria' => 'desc',
        ]);

        if ($response->failed()) {
            throw new RuntimeException('No se pudo consultar el pago: '.$response->body());
        }

        return $response->json('results.0');
    }
}
