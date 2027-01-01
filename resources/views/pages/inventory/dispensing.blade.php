<x-app-layout title="Dispensing">
<div class="flex flex-col gap-4" x-data="invDispensing()">
  <div><h1 class="text-2xl font-bold">Dispensing</h1><p class="text-slate-500">Signed prescriptions waiting to be given out. Dispensing takes the drugs out of stock and links the sale to the visit.</p></div>
  <div class="grid gap-3 lg:grid-cols-2">
    <template x-for="c in rows" :key="c.visitId"><div class="card">
      <div class="flex items-start gap-3"><div class="avatar" x-text="initials(c.patient.name)"></div><div class="flex-1"><b x-text="c.patient.name"></b> <span class="mono text-xs text-slate-500" x-text="c.patient.mrn"></span>
        <div class="text-xs text-slate-500"><span x-text="c.doctor"></span> · signed <span x-text="fmtDateTime(c.signedAt)"></span><span class="badge b-warn ml-1" x-show="c.amendedAt" x-text="'amended '+fmtDateTime(c.amendedAt)"></span></div></div>
        <button class="btn btn-primary btn-sm" x-show="pending(c).length" @click="go(c)">Dispense</button></div>
      <div class="alert bad mt-2" x-show="c.patient.allergies.length">Allergies: <b x-text="c.patient.allergies.join(', ')"></b></div>
      <template x-for="m in c.medications" :key="m.id"><div class="flex items-center gap-2 border-t border-slate-100 mt-2 pt-2 text-sm"><div class="flex-1"><b x-text="m.drug"></b> <span class="badge" x-text="m.eye"></span><div class="text-xs text-slate-500" x-text="[m.dose, m.frequency, m.duration].filter(Boolean).join(' · ')"></div></div>
        <span class="badge b-ok" x-show="m.dispensed">Dispensed</span><span class="badge b-warn" x-show="!m.dispensed && !m.matches.length">Not stocked</span><span class="badge" x-show="!m.dispensed && m.matches.length" x-text="m.matches.some(x => x.stock > 0) ? 'In stock' : 'Out of stock'"></span></div></template></div></template>
  </div>
  <x-pager />
  <div class="empty" x-show="!loading && !rows.length">No prescriptions are waiting. Drugs show up here once the doctor has signed the consultation.</div>
</div>
</x-app-layout>
