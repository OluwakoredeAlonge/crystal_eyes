// Shared helpers exposed on window so Alpine expressions in Blade views can call them directly.
const BASE = (document.querySelector('meta[name="base-url"]')?.content || '').replace(/\/$/, '')

window.url = (path) => BASE + path
window.clone = (o) => JSON.parse(JSON.stringify(o))
window.toggle = (arr, o, single) => {
  const i = arr.indexOf(o)
  if (i >= 0) arr.splice(i, 1)
  else { if (single) arr.splice(0); arr.push(o) }
}
window.ageOf = (dob) => Math.floor((Date.now() - new Date(dob).getTime()) / 31557600000)
window.fmtDate = (d) => (d ? new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—')
window.fmtTime = (d) => (d ? new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) : '—')
window.fmtRx = (r) => (r && (r.sph || r.cyl) ? `${r.sph || 'plano'} / ${r.cyl || '—'} × ${r.axis || '—'}` : '—')
window.iopHigh = (v) => Number(v) > 21
window.initials = (n) => (n || '').split(' ').map((w) => w[0]).slice(0, 2).join('')

window.toLogMAR = (va) => {
  const m = /^(\d+)\/(\d+)$/.exec(va || '')
  if (m) return Math.log10(Number(m[2]) / Number(m[1]))
  return { CF: 1.9, HM: 2.3, LP: 2.7, NLP: 3.0 }[va] ?? null
}

const STATUS = {
  scheduled: ['Scheduled', ''], waiting: ['Waiting – triage', 'b-warn'], triage: ['In triage', 'b-brand'], ready: ['Ready for doctor', 'b-ok'],
  'in-consult': ['In consultation', 'b-od'], completed: ['Completed', ''], 'no-show': ['No show', 'b-bad'],
}
window.statusLabel = (s) => STATUS[s]?.[0] ?? s
window.statusClass = (s) => STATUS[s]?.[1] ?? ''
window.prioLabel = (p) => (p === 'emergency' ? '● Emergency' : p === 'urgent' ? '▲ Urgent' : 'Routine')
window.prioClass = (p) => (p === 'emergency' ? 'b-bad' : p === 'urgent' ? 'b-warn' : '')
const ORDER = { emergency: 0, urgent: 1, routine: 2 }
window.sortQueue = (v) => [...v].sort((a, b) => ORDER[a.priority] - ORDER[b.priority] || a.time.localeCompare(b.time))

// Small inline icon set (feather-style paths).
const ICONS = {
  edit: '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
  coins: '<circle cx="8" cy="8" r="6"/><path d="M18.1 10.4A6 6 0 1 1 10.4 18.1M7 6h1v4M16.7 13.9l.7.7-2.8 2.8"/>',
  grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
  eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
  home: '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
  activity: '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
  steth: '<path d="M6 3v6a4 4 0 0 0 8 0V3M10 13v3a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="12" r="2"/>',
  userplus: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
  cal: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
  users: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
  list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
  out: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
  user: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
  search: '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/>',
  alert: '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
  clock: '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
  check: '<path d="M20 6L9 17l-5-5"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  trash: '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
  box: '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/>',
  cart: '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
  truck: '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
  clipboard: '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M9 14l2 2 4-4"/>',
  shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
  pill: '<path d="M10.5 20.5l10-10a4.95 4.95 0 0 0-7-7l-10 10a4.95 4.95 0 0 0 7 7zM8.5 8.5l7 7"/>',
  receipt: '<path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 3 2V2l-3 2-3-2-3 2-3-2-3 2z"/><path d="M8 8h8M8 12h8"/>',
  layers: '<path d="M12 2L2 7l10 5 10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>',
  swap: '<path d="M17 1l4 4-4 4M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4M21 13v2a4 4 0 0 1-4 4H3"/>',
  print: '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
}
window.I = (n, s = 18) => `<svg width="${s}" height="${s}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none">${ICONS[n] || ''}</svg>`

