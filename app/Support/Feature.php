<?php

namespace App\Support;

use App\Models\FeatureFlag;
use App\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Feature flags managed in the admin area.
 *
 *   if (Feature::active('new-editor')) { ... }            // current organization
 *   if (Feature::active('new-editor', $organization)) { ... }
 *
 *   @feature('new-editor') ... @endfeature                // in Blade
 *
 * A flag is on for everyone when enabled, or for the organizations it lists.
 * Unknown flags are off.
 */
class Feature
{
    public static function active(string $key, ?Organization $organization = null): bool
    {
        $organization ??= Auth::user()?->currentOrganization;
        $flags = static::all();

        if (! isset($flags[$key])) {
            return false;
        }

        return $flags[$key]['enabled']
            || ($organization && in_array($organization->id, $flags[$key]['organizations'], true));
    }

    /**
     * @return array<string, array{enabled: bool, organizations: list<int>}>
     */
    public static function all(): array
    {
        return Cache::rememberForever('feature-flags', fn () => FeatureFlag::with('organizations:id')->get()
            ->mapWithKeys(fn (FeatureFlag $flag) => [$flag->key => [
                'enabled' => $flag->enabled,
                'organizations' => $flag->organizations->pluck('id')->map(fn ($id) => (int) $id)->all(),
            ]])->all());
    }

    public static function flush(): void
    {
        Cache::forget('feature-flags');
    }
}
