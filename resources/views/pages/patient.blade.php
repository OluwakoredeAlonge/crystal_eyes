<x-app-layout title="Patient chart">
<div x-data="patientChart({{ (int) $patientId }})">
<div class="empty" x-show="loading">Loading…</div>
<div class="empty" x-show="!loading && !p" x-cloak>Patient not found</div>
<template x-if="p">
<div class="flex flex-col gap-4">
  <x-emr.patient-bar><button class="btn" @click="edit=true">Edit history</button><button class="btn btn-primary" @click="book=true">New visit</button></x-emr.patient-bar>
  <div class="tabs">
    <button class="tab" :class="tab==='overview' && 'on'" @click="tab='overview'">Overview</button>
    <button class="tab" :class="tab==='visits' && 'on'" @click="tab='visits'" x-text="`Visits (${visits.length})`"></button>
    <button class="tab" x-show="clinical" :class="tab==='trends' && 'on'" @click="tab='trends'">Trends (VA · IOP · CDR)</button>
    <button class="tab" x-show="clinical" :class="tab==='rx' && 'on'" @click="tab='rx'">Glasses Rx history</button>
  </div>

  <div x-show="tab==='overview'" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="card"><div class="card-h">Demographics</div><dl class="kv"><dt>Date of birth</dt><dd x-text="fmtDate(p.dob)"></dd><dt>Address</dt><dd x-text="p.address"></dd><dt>Occupation</dt><dd x-text="p.occupation||'—'"></dd><dt>Next of kin</dt><dd x-text="p.nextOfKin||'—'"></dd><dt>Insurance</dt><dd x-text="p.insurance||'—'"></dd></dl></div>
    <div class="card"><div class="card-h">Medical &amp; ocular history</div><dl class="kv"><dt>Systemic</dt><dd x-text="p.systemic.join(', ')||'None'"></dd><dt>Ocular</dt><dd x-text="p.ocularHistory.join(', ')||'None'"></dd><dt>Family</dt><dd x-text="p.familyHistory.join(', ')||'None'"></dd><dt>Allergies</dt><dd x-text="p.allergies.join(', ')||'NKDA'"></dd><dt>Medications</dt><dd x-text="p.currentMeds.join('; ')||'None'"></dd></dl></div>
    <div class="card" x-show="clinical"><div class="card-h">Latest triage</div><div class="empty" x-show="!t">No triage on file</div><x-emr.triage-summary /></div>
    <div class="card" x-show="clinical"><div class="card-h">Active diagnoses</div>
      <div class="empty" x-show="!latestDx">None recorded</div>
      <template x-if="latestDx"><div class="flex flex-col gap-2"><template x-for="d in latestDx.consult.diagnoses"><div class="flex items-center gap-2"><span class="badge b-brand" x-text="d.code"></span><span class="flex-1" x-text="d.label"></span><span class="badge" x-text="d.eye"></span></div></template><div class="text-xs text-slate-500" x-text="'From visit on '+fmtDate(latestDx.date)"></div></div></template></div>
  </div>

  <div x-show="tab==='visits'" class="card"><div class="timeline">
    <template x-for="v in mine" :key="v.id"><div>
      <div class="flex items-center gap-2"><b x-text="fmtDate(v.date)"></b><span class="badge" x-text="v.type"></span><span class="badge" :class="statusClass(v.status)" x-text="statusLabel(v.status)"></span><span class="flex-1"></span>
        <a class="btn btn-sm" x-show="['completed','in-consult'].includes(v.status) && $store.emr.user.role === 'doctor'" :href="url('/consult/'+v.id)">Open</a></div>
      <div class="text-xs text-slate-500" x-text="v.provider + (v.triage?.chiefComplaint ? ' · '+v.triage.chiefComplaint.slice(0,80) : '')"></div>
      <div class="flex flex-wrap gap-1.5 mt-1"><template x-for="d in (v.consult?.diagnoses||[])"><span class="badge b-brand" x-text="d.label+' ('+d.eye+')'"></span></template></div></div></template></div>
    <div class="flex items-center gap-3 mt-3" x-show="visits.length > vshow"><button type="button" class="btn btn-sm" @click="vshow += 5">Show older visits</button><span class="text-xs text-slate-500" x-text="`Showing ${mine.length} of ${visits.length}`"></span></div></div>

  <div x-show="tab==='trends'" class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="card"><div class="card-h">Visual acuity (logMAR — lower is better)</div><div x-html="vaChart()"></div></div>
    <div class="card"><div class="card-h">Intraocular pressure (mmHg)</div><div x-html="iopChart()"></div></div>
    <div class="card"><div class="card-h">Cup-to-disc ratio</div><div x-html="cdrChart()"></div></div>
  </div>

  <div x-show="tab==='rx'" class="card">
    <div class="empty" x-show="!glasses.length">No spectacle prescriptions recorded</div>
    <table class="tbl" x-show="glasses.length"><thead><tr><th>Date</th><th>OD (sph / cyl × axis)</th><th>OS (sph / cyl × axis)</th><th>Add</th><th>Doctor</th></tr></thead>
      <tbody><template x-for="v in glasses" :key="v.id"><tr><td x-text="fmtDate(v.date)"></td><td class="mono" x-text="fmtRx(v.consult.refraction.OD)"></td><td class="mono" x-text="fmtRx(v.consult.refraction.OS)"></td><td x-text="v.consult.refraction.OD.add||'—'"></td><td x-text="v.consult.doctor"></td></tr></template></tbody></table>
  </div>

  <!-- New visit modal -->
  <div class="modal-bg" x-show="book" x-cloak @click.self="book=false" @keydown.escape.window="book=false; edit=false"><div class="modal" @booked="window.location.reload()">
    <div class="flex items-center mb-3"><h2 class="flex-1 text-lg font-bold" x-text="'New visit – '+p.name"></h2><button class="btn btn-ghost btn-sm" @click="book=false">✕</button></div>
    <x-emr.booking pid="p.id" /></div></div>

  <!-- Edit history modal -->
  <div class="modal-bg" x-show="edit" x-cloak @click.self="edit=false"><div class="modal">
    <div class="flex items-center mb-3"><h2 class="flex-1 text-lg font-bold">Edit history</h2><button class="btn btn-ghost btn-sm" @click="edit=false">✕</button></div>
    <div class="flex flex-col gap-4">
      <div class="lbl">Systemic conditions<div class="flex flex-wrap gap-1.5"><template x-for="o in R.SYSTEMIC"><button type="button" class="chip" :class="p.systemic.includes(o) && 'on'" @click="toggleHistory('systemic',o)" x-text="o"></button></template></div></div>
      <div class="lbl">Ocular history<div class="flex flex-wrap gap-1.5"><template x-for="o in R.OCULAR_HX"><button type="button" class="chip" :class="p.ocularHistory.includes(o) && 'on'" @click="toggleHistory('ocularHistory',o)" x-text="o"></button></template></div></div>
      <div class="lbl">Family history<div class="flex flex-wrap gap-1.5"><template x-for="o in R.FAMILY_HX"><button type="button" class="chip" :class="p.familyHistory.includes(o) && 'on'" @click="toggleHistory('familyHistory',o)" x-text="o"></button></template></div></div>
      <label class="lbl">Allergies (comma separated)<input class="inp" x-model="allergyText" @change="saveAllergies()"></label>
      <div class="text-right"><button class="btn btn-primary" @click="await saveAllergies(); edit=false; $store.emr.notify('History updated')">Done</button></div>
    </div></div></div>
</div>
</template>
</div>
</x-app-layout>
