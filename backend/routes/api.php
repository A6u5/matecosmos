<?php

use App\Http\Controllers\ContentController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShippingController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Límites de uso (por IP)
|--------------------------------------------------------------------------
| Cada límite tiene nombre propio para que no compartan contador entre sí.
| El catálogo y el contenido los consulta el servidor de Next.js (una sola IP),
| por eso su límite es más alto que el de las acciones del cliente.
*/
RateLimiter::for('catalog', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));
RateLimiter::for('orders-create', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
RateLimiter::for('orders-status', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
RateLimiter::for('shipping', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

// Catálogo y contenido (lectura pública)
Route::middleware('throttle:catalog')->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    Route::get('/content/home', [ContentController::class, 'home']);
    Route::get('/content/posts', [ContentController::class, 'posts']);
    Route::get('/content/posts/{slug}', [ContentController::class, 'post']);
});

// Pedidos y envío
Route::post('/shipping/quote', [ShippingController::class, 'quote'])->middleware('throttle:shipping');
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:orders-create');
Route::get('/orders/{uuid}', [OrderController::class, 'show'])->middleware('throttle:orders-status');
