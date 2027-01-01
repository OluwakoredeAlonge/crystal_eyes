<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Where someone lands after signing in with a temporary password the owner gave them. */
class ForcedPasswordController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        return $request->user()->must_change_password ? view('auth.change-password') : redirect()->route($request->user()->homeRoute());
    }

    public function update(Request $request): RedirectResponse
    {
        $d = $request->validate(['password' => ['required', 'confirmed', Password::min(10)]]);
        $user = $request->user();

        if (Hash::check($d['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Choose a password different from the temporary one.']);
        }

        $user->forceFill(['password' => $d['password'], 'must_change_password' => false])->save();

        return redirect()->route($user->homeRoute())->with('status', 'Your password has been changed.');
    }
}
