<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use App\Models\Organization;
use App\Support\Audit;
use App\Support\Feature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeatureFlagController extends Controller
{
    public function index(): View
    {
        return view('admin.features', ['flags' => FeatureFlag::with('organizations:id,name')->orderBy('key')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9\-_.]*$/', Rule::unique('feature_flags')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $flag = FeatureFlag::create($data + ['enabled' => false]);
        Feature::flush();
        Audit::log('admin.feature_created', $flag, ['key' => $flag->key]);

        return back()->with('status', "Flag {$flag->key} created.");
    }

    public function update(Request $request, FeatureFlag $flag): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'organizations' => ['nullable', 'string', 'max:2000'],
        ]);

        $slugs = collect(preg_split('/[\s,]+/', (string) ($data['organizations'] ?? ''), -1, PREG_SPLIT_NO_EMPTY));
        $ids = Organization::whereIn('slug', $slugs)->orWhereIn('id', $slugs->filter(fn ($s) => ctype_digit($s)))->pluck('id');

        $flag->update(['enabled' => $data['enabled']]);
        $flag->organizations()->sync($ids);
        Feature::flush();

        Audit::log('admin.feature_updated', $flag, ['key' => $flag->key, 'enabled' => $flag->enabled, 'organizations' => $ids->all()]);

        return back()->with('status', "Flag {$flag->key} updated.");
    }

    public function destroy(FeatureFlag $flag): RedirectResponse
    {
        $flag->delete();
        Feature::flush();
        Audit::log('admin.feature_deleted', null, ['key' => $flag->key]);

        return back()->with('status', "Flag {$flag->key} deleted.");
    }
}
