<x-app-layout title="Visit history">
<div class="flex flex-col gap-4" x-data="visitsPage()">
  <div class="flex items-center gap-3"><div><h1 class="text-2xl font-bold">Visit history</h1><p class="text-slate-500">All encounters across dates.</p></div><span class="flex-1"></span>
    <select class="inp !w-44" x-model="status"><template x-for="s in ['all','scheduled','waiting','triage','ready','in-consult','completed','no-show']"><option x-text="s"></option></template></select></div>
  <div class="card overflow-x-auto"><table class="tbl">
    <thead><tr><th>Date</th><th>Patient</th><th>Type</th><th>Doctor</th><th>Diagnosis</th><th>Priority</th><th>Status</th></tr></thead>
    <tbody><template x-for="v in rows" :key="v.id"><tr class="click" @click="open(v)">
      <td><span x-text="fmtDate(v.date)"></span> <span class="text-slate-500 mono" x-text="v.time"></span></td>
      <td><b x-text="v.patient.name"></b><div class="text-xs text-slate-500" x-text="v.patient.mrn"></div></td><td x-text="v.type"></td><td x-text="v.provider"></td>
      <td class="text-xs" x-text="(v.consult?.diagnoses||[]).map(d=>d.label).join('; ')||'—'"></td>
      <td><span class="badge" :class="prioClass(v.priority)" x-text="prioLabel(v.priority)"></span></td><td><span class="badge" :class="statusClass(v.status)" x-text="statusLabel(v.status)"></span></td></tr></template></tbody></table>
    <div class="empty" x-show="!loading && !rows.length">No visits found</div>
    <div class="flex items-center gap-2 mt-3" x-show="meta.last_page > 1" x-cloak>
      <button class="btn btn-sm" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">← Prev</button>
      <span class="text-xs text-slate-500" x-text="`Page ${meta.current_page} of ${meta.last_page}`"></span>
      <button class="btn btn-sm" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next →</button>
    </div></div>
</div>
</x-app-layout>
