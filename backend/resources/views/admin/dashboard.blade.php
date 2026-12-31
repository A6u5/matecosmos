@php
    $money = fn ($n) => '$ '.number_format((float) $n, 0, ',', '.');
    $labels = [
        'pending' => 'Pendiente de pago',
        'processing' => 'Pagado, en preparación',
        'completed' => 'Completado',
        'failed' => 'Fallido',
        'on-hold' => 'En espera',
        'cancelled' => 'Cancelado',
    ];
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Panel Matecosmos</title>
    <style>
        :root { --cielo:#dcecf3; --noche:#0a1830; --tinta:#0f2238; --yerba:#2c6a3b; --calabaza:#e8731a; --papel:#f7fbfc; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background:var(--cielo); color:var(--tinta); }
        header { background:var(--noche); color:#fff; padding:18px 24px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
        header h1 { margin:0; font-size:1.15rem; }
        header span { opacity:.7; font-size:.85rem; }
        main { max-width:1100px; margin:0 auto; padding:24px 16px 48px; display:grid; gap:20px; }
        .kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:14px; }
        .card { background:var(--papel); border-radius:20px; padding:20px; }
        .kpi small { display:block; color:#4b6070; font-size:.85rem; }
        .kpi strong { display:block; font-size:1.7rem; margin-top:6px; }
        h2 { margin:0 0 14px; font-size:1.05rem; }
        .cols { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:20px; }
        .bars { display:flex; align-items:flex-end; gap:6px; height:160px; }
        .bar { flex:1; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; height:100%; gap:4px; font-size:.65rem; color:#4b6070; }
        .bar i { display:block; width:100%; background:var(--yerba); border-radius:6px 6px 0 0; min-height:2px; }
        table { width:100%; border-collapse:collapse; font-size:.9rem; }
        th, td { text-align:left; padding:9px 6px; border-bottom:1px solid rgba(15,34,56,.1); }
        th { font-weight:600; color:#4b6070; font-size:.8rem; }
        td.num, th.num { text-align:right; }
        .tag { display:inline-block; padding:2px 10px; border-radius:99px; font-size:.78rem; background:var(--cielo); }
        .tag.ok { background:#cfe8d5; }
        .tag.warn { background:#f6d9bd; }
        .alert { background:#f6d9bd; border-radius:14px; padding:12px 16px; font-size:.9rem; }
        .empty { color:#4b6070; font-size:.9rem; margin:0; }
        .scroll { overflow-x:auto; }
    </style>
</head>
<body>
<header>
    <h1>Panel Matecosmos</h1>
    <span>Ventas, pedidos y stock</span>
</header>
<main>
    <section class="kpis" aria-label="Resumen">
        <div class="card kpi"><small>Ventas cobradas</small><strong>{{ $money($revenue) }}</strong></div>
        <div class="card kpi"><small>Pedidos pagados</small><strong>{{ $paidCount }}</strong></div>
        <div class="card kpi"><small>Ticket promedio</small><strong>{{ $money($average) }}</strong></div>
        <div class="card kpi"><small>Pendientes de pago</small><strong>{{ $pendingCount }}</strong></div>
    </section>

    <section class="card" aria-label="Ventas por día">
        <h2>Ventas de los últimos {{ $days->count() }} días</h2>
        <div class="bars">
            @foreach ($days as $day)
                <div class="bar" title="{{ $day['label'] }}: {{ $money($day['total']) }}">
                    <i style="height: {{ round($day['total'] / $maxDay * 100) }}%"></i>
                    <span>{{ $day['label'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <div class="cols">
        <section class="card" aria-label="Pedidos recientes">
            <h2>Pedidos recientes</h2>
            @if ($recent->isEmpty())
                <p class="empty">Todavía no hay pedidos.</p>
            @else
                <div class="scroll">
                    <table>
                        <thead><tr><th>Pedido</th><th>Cliente</th><th>Estado</th><th class="num">Total</th></tr></thead>
                        <tbody>
                        @foreach ($recent as $order)
                            <tr>
                                <td>#{{ $order->wc_order_id }}<br><small>{{ $order->created_at->format('d/m H:i') }}</small></td>
                                <td>{{ $order->customer_name }}</td>
                                <td><span class="tag {{ in_array($order->status, ['processing', 'completed']) ? 'ok' : '' }}">{{ $labels[$order->status] ?? $order->status }}</span></td>
                                <td class="num">{{ $money($order->total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card" aria-label="Stock bajo">
            <h2>Stock bajo (hasta {{ $lowLimit }} unidades)</h2>
            @if ($stock === null)
                <p class="alert" role="alert">No se pudo consultar el stock a WooCommerce. Revisá que WordPress esté encendido y el plugin esté en la versión 1.2.</p>
            @elseif ($lowStock->isEmpty())
                <p class="empty">Todo el stock está por encima del mínimo.</p>
            @else
                <div class="scroll">
                    <table>
                        <thead><tr><th>Producto</th><th>SKU</th><th class="num">Quedan</th></tr></thead>
                        <tbody>
                        @foreach ($lowStock as $product)
                            <tr>
                                <td>{{ $product['name'] }}</td>
                                <td>{{ $product['sku'] }}</td>
                                <td class="num"><span class="tag warn">{{ $product['quantity'] }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</main>
</body>
</html>
