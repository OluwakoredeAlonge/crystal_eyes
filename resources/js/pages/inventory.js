import { api } from '../api'

const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms) } }
const store = (Alpine) => Alpine.store('emr')
const qs = (o) => Object.entries(o).filter(([, v]) => v !== '' && v != null).map(([k, v]) => `${k}=${encodeURIComponent(v)}`).join('&')
const round2 = (n) => Math.round((Number(n) || 0) * 100) / 100

window.can = (k) => (window.EMR.can || []).includes(k)
window.money = (n) => window.EMR.inv.currency + Number(n || 0).toLocaleString('en-NG', { minimumFractionDigits: 0, maximumFractionDigits: 2 })
window.qty = (n) => Number(n || 0).toLocaleString('en-NG', { maximumFractionDigits: 2 })
window.fmtDateTime = (d) => (d ? `${fmtDate(d)} ${fmtTime(d)}` : '—')
window.methodLabel = (m) => window.EMR.inv.methods[m] || (m ? m[0].toUpperCase() + m.slice(1) : '')
window.categoryLabel = (c) => window.EMR.inv.categories[c] || c
const today = () => window.EMR.today
const monthStart = () => today().slice(0, 8) + '01'
const daysAgo = (n) => { const d = new Date(today() + 'T00:00:00'); d.setDate(d.getDate() - n); return d.toLocaleDateString('en-CA') }

