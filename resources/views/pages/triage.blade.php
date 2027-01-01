<x-app-layout title="Triage">
<div x-data="triagePage({{ (int) $visitId }})">
<div class="empty" x-show="loading">Loading…</div>
 <div class="empty" x-show="!loading && !visit" x-cloak>Visit not found</div>
 <template x-if="visit">
 <div class="flex flex-col gap-4">
  <x-emr.patient-bar><span class="badge b-brand" x-text="visit.type + ' · ' + visit.time"></span></x-emr.patient-bar>
  <div class="alert bad" x-show="locked" x-cloak><span x-html="I('alert',16)"></span><span x-text="lockedMsg"></span></div>
  <div class="alert bad" x-show="errors.length" x-cloak><div><b>Could not save:</b><template x-for="e in errors"><div x-text="e"></div></template></div></div>
  <div class="tabs">
    <template x-for="(s,i) in steps" :key="s[0]"><button class="tab" :class="step===s[0] && 'on'" @click="step=s[0]" x-text="(i+1)+' · '+s[1]"></button></template>
  </div>

  <!-- 1 Complaint -->
  <div x-show="step==='complaint'" class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="card xl:col-span-2"><div class="card-h">Presenting complaint</div>
      <div class="flex flex-col gap-4">
        <div class="lbl">Quick select<div class="flex flex-wrap gap-1.5"><template x-for="o in R.COMPLAINTS"><button type="button" class="chip" :class="t.complaintTags.includes(o) && 'on'" @click="toggle(t.complaintTags,o); syncComplaint()" x-text="o"></button></template></div></div>
        <label class="lbl">Chief complaint (patient's words)<textarea class="inp" rows="3" x-model="t.chiefComplaint"></textarea></label>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <label class="lbl">Affected eye<select class="inp" x-model="t.laterality"><option value="">Select…</option><option>OD</option><option>OS</option><option>OU</option></select></label>
          <label class="lbl">Onset<select class="inp" x-model="t.onset"><option value="">Select…</option><option>Sudden</option><option>Gradual</option><option>Intermittent</option><option>Since birth</option></select></label>
          <label class="lbl">Duration<input class="inp" x-model="t.duration" placeholder="e.g. 3 days"></label>
        </div>
        <div class="lbl"><span x-text="'Pain score: '+t.pain+'/10'"></span><div class="pain"><template x-for="i in 11"><button type="button" :class="t.pain===i-1 && 'on'" :style="t.pain===i-1 && `background:${painColors[i-1]}`" @click="t.pain=i-1" x-text="i-1"></button></template></div></div>
        <div class="lbl">Associated symptoms<div class="flex flex-wrap gap-1.5"><template x-for="o in R.SYMPTOMS"><button type="button" class="chip" :class="t.symptoms.includes(o) && 'on'" @click="toggle(t.symptoms,o)" x-text="o"></button></template></div></div>
      </div>
    </div>
    <div class="flex flex-col gap-4">
      <div class="card"><div class="card-h text-red-700">Red flags</div>
        <div class="flex flex-wrap gap-1.5"><template x-for="o in R.RED_FLAGS"><button type="button" class="chip red" :class="t.redFlags.includes(o) && 'on'" @click="toggle(t.redFlags,o)" x-text="o"></button></template></div>
        <div class="alert bad mt-3" x-show="t.redFlags.length">Red flag present — notify the doctor immediately and prioritise this patient.</div></div>
      <div class="card"><div class="card-h">History on file</div>
        <dl class="kv"><dt>Systemic</dt><dd x-text="p.systemic.join(', ')||'None'"></dd><dt>Ocular</dt><dd x-text="p.ocularHistory.join(', ')||'None'"></dd><dt>Allergies</dt><dd x-text="p.allergies.join(', ')||'NKDA'"></dd><dt>Medications</dt><dd x-text="p.currentMeds.join('; ')||'None'"></dd></dl>
        <p class="text-xs text-slate-500 mt-2">Confirm with the patient and update the chart if anything has changed.</p></div>
    </div>
  </div>

  <!-- 2 Vitals -->
  <div x-show="step==='vitals'" class="card"><div class="card-h">Vital signs</div>
    <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
      <label class="lbl">BP (mmHg)<input class="inp" placeholder="120/80" x-model="t.vitals.bp"></label>
      <label class="lbl">Pulse (bpm)<input class="inp" type="number" x-model="t.vitals.pulse"></label>
      <label class="lbl">Temp (°C)<input class="inp" type="number" x-model="t.vitals.temp"></label>
      <label class="lbl">SpO₂ (%)<input class="inp" type="number" x-model="t.vitals.spo2"></label>
      <label class="lbl">RBS (mmol/L)<input class="inp" type="number" x-model="t.vitals.rbs"></label>
      <label class="lbl">Weight (kg)<input class="inp" type="number" x-model="t.vitals.weight"></label>
    </div>
    <div class="alert mt-3" x-show="vitalsWarn.length"><span x-html="I('alert',16)"></span><span x-text="vitalsWarn.join(' · ')+' — flag to doctor (relevant for retinal findings and mydriasis).'"></span></div>
  </div>

  <!-- 3 Visual acuity -->
  <div x-show="step==='va'" class="card"><div class="card-h"><span class="flex-1">Visual acuity</span><span class="text-xs text-slate-500 font-normal">Snellen · test each eye separately, other eye occluded</span></div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <template x-for="e in eyes" :key="e"><div class="eye" :class="e"><div class="eye-h"><span class="badge" :class="e==='OD'?'b-od':'b-os'" x-text="e"></span><span x-text="e==='OD'?'Right eye':'Left eye'"></span></div>
        <div class="grid grid-cols-2 gap-3">
          <label class="lbl">Distance – unaided (sc)<select class="inp" x-model="t.va[e].scDist"><option value="">—</option><template x-for="o in R.VA_SNELLEN"><option x-text="o"></option></template></select></label>
          <label class="lbl">Distance – with glasses (cc)<select class="inp" x-model="t.va[e].ccDist"><option value="">—</option><template x-for="o in R.VA_SNELLEN"><option x-text="o"></option></template></select></label>
          <label class="lbl">Pinhole (PH)<select class="inp" x-model="t.va[e].ph"><option value="">—</option><template x-for="o in R.PH_OPTS"><option x-text="o"></option></template></select></label><span></span>
          <label class="lbl">Near – unaided<select class="inp" x-model="t.va[e].nearSc"><option value="">—</option><template x-for="o in R.VA_NEAR"><option x-text="o"></option></template></select></label>
          <label class="lbl">Near – with glasses<select class="inp" x-model="t.va[e].nearCc"><option value="">—</option><template x-for="o in R.VA_NEAR"><option x-text="o"></option></template></select></label>
        </div>
        <div class="text-xs text-slate-500" x-show="t.va[e].scDist && t.va[e].ph && t.va[e].ph!=='PHNI'">Pinhole result suggests a refractive component.</div>
        <div class="text-xs text-amber-700" x-show="t.va[e].ph==='PHNI'">No improvement with pinhole — suggests a non-refractive cause.</div>
      </div></template>
    </div>
    <p class="text-xs text-slate-500 mt-3">Use CF / HM / LP / NLP when the patient cannot read the top line. Record correction used under “cc”.</p>
  </div>

  <!-- 4 Pre-tests -->
  <div x-show="step==='pretest'" class="flex flex-col gap-4">
    <div class="card"><div class="card-h">Intraocular pressure</div>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <label class="lbl">Method<select class="inp" x-model="t.iopMethod"><template x-for="o in R.IOP_METHODS"><option x-text="o"></option></template></select></label>
        <label class="lbl">Time measured<input class="inp" type="time" x-model="t.iopTime"></label>
        <template x-for="e in eyes" :key="e"><label class="lbl"><span x-text="e+' (mmHg)'"></span><input class="inp" :class="iopHigh(t.iop[e]) && 'iop-hi'" type="number" x-model="t.iop[e]"></label></template>
      </div>
      <div class="alert mt-3" x-show="iopHigh(t.iop.OD)||iopHigh(t.iop.OS)"><span x-html="I('alert',16)"></span><span x-text="'IOP above 21 mmHg — the doctor will be alerted'+(iopCrit?' (≥30: treat as emergency, possible angle closure)':'')+'.'"></span></div>
    </div>
    <div class="card"><div class="card-h">Pupils, colour vision, Amsler &amp; fields</div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <template x-for="e in eyes" :key="e"><div class="eye" :class="e"><div class="eye-h"><span class="badge" :class="e==='OD'?'b-od':'b-os'" x-text="e"></span></div>
          <div class="grid grid-cols-2 gap-3">
            <label class="lbl">Pupil size (mm)<input class="inp" type="number" x-model="t.pupils[e].size"></label>
            <label class="lbl">Light reaction<select class="inp" x-model="t.pupils[e].reaction"><template x-for="o in R.PUPIL_REACT"><option x-text="o"></option></template></select></label>
            <label class="lbl">Colour vision (Ishihara)<select class="inp" x-model="t.colorVision[e]"><template x-for="o in R.COLOR_OPTS"><option x-text="o"></option></template></select></label>
            <label class="lbl">Amsler grid<select class="inp" x-model="t.amsler[e]"><template x-for="o in R.AMSLER_OPTS"><option x-text="o"></option></template></select></label>
          </div>
          <label class="lbl">Confrontation fields<select class="inp" x-model="t.confrontation[e]"><template x-for="o in R.FIELD_OPTS"><option x-text="o"></option></template></select></label>
        </div></template>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
        <label class="lbl">Relative afferent pupillary defect (RAPD)<select class="inp" x-model="t.rapd"><option>none</option><option>OD</option><option>OS</option></select></label>
        <label class="lbl">Extra-ocular movements<select class="inp" x-model="t.eom"><template x-for="o in R.EOM_OPTS"><option x-text="o"></option></template></select></label>
      </div>
      <div class="alert bad mt-3" x-show="t.rapd!=='none'"><span x-html="I('alert',16)"></span><span x-text="'RAPD in '+t.rapd+' — notify the doctor (optic nerve / retinal pathology).'"></span></div>
    </div>
  </div>

  <!-- 5 Autoref -->
  <div x-show="step==='refr'" class="card"><div class="card-h">Autorefraction &amp; keratometry</div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <template x-for="e in eyes" :key="e"><div class="eye" :class="e"><div class="eye-h"><span class="badge" :class="e==='OD'?'b-od':'b-os'" x-text="e"></span></div>
        <div class="grid grid-cols-3 gap-3"><label class="lbl">Sphere<input class="inp" placeholder="-1.50" x-model="t.autoref[e].sph"></label><label class="lbl">Cylinder<input class="inp" placeholder="-0.75" x-model="t.autoref[e].cyl"></label><label class="lbl">Axis<input class="inp" placeholder="90" x-model="t.autoref[e].axis"></label></div>
        <div class="grid grid-cols-3 gap-3"><label class="lbl">K1 (D)<input class="inp" x-model="t.kerato[e].k1"></label><label class="lbl">K2 (D)<input class="inp" x-model="t.kerato[e].k2"></label><label class="lbl">K axis<input class="inp" x-model="t.kerato[e].axis"></label></div>
      </div></template>
    </div>
  </div>

  <!-- 6 Review -->
  <div x-show="step==='review'" class="grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="card xl:col-span-2"><div class="card-h">Summary for the doctor</div><x-emr.triage-summary /></div>
    <div class="flex flex-col gap-4">
      <div class="card"><div class="card-h">Triage priority</div>
        <div class="flex flex-col gap-3">
          <label class="lbl">Assigned priority<select class="inp" x-model="t.priority"><option>routine</option><option>urgent</option><option>emergency</option></select></label>
          <div class="alert" x-show="suggested!==t.priority">System suggests&nbsp;<b x-text="suggested"></b>&nbsp;based on pain, red flags and IOP. <button class="btn btn-sm" @click="t.priority=suggested">Apply</button></div>
          <label class="lbl">Nurse notes / handover<textarea class="inp" rows="3" x-model="t.notes" placeholder="Interpreter needed, first aid given, tetanus status, drops instilled…"></textarea></label>
        </div></div>
      <div class="card"><div class="card-h">Checklist</div>
        <template x-for="c in checklist" :key="c[0]"><div class="flex items-center gap-2 text-xs py-1"><span class="badge" :class="c[1]?'b-ok':'b-warn'" x-text="c[1]?'✓':'!'"></span><span x-text="c[0]"></span></div></template></div>
    </div>
  </div>

  <div class="flex items-center gap-2 no-print">
    <button class="btn" :disabled="idx===0" @click="step=steps[idx-1][0]">← Back</button>
    <span class="flex-1"></span>
    <button class="btn" :disabled="locked || saving" @click="save(false)">Save draft</button>
    <button class="btn btn-primary" x-show="idx<steps.length-1" @click="step=steps[idx+1][0]">Next →</button>
    <button class="btn btn-primary" x-show="idx===steps.length-1" x-bind:disabled="!complete || locked || saving" :title="complete?'':'Complaint and VA for both eyes are required'" @click="save(true)">Complete &amp; send to doctor</button>
  </div>
 </div>
 </template>
</div>
</x-app-layout>
