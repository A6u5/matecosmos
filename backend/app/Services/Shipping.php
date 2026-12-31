<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

/**
 * Cliente del microservicio Symfony de envíos.
 */
class Shipping
{
    /**
     * @return array{postcode: string, zone: string, label: string, cost: int, free: bool, eta_days_min: int, eta_days_max: int, free_shipping_from: int, currency: string}
     *
     * @throws InvalidArgumentException si el código postal no es válido
     * @throws RuntimeException si el servicio no responde
     */
    public function quote(string $postcode, float $subtotal, int $itemsCount): array
    {
        try {
            $response = Http::baseUrl((string) config('services.shipping.url'))
                ->acceptJson()
                ->asJson()
                ->timeout(5)
                ->post('/quote', [
                    'postcode' => $postcode,
                    'subtotal' => $subtotal,
                    'items_count' => $itemsCount,
                ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('El servicio de envíos no responde: '.$e->getMessage(), 0, $e);
        }

        if ($response->status() === 422) {
            throw new InvalidArgumentException((string) ($response->json('message') ?? 'Código postal inválido.'));
        }

        if ($response->failed()) {
            throw new RuntimeException('El servicio de envíos falló: '.$response->status());
        }

        return $response->json('data');
    }
}
