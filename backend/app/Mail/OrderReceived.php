<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Se envía al crear el pedido: resumen y link para pagar. */
class OrderReceived extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Recibimos tu pedido #{$this->order->wc_order_id}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-received',
            with: ['orderUrl' => rtrim((string) config('services.frontend.url'), '/').'/pedido/'.$this->order->uuid],
        );
    }
}
