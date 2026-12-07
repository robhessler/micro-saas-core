<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    public function login(string $persona): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);
        $email = config("demo.personas.{$persona}.email") ?? abort(404);
        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Demo data is being reset. Try again in a minute.']);
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route(config("demo.personas.{$persona}.admin") ? 'admin.dashboard' : 'dashboard');
    }
}
