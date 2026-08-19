<?php

namespace App\Application\Mail;

use App\Domain\Orders\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The confirmation email itself. Lives in Application, not Domain: email is
 * a side effect of the OrderPlaced fact, not part of deciding it.
 */
class OrderConfirmation extends Mailable
{
    use SerializesModels;

    public function __construct(
        public Order $order,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Order #{$this->order->id} confirmed",
        );
    }

    public function content(): Content
    {
        // htmlString keeps this sample entirely inside app/ — no Blade view
        // to hunt for. A real project should switch to a markdown view
        // (Content(markdown: 'mail.orders.confirmation')) the moment the
        // email grows styling or a second paragraph. Watch it arrive in
        // Mailpit (http://localhost:8025) when Horizon runs the job.
        $lines = $this->order->lines()->with('widget')->get()
            ->map(fn ($line): string => sprintf(
                '<li>%dx %s — $%s</li>',
                $line->quantity,
                e($line->widget->name ?? 'Unknown widget'),
                number_format($line->unit_price_cents / 100, 2),
            ))
            ->implode('');

        return new Content(htmlString: <<<HTML
            <h1>Thanks for your order!</h1>
            <p>Order #{$this->order->id} has been placed.</p>
            <ul>{$lines}</ul>
            HTML);
    }
}
