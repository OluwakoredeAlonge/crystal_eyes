<x-app-layout title="Consultation">
<div x-data="consultPage({{ (int) $visitId }})">
<div class="empty" x-show="loading">Loading consultation…</div>
<div class="alert bad" x-show="!loading && error" x-cloak><span x-html="I('alert',16)"></span><span x-text="error"></span> <a class="btn btn-sm" href="{{ route('doctor') }}">Back to queue</a></div>
<template x-if="visit && c">
<div class="flex flex-col gap-4">
  <x-emr.patient-bar><span class="badge" :class="prioClass(visit.priority)" x-show="visit.priority!=='routine'" x-text="visit.priority"></span><span class="badge b-brand" x-text="visit.type"></span><span class="badge b-ok" x-show="signed" x-text="'✓ Signed '+fmtDate(c.signedAt)"></span><span class="badge b-brand" x-show="signed && amendments.length" x-text="amendments.length ? 'Amended '+fmtDate(amendments[0].at) : ''"></span><span class="badge b-warn" x-show="!signed" x-text="amendments.length ? 'Reopened · autosaves' : 'Draft · autosaves'"></span></x-emr.patient-bar>
  <div class="flex items-end gap-3 flex-wrap"><div class="tabs flex-1">
    <template x-for="x in tabs" :key="x[0]"><button class="tab" :class="tab===x[0] && 'on'" @click="tab=x[0]"><span x-text="x[1]"></span><span class="dot" x-show="done(x[0])"></span></button></template>
  </div><span class="text-xs text-slate-500 no-print pb-2" x-show="!signed" x-text="saveState"></span>
    <button type="button" class="btn btn-sm no-print mb-1" x-show="signed && !amendOpen" @click="amendOpen=true"><span x-html="I('edit',14)"></span>Edit consultation</button></div>
  <div class="card no-print" x-show="signed && amendOpen" x-cloak><div class="card-b flex flex-col gap-3">
    <div><h3 class="font-bold">Edit this consultation</h3>
      <p class="text-sm text-slate-600">It goes back to draft so you can correct it, then you sign it again. The version you signed is kept in the amendment history.</p></div>
    <div class="alert"  x-show="lockedMeds"><span x-html="I('alert',16)"></span><span x-text="lockedMeds + (lockedMeds===1 ? ' drug has' : ' drugs have') + ' already been dispensed. They stay locked as given out; you can still add or change the other drugs.'"></span></div>
    <label class="lbl"><span>What are you correcting? <span class="font-normal normal-case text-slate-500">(optional)</span></span><input class="inp" maxlength="300" x-model="amendReason" placeholder="e.g. wrong eye on the diagnosis" @keydown.enter="amend()"></label>
    <div class="flex gap-2"><button type="button" class="btn btn-primary" :disabled="amending" @click="amend()">Reopen for editing</button><button type="button" class="btn" @click="amendOpen=false">Cancel</button></div>
  </div></div>

  <fieldset :disabled="signed" class="min-w-0 border-0 p-0 m-0">

  <!-- Nursing data -->
  <div x-show="tab==='triage'" class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="card xl:col-span-2"><div class="card-h">Pre-test data from nursing</div>
      <div x-show="!t" class="empty">This patient has not been triaged.</div>
      <x-emr.triage-summary /></div>
    <div class="flex flex-col gap-4">
      <div class="card"><div class="card-h">Previous visits</div>
        <div class="empty" x-show="!history.length">First visit</div>
        <template x-for="v in recent" :key="v.id"><div class="text-xs py-1.5 border-b border-slate-100"><b x-text="fmtDate(v.date)"></b> · <span x-text="v.type"></span>
          <div class="text-slate-500" x-text="`VA ${v.triage?.va.OD.ccDist||v.triage?.va.OD.scDist}/${v.triage?.va.OS.ccDist||v.triage?.va.OS.scDist} · IOP ${v.triage?.iop.OD}/${v.triage?.iop.OS}`"></div><div x-text="v.consult?.diagnoses.map(d=>d.label).join('; ')"></div></div></template></div>
      <div class="card" x-show="history.length>0"><div class="card-h">IOP trend (mmHg)</div><div x-html="iopChart()"></div></div>
      <div class="card" x-show="history.length>0"><div class="card-h">VA trend (logMAR, lower is better)</div><div x-html="vaChart()"></div></div>
    </div>
  </div>

  <!-- History -->
  <div x-show="tab==='history'" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="card"><div class="card-h">History of presenting complaint</div>
      <div class="flex flex-col gap-3">
        <div class="alert info" x-show="t?.chiefComplaint"><div><b>Nurse recorded:</b> <span x-text="t?.chiefComplaint"></span></div></div>
        <label class="lbl">HPI (onset, course, associated features, treatment tried)<textarea class="inp" rows="7" x-model="c.hpi"></textarea></label>
        <label class="lbl">Review of systems / relevant negatives<textarea class="inp" rows="3" x-model="c.ros"></textarea></label>
      </div></div>
    <div class="card"><div class="card-h">Background (from chart)</div>
      <dl class="kv"><dt>Systemic</dt><dd x-text="p.systemic.join(', ')||'None'"></dd><dt>Ocular</dt><dd x-text="p.ocularHistory.join(', ')||'None'"></dd><dt>Family</dt><dd x-text="p.familyHistory.join(', ')||'None'"></dd><dt>Allergies</dt><dd x-text="p.allergies.join(', ')||'NKDA'"></dd><dt>Medications</dt><dd x-text="p.currentMeds.join('; ')||'None'"></dd><dt>Occupation</dt><dd x-text="p.occupation||'—'"></dd></dl></div>
  </div>

  <!-- Examination -->
  <div x-show="tab==='exam'" class="flex flex-col gap-4">
    <div class="card"><div class="card-h"><span class="flex-1">Slit-lamp (anterior segment)</span><button type="button" class="btn btn-sm" @click="copyOD('slit')">Copy OD → OS</button></div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <template x-for="e in eyes" :key="e"><div class="eye" :class="e"><div class="eye-h"><span class="badge" :class="e==='OD'?'b-od':'b-os'" x-text="e"></span><span x-text="e==='OD'?'Right eye':'Left eye'"></span></div>
          <template x-for="k in slitKeys" :key="k"><div class="flex flex-col gap-1">
            <label class="lbl"><span x-text="labels[k]"></span><input class="inp" x-model="c.slit[e][k]"></label>
            <div class="flex flex-wrap gap-1 items-center">
              <template x-for="pr in (R.SLIT_PRESETS[k]||[]).slice(0,6)"><button type="button" class="chip mini" @click="addFinding(c.slit[e],k,pr)" x-text="pr"></button></template>
              <div class="relative" x-show="k !== 'other'" x-data="{ open: false, txt: '' }" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" class="chip mini" :class="open && 'on'" @click="open = !open">More ▾</button>
                <div class="more-pop" x-show="open" x-cloak>
                  <div class="text-[11px] font-semibold text-slate-500 mb-1" x-show="(R.SLIT_PRESETS[k]||[]).length > 6">More presets</div>
                  <div class="flex flex-wrap gap-1" x-show="(R.SLIT_PRESETS[k]||[]).length > 6"><template x-for="pr in (R.SLIT_PRESETS[k]||[]).slice(6)"><button type="button" class="chip mini" @click="k==='cdr' ? c.slit[e][k] = pr : addFinding(c.slit[e], k, pr)" x-text="pr"></button></template></div>
                  <div class="text-[11px] font-semibold text-slate-500 mt-2 mb-1" x-show="mine('slit', k).length">Your own</div>
                  <div class="flex flex-wrap gap-1"><template x-for="m in mine('slit', k)" :key="m"><span class="chip mini flex items-center gap-1"><button type="button" @click="k==='cdr' ? c.slit[e][k] = m : addFinding(c.slit[e], k, m)" x-text="m"></button><button type="button" class="text-slate-400 hover:text-red-600" title="Forget this one" @click="forget('slit', k, m)">×</button></span></template></div>
                  <div class="text-[11px] font-semibold text-slate-500 mt-2 mb-1">Not in the list? Type it</div>
                  <div class="flex gap-1"><input class="inp !py-1 text-sm" placeholder="Type your own finding…" x-model="txt" @keydown.enter.prevent="if (addCustom('slit', c.slit[e], k, txt)) txt = ''"><button type="button" class="btn btn-sm btn-primary" @click="if (addCustom('slit', c.slit[e], k, txt)) txt = ''">Add</button></div>
                  <div class="text-[11px] text-slate-400 mt-1">It is added to the field above and kept here for next time.</div>
                </div></div>
            </div></div></template>
        </div></template>
      </div></div>

    <div class="card"><div class="card-h"><span class="flex-1">Fundus (dilated / posterior segment)</span><button type="button" class="btn btn-sm" @click="copyOD('fundus')">Copy OD → OS</button></div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <template x-for="e in eyes" :key="e"><div class="eye" :class="e"><div class="eye-h"><span class="badge" :class="e==='OD'?'b-od':'b-os'" x-text="e"></span><span x-text="e==='OD'?'Right eye':'Left eye'"></span></div>
          <template x-for="k in fundusKeys" :key="k"><div class="flex flex-col gap-1">
            <label class="lbl"><span x-text="labels[k]"></span><input class="inp" x-model="c.fundus[e][k]"></label>
            <div class="flex flex-wrap gap-1 items-center">
              <template x-for="pr in (R.FUNDUS_PRESETS[k]||[]).slice(0,6)"><button type="button" class="chip mini" @click="k==='cdr' ? c.fundus[e].cdr=pr : addFinding(c.fundus[e],k,pr)" x-text="pr"></button></template>
              <div class="relative" x-show="k !== 'other'" x-data="{ open: false, txt: '' }" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" class="chip mini" :class="open && 'on'" @click="open = !open">More ▾</button>
                <div class="more-pop" x-show="open" x-cloak>
                  <div class="text-[11px] font-semibold text-slate-500 mb-1" x-show="(R.FUNDUS_PRESETS[k]||[]).length > 6">More presets</div>
                  <div class="flex flex-wrap gap-1" x-show="(R.FUNDUS_PRESETS[k]||[]).length > 6"><template x-for="pr in (R.FUNDUS_PRESETS[k]||[]).slice(6)"><button type="button" class="chip mini" @click="k==='cdr' ? c.fundus[e][k] = pr : addFinding(c.fundus[e], k, pr)" x-text="pr"></button></template></div>
                  <div class="text-[11px] font-semibold text-slate-500 mt-2 mb-1" x-show="mine('fundus', k).length">Your own</div>
                  <div class="flex flex-wrap gap-1"><template x-for="m in mine('fundus', k)" :key="m"><span class="chip mini flex items-center gap-1"><button type="button" @click="k==='cdr' ? c.fundus[e][k] = m : addFinding(c.fundus[e], k, m)" x-text="m"></button><button type="button" class="text-slate-400 hover:text-red-600" title="Forget this one" @click="forget('fundus', k, m)">×</button></span></template></div>
                  <div class="text-[11px] font-semibold text-slate-500 mt-2 mb-1">Not in the list? Type it</div>
                  <div class="flex gap-1"><input class="inp !py-1 text-sm" placeholder="Type your own finding…" x-model="txt" @keydown.enter.prevent="if (addCustom('fundus', c.fundus[e], k, txt)) txt = ''"><button type="button" class="btn btn-sm btn-primary" @click="if (addCustom('fundus', c.fundus[e], k, txt)) txt = ''">Add</button></div>
                  <div class="text-[11px] text-slate-400 mt-1">It is added to the field above and kept here for next time.</div>
                </div></div>
            </div></div></template>
        </div></template>
      </div>
      <div class="alert mt-3" x-show="cdrHigh"><span x-html="I('alert',16)"></span>C:D ratio ≥ 0.6 — consider OCT RNFL and visual fields to evaluate for glaucoma.</div></div>

    <div class="card"><div class="card-h">Drawings <span class="text-xs text-slate-500 font-normal">(draw with mouse or stylus)</span></div>
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <template x-for="d in [['OD','anterior','OD – anterior'],['OS','anterior','OS – anterior'],['OD','fundus','OD – fundus'],['OS','fundus','OS – fundus']]" :key="d[2]">
          <div class="flex flex-col gap-1.5" x-data="eyeDraw(c.drawings, d[0] + (d[1]==='fundus' ? 'F' : ''), d[1])">
            <b class="text-xs" :class="d[0]==='OD'?'text-blue-700':'text-amber-700'" x-text="d[2]"></b>
            <svg x-ref="svg" viewBox="0 0 300 300" class="drawing" @pointerdown="down($event)" @pointermove="move($event)" @pointerup="up()" @pointerleave="up()" x-html="markup"></svg>
            <div class="flex items-center gap-1.5">
              <template x-for="col in ['#dc2626','#2563eb','#16a34a','#111827']"><button type="button" class="w-5 h-5 rounded-full" :style="`background:${col};border:${color===col?'3px solid #94a3b8':'2px solid #fff'}`" @click="color=col" aria-label="Pen colour"></button></template>
              <span class="flex-1"></span><button type="button" class="btn btn-sm" @click="undo()">Undo</button><button type="button" class="btn btn-sm" @click="clear()">Clear</button>
            </div></div></template>
      </div></div>
  </div>

  <!-- Refraction -->
  <div x-show="tab==='refraction'" class="flex flex-col gap-4">
    <div class="card"><div class="card-h"><span class="flex-1">Refraction</span><label class="flex items-center gap-2 text-xs font-normal"><input type="checkbox" x-model="c.cycloplegic">Cycloplegic refraction</label></div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <template x-for="e in eyes" :key="e"><div class="eye" :class="e"><div class="eye-h"><span class="badge" :class="e==='OD'?'b-od':'b-os'" x-text="e"></span></div>
          <div class="text-xs text-slate-500" x-show="t">Autorefraction: <span class="mono" x-text="fmtRx(t?.autoref[e])"></span> <button type="button" class="btn btn-sm btn-ghost" @click="useAutoref(e)">use as start</button></div>
          <div class="text-xs text-slate-500" x-show="prevRx">Previous Rx: <span class="mono" x-text="fmtRx(prevRx?.[e])"></span> add <span x-text="prevRx?.[e].add||'—'"></span></div>
          <div class="grid grid-cols-3 gap-3"><label class="lbl">Sphere<input class="inp" x-model="c.refraction[e].sph"></label><label class="lbl">Cylinder<input class="inp" x-model="c.refraction[e].cyl"></label><label class="lbl">Axis<input class="inp" x-model="c.refraction[e].axis"></label></div>
          <div class="grid grid-cols-2 gap-3"><label class="lbl">Near add<input class="inp" placeholder="+2.00" x-model="c.refraction[e].add"></label><label class="lbl">Best-corrected VA<select class="inp" x-model="c.refraction[e].va"><option value="">—</option><template x-for="o in R.VA_SNELLEN.slice(0,12)"><option x-text="o"></option></template></select></label></div>
        </div></template>
      </div></div>
    <div class="card"><div class="card-h">Spectacle advice</div>
      <div class="flex flex-wrap gap-1.5"><template x-for="o in glassOpts"><button type="button" class="chip" :class="c.glassesAdvice.split(', ').includes(o) && 'on'" @click="toggleGlass(o)" x-text="o"></button></template></div></div>
  </div>

  <!-- Diagnosis -->
  <div x-show="tab==='dx'" class="card"><div class="card-h">Diagnoses (ICD-10)</div>
    <div class="flex flex-col gap-3">
      <div class="relative" @click.outside="dOpen=false">
        <input class="inp" placeholder="Search diagnosis by name or code (e.g. glaucoma, H25, cataract)…" x-model="dq" @focus="dOpen=true" @input="dOpen=true">
        <div class="sug" x-show="dOpen" x-cloak><template x-for="i in dxHits" :key="i.code"><button type="button" @click="addDx(i)"><b x-text="i.code"></b><span x-text="i.label"></span></button></template><div class="empty" x-show="!dxHits.length">No match</div></div>
      </div>
      <div class="empty" x-show="!c.diagnoses.length">No diagnoses added yet</div>
      <template x-for="(d,i) in c.diagnoses" :key="d.code"><div class="flex items-center gap-3">
        <span class="badge b-brand" x-text="d.code"></span><span class="flex-1" x-text="d.label"></span>
        <select class="inp !w-24" x-model="d.eye"><option>OD</option><option>OS</option><option>OU</option></select>
        <label class="flex items-center gap-1.5 text-xs"><input type="radio" :checked="d.primary" @change="setPrimary(i)">Primary</label>
        <button type="button" class="btn btn-sm btn-ghost" aria-label="Remove diagnosis" @click="c.diagnoses.splice(i,1)" x-html="I('trash',14)"></button></div></template>
    </div></div>

  <!-- Plan -->
  <div x-show="tab==='plan'" class="flex flex-col gap-4">
    <div class="card"><div class="card-h">Medications</div>
      <div class="flex flex-col gap-3">
        <div class="relative" @click.outside="mOpen=false">
          <input class="inp" placeholder="Search medication (e.g. latanoprost, moxifloxacin)…" x-model="mq" @focus="mOpen=true" @input="mOpen=true">
          <div class="sug" x-show="mOpen" x-cloak><template x-for="d in medHits" :key="d.name"><button type="button" @click="addMed(d)"><b class="!min-w-[220px]" x-text="d.name"></b><span class="text-slate-500" x-text="d.class+' · '+d.form"></span><span class="ml-auto text-xs font-semibold" :class="hint(d.name).cls" x-text="hint(d.name).text"></span></button></template></div>
        </div>
        <template x-for="m in allergyAlerts" :key="m.id"><div class="alert bad"><span x-html="I('alert',16)"></span><span x-text="`Allergy alert: patient is allergic to ${allergyHit(m.drug)} — review ${m.drug}.`"></span></div></template>
        <template x-for="(m,i) in c.meds" :key="m.id"><div class="grid grid-cols-2 md:grid-cols-[2fr_80px_1.4fr_1fr_1fr_40px] gap-2 items-end">
          <label class="lbl">Drug<input class="inp" x-model="m.drug" :disabled="m.dispensed"><span class="block text-xs font-semibold mt-0.5 normal-case" :class="hint(m.drug).cls" x-text="m.dispensed ? '✓ Dispensed — locked' : hint(m.drug).text"></span></label>
          <label class="lbl">Eye<select class="inp" x-model="m.eye" :disabled="m.dispensed"><option>OD</option><option>OS</option><option>OU</option><option>PO</option></select></label>
          <label class="lbl">Dose<input class="inp" x-model="m.dose" :disabled="m.dispensed"></label>
          <label class="lbl">Frequency<select class="inp" x-model="m.frequency" :disabled="m.dispensed"><template x-for="o in R.FREQS"><option x-text="o"></option></template></select></label>
          <label class="lbl">Duration<select class="inp" x-model="m.duration" :disabled="m.dispensed"><template x-for="o in R.DURATIONS"><option x-text="o"></option></template></select></label>
          <button type="button" class="btn btn-sm btn-ghost" :class="m.dispensed && 'invisible'" aria-label="Remove drug" @click="c.meds.splice(i,1)" x-html="I('trash',14)"></button></div></template>
      </div></div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
      <template x-for="g in [['investigation','Investigations',R.INVESTIGATIONS],['procedure','Procedures / surgery',R.PROCEDURES],['referral','Referrals',R.REFERRALS]]" :key="g[0]">
        <div class="card"><div class="card-h" x-text="g[1]"></div>
          <div class="flex flex-col gap-2">
            <select class="inp" @change="addOrder(g[0], $event.target.value, $event)"><option value="" x-text="'+ Add '+g[1].toLowerCase()+'…'"></option><template x-for="o in g[2]"><option x-text="o"></option></template></select>
            <template x-for="o in ordersOf(g[0])" :key="o.id"><div class="flex items-center gap-2 text-xs"><span class="flex-1"><span x-text="o.name"></span><span class="badge ml-1.5" x-show="o.eye" x-text="o.eye"></span></span>
              <label class="flex items-center gap-1"><input type="checkbox" x-model="o.urgent">urgent</label>
              <button type="button" class="btn btn-sm btn-ghost" aria-label="Remove order" @click="c.orders.splice(c.orders.indexOf(o),1)" x-html="I('trash',13)"></button></div></template>
          </div></div></template>
    </div>
    <div class="card"><div class="card-h">Plan, counselling &amp; follow-up</div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <label class="lbl">Management plan<textarea class="inp" rows="4" x-model="c.plan"></textarea></label>
        <label class="lbl">Counselling / patient instructions<textarea class="inp" rows="4" x-model="c.counselling" placeholder="Drop technique, warning signs, driving, work restrictions…"></textarea></label>
        <div class="lbl md:col-span-2">Follow-up *<div class="flex flex-wrap gap-1.5"><template x-for="o in R.FOLLOWUPS"><button type="button" class="chip" :class="c.followUp===o && 'on'" @click="c.followUp = c.followUp===o ? '' : o" x-text="o"></button></template></div></div>
      </div></div>
  </div>

  <!-- Prescription & sign-off -->
  <div x-show="tab==='rx'" class="flex flex-col gap-4">
    <div class="flex items-center gap-2 no-print"><span class="flex-1"></span>
      <button type="button" class="btn keep" @click="window.print()"><span x-html="I('print',15)"></span>Print prescription</button>
      <button type="button" class="btn" x-show="!signed" @click="saveDraft()">Save draft</button>
      <button type="button" class="btn btn-primary" x-show="!signed" @click="sign()">Sign &amp; close consultation</button></div>
    <div class="rx-paper flex flex-col gap-3">
      <div class="flex items-center"><h2 class="flex-1 text-lg font-bold">{{ config('app.name') }} — Prescription</h2><span class="text-slate-500" x-text="fmtDate(visit.date)"></span></div>
      <div><b x-text="p.name"></b> · <span x-text="p.mrn"></span> · DOB <span x-text="fmtDate(p.dob)"></span> · <span x-text="p.allergies.length ? 'Allergies: '+p.allergies.join(', ') : 'NKDA'"></span></div>
      <div><b>Diagnosis:</b> <span x-text="c.diagnoses.map(d=>d.label+' ('+d.eye+')').join('; ')||'—'"></span></div>
      <h3 class="font-bold">℞ Medications</h3>
      <div class="text-slate-500" x-show="!c.meds.length">None</div>
      <ol class="list-decimal pl-5"><template x-for="m in c.meds" :key="m.id"><li><b x-text="m.drug"></b> — <span x-text="`${m.dose}, ${m.eye==='PO'?'by mouth':'to '+m.eye}, ${m.frequency} for ${m.duration}`"></span></li></template></ol>
      <template x-if="c.refraction.OD.sph || c.refraction.OS.sph"><div class="flex flex-col gap-2"><h3 class="font-bold">Spectacle prescription</h3>
        <table class="tbl"><thead><tr><th></th><th>Sph</th><th>Cyl</th><th>Axis</th><th>Add</th><th>VA</th></tr></thead><tbody><template x-for="e in eyes"><tr><td><b x-text="e"></b></td><td x-text="c.refraction[e].sph"></td><td x-text="c.refraction[e].cyl"></td><td x-text="c.refraction[e].axis"></td><td x-text="c.refraction[e].add"></td><td x-text="c.refraction[e].va"></td></tr></template></tbody></table>
        <div class="text-xs" x-show="c.glassesAdvice" x-text="'Lens advice: '+c.glassesAdvice"></div></div></template>
      <template x-if="c.orders.length"><div><h3 class="font-bold">Orders &amp; referrals</h3><ul class="list-disc pl-5"><template x-for="o in c.orders" :key="o.id"><li x-text="o.name+(o.eye?' ('+o.eye+')':'')+(o.urgent?' — URGENT':'')"></li></template></ul></div></template>
      <div x-show="c.counselling"><b>Instructions:</b> <span x-text="c.counselling"></span></div>
      <div><b>Follow-up:</b> <span x-text="c.followUp||'—'"></span></div>
      <div class="text-xs text-slate-500 mt-4" x-text="c.signedAt ? `${amendments.length ? 'Amended and signed' : 'Signed electronically'} by ${c.doctor} on ${fmtDate(c.signedAt)}` : `Prepared by ${$store.emr.user.name} — ${amendments.length ? 'reopened, not yet signed again' : 'unsigned draft'}`"></div>
    </div>
  </div>
  </fieldset>
  <div class="alert ok no-print flex items-center gap-3" x-show="signed"><span class="flex-1">This consultation is signed and read-only.</span><button type="button" class="btn btn-sm" x-show="!amendOpen" @click="amendOpen=true; window.scrollTo({top:0,behavior:'smooth'})">Edit consultation</button></div>
  <div class="card no-print" x-show="amendments.length"><div class="card-h"><h3>Amendment history</h3></div><div class="card-b">
    <ul class="flex flex-col gap-2 text-sm"><template x-for="a in amendments" :key="a.at"><li><b x-text="a.by || 'A doctor'"></b> reopened it on <span x-text="fmtDateTime(a.at)"></span><span class="text-slate-500" x-show="a.originallySignedAt" x-text="' (signed '+fmtDateTime(a.originallySignedAt)+')'"></span><span x-show="a.reason">: <i x-text="a.reason"></i></span></li></template></ul></div></div>
</div>
</template>
</div>
</x-app-layout>
