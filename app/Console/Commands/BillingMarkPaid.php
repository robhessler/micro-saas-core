<?php

namespace App\Console\Commands;

use App\Billing\Billing;
use App\Models\Invoice;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:mark-paid {number : Invoice number, e.g. INV-2026-000001} {--reference= : Bank or payment reference}')]
#[Description('Mark a manual invoice as paid')]
class BillingMarkPaid extends Command
{
    public function handle(Billing $billing): int
    {
        $invoice = Invoice::where('number', $this->argument('number'))->first();

        if (! $invoice) {
            $this->error('No invoice with that number.');

            return self::FAILURE;
        }

        $billing->markPaid($invoice, $this->option('reference'));
        $this->info("Invoice {$invoice->number} marked paid.");

        return self::SUCCESS;
    }
}