export function registerInventory(Alpine) {
  const run = (fn, msg) => store(Alpine).run(fn, msg)
  const notify = (m) => store(Alpine).notify(m)

  // ------------------------------------------------------------------ overview
  Alpine.data('invOverview', () => ({
    d: null, loading: true,
    async init() { this.d = await run(() => api('GET', '/api/inventory/overview')); this.loading = false },
  }))

  // ------------------------------------------------------------------ items
  Alpine.data('invItems', () => ({
    rows: [], summary: {}, meta: { current_page: 1, last_page: 1 }, loading: true,
    q: '', category: '', stock: '', active: '1',
    modal: null, f: {}, errors: [], busy: false, vendors: [], target: null, adj: {}, wo: {}, batches: [],
    init() {
      this.load()
      if (new URLSearchParams(location.search).get('new') && can('manage_items')) this.openForm(null)
      this.$watch('q', debounce(() => this.load(1)))
      ;['category', 'stock', 'active'].forEach((k) => this.$watch(k, () => this.load(1)))
    },
    async load(page = 1) {
      const r = await run(() => api('GET', '/api/inventory/items?' + qs({ page, q: this.q, category: this.category, stock: this.stock, active: this.active })))
      if (r) { this.rows = r.data; this.summary = r.summary; this.meta = r.meta }
      this.loading = false
    },
    async openForm(item) {
      this.errors = []
      if (!this.vendors.length && (can('manage_vendors') || can('manage_orders'))) this.vendors = (await run(() => api('GET', '/api/inventory/vendors')))?.data || []
      this.f = item
        ? { id: item.id, name: item.name, category: item.category, unit: item.unit, description: item.description || '', barcode: item.barcode || '', price: item.price, cost_price: item.costPrice ?? '', low_stock_threshold: item.customThreshold ?? '', reorder_quantity: item.reorderQuantity ?? '', default_vendor_id: item.defaultVendorId || '', is_dispensable: item.isDispensable, is_active: item.isActive }
        : { name: '', category: 'medication', unit: 'bottle', description: '', barcode: '', price: '', cost_price: '', low_stock_threshold: '', reorder_quantity: '', default_vendor_id: '', is_dispensable: false, is_active: true, openingStock: '', openingBatch: '', openingExpiry: '' }
      this.modal = 'form'
    },
    async save() {
      this.busy = true; this.errors = []
      const body = { ...this.f }
      for (const k of ['barcode', 'cost_price', 'low_stock_threshold', 'reorder_quantity', 'default_vendor_id', 'description', 'openingBatch', 'openingExpiry']) if (body[k] === '') body[k] = null
      try {
        if (this.f.id) await api('PATCH', `/api/inventory/items/${this.f.id}`, body)
        else await api('POST', '/api/inventory/items', { ...body, openingStock: body.openingStock || 0 })
        notify(this.f.id ? 'Item updated' : 'Item added'); this.modal = null; this.load(this.meta.current_page)
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    async openBatches(item) {
      const r = await run(() => api('GET', `/api/inventory/items/${item.id}/batches`))
      if (r) { this.target = item; this.batches = r.data; this.modal = 'batches' }
    },
    openAdjust(item) { this.target = item; this.adj = { type: can('stock_adjustments') ? 'add' : 'remove', quantity: '', reason: '' }; this.errors = []; this.modal = 'adjust' },
    async saveAdjust() {
      this.busy = true; this.errors = []
      try {
        await api('POST', `/api/inventory/items/${this.target.id}/adjust`, { ...this.adj, quantity: Number(this.adj.quantity) })
        notify('Stock updated'); this.modal = null; this.load(this.meta.current_page)
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    openWriteOff(item) { this.target = item; this.wo = { quantity: '', reason: 'broken', note: '' }; this.errors = []; this.modal = 'writeoff' },
    async saveWriteOff() {
      this.busy = true; this.errors = []
      try {
        await api('POST', `/api/inventory/items/${this.target.id}/write-off`, { ...this.wo, quantity: Number(this.wo.quantity) })
        notify('Written off'); this.modal = null; this.load(this.meta.current_page)
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    async deactivate(item) {
      if (!confirm(`Switch off "${item.name}"? It stops appearing for sale and ordering, but its history is kept.`)) return
      if (await run(() => api('DELETE', `/api/inventory/items/${item.id}`), 'Item switched off')) this.load(this.meta.current_page)
    },
  }))

  // ------------------------------------------------------------------ daily stock report (automatic: nothing is typed in)
  const PERIODS = [['Today', 0, 0], ['Yesterday', 1, 1], ['Last 7 days', 6, 0], ['Last 30 days', 29, 0]]
  Alpine.data('dailyStock', () => ({
    from: daysAgo(6), to: today(), category: '', q: '', moved: false, d: null, loading: true, page: 1, size: 40, periods: PERIODS, errors: [],
    init() {
      this.load()
      ;['from', 'to', 'category', 'moved'].forEach((k) => this.$watch(k, () => { this.page = 1; if (k !== 'moved') this.load() }))
      this.$watch('q', debounce(() => { this.page = 1; this.load() }))
    },
    async load() {
      if (!this.from || !this.to) return
      this.errors = []
      try {
        this.d = await api('GET', '/api/inventory/daily-stock?' + qs({ from: this.from, to: this.to, category: this.category, q: this.q }))
      } catch (e) { this.errors = e.all || [e.message] }
      this.loading = false
    },
    pick(p) { this.to = daysAgo(p[2]); this.from = daysAgo(p[1]) },
    isPick(p) { const hit = this.periods.find((x) => this.from === daysAgo(x[1]) && this.to === daysAgo(x[2])); return hit === p },
    get rows() { return (this.d?.rows || []).filter((r) => !this.moved || r.received || r.sold || r.returned || r.writtenOff || r.adjusted) },
    get pmeta() { return { current_page: this.page, last_page: Math.max(1, Math.ceil(this.rows.length / this.size)), total: this.rows.length } },
    get pageRows() {
      if (this.page > this.pmeta.last_page) this.page = this.pmeta.last_page
      return this.rows.slice((this.page - 1) * this.size, this.page * this.size)
    },
    get label() { return this.from === this.to ? fmtDate(this.from) : fmtDate(this.from) + ' to ' + fmtDate(this.to) },
  }))

  // ------------------------------------------------------------------ profit and the value of the shelf, in one place
  Alpine.data('profitStock', () => ({
    tab: 'profit', from: monthStart(), to: today(), d: null, loading: true, errors: [], by: 'products', pq: '', ppage: 1, psize: 12,
    vrows: [], vmeta: { current_page: 1, last_page: 1, total: 0 }, vq: '', vcat: '', vsort: 'costValue', vdir: 'desc',
    init() {
      this.load()
      ;['from', 'to'].forEach((k) => this.$watch(k, () => { this.ppage = 1; this.load() }))
      this.$watch('pq', () => { this.ppage = 1 })
      this.$watch('vq', debounce(() => this.loadValuation(1)))
      this.$watch('vcat', () => this.loadValuation(1))
      if (location.hash === '#stock') this.tab = 'stock'
      this.$watch('tab', (t) => { history.replaceState(null, '', t === 'stock' ? '#stock' : location.pathname); if (t === 'stock' && !this.vrows.length) this.loadValuation(1) })
    },
    async load() {
      if (!this.from || !this.to) return
      this.errors = []
      try { this.d = await api('GET', '/api/inventory/profit?' + qs({ from: this.from, to: this.to })) } catch (e) { this.errors = e.all || [e.message] }
      this.loading = false
      this.loadValuation(1)
    },
    async loadValuation(page = 1) {
      try {
        const r = await api('GET', '/api/inventory/stock-valuation?' + qs({ from: this.from, to: this.to, q: this.vq, category: this.vcat, sort: this.vsort, dir: this.vdir, page }))
        this.vrows = r.data; this.vmeta = r.meta
      } catch { /* the summary above still works */ }
    },
    sortBy(k) { this.vdir = this.vsort === k && this.vdir === 'desc' ? 'asc' : 'desc'; this.vsort = k; this.loadValuation(1) },
    arrow(k) { return this.vsort === k ? (this.vdir === 'desc' ? ' ↓' : ' ↑') : '' },
    periods: [['Today', () => [today(), today()]], ['Last 7 days', () => [daysAgo(6), today()]], ['Last 30 days', () => [daysAgo(29), today()]], ['This month', () => [monthStart(), today()]], ['This year', () => [today().slice(0, 4) + '-01-01', today()]]],
    pick(p) { [this.from, this.to] = p[1]() },
    isPick(p) { const hit = this.periods.find((x) => { const [f, t] = x[1](); return this.from === f && this.to === t }); return hit === p },
    get p() { return this.d?.profit || {} },
    get s() { return this.d?.stock || {} },
    get list() {
      const q = this.pq.trim().toLowerCase()
      const src = this.by === 'products' ? (this.d?.products || []) : (this.d?.categories || [])
      return src.filter((r) => !q || (r.name || categoryLabel(r.category)).toLowerCase().includes(q))
    },
    get pmeta() { return { current_page: this.ppage, last_page: Math.max(1, Math.ceil(this.list.length / this.psize)), total: this.list.length } },
    get listPage() { if (this.ppage > this.pmeta.last_page) this.ppage = this.pmeta.last_page; return this.list.slice((this.ppage - 1) * this.psize, this.ppage * this.psize) },
    get maxDay() { return Math.max(1, ...(this.d?.days || []).map((x) => x.revenue)) },
    pct(n) { return n == null ? '–' : n + '%' },
    share(v) { const t = this.s.costValue || 0; return t > 0 ? Math.round((v / t) * 100) : 0 },
    setBy(v) { this.by = v; this.ppage = 1 },
  }))

  // ------------------------------------------------------------------ stock movements
  Alpine.data('invMovements', () => ({
    rows: [], meta: { current_page: 1, last_page: 1 }, summary: { in: 0, out: 0 }, types: {}, loading: true,
    q: '', type: '', from: daysAgo(30), to: today(),
    init() {
      this.load()
      this.$watch('q', debounce(() => this.load(1)))
      ;['type', 'from', 'to'].forEach((k) => this.$watch(k, () => this.load(1)))
    },
    async load(page = 1) {
      const r = await run(() => api('GET', '/api/inventory/movements?' + qs({ page, q: this.q, type: this.type, from: this.from, to: this.to })))
      if (r) { this.rows = r.data; this.meta = r.meta; this.summary = r.summary; this.types = r.types }
      this.loading = false
    },
    typeClass(t) { return { receipt: 'b-ok', opening: 'b-ok', sale: 'b-brand', return: 'b-brand', write_off: 'b-bad', adjustment: 'b-warn', count: 'b-warn' }[t] || '' },
  }))

  // ------------------------------------------------------------------ sales history
  Alpine.data('invSales', () => ({
    rows: [], meta: { current_page: 1, last_page: 1 }, summary: { byMethod: {} }, sellers: [], loading: true,
    q: '', status: '', method: '', user_id: '', from: daysAgo(7), to: today(),
    sale: null, refunding: false, rf: { qty: {}, method: 'cash', reason: '', restock: true }, errors: [], busy: false,
    init() {
      this.load()
      this.$watch('q', debounce(() => this.load(1)))
      ;['status', 'method', 'user_id', 'from', 'to'].forEach((k) => this.$watch(k, () => this.load(1)))
    },
    get filters() { return { q: this.q, status: this.status, method: this.method, user_id: this.user_id, from: this.from, to: this.to } },
    get exportUrl() { return url('/api/inventory/sales/export?' + qs(this.filters)) },
    async load(page = 1) {
      const r = await run(() => api('GET', '/api/inventory/sales?' + qs({ page, ...this.filters })))
      if (r) { this.rows = r.data; this.meta = r.meta; this.summary = r.summary; this.sellers = r.sellers }
      this.loading = false
    },
    preset(n) { this.from = daysAgo(n); this.to = today() },
    statusClass(s) { return s === 'refunded' ? 'b-bad' : s === 'partially_refunded' ? 'b-warn' : 'b-ok' },
    statusText(s) { return { completed: 'Completed', partially_refunded: 'Part refunded', refunded: 'Refunded' }[s] || s },
    async open(s) {
      const r = await run(() => api('GET', `/api/inventory/sales/${s.id}`))
      if (r) { this.sale = r.data; this.refunding = false; this.errors = [] }
    },
    receipt(s) { window.open(url(`/inventory/sales/${s.id}/receipt`), '_blank', 'width=420,height=700') },
    startRefund() { this.refunding = true; this.rf = { qty: {}, method: this.sale.payments[0]?.method || 'cash', reason: '', restock: true }; this.errors = [] },
    get refundTotal() {
      if (!this.sale) return 0
      const share = this.sale.subtotal > 0 ? 1 - this.sale.discount / this.sale.subtotal : 1
      return round2(this.sale.lines.reduce((a, l) => a + (Number(this.rf.qty[l.id]) || 0) * l.unitPrice * share, 0))
    },
    async submitRefund() {
      const lines = this.sale.lines.map((l) => ({ sale_item_id: l.id, quantity: Number(this.rf.qty[l.id]) || 0 })).filter((l) => l.quantity > 0)
      if (!lines.length) { this.errors = ['Enter how many of at least one item are coming back.']; return }
      this.busy = true; this.errors = []
      try {
        const r = await api('POST', `/api/inventory/sales/${this.sale.id}/refund`, { lines, method: this.rf.method, reason: this.rf.reason, restock: this.rf.restock })
        this.sale = r.data; this.refunding = false; notify('Return recorded'); this.load(this.meta.current_page)
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
  }))

  // ------------------------------------------------------------------ new sale (point of sale + dispensing)
  Alpine.data('saleNew', (visitId) => ({
    q: '', items: [], cat: 'all', itemsLoading: true, scanNote: '', flashId: null, cart: [], discount: '', payments: [{ method: 'cash', amount: '', reference: '' }], customer: '', patient: null,
    pq: '', phits: [], rx: null, done: null, errors: [], busy: false, loading: !!visitId,
    async init() {
      if (can('make_sales')) this.loadItems()
      this.$watch('pq', debounce(async () => {
        if (this.pq.trim().length < 2) { this.phits = []; return }
        try { this.phits = (await api('GET', `/api/patients?limit=6&q=${encodeURIComponent(this.pq.trim())}`)).data } catch { this.phits = [] }
      }))
      if (visitId) await this.loadRx()
    },
    // Every product is shown up front as a tile (like a till): tapping one adds it, and the tile shows how many are in the basket.
    async loadItems() {
      this.items = (await run(() => api('GET', '/api/inventory/items/lookup?all=1')))?.data || []
      this.itemsLoading = false
    },
    get categories() { return [...new Set(this.items.map((i) => i.category))].map((c) => ({ key: c, label: categoryLabel(c) })) },
    get tiles() {
      const q = this.q.trim().toLowerCase()
      return this.items.filter((i) => (this.cat === 'all' || i.category === this.cat)
        && (!q || i.name.toLowerCase().includes(q) || (i.barcode || '').toLowerCase() === q || (i.code || '').toLowerCase().includes(q)))
    },
    countOf(item) { return this.cart.find((l) => l.itemId === item.id)?.quantity || 0 },
    left(item) { return round2((item.availableQuantity ?? 0) - Number(this.countOf(item))) },
    tileState(item) {
      if ((item.availableQuantity ?? 0) <= 0) return item.stockQuantity > 0 ? 'Expired: cannot be sold' : 'Out of stock'
      const left = this.left(item)
      if (left <= 0) return 'All in the basket'
      return left <= (item.lowStockThreshold ?? 0) ? qty(left) + ' left' : qty(left) + ' in stock'
    },
    tap(item) {
      if ((item.availableQuantity ?? 0) <= 0) { this.scanNote = `${item.name}: ${this.tileState(item).toLowerCase()}`; return }
      if (this.left(item) <= 0) { this.scanNote = `Only ${qty(item.availableQuantity)} ${item.unit}(s) of ${item.name} in stock`; this.pulse(item); return }
      this.scanNote = ''
      this.add(item)
      this.pulse(item)
    },
    pulse(item) { this.flashId = item.id; setTimeout(() => { if (this.flashId === item.id) this.flashId = null }, 260) },
    // Enter in the search box (a barcode scanner types the number and presses Enter): add the exact match, or the only match.
    scan() {
      const q = this.q.trim().toLowerCase()
      if (!q) return
      const hit = this.items.find((i) => (i.barcode || '').toLowerCase() === q || (i.code || '').toLowerCase() === q) || (this.tiles.length === 1 ? this.tiles[0] : null)
      if (!hit) { this.scanNote = this.tiles.length ? 'Several products match: tap the one you want.' : `Nothing matches "${this.q.trim()}"`; return }
      this.tap(hit); this.q = ''
    },
    step(l, d) {
      const n = round2((Number(l.quantity) || 0) + d)
      if (n <= 0) { this.cart.splice(this.cart.indexOf(l), 1); return }
      l.quantity = Math.min(n, l.stock)
    },
    async loadRx() {
      const r = await run(() => api('GET', `/api/inventory/dispensing/${visitId}`))
      if (r) { this.rx = r.data; this.patient = r.data.patient }
      this.loading = false
    },
    get canSell() { return can('make_sales') },
    get canDiscount() { return can('give_discounts') },
    get subtotal() { return round2(this.cart.reduce((a, l) => a + l.price * (Number(l.quantity) || 0), 0)) },
    get total() { return round2(Math.max(0, this.subtotal - (Number(this.discount) || 0))) },
    get tendered() { return round2(this.payments.reduce((a, p) => a + (Number(p.amount) || 0), 0)) },
    get change() { return round2(this.tendered - this.total) },
    get cashIn() { return round2(this.payments.filter((p) => p.method === 'cash').reduce((a, p) => a + (Number(p.amount) || 0), 0)) },
    get ready() { return this.cart.length && this.total >= 0 && this.tendered + 0.001 >= this.total && (this.change <= this.cashIn + 0.001) && !this.busy },
    add(item, extra = {}) {
      const ex = this.cart.find((l) => l.itemId === item.id)
      if (ex) { if (!extra.orderId && ex.quantity < ex.stock) ex.quantity++; return }
      this.cart.push({ itemId: item.id, name: item.name, unit: item.unit, price: item.price, stock: item.availableQuantity ?? item.stockQuantity ?? item.stock, quantity: 1, orderId: extra.orderId || null })
    },
    remove(i) { this.cart.splice(i, 1) },
    clamp(l) { l.quantity = Math.max(0.01, Math.min(Number(l.quantity) || 1, l.stock)) },
    pickMatch(m, match) { if (this.cart.some((l) => l.orderId === m.id)) return; this.add(match, { orderId: m.id }) },
    inCart(m) { return this.cart.find((l) => l.orderId === m.id) },
    pickPatient(p) { this.patient = p; this.pq = ''; this.phits = [] },
    addPay() { this.payments.push({ method: 'transfer', amount: '', reference: '' }) },
    payRest(p) { const others = this.payments.filter((x) => x !== p).reduce((a, x) => a + (Number(x.amount) || 0), 0); p.amount = round2(Math.max(0, this.total - others)) },
    async submit() {
      this.busy = true; this.errors = []
      const body = {
        items: this.cart.map((l) => ({ item_id: l.itemId, quantity: Number(l.quantity), medication_order_id: l.orderId })),
        discount: Number(this.discount) || 0,
        payments: this.payments.filter((p) => Number(p.amount) > 0).map((p) => ({ method: p.method, amount: Number(p.amount), reference: p.reference || null })),
        patient_id: this.patient?.id || null, visit_id: this.rx?.visitId || null, customer_name: this.patient ? null : this.customer || null,
      }
      try {
        this.done = (await api('POST', '/api/inventory/sales', body)).data
        window.open(url(this.done.receiptUrl), '_blank', 'width=420,height=700')
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    again() { window.location.href = url('/inventory/sales/new') },
  }))

  // ------------------------------------------------------------------ purchase orders + deliveries
  Alpine.data('invOrders', () => ({
    tab: 'orders', rows: [], counts: {}, meta: { current_page: 1, last_page: 1 }, status: '', loading: true, deliveries: [], dmeta: { current_page: 1, last_page: 1 },
    vendors: [], modal: null, f: { lines: [] }, order: null, errors: [], busy: false, iq: '', ihits: [], rcv: null, delivery: null,
    init() {
      this.load(); this.loadDeliveries()
      this.$watch('status', () => this.load(1))
      this.$watch('iq', debounce(async () => {
        if (!this.iq.trim()) { this.ihits = []; return }
        this.ihits = (await run(() => api('GET', `/api/inventory/items/lookup?q=${encodeURIComponent(this.iq.trim())}`)))?.data || []
      }))
    },
    async ensureVendors() { if (!this.vendors.length) this.vendors = ((await run(() => api('GET', '/api/inventory/vendors?active=1')))?.data) || [] },
    async load(page = 1) {
      const r = await run(() => api('GET', '/api/inventory/purchase-orders?' + qs({ page, status: this.status })))
      if (r) { this.rows = r.data; this.meta = r.meta; this.counts = r.counts }
      this.loading = false
    },
    async loadDeliveries(page = 1) {
      const r = await run(() => api('GET', '/api/inventory/receipts?page=' + page))
      if (r) { this.deliveries = r.data; this.dmeta = r.meta }
    },
    statusClass(s) { return { draft: '', ordered: 'b-brand', partial: 'b-warn', received: 'b-ok', cancelled: 'b-bad' }[s] || '' },
    statusText(s) { return { draft: 'Draft', ordered: 'Sent to vendor', partial: 'Part received', received: 'Received', cancelled: 'Cancelled' }[s] || s },
    // ---- raising an order
    async newOrder(vendorId = null) {
      await this.ensureVendors(); this.errors = []; this.iq = ''
      this.f = { id: null, vendor_id: vendorId || this.vendors[0]?.id || '', expected_date: '', notes: '', lines: [] }
      this.modal = 'order'
    },
    async editOrder(o) {
      await this.ensureVendors(); this.errors = []; this.iq = ''
      this.f = { id: o.id, vendor_id: o.vendorId, expected_date: o.expectedDate || '', notes: o.notes || '', lines: o.items.map((l) => ({ item_id: l.itemId, name: l.name, unit: l.unit, quantity: l.quantity, unit_cost: l.unitCost })) }
      this.modal = 'order'
    },
    addLine(lines, item) {
      if (lines.some((l) => l.item_id === item.id)) { this.iq = ''; this.ihits = []; return }
      lines.push({ item_id: item.id, name: item.name, unit: item.unit, quantity: 1, unit_cost: item.costPrice ?? 0, batch_number: '', expiry_date: '' })
      this.iq = ''; this.ihits = []
    },
    lineTotal(lines) { return round2(lines.reduce((a, l) => a + (Number(l.quantity) || 0) * (Number(l.unit_cost) || 0), 0)) },
    async saveOrder(send) {
      this.busy = true; this.errors = []
      const body = { vendor_id: this.f.vendor_id, expected_date: this.f.expected_date || null, notes: this.f.notes || null, send, lines: this.f.lines.map((l) => ({ item_id: l.item_id, quantity: Number(l.quantity), unit_cost: Number(l.unit_cost) })) }
      try {
        const r = this.f.id ? await api('PUT', `/api/inventory/purchase-orders/${this.f.id}`, body) : await api('POST', '/api/inventory/purchase-orders', body)
        notify(send ? 'Order sent to vendor' : 'Draft saved'); this.modal = null; this.load(this.meta.current_page); this.view(r.data.id)
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    async view(id) {
      const r = await run(() => api('GET', `/api/inventory/purchase-orders/${id}`))
      if (r) { this.order = r.data; this.modal = 'detail'; this.errors = [] }
    },
    async act(action, msg) {
      const r = await run(() => api('POST', `/api/inventory/purchase-orders/${this.order.id}/${action}`), msg)
      if (r) { this.order = r.data; this.load(this.meta.current_page) }
    },
    async cancel() { if (confirm('Cancel this order?')) this.act('cancel', 'Order cancelled') },
    // ---- booking in a delivery (against an order or not)
    startReceive(order) {
      this.errors = []; this.iq = ''
      this.rcv = {
        orderId: order?.id || null, vendorId: order?.vendorId || this.vendors[0]?.id || '', received_date: today(), waybill_number: '', due_date: '', note: '', payment_amount: '', payment_method: 'transfer', payment_reference: '',
        lines: order ? order.items.filter((l) => l.remaining > 0).map((l) => ({ item_id: l.itemId, name: l.name, unit: l.unit, quantity: l.remaining, max: l.remaining, unit_cost: l.unitCost, batch_number: '', expiry_date: '' })) : [],
      }
      this.modal = 'receive'
    },
    async startStandalone() { await this.ensureVendors(); this.startReceive(null) },
    async submitReceive() {
      this.busy = true; this.errors = []
      const r = this.rcv
      const body = {
        received_date: r.received_date, waybill_number: r.waybill_number || null, due_date: r.due_date || null, note: r.note || null,
        payment_amount: Number(r.payment_amount) || 0, payment_method: Number(r.payment_amount) > 0 ? r.payment_method : null, payment_reference: r.payment_reference || null,
        lines: r.lines.filter((l) => Number(l.quantity) > 0).map((l) => ({ item_id: l.item_id, quantity: Number(l.quantity), unit_cost: Number(l.unit_cost), batch_number: l.batch_number || null, expiry_date: l.expiry_date || null })),
      }
      try {
        if (r.orderId) { const res = await api('POST', `/api/inventory/purchase-orders/${r.orderId}/receive`, body); this.order = res.data; this.modal = 'detail' }
        else { await api('POST', '/api/inventory/receipts', { ...body, vendor_id: r.vendorId }); this.modal = null }
        notify('Delivery booked in – stock updated'); this.load(this.meta.current_page); this.loadDeliveries()
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    async viewDelivery(id) { const r = await run(() => api('GET', `/api/inventory/receipts/${id}`)); if (r) { this.delivery = r.data; this.modal = 'delivery' } },
  }))

  // ------------------------------------------------------------------ vendors
  Alpine.data('invVendors', () => ({
    rows: [], meta: { current_page: 1, last_page: 1, total: 0 }, lpage: 1, totalOwed: 0, loading: true, q: '', modal: null, f: {}, errors: [], busy: false, acct: null, pay: { amount: '', method: 'transfer', paid_on: today(), reference: '', note: '' },
    init() { this.load(); this.$watch('q', debounce(() => this.load(1))) },
    async load(page = 1) {
      const r = await run(() => api('GET', '/api/inventory/vendors?' + qs({ q: this.q, page })))
      if (r) { this.rows = r.data; this.totalOwed = r.totalOwed; this.meta = r.meta }
      this.loading = false
    },
    // The account history inside the dialog is shown newest first, 10 lines at a time.
    get ledgerRows() { return [...(this.acct?.ledger || [])].reverse().slice((this.lpage - 1) * 10, this.lpage * 10) },
    get lmeta() { const n = this.acct?.ledger.length || 0; return { current_page: this.lpage, last_page: Math.max(1, Math.ceil(n / 10)), total: n } },
    openForm(v) {
      this.errors = []
      this.f = v
        ? { id: v.id, name: v.name, category: v.category || '', contact_person: v.contactPerson || '', phone: v.phone || '', email: v.email || '', address: v.address || '', payment_terms: v.paymentTerms, credit_limit: v.creditLimit || '', bank_name: v.bankName || '', account_number: v.accountNumber || '', account_name: v.accountName || '', notes: v.notes || '', is_active: v.isActive }
        : { name: '', category: '', contact_person: '', phone: '', email: '', address: '', payment_terms: 'net14', credit_limit: '', bank_name: '', account_number: '', account_name: '', notes: '', is_active: true }
      this.modal = 'form'
    },
    async save() {
      this.busy = true; this.errors = []
      const body = { ...this.f }
      for (const k of ['category', 'contact_person', 'email', 'address', 'credit_limit', 'bank_name', 'account_number', 'account_name', 'notes']) if (body[k] === '') body[k] = null
      try {
        if (this.f.id) await api('PATCH', `/api/inventory/vendors/${this.f.id}`, body); else await api('POST', '/api/inventory/vendors', body)
        notify(this.f.id ? 'Vendor updated' : 'Vendor added'); this.modal = null; this.load(this.meta.current_page)
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    async ledger(vendor) {
      const r = await run(() => api('GET', `/api/inventory/vendors/${vendor.id}`))
      if (r) { this.acct = r; this.lpage = 1; this.modal = 'ledger'; this.errors = []; this.pay = { amount: '', method: 'transfer', paid_on: today(), reference: '', note: '' } }
    },
    payAll() { this.pay.amount = this.acct.data.outstanding },
    async submitPay() {
      this.busy = true; this.errors = []
      try {
        this.acct = await api('POST', `/api/inventory/vendors/${this.acct.data.id}/payments`, { ...this.pay, amount: Number(this.pay.amount), reference: this.pay.reference || null, note: this.pay.note || null })
        notify('Payment recorded'); this.pay = { amount: '', method: 'transfer', paid_on: today(), reference: '', note: '' }; this.load()
      } catch (e) { this.errors = e.all || [e.message] } finally { this.busy = false }
    },
    async deactivate(v) { if (confirm(`Switch off ${v.name}? Their history is kept.`) && await run(() => api('DELETE', `/api/inventory/vendors/${v.id}`), 'Vendor switched off')) this.load() },
    termLabel(t) { return window.EMR.inv.terms[t] || t },
  }))

  // ------------------------------------------------------------------ dispensing queue
  Alpine.data('invDispensing', () => ({
    rows: [], meta: { current_page: 1, last_page: 1, total: 0 }, loading: true,
    init() { this.load() },
    async load(page = 1) {
      const r = await run(() => api('GET', '/api/inventory/dispensing?' + qs({ page })))
      if (r) { this.rows = r.data; this.meta = r.meta }
      this.loading = false
    },
    pending(c) { return c.medications.filter((m) => !m.dispensed) },
    go(c) { window.location.href = url('/inventory/sales/new?visit=' + c.visitId) },
  }))

  // ------------------------------------------------------------------ permissions (administrator)
  Alpine.data('invPermissions', () => ({
    groups: [], staff: [], admins: [], sq: '', sel: null, draft: [], loading: true, busy: false,
    get shownStaff() { const q = this.sq.trim().toLowerCase(); return this.staff.filter((u) => !q || u.name.toLowerCase().includes(q) || (u.role || '').toLowerCase().includes(q)) },
    async init() {
      const r = await run(() => api('GET', '/api/inventory/permissions'))
      if (r) { this.groups = r.groups; this.staff = r.staff; this.admins = r.admins; if (r.staff[0]) this.select(r.staff[0]) }
      this.loading = false
    },
    select(u) { this.sel = u; this.draft = [...u.permissions] },
    get dirty() { return this.sel && [...this.draft].sort().join() !== [...this.sel.permissions].sort().join() },
    has(n) { return this.draft.includes(n) },
    flip(n) { const i = this.draft.indexOf(n); i >= 0 ? this.draft.splice(i, 1) : this.draft.push(n) },
    groupOn(g) { return g.items.every((i) => this.has(i.name)) },
    flipGroup(g) { const on = this.groupOn(g); g.items.forEach((i) => { const h = this.has(i.name); if (on && h) this.flip(i.name); else if (!on && !h) this.flip(i.name) }) },
    async save() {
      this.busy = true
      const r = await run(() => api('PUT', `/api/inventory/permissions/${this.sel.id}`, { permissions: this.draft }), `Permissions saved for ${this.sel.name}`)
      if (r) this.sel.permissions = [...r.permissions]
      this.busy = false
    },
    count(u) { return u.permissions.length },
  }))
}
