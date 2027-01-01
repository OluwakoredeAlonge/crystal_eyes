import { api } from '../api'

const store = (Alpine) => Alpine.store('emr')

/** The owner's staff screen: add people, edit them, switch accounts off or on, reset passwords. */
export function registerStaff(Alpine) {
  const run = (fn, msg) => store(Alpine).run(fn, msg)
  const notify = (m) => store(Alpine).notify(m)

  Alpine.data('staffPage', () => ({
    staff: [], roles: [], groups: [], loading: true, q: '',
    modal: null, f: { permissions: [] }, errors: [], busy: false, target: null, cred: null, copied: false,

    async init() {
      await this.load()
      if (new URLSearchParams(location.search).get('new')) this.openForm(null)
    },
    async load() {
      const r = await run(() => api('GET', '/api/staff'))
      if (r) { this.staff = r.staff; this.roles = r.roles; this.groups = r.groups }
      this.loading = false
    },
    get rows() {
      const q = this.q.trim().toLowerCase()
      return this.staff.filter((u) => !q || u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q))
    },
    roleLabel(r) { return this.roles.find((x) => x.value === r)?.label || r },
    statusOf(u) { return !u.isActive ? ['Switched off', 'b-bad'] : u.mustChangePassword ? ['Has not signed in yet', 'b-warn'] : ['Active', 'b-ok'] },

    openForm(u) {
      this.errors = []
      this.f = u ? { id: u.id, name: u.name, email: u.email, role: u.role, title: u.title || '', isOwner: u.isOwner, permissions: [...u.permissions] }
        : { name: '', email: '', role: 'nurse', title: '', permissions: [] }
      this.modal = 'form'
    },
    has(n) { return this.f.permissions.includes(n) },
    flip(n) { const i = this.f.permissions.indexOf(n); i >= 0 ? this.f.permissions.splice(i, 1) : this.f.permissions.push(n) },
    get showPermissions() { return !this.f.isOwner && this.f.role !== 'admin' },
    async save() {
      this.busy = true; this.errors = []
      const body = { name: this.f.name, email: this.f.email, role: this.f.role, title: this.f.title || null }
      if (this.showPermissions) body.permissions = this.f.permissions
      try {
        if (this.f.id) {
          await api('PATCH', `/api/staff/${this.f.id}`, body)
          notify('Changes saved'); this.modal = null
        } else {
          const r = await api('POST', '/api/staff', body)
          this.modal = null; this.showCredentials(r.user, r.temporaryPassword, true)
        }
        await this.load()
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },

    confirmReset(u) { this.target = u; this.modal = 'reset' },
    async reset() {
      this.busy = true
      const r = await run(() => api('POST', `/api/staff/${this.target.id}/reset-password`))
      this.busy = false
      if (r) { this.modal = null; this.showCredentials(r.user, r.temporaryPassword, false); this.load() }
    },
    showCredentials(user, password, created) { this.cred = { user, password, created }; this.copied = false; this.modal = 'cred' },
    async copy() {
      try { await navigator.clipboard.writeText(this.cred.password); this.copied = true } catch { this.copied = false; notify('Copy it by hand: select the password and press Ctrl+C') }
    },

    async toggleActive(u) {
      const r = await run(() => api('PATCH', `/api/staff/${u.id}`, { name: u.name, email: u.email, role: u.role, title: u.title, is_active: !u.isActive }),
        u.isActive ? `${u.name} has been switched off and signed out` : `${u.name} can sign in again`)
      if (r) this.load()
    },
  }))
}
