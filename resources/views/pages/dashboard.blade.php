<x-app-layout title="Dashboard">
<div class="flex flex-col gap-4" x-data="dashboardPage()">
    <div><h1 class="text-2xl font-bold" x-text="'Good day, ' + $store.emr.user.name"></h1><p class="text-slate-500">Clinic overview for today.</p></div>
    @if (auth()->user()->isOwner())
    <div class="card flex flex-wrap items-center gap-3"><b class="mr-2">Owner tools</b>
        <a class="btn" href="{{ route('inventory.items', ['new' => 1]) }}"><span x-html="I('box',16)"></span>Add a product</a>
        <a class="btn" href="{{ route('staff', ['new' => 1]) }}"><span x-html="I('userplus',16)"></span>Add a staff member</a>
        <a class="btn" href="{{ route('staff') }}"><span x-html="I('shield',16)"></span>Reset a password</a>
        <a class="btn" href="{{ route('inventory.vendors') }}"><span x-html="I('truck',16)"></span>Vendors</a></div>
    @endif
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('users',20)"></div><div><b class="text-2xl block leading-none" x-text="visits.length"></b><span class="text-xs text-slate-500">Patients today</span></div></div>
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('clock',20)"></div><div><b class="text-2xl block leading-none" x-text="n('waiting') + n('triage')"></b><span class="text-xs text-slate-500">Awaiting nurse</span></div></div>
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('steth',20)"></div><div><b class="text-2xl block leading-none" x-text="n('ready') + n('in-consult')"></b><span class="text-xs text-slate-500">Ready for doctor</span></div></div>
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('check',20)"></div><div><b class="text-2xl block leading-none" x-text="n('completed')"></b><span class="text-xs text-slate-500">Completed</span></div></div>
    </div>
    <div class="alert bad" x-show="urgent.length" x-cloak>
        <span x-html="I('alert')"></span>
        <div><b x-text="urgent.length + ' urgent / emergency patient(s) today'"></b>
            <template x-for="v in urgent" :key="v.id"><div><span x-text="v.patient.name"></span> — <span class="badge" :class="prioClass(v.priority)" x-text="prioLabel(v.priority)"></span> <span class="badge" :class="statusClass(v.status)" x-text="statusLabel(v.status)"></span></div></template></div>
    </div>
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="card xl:col-span-2">
            <div class="card-h"><span class="flex-1">Today's patient flow</span>
                <template x-if="role !== 'frontdesk'"><a class="text-teal-700 text-sm font-medium" :href="homeHref" x-text="'Open ' + homeLabel + ' →'"></a></template></div>
            <div class="empty" x-show="loading">Loading…</div>
            <x-emr.queue rows="active" />
        </div>
        <div class="flex flex-col gap-4">
            <div class="card"><div class="card-h">Pipeline</div>
                <template x-for="s in stages" :key="s[1]">
                    <div class="flex items-center gap-2 text-xs mb-2"><span class="w-20" x-text="s[0]"></span><div class="flex-1 bg-slate-100 rounded h-3.5"><div class="bg-teal-700 h-full rounded" :style="`width:${n(s[1]) / max * 100}%`"></div></div><b class="w-5 text-right" x-text="n(s[1])"></b></div>
                </template></div>
            <div class="card" x-show="role !== 'frontdesk'"><div class="card-h">Top diagnoses (signed)</div>
                <div class="empty" x-show="!topDx.length">No signed consultations</div>
                <template x-for="d in topDx" :key="d[0]"><div class="flex items-center gap-2 text-xs py-1"><span class="flex-1" x-text="d[0]"></span><span class="badge" x-text="d[1]"></span></div></template></div>
        </div>
    </div>
</div>
</x-app-layout>
