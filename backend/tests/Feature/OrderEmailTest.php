<?php

namespace Tests\Feature;

use App\Mail\OrderPaid;
use App\Mail\OrderReceived;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'services.woocommerce.base_url' => 'http://wordpress',
            'services.woocommerce.order_token' => 'token',
            'services.mercadopago.access_token' => 'TEST-token',
            'services.mercadopago.public_url' => null,
            'services.shipping.url' => 'http://shipping:8001',
            'services.frontend.url' => 'http://localhost:3000',
        ]);
    }

    private function createOrder(): Order
    {
        Http::fake([
            'wordpress/wp-json/matecosmos/v1/orders' => Http::response([
                'id' => 62, 'status' => 'pending', 'total' => 44000, 'currency' => 'ARS',
                'items' => [['name' => 'Mate', 'quantity' => 2, 'total' => 44000]],
            ], 201),
            'shipping:8001/quote' => Http::response(['data' => [
                'postcode' => '2000', 'zone' => 'Litoral y Centro', 'label' => 'Envío gratis', 'cost' => 0,
                'free' => true, 'eta_days_min' => 2, 'eta_days_max' => 3, 'free_shipping_from' => 80000, 'currency' => 'ARS',
            ]]),
            'api.mercadopago.com/checkout/preferences' => Http::response(['id' => 'p1', 'init_point' => 'https://mp.test/p1'], 201),
        ]);

        $this->postJson('/api/orders', [
            'customer' => [
                'first_name' => 'Ana', 'last_name' => 'Pérez', 'email' => 'ana@example.com',
                'address_1' => 'Calle Falsa 123', 'city' => 'Rosario', 'state' => 'Santa Fe', 'postcode' => '2000',
            ],
            'items' => [['product_id' => 20, 'quantity' => 2]],
        ])->assertCreated();

        return Order::firstOrFail();
    }

    public function test_received_email_is_sent_when_order_is_created(): void
    {
        $this->createOrder();

        Mail::assertSent(OrderReceived::class, fn ($mail) => $mail->hasTo('ana@example.com'));
        Mail::assertNotSent(OrderPaid::class);
    }

    public function test_paid_email_is_sent_once_when_payment_is_approved(): void
    {
        $order = $this->createOrder();

        Http::fake([
            'api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [[
                'id' => 999, 'status' => 'approved', 'transaction_amount' => 44000, 'currency_id' => 'ARS',
            ]]]),
            'wordpress/wp-json/matecosmos/v1/orders/62/payment' => Http::response(['id' => 62, 'status' => 'processing']),
        ]);

        $this->getJson("/api/orders/{$order->uuid}")->assertOk()->assertJsonPath('data.status', 'processing');
        $this->getJson("/api/orders/{$order->uuid}")->assertOk();

        Mail::assertSent(OrderPaid::class, 1);
    }

    public function test_pending_order_does_not_send_paid_email(): void
    {
        $order = $this->createOrder();

        Http::fake(['api.mercadopago.com/v1/payments/search*' => Http::response(['results' => []])]);

        $this->getJson("/api/orders/{$order->uuid}")->assertOk();

        Mail::assertNotSent(OrderPaid::class);
    }
}
