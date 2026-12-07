<?php

namespace App\Models;

use App\Billing\Billing;
use App\Billing\Plan;
use App\Billing\SubscriptionStatus;
use App\Enums\Role;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'owner_id', 'personal', 'billing_email', 'billing_name', 'billing_address', 'tax_id'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'personal' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Organization $organization) {
            $organization->slug ??= static::uniqueSlug($organization->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'org';
        $slug = $base;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function addMember(User $user, Role $role): void
    {
        $this->members()->syncWithoutDetaching([$user->id => ['role' => $role->value]]);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The subscription that currently grants access, if any.
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(['id' => 'max'], function ($query) {
            $query->whereIn('status', SubscriptionStatus::valid());
        });
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * True when billing is off, or the organization has a valid paid subscription.
     */
    public function subscribed(?string $plan = null): bool
    {
        $billing = app(Billing::class);

        if (! $billing->enabled()) {
            return true;
        }

        $subscription = $this->subscription;

        return $subscription !== null && ($plan === null || $subscription->plan === $plan);
    }

    public function plan(): Plan
    {
        $billing = app(Billing::class);

        return $this->subscription ? $billing->plan($this->subscription->plan) : $billing->defaultPlan();
    }

    /**
     * A numeric limit from the current plan (null = unlimited). Always
     * unlimited when billing is off.
     */
    public function planLimit(string $key): ?int
    {
        return app(Billing::class)->enabled() ? $this->plan()->limit($key) : null;
    }
}
