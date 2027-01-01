// Friendly handling of pages that have been open so long their session ended (instead of a "Page Expired" screen).

/** A banner across the top of the page. */
export function showBanner(message, tone = 'warn') {
  document.getElementById('session-banner')?.remove()
  const el = document.createElement('div')
  el.id = 'session-banner'
  el.setAttribute('role', 'alert')
  el.className = 'session-banner ' + tone
  el.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg><span></span>'
  el.querySelector('span').textContent = message
  document.body.appendChild(el)
}

let leaving = false

/** The session ended while the app was open: say so, then go to the sign-in page. */
export function sessionEnded(message) {
  if (leaving) return
  leaving = true
  showBanner(message || 'Your session timed out, so we are taking you to sign in again…')
  setTimeout(() => { window.location.href = (window.url ? window.url('/login') : '/login') + '?expired=1' }, 2600)
}

/**
 * Sign-in, set-up and reset pages carry a security token that dies with the session. Refresh the page a little before that
 * happens (or when the tab is brought back after a long absence), unless someone is in the middle of typing a password.
 */
export function keepGuestPageFresh() {
  const minutes = Number(document.querySelector('meta[name="session-lifetime"]')?.content || 120)
  const limit = Math.max(1, minutes - 2) * 60 * 1000
  const openedAt = Date.now()
  let hiddenAt = null

  const typing = () => [...document.querySelectorAll('input[type="password"], input[type="text"], input[type="email"]')].some((i) => i.value)
  const refresh = () => {
    if (typing()) return // the server will bring them back to a fresh page if it has really expired
    showBanner('This page has been open for a while, so we are refreshing it for you…', 'info')
    setTimeout(() => window.location.reload(), 1800)
  }

  setTimeout(refresh, limit)
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) hiddenAt = Date.now()
    else if (Date.now() - openedAt > limit || (hiddenAt && Date.now() - hiddenAt > limit)) refresh()
  })
}
