<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShippingTest extends TestCase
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
        ]);
    }

    private function quoteResponse(int $cost = 5500): array
    {
        return [
            'data' => [
                'postcode' => '2000', 'zone' => 'Litoral y Centro', 'label' => 'Envío a Litoral y Centro',
                'cost' => $cost, 'free' => $cost === 0, 'eta_days_min' => 2, 'eta_days_max' => 3,
                'free_shipping_from' => 80000, 'currency' => 'ARS',
            ],
        ];
    }

    private function payload(): array
    {
        return [
            'customer' => [
                'first_name' => 'Ana', 'last_name' => 'Pérez', 'email' => 'ana@example.com',
                'address_1' => 'Calle Falsa 123', 'city' => 'Rosario', 'state' => 'Santa Fe', 'postcode' => '2000',
            ],
            'items' => [['product_id' => 20, 'quantity' => 2]],
        ];
    }

    private function fakeWooOrder(): array
    {
        return [
            'wordpress/wp-json/matecosmos/v1/orders' => Http::response([
                'id' => 62, 'status' => 'pending', 'total' => 44000, 'currency' => 'ARS',
                'items' => [['name' => 'Mate', 'quantity' => 2, 'total' => 44000]],
            ], 201),
            'api.mercadopago.com/checkout/preferences' => Http::response(['id' => 'p1', 'init_point' => 'https://mp.test/p1'], 201),
        ];
    }

    public function test_quote_endpoint_returns_the_cost(): void
    {
        Http::fake(['shipping:8001/quote' => Http::response($this->quoteResponse())]);

        $this->postJson('/api/shipping/quote', ['postcode' => '2000', 'subtotal' => 29900, 'items_count' => 1])
            ->assertOk()
            ->assertJsonPath('data.cost', 5500);
    }

    public function test_quote_endpoint_returns_422_for_an_invalid_postcode(): void
    {
        Http::fake(['shipping:8001/quote' => Http::response(['message' => 'El código postal no es válido.'], 422)]);

        $this->postJson('/api/shipping/quote', ['postcode' => 'xx', 'subtotal' => 1000, 'items_count' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', 'El código postal no es válido.');
    }

    public function test_quote_endpoint_returns_503_when_the_service_is_down(): void
    {
        Http::fake(['shipping:8001/quote' => Http::response([], 500)]);

        $this->postJson('/api/shipping/quote', ['postcode' => '2000', 'subtotal' => 1000, 'items_count' => 1])
            ->assertStatus(503);
    }

    public function test_order_total_includes_shipping_and_mercado_pago_gets_a_shipping_item(): void
    {
        Http::fake($this->fakeWooOrder() + [
            'shipping:8001/quote' => Http::response($this->quoteResponse(5500)),
            'wordpress/wp-json/matecosmos/v1/orders/62/shipping' => Http::response(['id' => 62, 'total' => 49500]),
        ]);

        $this->postJson('/api/orders', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.total', 49500)
            ->assertJsonPath('data.shipping_total', 5500);

        $order = Order::firstOrFail();
        $this->assertSame('Envío a Litoral y Centro', $order->shipping_label);

        Http::assertSent(fn ($r) => str_contains($r->url(), '/checkout/preferences')
            && collect($r['items'])->contains(fn ($i) => $i['id'] === 'envio' && $i['unit_price'] == 5500.0));
    }

    public function test_free_shipping_does_not_call_woocommerce_shipping_endpoint(): void
    {
        Http::fake($this->fakeWooOrder() + [
            'shipping:8001/quote' => Http::response($this->quoteResponse(0)),
        ]);

        $this->postJson('/api/orders', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.total', 44000);

        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/shipping') && str_contains($r->url(), 'wordpress'));
    }

    public function test_order_is_cancelled_in_woocommerce_when_shipping_service_fails(): void
    {
        Http::fake($this->fakeWooOrder() + [
            'shipping:8001/quote' => Http::response([], 500),
            'wordpress/wp-json/matecosmos/v1/orders/62/payment' => Http::response(['id' => 62, 'status' => 'failed']),
        ]);

        $this->postJson('/api/orders', $this->payload())->assertStatus(503);

        $this->assertSame(0, Order::count());
        Http::assertSent(fn ($r) => str_contains($r->url(), '/orders/62/payment') && $r['result'] === 'cancelled');
    }

    public function test_invalid_postcode_is_rejected_with_422(): void
    {
        Http::fake($this->fakeWooOrder() + [
            'shipping:8001/quote' => Http::response(['message' => 'El código postal no es válido.'], 422),
            'wordpress/wp-json/matecosmos/v1/orders/62/payment' => Http::response(['id' => 62, 'status' => 'failed']),
        ]);

        $this->postJson('/api/orders', $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('message', 'El código postal no es válido.');

        $this->assertSame(0, Order::count());
    }
}
