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
<body class="antialiased bg-white">
<div class="min-h-screen grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">

    {{-- Brand panel --}}
    <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-[#0e2a2e] text-teal-50 p-12">
        <div class="absolute -right-32 -top-32 w-[28rem] h-[28rem] rounded-full border border-teal-300/10"></div>
        <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full border border-teal-300/10"></div>
        <div class="absolute -left-24 -bottom-24 w-96 h-96 rounded-full bg-teal-400/5"></div>

        <a href="{{ url('/') }}" class="relative flex items-center gap-3 text-white">
            <x-application-logo class="w-11 h-11 text-teal-300" />
            <span class="text-xl font-bold tracking-tight">{{ config('app.name') }}</span>
        </a>

        <div class="relative max-w-md">
            <h2 class="text-3xl font-bold text-white leading-tight">Clear records for clearer vision.</h2>
            <p class="mt-4 text-teal-100/70 leading-relaxed">One place for the nursing station and the consulting room: triage and pre-tests, the doctor's examination, diagnoses, prescriptions and follow-up.</p>
            <ul class="mt-8 space-y-3 text-sm text-teal-100/80">
                <li class="flex items-center gap-3"><span class="grid place-items-center w-6 h-6 rounded-full bg-teal-400/15 text-teal-300">✓</span>Triage, visual acuity and IOP at the nursing station</li>
                <li class="flex items-center gap-3"><span class="grid place-items-center w-6 h-6 rounded-full bg-teal-400/15 text-teal-300">✓</span>Consultation, diagnosis and prescription for doctors</li>
                <li class="flex items-center gap-3"><span class="grid place-items-center w-6 h-6 rounded-full bg-teal-400/15 text-teal-300">✓</span>Every patient's history and trends in one chart</li>
            </ul>
        </div>

        <p class="relative text-xs text-teal-100/50">© {{ date('Y') }} {{ config('app.name') }}. Authorised staff only.</p>
    </aside>

    {{-- Form panel --}}
    <main class="flex flex-col justify-center px-6 py-10 sm:px-12 bg-slate-50 lg:bg-white">
        <div class="w-full max-w-sm mx-auto">
            <a href="{{ url('/') }}" class="lg:hidden flex items-center gap-2.5 mb-8 text-teal-800">
                <x-application-logo class="w-9 h-9" />
                <span class="text-lg font-bold">{{ config('app.name') }}</span>
            </a>

            @if ($attributes->get('heading'))
                <h1 class="text-2xl font-bold text-slate-900">{{ $attributes->get('heading') }}</h1>
            @endif
            @if ($attributes->get('subheading'))
                <p class="mt-1.5 mb-7 text-sm text-slate-500">{{ $attributes->get('subheading') }}</p>
            @endif

            @if (session('notice') || request()->boolean('expired'))
                <div role="alert" class="mb-5 rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-3 text-sm font-medium text-amber-800">{{ session('notice') ?: 'Your session timed out, so please sign in again. Nothing was lost.' }}</div>
            @endif

            {{ $slot }}

            <p class="lg:hidden mt-10 text-xs text-slate-400 text-center">© {{ date('Y') }} {{ config('app.name') }}. Authorised staff only.</p>
        </div>
    </main>
</div>
</body>
</html>
