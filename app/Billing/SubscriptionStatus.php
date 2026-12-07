<?php

namespace App\Billing;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Canceled = 'canceled';

    /**
     * Statuses that still grant access to the plan.
     *
     * @return list<self>
     */
    public static function valid(): array
    {
        return [self::Trialing, self::Active, self::PastDue];
    }

    public function label(): string
    {
        return match ($this) {
            self::PastDue => 'Payment overdue',
            default => ucfirst($this->value),
        };
    }
}