/** Dependency-free SVG line chart. Returns markup for x-html. */
window.trendSvg = function (series, o = {}) {
  const height = o.height || 170, W = 520, P = { l: 38, r: 14, t: 12, b: 28 }
  const xs = [...new Set(series.flatMap((s) => s.points.map((p) => p.x)))].sort()
  const ys = series.flatMap((s) => s.points.map((p) => p.y).filter((v) => v != null))
  if (!xs.length || !ys.length) return '<div class="empty">No recorded values yet</div>'
  const lo = o.yMin ?? Math.min(...ys, o.ref ? o.ref.y : Infinity) - 1, hi = o.yMax ?? Math.max(...ys, o.ref ? o.ref.y : -Infinity) + 1
  const X = (x) => P.l + (xs.length === 1 ? (W - P.l - P.r) / 2 : (xs.indexOf(x) / (xs.length - 1)) * (W - P.l - P.r))
  const Y = (v) => { const t = (v - lo) / (hi - lo || 1); return P.t + (o.invert ? t : 1 - t) * (height - P.t - P.b) }
  let g = ''
  for (const t of [lo, (lo + hi) / 2, hi]) g += `<line x1="${P.l}" x2="${W - P.r}" y1="${Y(t)}" y2="${Y(t)}" stroke="#e1e6ed"/><text x="${P.l - 6}" y="${Y(t) + 4}" font-size="10" text-anchor="end" fill="#6a7788">${Number.isInteger(t) ? t : t.toFixed(1)}</text>`
  if (o.ref) g += `<line x1="${P.l}" x2="${W - P.r}" y1="${Y(o.ref.y)}" y2="${Y(o.ref.y)}" stroke="#b91c1c" stroke-dasharray="4 3"/><text x="${W - P.r}" y="${Y(o.ref.y) - 3}" font-size="10" text-anchor="end" fill="#b91c1c">${o.ref.label}</text>`
  for (const x of xs) g += `<text x="${X(x)}" y="${height - 8}" font-size="10" text-anchor="middle" fill="#6a7788">${new Date(x).toLocaleDateString('en-GB', { month: 'short', year: '2-digit' })}</text>`
  for (const s of series) {
    const pts = s.points.filter((p) => p.y != null)
    g += `<polyline fill="none" stroke="${s.color}" stroke-width="2" points="${pts.map((p) => `${X(p.x)},${Y(p.y)}`).join(' ')}"/>`
    g += pts.map((p) => `<circle cx="${X(p.x)}" cy="${Y(p.y)}" r="3.5" fill="${s.color}"><title>${s.name}: ${Number(p.y.toFixed(2))}</title></circle>`).join('')
  }
  const legend = series.map((s) => `<span style="display:inline-flex;align-items:center;gap:5px;margin:0 8px"><i style="width:10px;height:10px;background:${s.color};border-radius:2px;display:inline-block"></i>${s.name}</span>`).join('')
  return `<svg viewBox="0 0 ${W} ${height}" width="100%" role="img" aria-label="Trend chart">${g}</svg><div style="text-align:center;font-size:12px;color:#6a7788">${legend}</div>`
}

/** Per-eye series of visits for trend charts. */
window.trendSeries = function (visits, pick, lm) {
  const mk = (e, color) => ({ name: e, color, points: visits.map((v) => { const raw = pick(v, e); const y = lm ? toLogMAR(raw) : raw ? Number(raw) : null; return { x: v.date, y: y == null || isNaN(y) ? null : y } }) })
  return [mk('OD', '#1d4ed8'), mk('OS', '#b45309')]
}

/** Blank per-visit data structures the forms bind to (mirrors App\Support\Blank on the server). */
const eyes = (v) => ({ OD: typeof v === 'object' ? { ...v } : v, OS: typeof v === 'object' ? { ...v } : v })
window.emptyTriage = () => ({
  chiefComplaint: '', complaintTags: [], onset: '', duration: '', laterality: '', pain: 0, symptoms: [], redFlags: [], priority: 'routine',
  vitals: { bp: '', pulse: '', temp: '', spo2: '', rbs: '', weight: '' },
  va: eyes({ scDist: '', ccDist: '', ph: '', nearSc: '', nearCc: '' }),
  iop: eyes(''), iopMethod: 'Non-contact (air puff)', iopTime: '',
  pupils: eyes({ size: '', reaction: 'Brisk' }), rapd: 'none', colorVision: eyes('Not tested'), eom: 'Full, no restriction', confrontation: eyes('Full'),
  autoref: eyes({ sph: '', cyl: '', axis: '' }), kerato: eyes({ k1: '', k2: '', axis: '' }), amsler: eyes('Not tested'), notes: '', nurse: '',
})
window.uid = (p = 'id') => `${p}_${Math.random().toString(36).slice(2, 9)}`
