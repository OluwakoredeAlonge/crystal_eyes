import { trackRequest } from './loading'

// Thin fetch wrapper for the same-origin JSON API (session cookie + CSRF token).
export class ApiError extends Error {
  constructor(status, body) {
    super(body?.message || `Request failed (${status})`)
    this.status = status
    this.errors = body?.errors || {}
  }

  /** First validation message, or the general message. */
  get summary() {
    const first = Object.values(this.errors)[0]
    return Array.isArray(first) ? first[0] : this.message
  }

  get all() {
    const list = Object.values(this.errors).flat()
    return list.length ? list : [this.message]
  }
}

export async function api(method, path, body, opts = {}) {
  const finish = trackRequest(opts.quiet)
  try {
    return await request(method, path, body)
  } finally {
    finish()
  }
}

async function request(method, path, body) {
  const res = await fetch(window.url(path), {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  })
  // Session expired: go back to the login page instead of showing a broken screen.
  if (res.status === 401 || res.status === 419) {
    window.location.href = window.url('/login')
    throw new ApiError(res.status, { message: 'Session expired' })
  }
  const data = await res.json().catch(() => null)
  if (!res.ok) throw new ApiError(res.status, data)
  return data
}

window.api = api
window.ApiError = ApiError
