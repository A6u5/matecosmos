<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cors.allowed_origins' => ['http://localhost:3000']]);
    }

    private function preflight(string $origin)
    {
        return $this->call('OPTIONS', '/api/orders', [], [], [], [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ]);
    }

    public function test_cors_allows_the_store_origin(): void
    {
        $this->preflight('http://localhost:3000')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    }

    public function test_cors_rejects_other_origins(): void
    {
        // Con un solo origen permitido, la librería de CORS siempre responde con ese origen.
        // El navegador bloquea la llamada si no coincide con el sitio que la hace.
        // Lo importante: nunca devolver el origen ajeno ni un comodín (*).
        $allowed = $this->preflight('https://sitio-malicioso.example')
            ->headers->get('Access-Control-Allow-Origin');

        $this->assertNotSame('https://sitio-malicioso.example', $allowed);
        $this->assertNotSame('*', $allowed);
    }

    public function test_order_creation_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            // Cuerpo vacío: falla la validación (422) pero igual cuenta para el límite.
            $this->postJson('/api/orders', [])->assertStatus(422);
        }

        $this->postJson('/api/orders', [])->assertStatus(429);
    }

    public function test_order_status_polling_does_not_use_the_order_creation_limit(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->getJson('/api/orders/'.fake()->uuid())->assertNotFound();
        }

        // Después de muchas consultas de estado, todavía se puede crear un pedido.
        $this->postJson('/api/orders', [])->assertStatus(422);
    }
}
