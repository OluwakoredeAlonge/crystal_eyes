<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * First-run setup: the clinic's owner registers once. From then on this address only ever leads to the login page,
 * because there can be a single owner and everybody else is added by them.
 */
class OwnerRegistrationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return User::exists() ? redirect()->route('login') : view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        if (User::exists()) {
            return redirect()->route('login');
        }

        $d = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        try {
            $user = new User(['name' => $d['name'], 'email' => $d['email'], 'title' => $d['title'] ?? 'Clinic Owner', 'role' => User::ROLE_DOCTOR, 'password' => $d['password']]);
            // owner_slot is unique, so even two simultaneous registrations cannot both become the owner.
            $user->forceFill(['is_owner' => true, 'owner_slot' => 1, 'email_verified_at' => now()])->save();
        } catch (QueryException) {
            return redirect()->route('login');
        }

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->homeRoute())->with('status', 'Welcome. Your clinic is set up: add your staff and stock from the menu.');
    }
}
