<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminController extends Controller
{
    private const PAID = ['processing', 'completed'];

    private const LOW_STOCK = 5;

    private const DAYS = 14;

    public function index()
    {
        $paid = Order::whereIn('status', self::PAID);
        $paidCount = (clone $paid)->count();
        $revenue = (float) (clone $paid)->sum('total');

        $since = now()->subDays(self::DAYS - 1)->startOfDay();
        $byDay = Order::whereIn('status', self::PAID)
            ->where('created_at', '>=', $since)
            ->get(['total', 'created_at'])
            ->groupBy(fn (Order $o) => $o->created_at->format('Y-m-d'))
            ->map(fn ($orders) => (float) $orders->sum('total'));

        $days = collect(range(0, self::DAYS - 1))->map(function (int $i) use ($since, $byDay) {
            $date = $since->copy()->addDays($i);

            return [
                'label' => $date->format('d/m'),
                'total' => $byDay[$date->format('Y-m-d')] ?? 0.0,
            ];
        });

        $stock = $this->stock();

        return view('admin.dashboard', [
            'revenue' => $revenue,
            'paidCount' => $paidCount,
            'pendingCount' => Order::where('status', 'pending')->count(),
            'average' => $paidCount > 0 ? $revenue / $paidCount : 0.0,
            'days' => $days,
            'maxDay' => max(1.0, (float) $days->max('total')),
            'recent' => Order::latest()->limit(10)->get(),
            'stock' => $stock,
            'lowStock' => $stock === null ? collect() : $stock
                ->filter(fn (array $p) => $p['managed'] && $p['quantity'] <= self::LOW_STOCK)
                ->sortBy('quantity')
                ->values(),
            'lowLimit' => self::LOW_STOCK,
        ]);
    }

    /** Stock desde WooCommerce, o null si no se pudo consultar. */
    private function stock()
    {
        try {
            $response = Http::baseUrl(config('services.woocommerce.base_url'))
                ->withHeaders(['X-Matecosmos-Token' => (string) config('services.woocommerce.order_token')])
                ->acceptJson()
                ->timeout(15)
                ->get('/wp-json/matecosmos/v1/stock');

            if ($response->failed()) {
                Log::warning('Stock no disponible: '.$response->body());

                return null;
            }

            return collect($response->json('data'));
        } catch (Throwable $e) {
            Log::warning('Stock no disponible: '.$e->getMessage());

            return null;
        }
    }
}
