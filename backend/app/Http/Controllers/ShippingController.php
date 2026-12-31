<?php

namespace App\Http\Controllers;

use App\Services\Shipping;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class ShippingController extends Controller
{
    /** Cotización para mostrar en el checkout. El costo final se recalcula al crear el pedido. */
    public function quote(Request $request, Shipping $shipping)
    {
        $data = $request->validate([
            'postcode' => ['required', 'string', 'max:10'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'items_count' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        try {
            $quote = $shipping->quote($data['postcode'], (float) $data['subtotal'], (int) $data['items_count']);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            return response()->json(['message' => 'No pudimos calcular el envío en este momento.'], 503);
        }

        return response()->json(['data' => $quote]);
    }
}
