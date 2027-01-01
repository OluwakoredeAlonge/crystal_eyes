<x-app-layout title="Patients">
<div class="flex flex-col gap-4" x-data="patientsPage()">
  <div class="flex items-center gap-3"><div><h1 class="text-2xl font-bold">Patients</h1><p class="text-slate-500" x-text="meta.total + ' records'"></p></div><span class="flex-1"></span><a class="btn btn-primary" href="{{ route('registration') }}">New patient</a></div>
  <div class="card">
    <input class="inp max-w-sm mb-3" placeholder="Filter by name, MRN or phone…" x-model="q" autocomplete="off">
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Patient</th><th>MRN</th><th>Phone</th><th>Conditions</th><th>Last visit</th></tr></thead>
      <tbody><template x-for="p in rows" :key="p.id"><tr class="click" @click="window.location.href = url('/patients/' + p.id)">
        <td><div class="flex items-center gap-2.5"><div class="avatar" x-text="initials(p.name)"></div><div><b x-text="p.name"></b><div class="text-xs text-slate-500" x-text="ageOf(p.dob)+'y · '+p.sex"></div></div></div></td>
        <td class="mono" x-text="p.mrn"></td><td x-text="p.phone"></td>
        <td><div class="flex flex-wrap gap-1"><template x-for="c in [...p.systemic,...p.ocularHistory].slice(0,3)"><span class="badge" x-text="c"></span></template><span class="badge b-bad" x-show="p.allergies.length">Allergy</span></div></td>
        <td x-text="fmtDate(p.lastVisit)"></td></tr></template></tbody></table></div>
    <div class="empty" x-show="!loading && !rows.length">No patients found</div>
    <div class="flex items-center gap-2 mt-3" x-show="meta.last_page > 1" x-cloak>
      <button class="btn btn-sm" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">← Prev</button>
      <span class="text-xs text-slate-500" x-text="`Page ${meta.current_page} of ${meta.last_page}`"></span>
      <button class="btn btn-sm" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next →</button>
    </div>
  </div>
</div>
</x-app-layout>
