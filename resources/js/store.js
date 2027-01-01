import { api } from './api'

/** Global UI store: signed-in user (from the server), toasts and the doctor list. */
export function registerStore(Alpine) {
  Alpine.store('emr', {
    user: window.EMR.user,
    today: window.EMR.today,
    toast: '',
    _t: null,
    doctors: [],

    notify(m) {
      this.toast = m
      clearTimeout(this._t)
      this._t = setTimeout(() => (this.toast = ''), 3200)
    },

    /** Run an API call, toasting the first error. Returns undefined on failure. */
    async run(fn, okMessage) {
      try {
        const r = await fn()
        if (okMessage) this.notify(okMessage)
        return r
      } catch (e) {
        if (e?.status !== 401 && e?.status !== 419) this.notify(e?.summary || e?.message || 'Something went wrong')
        return undefined
      }
    },

    async loadDoctors() {
      if (!this.doctors.length) this.doctors = await api('GET', '/api/doctors')
      return this.doctors
    },
  })
}
