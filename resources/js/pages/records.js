import { api } from '../api'

const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms) } }

export function registerRecords(Alpine) {
  // Booking / check-in form used by registration, the schedule and the patient chart.
  Alpine.data('bookingForm', (getPid, schedule) => ({
    f: { type: 'Routine eye exam', providerId: null, priority: 'routine', date: window.EMR.today, time: new Date().toTimeString().slice(0, 5) },
    errors: [], busy: false,
    async init() {
      const docs = await Alpine.store('emr').loadDoctors()
      this.f.providerId = docs[0]?.id ?? null
    },
    get doctors() { return Alpine.store('emr').doctors },
    async submit() {
      this.busy = true
      this.errors = []
      try {
        await api('POST', '/api/visits', { patientId: getPid(), type: this.f.type, providerId: this.f.providerId, priority: this.f.priority, time: this.f.time, date: schedule ? this.f.date : null, checkIn: !schedule })
        Alpine.store('emr').notify(schedule ? 'Appointment booked' : 'Patient checked in – sent to nursing queue')
        this.$dispatch('booked')
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
  }))

  Alpine.data('registerPage', () => ({
    mode: 'existing', q: '', hits: [], sel: null, created: null, errors: [], busy: false,
    f: { name: '', dob: '', sex: 'M', phone: '', address: '', occupation: '', nextOfKin: '', insurance: 'Self-pay', allergies: '', systemic: [], ocularHistory: [], currentMeds: '', familyHistory: [], wearsGlasses: false, contactLenses: false },
    init() {
      const search = debounce(async () => {
        if (this.q.trim().length < 2) { this.hits = []; return }
        try { this.hits = (await api('GET', `/api/patients?limit=8&q=${encodeURIComponent(this.q.trim())}`)).data } catch { this.hits = [] }
      })
      this.$watch('q', search)
    },
    get target() { return this.created || this.sel },
    get valid() { return this.f.name.trim() && this.f.dob && this.f.phone.trim() },
    go() { window.location.href = url(window.EMR.user.role === 'doctor' ? '/doctor' : '/nursing') },
    async save() {
      this.busy = true
      this.errors = []
      try {
        const body = { ...clone(this.f), allergies: this.f.allergies.split(',').map((s) => s.trim()).filter(Boolean), currentMeds: this.f.currentMeds.split('\n').map((s) => s.trim()).filter(Boolean) }
        const { data } = await api('POST', '/api/patients', body)
        Alpine.store('emr').notify(`Registered ${data.name} (${data.mrn})`)
        this.created = data
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
  }))

  Alpine.data('schedulePage', () => ({
    date: window.EMR.today, day: [], page: 1, size: 25, loading: true, book: false, pid: null, picked: null, q: '', hits: [],
    init() {
      this.load()
      this.$watch('date', () => { this.page = 1; this.load() })
      this.$watch('q', debounce(async () => {
        if (this.q.trim().length < 2) { this.hits = []; return }
        try { this.hits = (await api('GET', `/api/patients?limit=6&q=${encodeURIComponent(this.q.trim())}`)).data } catch { this.hits = [] }
      }))
    },
    async load() {
      if (!this.date) return
      const r = await Alpine.store('emr').run(() => api('GET', `/api/visits?date=${this.date}`))
      if (r) this.day = r.data
      this.loading = false
    },
    get pmeta() { return { current_page: this.page, last_page: Math.max(1, Math.ceil(this.day.length / this.size)), total: this.day.length } },
    get dayRows() {
      const last = this.pmeta.last_page
      if (this.page > last) this.page = last
      return this.day.slice((this.page - 1) * this.size, this.page * this.size)
    },
    shift(n) { const d = new Date(this.date + 'T00:00:00'); d.setDate(d.getDate() + n); this.date = d.toLocaleDateString('en-CA') },
    async checkIn(v) { if (await Alpine.store('emr').run(() => api('POST', `/api/visits/${v.id}/check-in`), 'Patient checked in')) this.load() },
    openBook() { this.book = true; this.pid = null; this.picked = null; this.q = '' },
    pick(p) { this.picked = p; this.pid = p.id },
    done() { this.book = false; this.load() },
  }))

  Alpine.data('patientsPage', () => ({
    q: '', rows: [], meta: { current_page: 1, last_page: 1, total: 0 }, loading: true,
    init() {
      this.load(1)
      this.$watch('q', debounce(() => this.load(1), 300))
    },
    async load(page) {
      const r = await Alpine.store('emr').run(() => api('GET', `/api/patients?page=${page}&q=${encodeURIComponent(this.q.trim())}`))
      if (r) { this.rows = r.data; this.meta = r.meta }
      this.loading = false
    },
  }))

  Alpine.data('visitsPage', () => ({
    status: 'all', rows: [], meta: { current_page: 1, last_page: 1, total: 0 }, loading: true,
    init() { this.load(1); this.$watch('status', () => this.load(1)) },
    async load(page) {
      const s = this.status === 'all' ? '' : `&status=${this.status}`
      const r = await Alpine.store('emr').run(() => api('GET', `/api/visits?page=${page}${s}`))
      if (r) { this.rows = r.data; this.meta = r.meta }
      this.loading = false
    },
    open(v) { window.location.href = url(['completed', 'in-consult'].includes(v.status) && window.EMR.user.role === 'doctor' ? `/consult/${v.id}` : `/patients/${v.patientId}`) },
  }))

  Alpine.data('patientChart', (patientId) => ({
    tab: 'overview', book: false, edit: false, loading: true, p: null, visits: [], allergyText: '', clinical: window.EMR.user.role !== 'frontdesk',
    async init() {
      const r = await Alpine.store('emr').run(() => api('GET', `/api/patients/${patientId}/chart`))
      if (r) { this.p = r.patient; this.visits = r.visits; this.allergyText = this.p.allergies.join(', ') }
      this.loading = false
    },
    vshow: 5,
    get mine() { return this.visits.slice(0, this.vshow) },
    get done() { return this.visits.filter((v) => v.triage?.completedAt || v.status === 'completed').slice().reverse() },
    get t() { return this.visits.find((v) => v.triage?.completedAt)?.triage || null },
    get latestDx() { return this.visits.find((v) => v.consult?.signedAt) },
    get glasses() { return this.visits.filter((v) => v.consult?.signedAt && (v.consult.refraction.OD.sph || v.consult.refraction.OS.sph)) },
    vaChart() { return trendSvg(trendSeries(this.done, (v, e) => v.triage?.va[e].ccDist || v.triage?.va[e].scDist, true), { invert: true, yMin: -0.1, yMax: 1.2 }) },
    iopChart() { return trendSvg(trendSeries(this.done, (v, e) => v.triage?.iop[e]), { ref: { y: 21, label: '21 mmHg' } }) },
    cdrChart() { return trendSvg(trendSeries(this.done, (v, e) => v.consult?.fundus[e].cdr), { yMin: 0, yMax: 1 }) },
    // History edits are saved immediately; each chip toggle is one small PATCH.
    async saveField(field) {
      const r = await Alpine.store('emr').run(() => api('PATCH', `/api/patients/${this.p.id}`, { [field]: this.p[field] }))
      if (r) this.p = r.data
    },
    async toggleHistory(field, o) { toggle(this.p[field], o); await this.saveField(field) },
    async saveAllergies() {
      this.p.allergies = this.allergyText.split(',').map((s) => s.trim()).filter(Boolean)
      await this.saveField('allergies')
    },
  }))
}
