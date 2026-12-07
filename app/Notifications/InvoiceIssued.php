<?php

namespace App\Notifications;

use App\Billing\Money;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceIssued extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoice = $this->invoice;
        $instructions = config("billing.gateways.{$invoice->gateway}.payment_instructions");

        return (new MailMessage)
            ->subject("Invoice {$invoice->number} from ".config('billing.seller.name'))
            ->line('A new invoice for '.Money::format($invoice->total, $invoice->currency).' is ready.')
            ->line('It is due on '.$invoice->due_at->toFormattedDayDateString().'.')
            ->when($instructions, fn (MailMessage $mail) => $mail->line($instructions))
            ->action('View invoice', route('billing.invoices.show', $invoice));
    }
}
