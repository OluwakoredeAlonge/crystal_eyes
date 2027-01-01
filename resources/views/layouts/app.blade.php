<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <title>{{ $attributes->get('title', 'Workspace') }} · {{ config('app.name') }}</title>
    @php $u = auth()->user(); @endphp
    <script>
        window.EMR = {{ \Illuminate\Support\Js::from([
            'user' => ['id' => $u->id, 'name' => $u->name, 'role' => $u->role, 'title' => $u->title],
            'today' => now()->toDateString(),
            'isOwner' => $u->isOwner(),
            'can' => $u->hasFullAccess() ? array_keys(\App\Models\User::PERMISSIONS) : array_values(array_intersect(array_keys(\App\Models\User::PERMISSIONS), (array) $u->permissions)),
            'inv' => [
                'currency' => config('inventory.currency'), 'categories' => config('inventory.categories'), 'units' => config('inventory.units'),
                'writeOffReasons' => config('inventory.write_off_reasons'), 'methods' => config('inventory.payment_methods'), 'terms' => config('inventory.vendor_terms'),
                'graceMinutes' => config('inventory.receipt_grace_minutes'),
            ],
        ]) }};
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased">
@php
    $nav = fn ($route, $pattern = null) => request()->routeIs($pattern ?? $route) ? 'active' : '';
