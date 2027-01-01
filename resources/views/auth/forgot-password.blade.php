<x-guest-layout title="Reset password" heading="Forgot your password?" subheading="Enter your staff email and we will send you a link to choose a new one.">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Email reset link</x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-medium text-teal-700 hover:text-teal-900">← Back to sign in</a>
</x-guest-layout>
