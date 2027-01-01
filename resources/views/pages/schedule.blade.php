<x-app-layout title="Appointments">
<div class="flex flex-col gap-4" x-data="schedulePage()">
  <div class="flex items-center gap-3 flex-wrap">
    <div><h1 class="text-2xl font-bold">Appointments</h1><p class="text-slate-500" x-text="fmtDate(date)+' · '+day.length+' booking(s)'"></p></div><span class="flex-1"></span>
    <button class="btn" aria-label="Previous day" @click="shift(-1)">‹</button><input class="inp !w-40" type="date" x-model="date"><button class="btn" aria-label="Next day" @click="shift(1)">›</button>
    <button class="btn" @click="date=window.EMR.today">Today</button>
    <button class="btn btn-primary" @click="openBook()">+ Book</button>
  </div>
  <div class="card overflow-x-auto">
    <div class="empty" x-show="loading">Loading…</div>
    <div class="empty" x-show="!loading && !day.length">No appointments on this date</div>
    <table class="tbl" x-show="day.length" x-cloak><thead><tr><th>Time</th><th>Patient</th><th>Type</th><th>Doctor</th><th>Priority</th><th>Status</th><th></th></tr></thead>
      <tbody><template x-for="v in dayRows" :key="v.id"><tr class="click" @click="window.location.href = url('/patients/' + v.patientId)">
        <td class="mono" x-text="v.time"></td>
        <td><div class="flex items-center gap-2.5"><div class="avatar" x-text="initials(v.patient.name)"></div><div><b x-text="v.patient.name"></b><div class="text-xs text-slate-500" x-text="v.patient.mrn+' · '+ageOf(v.patient.dob)+'y'"></div></div></div></td>
        <td x-text="v.type"></td><td x-text="v.provider"></td><td><span class="badge" :class="prioClass(v.priority)" x-text="prioLabel(v.priority)"></span></td><td><span class="badge" :class="statusClass(v.status)" x-text="statusLabel(v.status)"></span></td>
        <td @click.stop><button class="btn btn-sm" x-show="v.status==='scheduled' && v.date===window.EMR.today" @click="checkIn(v)">Check in</button></td></tr></template></tbody></table>
  </div>
  <x-pager meta="pmeta" go="page = " />

  <div class="modal-bg" x-show="book" x-cloak @click.self="book=false" @keydown.escape.window="book=false"><div class="modal" @booked="done()">
    <div class="flex items-center mb-3"><h2 class="flex-1 text-lg font-bold">Book appointment</h2><button class="btn btn-ghost btn-sm" aria-label="Close" @click="book=false">✕</button></div>
    <div class="flex flex-col gap-2" x-show="!pid">
      <input class="inp" placeholder="Search patient by name or MRN…" x-model="q" autocomplete="off">
      <template x-for="p in hits" :key="p.id"><button class="btn" @click="pick(p)"><span x-text="p.name"></span> <span class="text-slate-500" x-text="p.mrn"></span></button></template>
    </div>
    <div x-show="pid"><div class="mb-2 text-sm" x-text="'Patient: '+(picked?.name||'')"></div>
      <template x-if="pid"><x-emr.booking pid="pid" :schedule="true" /></template></div>
  </div></div>
</div>
</x-app-layout>
