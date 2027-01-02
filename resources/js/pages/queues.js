import { api } from '../api'

/** Actions shared by every screen that renders the patient queue table. */
const queueActions = () => ({
  role: window.EMR.user.role,
  userId: window.EMR.user.id,
  visits: [],
  loading: true,
  _poll: null,

  startPolling(load) {
    load.call(this)
    // Queues change as colleagues work, so refresh while the tab is visible.
    this._poll = setInterval(() => !document.hidden && load.call(this), 30000)
  },
  async checkIn(v) {
    if (await Alpine.store('emr').run(() => api('POST', `/api/visits/${v.id}/check-in`), 'Patient checked in')) await this.load()
  },
  async noShow(v) {
    if (await Alpine.store('emr').run(() => api('POST', `/api/visits/${v.id}/no-show`), 'Marked as no-show')) await this.load()
  },
  async callIn(v) {
    const ok = await Alpine.store('emr').run(() => api('POST', `/api/visits/${v.id}/consult/start`))
    if (ok) window.location.href = url(`/consult/${v.id}`)
  },
})

export function registerQueues(Alpine) {
  window.Alpine = Alpine

  Alpine.data('nursingPage', () => ({
    ...queueActions(),
    tab: 'waiting',
    get waiting() { return this.visits.filter((v) => ['waiting', 'triage'].includes(v.status)) },
    get scheduled() { return this.visits.filter((v) => v.status === 'scheduled') },
    get handed() { return this.visits.filter((v) => ['ready', 'in-consult'].includes(v.status)) },
    get done() { return this.visits.filter((v) => v.status === 'completed') },
    get noshow() { return this.visits.filter((v) => v.status === 'no-show') },
    get rows() { return this[this.tab] },
    init() { this.startPolling(this.load) },
    async load() {
      const r = await Alpine.store('emr').run(() => api('GET', `/api/visits?date=${Alpine.store('emr').today}`))
      if (r) this.visits = r.data
      this.loading = false
    },
  }))

  Alpine.data('doctorPage', () => ({
    ...queueActions(),
    tab: 'ready',
    mine: window.EMR.user.role === 'doctor',
    get all() { return this.mine ? this.visits.filter((v) => v.providerId === this.userId) : this.visits },
    get ready() { return this.all.filter((v) => ['ready', 'in-consult'].includes(v.status)) },
    get pre() { return this.all.filter((v) => ['scheduled', 'waiting', 'triage'].includes(v.status)) },
    get done() { return this.all.filter((v) => v.status === 'completed') },
    get rows() { return this[this.tab] },
    init() { this.startPolling(this.load) },
    async load() {
      const r = await Alpine.store('emr').run(() => api('GET', `/api/visits?date=${Alpine.store('emr').today}`))
      if (r) this.visits = r.data
      this.loading = false
    },
  }))

  Alpine.data('dashboardPage', () => ({
    ...queueActions(),
    topDx: [],
    shop: null,
    /** First name, skipping a leading title such as "Dr." or "Nurse". */
    get firstName() { const w = Alpine.store('emr').user.name.split(' ').filter((x) => !/^(dr|nurse|mr|mrs|ms|prof)\.?$/i.test(x)); return w[0] || Alpine.store('emr').user.name },
    get greeting() { const h = new Date().getHours(); return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening' },
    /** The one number this person is most likely here for, by role. */
    get next() {
      if (this.role === 'doctor') return { count: this.n('ready') + this.n('in-consult'), one: 'patient is ready for you.', many: 'patients are ready for you.', none: 'No one is waiting for you. Enjoy the quiet.' }
      if (this.role === 'frontdesk') return { count: this.n('scheduled'), one: 'booked patient has not checked in.', many: 'booked patients have not checked in.', none: 'Everyone booked today has checked in.' }
      return { count: this.n('waiting') + this.n('triage'), one: 'patient is waiting for triage.', many: 'patients are waiting for triage.', none: 'No one is waiting for triage.' }
    },
    get flowLabel() { return this.stages.map((s) => `${s[0]} ${this.n(s[1])}`).join(', ') },
    stages: [['Scheduled', 'scheduled'], ['Waiting', 'waiting'], ['Triage', 'triage'], ['Ready', 'ready'], ['In consult', 'in-consult'], ['Completed', 'completed'], ['No-show', 'no-show']],
    get today() { return this.visits },
    n(s) { return this.visits.filter((v) => v.status === s).length },
        get active() { return this.visits.filter((v) => !['completed', 'no-show'].includes(v.status)) },
    get urgent() { return this.active.filter((v) => v.priority !== 'routine') },
    get homeHref() { return url(this.role === 'doctor' ? '/doctor' : '/nursing') },
    get homeLabel() { return this.role === 'doctor' ? 'consultation room' : 'nursing station' },
    init() { this.startPolling(this.load) },
    async load() {
      const r = await Alpine.store('emr').run(() => api('GET', '/api/dashboard'))
      if (r) { this.visits = r.visits; this.topDx = r.topDx; this.shop = r.shop }
      this.loading = false
    },
  }))
}
