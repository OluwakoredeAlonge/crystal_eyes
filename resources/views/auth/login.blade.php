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
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" class="block mt-1.5 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Sign in</x-primary-button>

        @if (Route::has('password.request'))
            <div class="text-center">
                <a class="guest-link" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
        @endif
    </form>

    <p class="mt-8 text-sm leading-relaxed" style="color: var(--text-muted)">Accounts are created by the clinic owner. If you can't sign in, ask them to set up or reset your access.</p>
</x-guest-layout>
