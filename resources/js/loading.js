// Every button that starts work shows a spinner until the work finishes, and ignores clicks meanwhile (no double submits).
//
// - API calls: the button that was just clicked is marked busy for as long as the request it triggered is in flight.
// - Native forms (sign in, sign out, profile) and links styled as buttons: marked busy as soon as they navigate.
const SELECTOR = 'button, a.btn, [role="button"], input[type="submit"]'
const CLAIM_WINDOW_MS = 600 // a request started this soon after a click belongs to that click
let last = { el: null, at: 0 }

function mark(el) {
  el._busy = (el._busy || 0) + 1
  el.classList.add('is-loading')
  el.setAttribute('aria-busy', 'true')
}

function unmark(el) {
  el._busy = Math.max(0, (el._busy || 1) - 1)
  // Short grace period so chained requests (save, then reload) don't flicker the spinner off and on.
  setTimeout(() => {
    if (!el._busy) {
      el.classList.remove('is-loading')
      el.removeAttribute('aria-busy')
    }
  }, 120)
}

document.addEventListener('click', (e) => {
  const el = e.target.closest?.(SELECTOR)
  if (!el) return
  if (el.classList.contains('is-loading')) { e.preventDefault(); e.stopImmediatePropagation(); return }
  last = { el, at: Date.now() }
  // A link that leaves the page: show progress until the next page arrives.
  if (el.tagName === 'A' && el.href && !el.hash && el.target !== '_blank' && !el.hasAttribute('download') && !e.defaultPrevented && !e.ctrlKey && !e.metaKey) {
    setTimeout(() => { if (!e.defaultPrevented) mark(el) }, 0)
  }
}, true)

document.addEventListener('submit', (e) => {
  if (e.defaultPrevented) return
  const f = e.target
  const btn = e.submitter || f.querySelector('button[type="submit"], button:not([type]), input[type="submit"]')
  if (btn) setTimeout(() => mark(btn), 0) // after the browser has read the button's value
}, true)

// Coming back via the browser's back button restores the page from cache: clear any spinner left on it.
window.addEventListener('pageshow', () => document.querySelectorAll('.is-loading').forEach((el) => { el._busy = 0; el.classList.remove('is-loading'); el.removeAttribute('aria-busy') }))

/** Called by api(): returns a function that ends the spinner. Quiet requests (autosave, polling) never spin a button. */
export function trackRequest(quiet) {
  const el = !quiet && last.el && last.el.isConnected && Date.now() - last.at < CLAIM_WINDOW_MS ? last.el : null
  if (!el) return () => {}
  mark(el)
  let done = false

  return () => { if (!done) { done = true; unmark(el) } }
}
