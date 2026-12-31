<?php

namespace App\Shipping;

/** Resultado de una cotización de envío. */
final readonly class Quote
{
    public function __construct(
        public string $postcode,
        public string $zone,
        public string $label,
        public int $cost,
        public bool $free,
        public int $etaDaysMin,
        public int $etaDaysMax,
        public int $freeShippingFrom,
        public string $currency = 'ARS',
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'postcode' => $this->postcode,
            'zone' => $this->zone,
            'label' => $this->label,
            'cost' => $this->cost,
            'free' => $this->free,
            'eta_days_min' => $this->etaDaysMin,
            'eta_days_max' => $this->etaDaysMax,
            'free_shipping_from' => $this->freeShippingFrom,
            'currency' => $this->currency,
        ];
    }
}
