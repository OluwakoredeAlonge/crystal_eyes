// Copy text to the clipboard. The modern API only exists on HTTPS or localhost, and this app is often served over plain http
// (for example http://eye_emr.test), so fall back to the older select-and-copy method. Returns true only if it really copied.
export async function copyText(text) {
  if (window.isSecureContext && navigator.clipboard?.writeText) {
    try { await navigator.clipboard.writeText(text); return true } catch { /* fall through to the older method */ }
  }
  const ta = document.createElement('textarea')
  ta.value = text
  ta.setAttribute('readonly', '')
  ta.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:1px;opacity:0'
  const holder = document.querySelector('.modal-bg:not([style*="display: none"]) .modal') || document.body // stay inside an open dialog so focus is not trapped elsewhere
  holder.appendChild(ta)
  ta.focus()
  ta.select()
  ta.setSelectionRange(0, text.length)
  let ok = false
  try { ok = document.execCommand('copy') } catch { ok = false }
  ta.remove()
  return ok
}
