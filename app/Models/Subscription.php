<?php

namespace App\Models;

use App\Billing\Billing;
use App\Billing\Plan;
use App\Billing\SubscriptionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'cancel_at_period_end' => 'boolean',
            'ended_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function planDetails(): Plan
    {
        return app(Billing::class)->plan($this->plan);
    }

    public function isValid(): bool
    {
        return in_array($this->status, SubscriptionStatus::valid(), true);
    }

    public function onTrial(): bool
    {
        return $this->status === SubscriptionStatus::Trialing && $this->trial_ends_at?->isFuture();
    }

    public function scopeValid(Builder $query): void
    {
        $query->whereIn('status', SubscriptionStatus::valid());
    }

    public function scopeDueForRenewal(Builder $query): void
    {
        $query->valid()->where('current_period_end', '<=', now());
    }
}