@endphp
<div class="flex h-screen">
    <aside class="side w-60 shrink-0 bg-[#0e2a2e] text-teal-50 flex flex-col gap-1 p-3 overflow-auto max-md:hidden" x-data="shellNav()">
        <div class="flex items-center gap-2.5 text-white font-bold text-lg px-2 pt-1 pb-4">
            <x-application-logo class="w-8 h-8 shrink-0 text-teal-300" />
            <span class="leading-tight">{{ config('app.name') }}</span>
        </div>

        @unless ($u->isAdmin())<div class="text-[11px] uppercase tracking-widest text-teal-300/60 px-2.5 pt-3 pb-1">Workspace</div>@endunless
        @unless ($u->isAdmin())
        <a href="{{ route('dashboard') }}" data-tip="Today's clinic overview: patients, queue and pipeline." class="{{ $nav('dashboard') }}"><span x-html="I('home')"></span>Dashboard</a>
        @endunless
        @if ($u->isOwner())
        <a href="{{ route('overview') }}" data-tip="Every menu of the clinic on one page, as cards with live numbers." class="{{ $nav('overview') }}"><span x-html="I('grid')"></span>Overview</a>
        @endif
        @if ($u->hasRole('nurse', 'frontdesk'))
            <a href="{{ route('nursing') }}" data-tip="Nursing station: check patients in and record triage and pre-tests." class="{{ $nav('nursing', 'nursing|triage') }}"><span x-html="I('activity')"></span>Nursing station
                <span x-show="waiting > 0" x-cloak x-text="waiting" class="ml-auto bg-amber-400 text-slate-900 rounded-full text-[11px] font-bold px-2"></span></a>
        @endif
        @if ($u->hasRole('doctor', 'frontdesk'))
            <a href="{{ route('doctor') }}" data-tip="Consulting room: patients ready for the doctor, and the examination." class="{{ $nav('doctor', 'doctor|consult') }}"><span x-html="I('steth')"></span>Consultation room
                <span x-show="ready > 0" x-cloak x-text="ready" class="ml-auto bg-amber-400 text-slate-900 rounded-full text-[11px] font-bold px-2"></span></a>
        @endif

        @unless ($u->isAdmin())
        <div class="text-[11px] uppercase tracking-widest text-teal-300/60 px-2.5 pt-3 pb-1">Front desk</div>
        <a href="{{ route('registration') }}" data-tip="Register a new patient or check in today's appointment." class="{{ $nav('registration') }}"><span x-html="I('userplus')"></span>Register / check-in</a>
        <a href="{{ route('schedule') }}" data-tip="Book and manage appointments." class="{{ $nav('schedule') }}"><span x-html="I('cal')"></span>Appointments</a>
        <a href="{{ route('patients') }}" data-tip="Search patients and open their records and history." class="{{ $nav('patients', 'patients*') }}"><span x-html="I('users')"></span>Patients</a>

        <div class="text-[11px] uppercase tracking-widest text-teal-300/60 px-2.5 pt-3 pb-1">Records</div>
        <a href="{{ route('visits') }}" data-tip="Every past and current visit, with status." class="{{ $nav('visits') }}"><span x-html="I('list')"></span>Visit history</a>
        @endunless

        @if ($u->hasInventoryAccess())
            @php
                $can = fn (string ...$p) => $u->hasAnyPermission($p);
            @endphp
            <div class="text-[11px] uppercase tracking-widest text-teal-300/60 px-2.5 pt-3 pb-1">Inventory</div>
            <a href="{{ route('inventory.overview') }}" data-tip="Stock, sales and purchasing at a glance, with items needing attention." class="{{ $nav('inventory.overview') }}"><span x-html="I('layers')"></span>Overview</a>
            @if ($can('make_sales', 'dispense_prescriptions'))
                <a href="{{ route('inventory.sales.new') }}" data-tip="Sell items to a customer and print a receipt." class="{{ $nav('inventory.sales.new') }}"><span x-html="I('cart')"></span>New sale</a>
            @endif
            @if ($can('dispense_prescriptions'))
                <a href="{{ route('inventory.dispensing') }}" data-tip="Drugs prescribed by doctors, ready to dispense and sell." class="{{ $nav('inventory.dispensing') }}"><span x-html="I('pill')"></span>Dispensing</a>
            @endif
            @if ($can('view_sales_history', 'view_all_sales'))
                <a href="{{ route('inventory.sales') }}" data-tip="Past sales and receipts, with refunds and reprints." class="{{ $nav('inventory.sales') }}"><span x-html="I('receipt')"></span>Sales history</a>
            @endif
            @if ($can('view_inventory', 'manage_items', 'stock_adjustments', 'stock_reductions', 'write_off_stock'))
                <a href="{{ route('inventory.items') }}" data-tip="Everything the clinic stocks: quantities, prices, batches and expiry dates." class="{{ $nav('inventory.items') }}"><span x-html="I('box')"></span>Items &amp; stock</a>
            @endif
            @if ($can('view_stock_movements'))
                <a href="{{ route('inventory.daily') }}" data-tip="How every item moved over the days you pick: opening, received, sold, written off and closing." class="{{ $nav('inventory.daily') }}"><span x-html="I('clipboard')"></span>Daily stock report</a>
            @endif
            @if ($can('see_costs'))
                <a href="{{ route('inventory.profit') }}" data-tip="Profit for any period and what everything on the shelf is worth, in one place." class="{{ $nav('inventory.profit') }}"><span x-html="I('coins')"></span>Profit &amp; stock value</a>
            @endif
            @if ($can('view_stock_movements'))
                <a href="{{ route('inventory.movements') }}" data-tip="The full ledger of how stock came in, went out and changed." class="{{ $nav('inventory.movements') }}"><span x-html="I('swap')"></span>Stock movements</a>
            @endif
            @if ($can('manage_orders', 'receive_stock', 'manage_vendors'))
                <a href="{{ route('inventory.orders') }}" data-tip="Order from vendors and book in deliveries." class="{{ $nav('inventory.orders') }}"><span x-html="I('truck')"></span>Purchase orders</a>
            @endif
            @if ($can('manage_vendors', 'record_vendor_payments', 'manage_orders'))
                <a href="{{ route('inventory.vendors') }}" data-tip="Suppliers, what has been delivered and what is owed." class="{{ $nav('inventory.vendors') }}"><span x-html="I('users')"></span>Vendors</a>
            @endif
        @endif

        @if ($u->isOwner())
            <div class="text-[11px] uppercase tracking-widest text-teal-300/60 px-2.5 pt-3 pb-1">Administration</div>
            <a href="{{ route('staff') }}" data-tip="Add staff, edit roles, switch accounts on or off and reset passwords." class="{{ $nav('staff') }}"><span x-html="I('users')"></span>Staff &amp; access</a>
            <a href="{{ route('inventory.permissions') }}" data-tip="Choose what each person may do with stock, sales and purchasing." class="{{ $nav('inventory.permissions') }}"><span x-html="I('shield')"></span>Permissions by person</a>
        @endif

        <div class="mt-auto border-t border-teal-900 pt-3 text-[13px]">
            <b>{{ $u->name }}</b><small class="block text-teal-300/60">{{ $u->title ?: ucfirst($u->role) }}</small>
            <a href="{{ route('profile.edit') }}" data-tip="Your name, email and password." class="mt-2 !bg-teal-900/60 hover:!bg-teal-900 rounded-lg !py-1.5 justify-center !text-[13px]"><span x-html="I('user', 14)"></span>My profile</a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" data-tip="Sign out of this device." class="w-full bg-teal-900/60 hover:bg-teal-900 rounded-lg py-1.5 flex items-center justify-center gap-2"><span x-html="I('out', 14)"></span>Sign out</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 min-w-0 overflow-auto flex flex-col">
        <header class="topbar flex items-center gap-4 px-6 py-3 bg-white border-b border-slate-200 sticky top-0 z-10" x-data="topSearch()">
            <div class="relative flex-1 max-w-md" @click.outside="hits = []">
                <span class="absolute left-3 top-2.5 text-slate-400" x-html="I('search', 16)"></span>
                <input class="inp pl-9" placeholder="Search patient by name, MRN or phone…" x-model="q" autocomplete="off">
                <div class="sug" x-show="hits.length" x-cloak>
                    <template x-for="p in hits" :key="p.id">
                        <button @click="window.location.href = url('/patients/' + p.id)"><b x-text="p.mrn"></b><span x-text="p.name"></span><span class="text-slate-500" x-text="p.phone"></span></button>
                    </template>
                </div>
            </div>
            <div class="ml-auto text-slate-500 tabular-nums" x-text="now"></div>
        </header>

        @isset($header)
            <div class="bg-white border-b border-slate-200 px-6 py-3">{{ $header }}</div>
        @endisset

        <main id="page" class="p-6 pb-16 flex flex-col gap-4 max-w-[1500px] w-full">
            {{ $slot }}
        </main>
    </div>
</div>

<div class="toast" x-data x-show="$store.emr.toast" x-text="$store.emr.toast" x-cloak role="status"></div>
</body>
</html>
