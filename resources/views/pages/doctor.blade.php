<x-app-layout title="Consultation room">
<div class="flex flex-col gap-4" x-data="doctorPage()">
    <div class="flex items-center gap-3 flex-wrap">
        <div><h1 class="text-2xl font-bold">Consultation room</h1><p class="text-slate-500">Patients triaged by nursing, ordered by priority.</p></div>
        <span class="flex-1"></span>
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" x-model="mine">My patients only</label>
    </div>
    <div class="card !p-0">
        <div class="tabs">
            <button class="tab" :class="tab === 'ready' && 'on'" @click="tab = 'ready'" x-text="`Ready / in consult (${ready.length})`"></button>
            <button class="tab" :class="tab === 'pre' && 'on'" @click="tab = 'pre'" x-text="`With nursing / expected (${pre.length})`"></button>
            <button class="tab" :class="tab === 'done' && 'on'" @click="tab = 'done'" x-text="`Seen today (${done.length})`"></button>
        </div>
        <div class="p-4">
            <div class="empty" x-show="loading">Loading…</div>
            <x-emr.queue rows="rows" />
        </div>
    </div>
</div>
</x-app-layout>
