<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $response = Http::baseUrl(config('services.woocommerce.base_url'))
            ->acceptJson()
            ->get('/wp-json/wc/store/v1/products', [
                'per_page' => $request->integer('per_page', 12),
                'page' => $request->integer('page', 1),
            ]);

        if ($response->failed()) {
            return response()->json(['message' => 'No se pudo obtener el catálogo'], 502);
        }

        $amount = fn ($value, $minor) => (float) $value / (10 ** (int) $minor);

        $products = collect($response->json())->map(fn ($p) => [
            'id' => $p['id'],
            'name' => $p['name'],
            'slug' => $p['slug'],
            'short_description' => strip_tags($p['short_description']),
            'price' => $amount($p['prices']['price'], $p['prices']['currency_minor_unit']),
            'regular_price' => $amount($p['prices']['regular_price'], $p['prices']['currency_minor_unit']),
            'on_sale' => $p['on_sale'],
            // Miniatura liviana + lista de tamaños (srcset): el navegador elige el que necesita.
            'image' => ($p['images'][0]['thumbnail'] ?? null) ?: ($p['images'][0]['src'] ?? null),
            'image_srcset' => ($p['images'][0]['srcset'] ?? null) ?: null,
            'categories' => collect($p['categories'])->pluck('name'),
        ]);

        return response()->json(['data' => $products]);
    }

    public function show(string $slug)
    {
        $client = Http::baseUrl(config('services.woocommerce.base_url'))->acceptJson();

        $list = $client->get('/wp-json/wc/store/v1/products', ['slug' => $slug]);

        if ($list->failed()) {
            return response()->json(['message' => 'No se pudo obtener el producto'], 502);
        }

        $p = $list->json()[0] ?? null;

        if (! $p) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $minor = (int) $p['prices']['currency_minor_unit'];
        $amount = fn ($value) => (float) $value / (10 ** $minor);

        $variations = collect($p['variations'] ?? [])->map(function ($v) use ($client, $amount) {
            $detail = $client->get('/wp-json/wc/store/v1/products/'.$v['id'])->json();

            return [
                'id' => $v['id'],
                'attributes' => collect($v['attributes'])->pluck('value', 'name'),
                'price' => $amount($detail['prices']['price'] ?? 0),
                'regular_price' => $amount($detail['prices']['regular_price'] ?? 0),
                'on_sale' => $detail['on_sale'] ?? false,
                'in_stock' => $detail['is_in_stock'] ?? true,
            ];
        })->values();

        return response()->json([
            'data' => [
                'id' => $p['id'],
                'name' => $p['name'],
                'slug' => $p['slug'],
                'short_description' => strip_tags($p['short_description']),
                'description' => strip_tags($p['description']),
                'price' => $amount($p['prices']['price']),
                'regular_price' => $amount($p['prices']['regular_price']),
                'on_sale' => $p['on_sale'],
                'categories' => collect($p['categories'])->pluck('name'),
                'images' => collect($p['images'])->pluck('src'),
                'image_srcset' => ($p['images'][0]['srcset'] ?? null) ?: null,
                'thumbnail' => ($p['images'][0]['thumbnail'] ?? null) ?: null,
                'attributes' => collect($p['attributes'])->map(fn ($a) => [
                    'name' => $a['name'],
                    'terms' => collect($a['terms'])->pluck('name'),
                ]),
                'variations' => $variations,
            ],
        ]);
    }
}
