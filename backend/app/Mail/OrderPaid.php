<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Se envía una sola vez, cuando se confirma el pago. */
class OrderPaid extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pago confirmado: pedido #{$this->order->wc_order_id}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-paid',
            with: ['orderUrl' => rtrim((string) config('services.frontend.url'), '/').'/pedido/'.$this->order->uuid],
        );
    }
}
