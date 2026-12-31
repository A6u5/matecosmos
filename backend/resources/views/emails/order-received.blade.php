@extends('emails.layout')

@section('content')
    <p style="margin-top:0;">Hola {{ $order->customer_name }},</p>
    <p>Recibimos tu pedido <strong>#{{ $order->wc_order_id }}</strong>. Queda reservado hasta que completes el pago con Mercado Pago.</p>

    @include('emails._items', ['order' => $order])

    <p style="text-align:center;margin:28px 0;">
        <a href="{{ $orderUrl }}" style="background:#2c6a3b;color:#ffffff;text-decoration:none;padding:13px 26px;border-radius:99px;font-weight:bold;display:inline-block;">Ver mi pedido y pagar</a>
    </p>
    <p style="font-size:13px;color:#4b6070;">Enviaremos a: {{ $order->shipping_address['address_1'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }}.</p>
@endsection
