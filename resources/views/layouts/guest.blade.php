<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="session-lifetime" content="{{ config('session.lifetime') }}">
    <title>{{ $attributes->get('title', 'Sign in') }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased">
{{-- Quality here means: a tired nurse at the start of a shift signs in on the first try, and the page already looks like the workspace behind it. --}}
<div class="min-h-screen grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">

    <aside class="guest-brand on-ink hidden lg:flex flex-col justify-between">
        <a href="{{ url('/') }}" class="flex items-center gap-3 text-white">
            <x-application-logo class="w-11 h-11 text-[var(--signal)]" />
            <span class="text-xl font-bold">{{ config('app.name') }}</span>
        </a>

        <div>
            <h2 class="guest-title">Clear records for <span class="dash-mark">clearer</span> vision.</h2>
            <p class="guest-lede">Triage and pre-tests at the nursing station, the examination, diagnosis and prescription in the consulting room, and the drug counter after that. One record follows the patient through all of it.</p>
        </div>

        <p class="text-sm" style="color: var(--on-ink-muted)">© {{ date('Y') }} {{ config('app.name') }}. Authorised staff only.</p>
    </aside>

    <main class="guest-form flex flex-col justify-center px-6 py-10 sm:px-12">
        <div class="w-full max-w-sm mx-auto">
            <a href="{{ url('/') }}" class="lg:hidden flex items-center gap-2.5 mb-8" style="color: var(--ink)">
                <x-application-logo class="w-9 h-9" />
                <span class="text-lg font-bold">{{ config('app.name') }}</span>
            </a>

            @if ($attributes->get('heading'))
                <h1 class="guest-h1">{{ $attributes->get('heading') }}</h1>
            @endif
            @if ($attributes->get('subheading'))
                <p class="mt-2 mb-8 text-base" style="color: var(--text-muted)">{{ $attributes->get('subheading') }}</p>
            @endif

            @if (session('notice') || request()->boolean('expired'))
                <div role="alert" class="alert info mb-5">{{ session('notice') ?: 'Your session timed out, so please sign in again. Nothing was lost.' }}</div>
            @endif

            {{ $slot }}

            <p class="lg:hidden mt-10 text-sm text-center" style="color: var(--text-muted)">© {{ date('Y') }} {{ config('app.name') }}. Authorised staff only.</p>
        </div>
    </main>
</div>
</body>
</html>
