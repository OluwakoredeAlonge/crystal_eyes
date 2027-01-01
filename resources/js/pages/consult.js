import { api } from '../api'

const DEFAULTS = ['Normal', 'Clear', 'White & quiet', 'Deep & quiet', 'Normal, round', 'Healthy, pink, sharp margins', 'Foveal reflex present', 'Normal caliber', 'Flat, attached']

export function registerConsult(Alpine) {
  // Freehand annotation over an anterior / fundus schematic. Strokes are stored as JSON in store[key].
  Alpine.data('eyeDraw', (store, key, kind) => ({
    color: '#dc2626', live: null,
    get strokes() { try { return store[key] ? JSON.parse(store[key]) : [] } catch { return [] } },
    get markup() {
      const bg = kind === 'anterior'
        ? '<g fill="none" stroke="#94a3b8" stroke-width="1.5"><ellipse cx="150" cy="150" rx="135" ry="80"/><circle cx="150" cy="150" r="62" fill="#f1f5f9"/><circle cx="150" cy="150" r="38" fill="#cbd5e1"/><circle cx="150" cy="150" r="20" fill="#1e293b" stroke="none"/><line x1="150" y1="70" x2="150" y2="230" stroke-dasharray="3 4"/><line x1="15" y1="150" x2="285" y2="150" stroke-dasharray="3 4"/></g>'
        : '<g fill="none" stroke="#94a3b8" stroke-width="1.5"><circle cx="150" cy="150" r="138" fill="#fde7dc"/><circle cx="150" cy="150" r="96" stroke-dasharray="3 4"/><circle cx="150" cy="150" r="48" stroke-dasharray="3 4"/><circle cx="205" cy="145" r="20" fill="#fbbf24" fill-opacity=".55"/><circle cx="120" cy="150" r="9" fill="#f59e0b" fill-opacity=".5"/><path d="M205 145 C 230 100, 260 70, 285 60 M205 145 C 235 190, 260 220, 285 235 M205 145 C 180 110, 160 80, 150 40 M205 145 C 180 185, 170 220, 150 262" stroke="#b91c1c"/></g>'
      const all = [...this.strokes, ...(this.live ? [{ c: this.color, d: this.live }] : [])]
      return bg + all.map((s) => `<path d="${s.d}" stroke="${s.c}" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>`).join('')
    },
    pos(e) { const r = this.$refs.svg.getBoundingClientRect(); return `${Math.round(((e.clientX - r.left) / r.width) * 300)},${Math.round(((e.clientY - r.top) / r.height) * 300)}` },
    down(e) { this.live = `M${this.pos(e)}` },
    move(e) { if (this.live) this.live += ` L${this.pos(e)}` },
    up() { if (this.live) { store[key] = JSON.stringify([...this.strokes, { c: this.color, d: this.live }]); this.live = null } },
    undo() { store[key] = JSON.stringify(this.strokes.slice(0, -1)) },
    clear() { store[key] = '' },
  }))

  Alpine.data('consultPage', (visitId) => ({
    eyes: ['OD', 'OS'],
    tabs: [['triage', 'Nursing data'], ['history', 'History'], ['exam', 'Examination'], ['refraction', 'Refraction'], ['dx', 'Diagnosis'], ['plan', 'Plan & orders'], ['rx', 'Prescription & sign-off']],
    slitKeys: ['lids', 'conjunctiva', 'cornea', 'ac', 'iris', 'lens', 'other'],
    fundusKeys: ['media', 'disc', 'cdr', 'macula', 'vessels', 'periphery', 'other'],
    labels: { lids: 'Lids / adnexa', conjunctiva: 'Conjunctiva / sclera', cornea: 'Cornea', ac: 'Anterior chamber', iris: 'Iris / pupil', lens: 'Lens', other: 'Other', media: 'Media / vitreous', disc: 'Optic disc', cdr: 'C:D ratio', macula: 'Macula', vessels: 'Vessels', periphery: 'Peripheral retina' },
    glassOpts: ['Single vision – distance', 'Single vision – near', 'Bifocal', 'Progressive', 'Anti-reflective coating', 'Photochromic', 'Blue-light filter', 'Polycarbonate (safety)', 'Contact lens trial'],
    tab: 'history', loading: true, error: '', visit: null, p: null, c: null, history: [],
    dq: '', dOpen: false, mq: '', mOpen: false, stock: {}, _st: null,
    saveState: '', saving: false, dirty: false, _tm: null,
    amendOpen: false, amendReason: '', amending: false,

    async init() {
      const emr = Alpine.store('emr')
      let r = await emr.run(() => api('GET', `/api/visits/${visitId}?history=1`))
      if (!r) { this.error = 'This visit could not be loaded.'; this.loading = false; return }
      // Calling the patient in creates the consultation record and moves the visit to "in consultation".
      if (r.data.status === 'ready') {
        if (!(await emr.run(() => api('POST', `/api/visits/${visitId}/consult/start`)))) { this.error = 'Could not start the consultation.'; this.loading = false; return }
        r = await api('GET', `/api/visits/${visitId}?history=1`)
      }
      this.visit = r.data
      this.history = r.history || []
      this.p = this.visit.patient
      if (!this.visit.consult) { this.error = this.visit.status === 'in-consult' || this.visit.status === 'completed' ? 'No consultation record exists for this visit.' : 'This patient has not finished triage yet.'; this.loading = false; return }
      this.c = clone(this.visit.consult)
      if (this.visit.triage) this.tab = 'triage'
      this.loading = false
      this.$watch('c', () => this.schedule())
      // Show whether the clinic can dispense each prescribed drug (and each suggestion) while the doctor is choosing.
      this.$watch(() => this.c.meds.map((m) => m.drug).join('|'), () => this.refreshStock())
      this.$watch('mq', () => this.refreshStock())
      this.$watch('mOpen', () => this.refreshStock())
      this.refreshStock()
    },

    get signed() { return !!this.c?.signedAt },
    get amendments() { return this.c?.amendments || [] },
    get lockedMeds() { return this.c.meds.filter((m) => m.dispensed).length },
    get t() { return this.visit?.triage || null },
    get recent() { return [...this.history].reverse().slice(0, 4) },
    // history + the current visit's triage readings, for trend charts
    get series() { return this.t?.completedAt ? [...this.history, { date: this.visit.date, triage: this.t }] : this.history },
    iopChart() { return trendSvg(trendSeries(this.series, (v, e) => v.triage?.iop[e]), { height: 140, ref: { y: 21, label: '21' } }) },
    vaChart() { return trendSvg(trendSeries(this.series, (v, e) => v.triage?.va[e].ccDist || v.triage?.va[e].scDist, true), { height: 140, invert: true, yMin: -0.1, yMax: 1.2 }) },
    done(id) { const c = this.c; return { history: !!c.hpi, refraction: !!(c.refraction.OD.sph || c.refraction.OS.sph), dx: c.diagnoses.length > 0, plan: !!c.followUp }[id] },
    get prevRx() { return [...this.history].reverse().find((v) => v.consult?.refraction.OD.sph || v.consult?.refraction.OS.sph)?.consult?.refraction },

    // ---- autosave: debounced, one request at a time, latest state always wins ----
    schedule() {
      if (this.signed) return
      this.saveState = 'Unsaved changes…'
      clearTimeout(this._tm)
      this._tm = setTimeout(() => this.flush(), 800)
    },
    async flush() {
      if (this.signed) return true
      if (this.saving) { this.dirty = true; return false }
      this.saving = true
      this.saveState = 'Saving…'
      let ok = false
      try {
        await api('PUT', `/api/visits/${this.visit.id}/consult`, { ...this.c, finish: false })
        this.saveState = 'Saved ' + new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
        ok = true
      } catch (e) {
        // Half-typed values (e.g. "-") fail validation transiently; keep the draft and say why it is not saved yet.
        this.saveState = e.status === 409 ? 'Locked: ' + e.message : 'Not saved: ' + (e.summary || e.message)
      } finally {
        this.saving = false
        if (this.dirty) { this.dirty = false; this.flush() }
      }
      return ok
    },
    async saveDraft() {
      clearTimeout(this._tm)
      if (await this.flush()) Alpine.store('emr').notify('Draft saved')
    },

    addFinding(obj, k, v) {
      if (!v) return
      const cur = obj[k]
      const first = (R.SLIT_PRESETS[k] || R.FUNDUS_PRESETS[k] || [])[0]
      obj[k] = !cur || DEFAULTS.includes(cur) || cur === first ? v : cur.includes(v) ? cur : `${cur}; ${v}`
    },
    // Findings the doctor typed that are not in the presets. Kept in this browser and offered again next time.
    mineMap: (() => { try { return JSON.parse(localStorage.getItem('emr.myFindings') || '{}') } catch { return {} } })(),
    mine(group, k) { return this.mineMap[`${group}.${k}`] || [] },
    addCustom(group, obj, k, text) {
      const t = (text || '').trim().slice(0, 120)
      if (!t) return false
      if (k === 'cdr') obj.cdr = t; else this.addFinding(obj, k, t)
      const list = this.mine(group, k)
      const known = (group === 'slit' ? R.SLIT_PRESETS : R.FUNDUS_PRESETS)[k] || []
      if (!known.includes(t) && !list.includes(t)) this.save(group, k, [...list, t].slice(-12))
      return true
    },
    forget(group, k, t) { this.save(group, k, this.mine(group, k).filter((x) => x !== t)) },
    save(group, k, list) {
      this.mineMap = { ...this.mineMap, [`${group}.${k}`]: list }
      try { localStorage.setItem('emr.myFindings', JSON.stringify(this.mineMap)) } catch { /* private mode: still works for this visit */ }
    },
    copyOD(group) { this.c[group].OS = clone(this.c[group].OD) },
    get cdrHigh() { return Number(this.c.fundus.OD.cdr) >= 0.6 || Number(this.c.fundus.OS.cdr) >= 0.6 },
    useAutoref(e) { Object.assign(this.c.refraction[e], { sph: this.t.autoref[e].sph, cyl: this.t.autoref[e].cyl, axis: this.t.autoref[e].axis }) },
    toggleGlass(o) { const a = this.c.glassesAdvice ? this.c.glassesAdvice.split(', ') : []; toggle(a, o); this.c.glassesAdvice = a.join(', ') },

    // ---- diagnoses ----
    get dxHits() { const q = this.dq.toLowerCase(); return R.ICD10.filter((i) => (i.code + ' ' + i.label).toLowerCase().includes(q)).slice(0, 40) },
    addDx(i) { if (!this.c.diagnoses.some((d) => d.code === i.code)) this.c.diagnoses.push({ ...i, eye: this.t?.laterality || 'OU', primary: this.c.diagnoses.length === 0 }); this.dq = ''; this.dOpen = false },
    setPrimary(i) { this.c.diagnoses.forEach((d, k) => (d.primary = k === i)) },

    // ---- medications & orders ----
    get medHits() { const q = this.mq.toLowerCase(); return R.DRUGS.filter((d) => (d.name + ' ' + d.class).toLowerCase().includes(q)).slice(0, 40) },
    refreshStock() {
      clearTimeout(this._st)
      this._st = setTimeout(async () => {
        const names = [...this.c.meds.map((m) => m.drug), ...(this.mOpen ? this.medHits.slice(0, 12).map((d) => d.name) : [])]
          .map((n) => (n || '').trim()).filter((n) => n && !(n in this.stock))
        if (!names.length) return
        try { Object.assign(this.stock, (await api('POST', '/api/stock-hints', { drugs: [...new Set(names)] }, { quiet: true })).hints) } catch { /* the hint is a convenience; never block prescribing */ }
      }, 350)
    },
    hint(name) {
      const s = this.stock[(name || '').trim()]
      return { in_stock: { text: 'In clinic stock', cls: 'text-emerald-700' }, low: { text: 'Low stock', cls: 'text-amber-700' }, out: { text: 'Out of stock', cls: 'text-red-700' },
        not_stocked: { text: 'Not stocked by the clinic', cls: 'text-slate-500' } }[s] || { text: '', cls: '' }
    },
    addMed(d) { this.c.meds.push({ id: uid('m'), drug: d.name, eye: d.eye, dose: `${d.dose} (${d.form})`, frequency: d.freq, duration: '7 days', notes: '' }); this.mq = ''; this.mOpen = false },
    allergyHit(drug) { return this.p.allergies.find((a) => drug.toLowerCase().includes(a.toLowerCase().split(' ')[0])) },
    get allergyAlerts() { return this.c.meds.filter((m) => this.allergyHit(m.drug)) },
    addOrder(kind, name, ev) { if (name) this.c.orders.push({ id: uid('o'), kind, name, eye: kind === 'referral' ? '' : this.t?.laterality || 'OU', urgent: false, status: 'ordered' }); ev.target.value = '' },
    ordersOf(kind) { return this.c.orders.filter((o) => o.kind === kind) },

    // Reopen a signed consultation for correction. The signed version is kept server-side; the doctor signs again afterwards.
    async amend() {
      if (this.amending) return
      const emr = Alpine.store('emr')
      this.amending = true
      try {
        const r = await api('POST', `/api/visits/${this.visit.id}/consult/amend`, { reason: this.amendReason.trim() })
        this.c = clone(r.data)
        this.visit.status = 'in-consult'
        this.amendOpen = false
        this.amendReason = ''
        this.tab = 'history'
        emr.notify('Reopened. Make your changes, then sign again.')
      } catch (e) {
        emr.notify(e.summary || e.message)
      } finally {
        this.amending = false
      }
    },

    async sign() {
      const emr = Alpine.store('emr')
      if (!this.c.diagnoses.length) { this.tab = 'dx'; return emr.notify('Add at least one diagnosis before signing') }
      if (!this.c.followUp) { this.tab = 'plan'; return emr.notify('Select a follow-up interval') }
      if (!confirm(this.amendments.length ? 'Sign this amended consultation again?' : 'Sign and close this consultation? You can still reopen it later to correct it.')) return
      clearTimeout(this._tm)
      try {
        // Wait for any in-flight autosave so the signed copy is the latest state.
        while (this.saving) await new Promise((r) => setTimeout(r, 100))
        await api('PUT', `/api/visits/${this.visit.id}/consult`, { ...this.c, finish: true })
        emr.notify(this.amendments.length ? 'Consultation amended and signed again' : 'Consultation signed and closed')
        setTimeout(() => (window.location.href = url('/doctor')), 600)
      } catch (e) {
        emr.notify(e.summary || e.message)
      }
    },
  }))
}
