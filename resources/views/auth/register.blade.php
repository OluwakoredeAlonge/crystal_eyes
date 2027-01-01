<x-guest-layout title="Set up your clinic" heading="Set up your clinic" subheading="Create the owner account. It is the only one you can register yourself: you add everybody else from inside.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="name" value="Your full name" />
            <x-text-input id="name" class="block mt-1.5 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="title" value="Title (optional)" />
            <x-text-input id="title" class="block mt-1.5 w-full" type="text" name="title" :value="old('title')" placeholder="Consultant Ophthalmologist" />
            <x-input-error :messages="$errors->get('title')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Password (at least 10 characters)" />
            <x-text-input id="password" class="block mt-1.5 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input id="password_confirmation" class="block mt-1.5 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <x-primary-button class="w-full">Create owner account</x-primary-button>
    </form>

    <p class="mt-8 text-xs text-slate-400 leading-relaxed">You will be the clinic's only owner: you add staff, choose what each may do, add products and reset passwords. This page closes as soon as the account exists.</p>
</x-guest-layout>
