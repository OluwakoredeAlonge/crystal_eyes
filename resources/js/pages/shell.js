import { api } from '../api'

/** Sidebar (live queue counts) and the top bar (clock + patient search). */
export function registerShell(Alpine) {
  // The owner's Overview page: a card per menu, with live numbers from /api/overview.
  Alpine.data('overviewPage', (texts = []) => ({
    cards: {}, loading: true, q: '',
    async init() {
      try { this.cards = (await api('GET', '/api/overview')).cards } catch { /* the cards still work as links */ }
      this.loading = false
    },
    stats(k) { return this.cards[k]?.stats || [] },
    badge(k) { return this.cards[k]?.badge || 0 },
    match(text) { const q = this.q.trim().toLowerCase(); return !q || text.toLowerCase().includes(q) },
    anyIn(list) { return list.some((t) => this.match(t)) },
    get none() { return !!this.q.trim() && !this.anyIn(texts) },
  }))


  Alpine.data('shellNav', () => ({
    waiting: 0,
    ready: 0,
    init() {
      this.refresh()
      setInterval(() => !document.hidden && this.refresh(), 30000)
    },
    async refresh() {
      try {
        const { visits } = await api('GET', '/api/dashboard', undefined, { quiet: true })
        this.waiting = visits.filter((v) => ['waiting', 'triage'].includes(v.status)).length
        this.ready = visits.filter((v) => v.status === 'ready').length
      } catch { /* badges are best-effort */ }
    },
  }))

  Alpine.data('topSearch', () => ({
    q: '',
    hits: [],
    now: '',
    _t: null,
    init() {
      const tick = () => (this.now = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) + ' · ' + new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }))
      tick()
      setInterval(tick, 30000)
      this.$watch('q', () => this.search())
    },
    search() {
      clearTimeout(this._t)
      if (this.q.trim().length < 2) { this.hits = []; return }
      this._t = setTimeout(async () => {
        try { this.hits = (await api('GET', `/api/patients?limit=6&q=${encodeURIComponent(this.q.trim())}`)).data } catch { this.hits = [] }
      }, 250)
    },
  }))
}
