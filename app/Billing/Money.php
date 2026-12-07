<?php

namespace App\Billing;

final class Money
{
    public static function format(int $amount, ?string $currency = null): string
    {
        $currency ??= config('billing.currency', 'USD');

        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter(app()->getLocale(), \NumberFormatter::CURRENCY);
            $formatted = $formatter->formatCurrency($amount / 100, $currency);

            if ($formatted !== false) {
                return $formatted;
            }
        }

        return $currency.' '.number_format($amount / 100, 2);
    }
}
