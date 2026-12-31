<?php

namespace App\Controller;

use App\Shipping\ShippingCalculator;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API interna de envíos. Solo la consume Laravel dentro de la red de Docker.
 */
final class QuoteController extends AbstractController
{
    public function __construct(private readonly ShippingCalculator $calculator)
    {
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json(['status' => 'ok']);
    }

    #[Route('/quote', name: 'quote', methods: ['POST'])]
    public function quote(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (! is_array($data)) {
            return $this->json(['message' => 'El cuerpo debe ser JSON.'], 400);
        }

        $postcode = $data['postcode'] ?? null;
        $subtotal = $data['subtotal'] ?? null;
        $itemsCount = $data['items_count'] ?? null;

        if (! is_string($postcode) || ! is_numeric($subtotal) || ! is_int($itemsCount)) {
            return $this->json(['message' => 'Faltan datos: postcode (texto), subtotal (número) e items_count (entero).'], 422);
        }

        try {
            $quote = $this->calculator->quote($postcode, (float) $subtotal, $itemsCount);
        } catch (InvalidArgumentException $e) {
            return $this->json(['message' => $e->getMessage()], 422);
        }

        return $this->json(['data' => $quote->toArray()]);
    }
}
