<?php

namespace App\Console\Commands;

use App\Mail\OrderPaid;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * SOLO PARA DEMO LOCAL. Aprueba un pedido sin pasar por Mercado Pago.
 * Recorre el mismo camino que un pago real: avisa a WooCommerce (el pedido pasa a
 * "Procesando", baja el stock) y envía el email de pago confirmado.
 */
class SimulatePayment extends Command
{
    protected $signature = 'orders:simulate-payment {order : UUID del pedido (el de la URL /pedido/...) o número de pedido de WooCommerce}';

    protected $description = 'Simula la aprobación del pago de un pedido (solo entorno local)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Este comando solo funciona en el entorno local (APP_ENV=local).');

            return self::FAILURE;
        }

        $key = (string) $this->argument('order');
        $order = Order::where('uuid', $key)->orWhere('wc_order_id', ctype_digit($key) ? (int) $key : 0)->first();

        if (! $order) {
            $this->error("No existe un pedido con «{$key}».");

            return self::FAILURE;
        }

        if ($order->status !== 'pending') {
            $this->warn("El pedido #{$order->wc_order_id} ya está en estado «{$order->status}». No se hace nada.");

            return self::SUCCESS;
        }

        $response = Http::baseUrl(config('services.woocommerce.base_url'))
            ->withHeaders(['X-Matecosmos-Token' => (string) config('services.woocommerce.order_token')])
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post("/wp-json/matecosmos/v1/orders/{$order->wc_order_id}/payment", [
                'result' => 'approved',
                'transaction_id' => 'SIMULADO-'.$order->uuid,
                'method' => 'Pago simulado (demo)',
            ]);

        if ($response->failed()) {
            $this->error('WooCommerce no registró el pago: '.$response->body());

            return self::FAILURE;
        }

        $order->update([
            'status' => $response->json('status') ?? 'processing',
            'payment_status' => 'approved',
        ]);

        try {
            Mail::to($order->customer_email)->send(new OrderPaid($order));
        } catch (Throwable $e) {
            $this->warn('El pedido se aprobó, pero no se pudo enviar el email: '.$e->getMessage());
        }

        $this->info("Pedido #{$order->wc_order_id} aprobado (estado: {$order->status}).");

        return self::SUCCESS;
    }
}
