<x-guest-layout title="Verify email" heading="Verify your email address" subheading="Please click the link we emailed you. If it didn't arrive, we can send another.">
    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-sm text-emerald-800">A new verification link has been sent to your email address.</div>
    @endif

    <div class="flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>Resend verification email</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm font-medium text-slate-600 hover:text-slate-900 underline rounded focus:outline-none focus:ring-2 focus:ring-teal-600">Sign out</button>
        </form>
    </div>
</x-guest-layout>
