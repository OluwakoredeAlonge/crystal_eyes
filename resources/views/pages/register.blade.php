<x-app-layout title="Registration">
<div class="flex flex-col gap-4" x-data="registerPage()">
  <div><h1 class="text-2xl font-bold">Registration &amp; check-in</h1><p class="text-slate-500">Find an existing record or register a new patient, then send to the nursing queue.</p></div>
  <div class="flex gap-2">
    <button class="btn" :class="mode==='existing' && 'btn-primary'" @click="mode='existing'; created=null">Existing patient</button>
    <button class="btn" :class="mode==='new' && 'btn-primary'" @click="mode='new'; sel=null">New patient</button>
  </div>

  <div class="card" x-show="mode==='existing' && !target"><div class="card-h">Find patient</div>
    <input class="inp" placeholder="Type name, MRN or phone number (min 2 characters)…" x-model="q" autocomplete="off">
    <div class="flex flex-col gap-2 mt-3">
      <template x-for="p in hits" :key="p.id"><button class="btn !justify-start" @click="sel=p"><div class="avatar" x-text="initials(p.name)"></div><span><b x-text="p.name"></b> <span class="text-slate-500" x-text="p.mrn+' · '+ageOf(p.dob)+'y · '+p.phone"></span></span></button></template>
      <div class="empty" x-show="q.trim().length>1 && !hits.length">No match. <button class="btn btn-sm" @click="mode='new'">Register as new patient</button></div>
    </div>
  </div>

  <div class="card" x-show="mode==='new' && !created"><div class="card-h"><span class="flex-1">Demographics &amp; history</span><span class="text-xs text-slate-500 font-normal">* required</span></div>
    <div class="flex flex-col gap-4">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <label class="lbl">Full name *<input class="inp" x-model="f.name"></label>
        <label class="lbl">Date of birth *<input class="inp" type="date" x-model="f.dob" :max="window.EMR.today"></label>
        <label class="lbl">Sex<select class="inp" x-model="f.sex"><option>M</option><option>F</option><option>O</option></select></label>
        <label class="lbl">Phone *<input class="inp" x-model="f.phone"></label>
        <label class="lbl">Occupation<input class="inp" x-model="f.occupation"></label>
        <label class="lbl">Payer / insurance<select class="inp" x-model="f.insurance"><option>Self-pay</option><option>NHIS</option><option>HMO</option><option>Corporate</option></select></label>
        <label class="lbl">Address<input class="inp" x-model="f.address"></label>
        <label class="lbl">Next of kin<input class="inp" x-model="f.nextOfKin"></label>
        <label class="lbl">Drug allergies (comma separated)<input class="inp" x-model="f.allergies"></label>
      </div>
      <div class="lbl">Systemic conditions<div class="flex flex-wrap gap-1.5"><template x-for="o in R.SYSTEMIC"><button type="button" class="chip" :class="f.systemic.includes(o) && 'on'" @click="toggle(f.systemic,o)" x-text="o"></button></template></div></div>
      <div class="lbl">Past ocular history<div class="flex flex-wrap gap-1.5"><template x-for="o in R.OCULAR_HX"><button type="button" class="chip" :class="f.ocularHistory.includes(o) && 'on'" @click="toggle(f.ocularHistory,o)" x-text="o"></button></template></div></div>
      <div class="lbl">Family history<div class="flex flex-wrap gap-1.5"><template x-for="o in R.FAMILY_HX"><button type="button" class="chip" :class="f.familyHistory.includes(o) && 'on'" @click="toggle(f.familyHistory,o)" x-text="o"></button></template></div></div>
      <label class="lbl">Current medications (one per line)<textarea class="inp" rows="2" x-model="f.currentMeds"></textarea></label>
      <div class="flex gap-6"><label class="flex items-center gap-2"><input type="checkbox" x-model="f.wearsGlasses">Wears spectacles</label><label class="flex items-center gap-2"><input type="checkbox" x-model="f.contactLenses">Wears contact lenses</label></div>
      <div class="alert bad" x-show="errors.length" x-cloak><div><template x-for="e in errors"><div x-text="e"></div></template></div></div>
      <div><button class="btn btn-primary" :disabled="!valid || busy" @click="save()">Save patient</button></div>
    </div>
  </div>

  <div class="card" x-show="target" x-cloak @booked="go()"><div class="card-h" x-text="'Check-in: ' + (target?.name || '')"></div>
    <template x-if="target"><x-emr.booking pid="target.id" /></template>
  </div>
</div>
</x-app-layout>
