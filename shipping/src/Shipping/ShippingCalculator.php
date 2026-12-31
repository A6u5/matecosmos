<?php

namespace App\Shipping;

use InvalidArgumentException;

/**
 * Calcula el costo de envío según el código postal argentino.
 * Las tarifas son de ejemplo (la tienda es ficticia).
 */
final class ShippingCalculator
{
    /** Compra mínima (en pesos) para envío gratis. */
    public const FREE_SHIPPING_FROM = 80000;

    /** Unidades incluidas en la tarifa base; cada unidad extra suma un adicional. */
    private const INCLUDED_ITEMS = 3;

    private const EXTRA_PER_ITEM = 600;

    /**
     * Zonas según el primer dígito del código postal: [nombre, tarifa base, días mínimos, días máximos].
     *
     * @var array<int, array{0: string, 1: int, 2: int, 3: int}>
     */
    private const ZONES = [
        1 => ['CABA y Gran Buenos Aires', 4500, 1, 2],
        2 => ['Litoral y Centro', 5500, 2, 3],
        3 => ['Noreste', 7500, 3, 5],
        4 => ['Noroeste', 8000, 3, 5],
        5 => ['Cuyo y Córdoba', 6500, 2, 4],
        6 => ['Pampa y Buenos Aires interior', 6500, 2, 4],
        7 => ['Buenos Aires sur', 6000, 2, 4],
        8 => ['Patagonia norte', 9000, 4, 6],
        9 => ['Patagonia sur', 11000, 5, 8],
    ];

    /**
     * Acepta el formato numérico (2000) y el CPA (S2000ABC).
     *
     * @throws InvalidArgumentException si el código postal no es válido
     */
    public function quote(string $postcode, float $subtotal, int $itemsCount): Quote
    {
        if (! preg_match('/^[A-Za-z]?(\d{4})(?:[A-Za-z]{3})?$/', trim($postcode), $matches)) {
            throw new InvalidArgumentException('El código postal no es válido.');
        }

        if ($subtotal < 0 || $itemsCount < 1) {
            throw new InvalidArgumentException('El subtotal o la cantidad de productos no son válidos.');
        }

        $digits = $matches[1];
        $zoneKey = (int) $digits[0];

        if (! isset(self::ZONES[$zoneKey])) {
            throw new InvalidArgumentException('No enviamos a ese código postal.');
        }

        [$zone, $base, $etaMin, $etaMax] = self::ZONES[$zoneKey];

        $free = $subtotal >= self::FREE_SHIPPING_FROM;
        $cost = $free ? 0 : $base + max(0, $itemsCount - self::INCLUDED_ITEMS) * self::EXTRA_PER_ITEM;

        return new Quote(
            postcode: $digits,
            zone: $zone,
            label: $free ? 'Envío gratis' : 'Envío a '.$zone,
            cost: $cost,
            free: $free,
            etaDaysMin: $etaMin,
            etaDaysMax: $etaMax,
            freeShippingFrom: self::FREE_SHIPPING_FROM,
        );
    }
}
