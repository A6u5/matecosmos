<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.woocommerce.base_url' => 'http://wordpress',
            'services.woocommerce.order_token' => 'token-de-prueba',
            'services.mercadopago.access_token' => 'TEST-token',
            'services.mercadopago.public_url' => null,
            'services.shipping.url' => 'http://shipping:8001',
        ]);
    }

    private function payload(): array
    {
        return [
            'customer' => [
                'first_name' => 'Ana',
                'last_name' => 'Pérez',
                'email' => 'ana@example.com',
                'address_1' => 'Calle Falsa 123',
                'city' => 'Rosario',
                'state' => 'Santa Fe',
                'postcode' => '2000',
            ],
            'items' => [['product_id' => 20, 'quantity' => 2]],
        ];
    }

    private function fakeOrderCreated(array $extra = []): void
    {
        Http::fake($extra + [
            'wordpress/wp-json/matecosmos/v1/orders' => Http::response([
                'id' => 62,
                'status' => 'pending',
                'total' => 44000,
                'currency' => 'ARS',
                'items' => [['name' => 'Mate', 'quantity' => 2, 'total' => 44000]],
            ], 201),
            'shipping:8001/quote' => Http::response(['data' => [
                'postcode' => '2000', 'zone' => 'Litoral y Centro', 'label' => 'Envío gratis', 'cost' => 0,
                'free' => true, 'eta_days_min' => 2, 'eta_days_max' => 3, 'free_shipping_from' => 80000, 'currency' => 'ARS',
            ]]),
            'api.mercadopago.com/checkout/preferences' => Http::response([
                'id' => 'pref-1',
                'init_point' => 'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=pref-1',
            ], 201),
        ]);
    }

    private function newOrder(): Order
    {
        $this->fakeOrderCreated();

        $uuid = $this->postJson('/api/orders', $this->payload())->json('data.uuid');

        return Order::where('uuid', $uuid)->firstOrFail();
    }

    public function test_store_creates_order_with_uuid_and_payment_link(): void
    {
        $this->fakeOrderCreated();

        $this->postJson('/api/orders', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.wc_order_id', 62)
            ->assertJsonStructure(['data' => ['uuid']]);

        $order = Order::firstOrFail();
        $this->assertSame('pref-1', $order->mp_preference_id);
        $this->assertStringContainsString('pref_id=pref-1', $order->payment_url);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/checkout/preferences')
                && $request['external_reference'] === Order::first()->uuid
                && $request['items'][0]['unit_price'] == 22000.0;
        });
    }

    public function test_store_still_succeeds_when_mercado_pago_fails(): void
    {
        $this->fakeOrderCreated(['api.mercadopago.com/checkout/preferences' => Http::response(['message' => 'error'], 500)]);

        $this->postJson('/api/orders', $this->payload())->assertCreated();

        $this->assertNull(Order::firstOrFail()->payment_url);
    }

    public function test_show_stays_pending_when_there_is_no_payment(): void
    {
        $order = $this->newOrder();

        Http::fake(['api.mercadopago.com/v1/payments/search*' => Http::response(['results' => []])]);

        $this->getJson("/api/orders/{$order->uuid}")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_url', $order->payment_url);
    }

    public function test_show_marks_order_paid_when_payment_is_approved(): void
    {
        $order = $this->newOrder();

        Http::fake([
            'api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [[
                'id' => 999, 'status' => 'approved', 'transaction_amount' => 44000, 'currency_id' => 'ARS',
            ]]]),
            'wordpress/wp-json/matecosmos/v1/orders/62/payment' => Http::response(['id' => 62, 'status' => 'processing']),
        ]);

        $this->getJson("/api/orders/{$order->uuid}")
            ->assertOk()
            ->assertJsonPath('data.status', 'processing')
            ->assertJsonPath('data.payment_status', 'approved')
            ->assertJsonPath('data.payment_url', null);

        Http::assertSent(fn ($r) => str_contains($r->url(), '/orders/62/payment') && $r['result'] === 'approved');
    }

    public function test_show_does_not_mark_paid_when_amount_does_not_match(): void
    {
        $order = $this->newOrder();

        Http::fake([
            'api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [[
                'id' => 999, 'status' => 'approved', 'transaction_amount' => 1, 'currency_id' => 'ARS',
            ]]]),
        ]);

        $this->getJson("/api/orders/{$order->uuid}")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/orders/62/payment'));
    }

    public function test_show_returns_404_for_unknown_order(): void
    {
        $this->getJson('/api/orders/'.fake()->uuid())->assertNotFound();
    }
}
