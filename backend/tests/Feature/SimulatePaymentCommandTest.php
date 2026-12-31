<?php

namespace Tests\Feature;

use App\Mail\OrderPaid;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class SimulatePaymentCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config([
            'services.woocommerce.base_url' => 'http://wordpress',
            'services.woocommerce.order_token' => 'token',
        ]);
    }

    private function pendingOrder(): Order
    {
        return Order::create([
            'uuid' => (string) Str::uuid(),
            'wc_order_id' => 62,
            'status' => 'pending',
            'customer_name' => 'Ana Pérez',
            'customer_email' => 'ana@example.com',
            'shipping_address' => [],
            'items' => [],
            'total' => 1000,
            'currency' => 'ARS',
        ]);
    }

    public function test_it_approves_a_pending_order_and_sends_the_email(): void
    {
        $order = $this->pendingOrder();
        Http::fake(['wordpress/wp-json/matecosmos/v1/orders/62/payment' => Http::response(['id' => 62, 'status' => 'processing'])]);

        $this->artisan('orders:simulate-payment', ['order' => $order->uuid])->assertSuccessful();

        $this->assertSame('processing', $order->fresh()->status);
        Mail::assertSent(OrderPaid::class, fn ($mail) => $mail->hasTo('ana@example.com'));
    }

    public function test_it_accepts_the_woocommerce_order_number(): void
    {
        $this->pendingOrder();
        Http::fake(['wordpress/*' => Http::response(['id' => 62, 'status' => 'processing'])]);

        $this->artisan('orders:simulate-payment', ['order' => '62'])->assertSuccessful();
    }

    public function test_it_does_nothing_for_an_order_that_is_already_paid(): void
    {
        $order = $this->pendingOrder();
        $order->update(['status' => 'processing']);
        Http::fake();

        $this->artisan('orders:simulate-payment', ['order' => $order->uuid])->assertSuccessful();

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_it_is_refused_outside_the_local_environment(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('orders:simulate-payment', ['order' => 'x'])->assertFailed();
    }
}
