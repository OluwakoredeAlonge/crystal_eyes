// Tooltips for the sidebar: hover or keyboard-focus any item that has data-tip. A single floating element, so it is never clipped
// by the scrolling sidebar.
let tip
let current

function ensure() {
  if (tip) return tip
  tip = document.createElement('div')
  tip.id = 'app-tooltip'
  tip.setAttribute('role', 'tooltip')
  document.body.appendChild(tip)
  return tip
}

function show(el) {
  const text = el.getAttribute('data-tip')
  if (!text) return
  current = el
  const t = ensure()
  t.textContent = text
  t.classList.add('on')
  const r = el.getBoundingClientRect()
  const h = t.offsetHeight
  t.style.left = Math.round(r.right + 10) + 'px'
  t.style.top = Math.round(Math.max(8, Math.min(window.innerHeight - h - 8, r.top + r.height / 2 - h / 2))) + 'px'
  el.setAttribute('aria-describedby', 'app-tooltip')
}

function hide() {
  tip?.classList.remove('on')
  current?.removeAttribute('aria-describedby')
  current = null
}

document.addEventListener('mouseover', (e) => { const el = e.target.closest?.('[data-tip]'); if (el && el !== current) show(el); else if (!el) hide() })
document.addEventListener('focusin', (e) => { const el = e.target.closest?.('[data-tip]'); if (el) show(el) })
document.addEventListener('focusout', hide)
document.addEventListener('mouseleave', hide)
document.addEventListener('click', hide, true)
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') hide() })
document.addEventListener('scroll', hide, true)
