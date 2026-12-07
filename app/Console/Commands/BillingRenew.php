<?php

namespace App\Console\Commands;

use App\Billing\Billing;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billing:renew')]
#[Description('Renew due subscriptions, end cancelled ones and flag overdue invoices')]
class BillingRenew extends Command
{
    public function handle(Billing $billing): int
    {
        if (! $billing->enabled()) {
            $this->info('Billing is turned off.');

            return self::SUCCESS;
        }

        $stats = $billing->runRenewals();
        $this->info(collect($stats)->map(fn ($n, $k) => "{$k}: {$n}")->implode(', '));

        return self::SUCCESS;
    }
}
