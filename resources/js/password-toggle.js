// Adds a show/hide (eye) button to every password field, on every page, including ones added later.
const EYE = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>'
const EYE_OFF = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-7 0-11-7-11-7a19.8 19.8 0 0 1 5.06-5.94M9.9 4.24A10.9 10.9 0 0 1 12 4c7 0 11 7 11 7a19.7 19.7 0 0 1-3.17 4.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg>'

function enhance(input) {
  if (input.dataset.pwToggle || input.type !== 'password') return
  input.dataset.pwToggle = '1'

  const wrap = document.createElement('div')
  wrap.className = 'pw-wrap'
  // The field's own spacing moves to the wrapper so the eye stays centred on the field itself.
  const cs = getComputedStyle(input)
  wrap.style.margin = cs.margin
  input.style.margin = '0'
  input.parentNode.insertBefore(wrap, input)
  wrap.appendChild(input)
  input.style.paddingRight = '2.75rem'

  const btn = document.createElement('button')
  btn.type = 'button'
  btn.className = 'pw-eye'
  btn.innerHTML = EYE
  btn.setAttribute('aria-label', 'Show password')
  btn.setAttribute('aria-pressed', 'false')
  btn.addEventListener('click', () => {
    const show = input.type === 'password'
    input.type = show ? 'text' : 'password'
    btn.innerHTML = show ? EYE_OFF : EYE
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password')
    btn.setAttribute('aria-pressed', String(show))
    input.focus()
  })
  wrap.appendChild(btn)

  // Never leave a typed password visible once the form is sent.
  input.form?.addEventListener('submit', () => { if (input.type === 'text') input.type = 'password' })
}

const scan = (root = document) => root.querySelectorAll('input[type="password"]').forEach(enhance)

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => scan())
else scan()
new MutationObserver((ms) => ms.forEach((m) => m.addedNodes.forEach((n) => n.nodeType === 1 && (n.matches?.('input[type="password"]') ? enhance(n) : scan(n)))))
  .observe(document.documentElement, { childList: true, subtree: true })
