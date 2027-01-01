import { api } from '../api'

export function registerTriage(Alpine) {
  Alpine.data('triagePage', (visitId) => ({
    eyes: ['OD', 'OS'],
    steps: [['complaint', 'Complaint & history'], ['vitals', 'Vitals'], ['va', 'Visual acuity'], ['pretest', 'IOP & pre-tests'], ['refr', 'Autoref & K'], ['review', 'Review & hand over']],
    painColors: ['#16a34a', '#16a34a', '#65a30d', '#65a30d', '#ca8a04', '#ca8a04', '#ea580c', '#ea580c', '#dc2626', '#dc2626', '#b91c1c'],
    step: 'complaint', loading: true, saving: false, visit: null, p: null, t: null, errors: [],

    async init() {
      const r = await Alpine.store('emr').run(() => api('GET', `/api/visits/${visitId}`))
      if (r) {
        this.visit = r.data
        this.p = this.visit.patient
        this.t = this.visit.triage ? clone(this.visit.triage) : { ...emptyTriage(), priority: this.visit.priority || 'routine' }
      }
      this.loading = false
    },

    get idx() { return this.steps.findIndex((s) => s[0] === this.step) },
    // A visit that is not checked in, or already with the doctor, cannot be edited here.
    get locked() { return !!this.visit && !['waiting', 'triage', 'ready'].includes(this.visit.status) },
    get lockedMsg() {
      return this.visit?.status === 'scheduled' ? 'This patient has not been checked in yet. Check them in from the nursing station first.' : 'This visit is already with the doctor or closed, so triage can no longer be edited.'
    },
    syncComplaint() { this.t.chiefComplaint = this.t.complaintTags.join('; ') },
    get iopCrit() { return Number(this.t.iop.OD) >= 30 || Number(this.t.iop.OS) >= 30 },
    get suggested() {
      const t = this.t
      if (t.redFlags.length || this.iopCrit || t.pain >= 8) return 'emergency'
      if (t.pain >= 5 || (t.laterality && t.symptoms.includes('Photophobia'))) return 'urgent'
      return 'routine'
    },
    get vitalsWarn() {
      const [s, d] = (this.t.vitals.bp || '').split('/').map(Number), w = []
      if (s >= 180 || d >= 110) w.push('Severely raised BP'); else if (s >= 140 || d >= 90) w.push('Raised BP')
      if (Number(this.t.vitals.rbs) >= 11.1) w.push('High random blood sugar')
      if (Number(this.t.vitals.spo2) && Number(this.t.vitals.spo2) < 94) w.push('Low SpO₂')
      return w
    },
    get complete() { const t = this.t; return !!t.chiefComplaint && !!(t.va.OD.scDist || t.va.OD.ccDist) && !!(t.va.OS.scDist || t.va.OS.ccDist) },
    get checklist() {
      const t = this.t
      return [['Chief complaint recorded', !!t.chiefComplaint], ['VA recorded – both eyes', this.complete], ['IOP recorded – both eyes', !!(t.iop.OD && t.iop.OS)], ['Pupils checked', !!(t.pupils.OD.size && t.pupils.OS.size)], ['Vitals recorded', !!t.vitals.bp]]
    },

    async save(finish) {
      if (this.saving) return
      this.saving = true
      this.errors = []
      try {
        await api('PUT', `/api/visits/${this.visit.id}/triage`, { ...this.t, finish })
        Alpine.store('emr').notify(finish ? 'Triage complete – patient sent to doctor' : 'Draft saved')
        if (finish) window.location.href = url('/nursing')
      } catch (e) {
        // Show every validation message so the nurse knows exactly what to fix.
        this.errors = e.all || [e.message]
        if (e.status === 422) this.step = 'review'
      } finally {
        this.saving = false
      }
    },
  }))
}
