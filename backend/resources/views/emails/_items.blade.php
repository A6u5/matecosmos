<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;border-top:1px solid #d5e1e7;">
    @foreach ($order->items as $item)
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #d5e1e7;">{{ $item['quantity'] }} × {{ $item['name'] }}</td>
            <td align="right" style="padding:10px 0;border-bottom:1px solid #d5e1e7;">$ {{ number_format((float) $item['total'], 0, ',', '.') }}</td>
        </tr>
    @endforeach
    @if ($order->shipping_label)
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #d5e1e7;">{{ $order->shipping_label }}</td>
            <td align="right" style="padding:10px 0;border-bottom:1px solid #d5e1e7;">
                @if ((float) $order->shipping_total > 0)
                    $ {{ number_format((float) $order->shipping_total, 0, ',', '.') }}
                @else
                    Gratis
                @endif
            </td>
        </tr>
    @endif
    <tr>
        <td style="padding:12px 0;font-weight:bold;">Total</td>
        <td align="right" style="padding:12px 0;font-weight:bold;">$ {{ number_format((float) $order->total, 0, ',', '.') }}</td>
    </tr>
</table>
