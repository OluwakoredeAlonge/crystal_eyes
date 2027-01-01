<x-guest-layout title="Sign in" heading="Welcome back" subheading="Sign in with your staff account to continue.">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request') && config('mail.default') !== 'log')
                    <a class="text-sm font-medium text-teal-700 hover:text-teal-900 rounded focus:outline-none focus:ring-2 focus:ring-teal-600" href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>
            <x-text-input id="password" class="block mt-1.5 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
            <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-teal-700 shadow-sm focus:ring-teal-600" name="remember">
            <span class="text-sm text-slate-600">Keep me signed in on this device</span>
        </label>

        <x-primary-button class="w-full">Sign in</x-primary-button>
    </form>

    <p class="mt-8 text-xs text-slate-400 leading-relaxed">Accounts are created by the clinic owner. If you can't sign in, ask them to set up or reset your access.</p>
</x-guest-layout>
