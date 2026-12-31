<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.admin.user' => 'admin',
            'services.admin.password' => 'secreto',
            'services.woocommerce.base_url' => 'http://wordpress',
            'services.woocommerce.order_token' => 'token',
        ]);
    }

    private function makeOrder(string $status, float $total, int $wcId): Order
    {
        return Order::create([
            'uuid' => (string) Str::uuid(),
            'wc_order_id' => $wcId,
            'status' => $status,
            'customer_name' => 'Ana Pérez',
            'customer_email' => 'ana@example.com',
            'shipping_address' => [],
            'items' => [],
            'total' => $total,
            'currency' => 'ARS',
        ]);
    }

    private function auth(): array
    {
        return ['Authorization' => 'Basic '.base64_encode('admin:secreto')];
    }

    public function test_panel_requires_credentials(): void
    {
        $this->get('/admin')->assertUnauthorized();
        $this->withHeaders(['Authorization' => 'Basic '.base64_encode('admin:mala')])
            ->get('/admin')
            ->assertUnauthorized();
    }

    public function test_panel_is_locked_when_credentials_are_not_configured(): void
    {
        config(['services.admin.user' => null, 'services.admin.password' => null]);

        $this->withHeaders($this->auth())->get('/admin')->assertUnauthorized();
    }

    public function test_panel_shows_sales_and_low_stock(): void
    {
        $this->makeOrder('processing', 10000, 70);
        $this->makeOrder('completed', 30000, 71);
        $this->makeOrder('pending', 99999, 72);

        Http::fake([
            'wordpress/wp-json/matecosmos/v1/stock' => Http::response(['data' => [
                ['id' => 1, 'name' => 'Termo rojo', 'sku' => 'T-1', 'managed' => true, 'quantity' => 2, 'in_stock' => true],
                ['id' => 2, 'name' => 'Mate celeste', 'sku' => 'M-1', 'managed' => true, 'quantity' => 40, 'in_stock' => true],
            ]]),
        ]);

        $this->withHeaders($this->auth())->get('/admin')
            ->assertOk()
            ->assertSee('$ 40.000')
            ->assertSee('Termo rojo')
            ->assertDontSee('Mate celeste');
    }

    public function test_panel_works_when_stock_is_unavailable(): void
    {
        Http::fake(['wordpress/*' => Http::response([], 500)]);

        $this->withHeaders($this->auth())->get('/admin')
            ->assertOk()
            ->assertSee('No se pudo consultar el stock');
    }
}
