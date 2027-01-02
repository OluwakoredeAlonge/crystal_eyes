<x-app-layout title="Nursing station">
<div class="flex flex-col gap-4" x-data="nursingPage()">
    <div class="flex items-center gap-3 flex-wrap">
        <div><h1 class="text-2xl font-bold">Nursing station</h1><p class="text-slate-500">Triage queue, pre-testing and handover to the doctor.</p></div>
        <span class="flex-1"></span>
        <a class="btn btn-primary" href="{{ route('registration') }}"><span x-html="I('userplus',16)"></span>Register / walk-in</a>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('clock',20)"></div><div><b class="text-2xl block leading-none" x-text="waiting.length"></b><span class="text-xs text-slate-500">Awaiting triage</span></div></div>
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('cal',20)"></div><div><b class="text-2xl block leading-none" x-text="scheduled.length"></b><span class="text-xs text-slate-500">Expected today</span></div></div>
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('steth',20)"></div><div><b class="text-2xl block leading-none" x-text="handed.length"></b><span class="text-xs text-slate-500">With / for doctor</span></div></div>
        <div class="card flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center" x-html="I('check',20)"></div><div><b class="text-2xl block leading-none" x-text="done.length"></b><span class="text-xs text-slate-500">Completed</span></div></div>
    </div>
    <div class="alert bad" x-show="waiting.some(v => v.priority !== 'routine')" x-cloak>Urgent / emergency patients are listed first. Triage them straight away and flag red-flag symptoms to the doctor.</div>
    <div class="card !p-0">
        <div class="tabs">
            <button class="tab" :class="tab === 'waiting' && 'on'" @click="tab = 'waiting'" x-text="`Triage queue (${waiting.length})`"></button>
            <button class="tab" :class="tab === 'scheduled' && 'on'" @click="tab = 'scheduled'" x-text="`Expected (${scheduled.length})`"></button>
            <button class="tab" :class="tab === 'handed' && 'on'" @click="tab = 'handed'" x-text="`Handed to doctor (${handed.length})`"></button>
            <button class="tab" :class="tab === 'done' && 'on'" @click="tab = 'done'" x-text="`Completed (${done.length})`"></button>
            <button class="tab" :class="tab === 'noshow' && 'on'" @click="tab = 'noshow'" x-show="noshow.length || tab === 'noshow'" x-cloak x-text="`No-show (${noshow.length})`"></button>
        </div>
        <div class="p-4">
            <div class="empty" x-show="loading">Loading…</div>
            <x-emr.queue rows="rows" />
        </div>
    </div>
</div>
</x-app-layout>
