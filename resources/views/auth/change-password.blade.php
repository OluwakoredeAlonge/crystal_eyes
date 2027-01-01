<x-guest-layout title="Choose a new password" heading="Choose your own password" subheading="You signed in with a temporary password. Set one only you know to continue.">
    <form method="POST" action="{{ route('password.change.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="password" value="New password (at least 10 characters)" />
            <x-text-input id="password" class="block mt-1.5 w-full" type="password" name="password" required autofocus autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirm new password" />
            <x-text-input id="password_confirmation" class="block mt-1.5 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <x-primary-button class="w-full">Save and continue</x-primary-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-6">@csrf
        <button class="text-sm text-slate-500 hover:text-slate-700 underline">Sign out instead</button>
    </form>
</x-guest-layout>
