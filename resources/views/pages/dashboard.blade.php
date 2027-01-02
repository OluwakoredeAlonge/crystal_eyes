{{-- Dashboard. Quality here means: the person who opens it knows within a second who needs them next, and one press takes them there. --}}
@php $role = auth()->user()->role; @endphp
<x-app-layout title="Dashboard">
<div class="flex flex-col gap-6" x-data="dashboardPage()">

    <section class="dash-hero on-ink" aria-labelledby="dash-h">
        <div class="dash-hero-copy">
            <h1 id="dash-h" class="dash-title" x-text="greeting + ', ' + firstName + '.'"></h1>
            <p class="dash-lede" x-show="!loading" x-cloak>
                <template x-if="next.count > 0">
                    <span><span class="dash-mark" x-text="next.count"></span> <span x-text="next.count === 1 ? next.one : next.many"></span></span>
                </template>
                <template x-if="next.count === 0">
                    <span x-text="next.none"></span>
                </template>
            </p>
            <p class="dash-lede" x-show="loading">Loading today’s clinic…</p>
            <div class="dash-actions">
                @if ($role === 'frontdesk')
                    <a class="btn dash-cta" href="{{ route('registration') }}"><span x-html="I('userplus',18)"></span>Register a patient</a>
                @else
                    <a class="btn dash-cta" :href="homeHref"><span x-html="I(role === 'doctor' ? 'steth' : 'activity',18)"></span><span x-text="'Open the ' + homeLabel"></span></a>
                @endif
            </div>
        </div>
        <dl class="dash-facts">
            <div><dt>Patients today</dt><dd x-text="visits.length"></dd></div>
            <div><dt>Seen so far</dt><dd x-text="n('completed')"></dd></div>
            @if (auth()->user()->isOwner())
            <div x-show="shop" x-cloak><dt>Sales today</dt><dd x-text="shop ? shop.currency + Math.round(shop.salesTotal).toLocaleString() : ''"></dd></div>
            @endif
        </dl>
    </section>

    <div class="alert bad" x-show="urgent.length" x-cloak role="alert">
        <span x-html="I('alert')"></span>
        <div><b x-text="urgent.length === 1 ? 'One patient needs attention first' : urgent.length + ' patients need attention first'"></b>
            <template x-for="v in urgent" :key="v.id"><div class="mt-1"><span x-text="v.patient.name"></span>, <span x-text="v.priority"></span>, currently <span x-text="statusLabel(v.status).toLowerCase()"></span>.</div></template></div>
    </div>

    <section class="card" aria-labelledby="flow-h">
        <h2 id="flow-h" class="dash-h">Where everyone is right now</h2>
        <div class="flowbar" role="img" :aria-label="flowLabel">
            <template x-for="s in stages" :key="s[1]">
                <div class="flowbar-seg" :class="'st-' + s[1]" :style="{ flexGrow: n(s[1]) }" x-show="n(s[1]) > 0" x-cloak :title="s[0] + ': ' + n(s[1])"></div>
            </template>
            <div class="flowbar-empty" x-show="!visits.length" x-cloak>No one has been booked today.</div>
        </div>
        <ul class="flowkey">
            <template x-for="s in stages" :key="s[1]">
                <li><span class="flowkey-sw" :class="'st-' + s[1]"></span><span x-text="s[0]"></span><b x-text="n(s[1])"></b></li>
            </template>
        </ul>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <section class="card xl:col-span-2" aria-labelledby="queue-h">
            <div class="flex items-center gap-3 mb-3">
                <h2 id="queue-h" class="dash-h !mb-0 flex-1">Today’s patients</h2>
                @if ($role !== 'frontdesk')<a class="dash-link" :href="homeHref" x-text="'Open the ' + homeLabel"></a>@endif
            </div>
            <div class="empty" x-show="loading">Loading…</div>
            <x-emr.queue rows="active" empty="Nobody is waiting. Finished visits are in Visit history." />
        </section>

        <div class="flex flex-col gap-6">
            @if (auth()->user()->isOwner())
            <section class="card" aria-labelledby="shop-h" x-show="shop" x-cloak>
                <h2 id="shop-h" class="dash-h">The shop today</h2>
                <p class="dash-shop"><b x-text="shop?.salesCount"></b> <span x-text="shop?.salesCount === 1 ? 'sale' : 'sales'"></span> so far, <span x-text="shop ? shop.currency + Math.round(shop.salesTotal).toLocaleString() : ''"></span> taken.</p>
                <p class="dash-shop"><a :href="'{{ route('inventory.dispensing') }}'"><b x-text="shop?.rxWaiting"></b> <span x-text="shop?.rxWaiting === 1 ? 'prescription is' : 'prescriptions are'"></span> waiting to be dispensed</a>.</p>
                <p class="dash-shop"><a :href="'{{ route('inventory.items') }}'"><b x-text="shop?.lowOrOut"></b> <span x-text="shop?.lowOrOut === 1 ? 'item is' : 'items are'"></span> low or out of stock</a>.</p>
                <div class="flex flex-wrap gap-2 mt-4">
                    <a class="btn" href="{{ route('inventory.items', ['new' => 1]) }}">Add a product</a>
                    <a class="btn" href="{{ route('staff', ['new' => 1]) }}">Add a staff member</a>
                    <a class="btn" href="{{ route('staff') }}">Reset a password</a>
                </div>
            </section>
            @endif

            <section class="card" aria-labelledby="dx-h" x-show="role !== 'frontdesk'">
                <h2 id="dx-h" class="dash-h">Most common diagnoses</h2>
                <div class="empty" x-show="!topDx.length">Nothing signed yet.</div>
                <ol class="dx-list" x-show="topDx.length">
                    <template x-for="d in topDx" :key="d[0]"><li><span class="flex-1" x-text="d[0]"></span><b class="mono" x-text="d[1]"></b></li></template>
                </ol>
            </section>
        </div>
    </div>
</div>
</x-app-layout>
