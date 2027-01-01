<x-app-layout title="Sales history">
<div class="flex flex-col gap-4" x-data="invSales()">
  <div class="flex items-center gap-3"><div><h1 class="text-2xl font-bold">Sales history</h1><p class="text-slate-500" x-text="can('view_all_sales') ? 'Every sale made at the clinic.' : 'The sales you have made.'"></p></div><span class="flex-1"></span>
    <a class="btn" x-show="can('view_all_sales')" :href="exportUrl"><span x-html="I('print',16)"></span>Export CSV</a>
    <a class="btn btn-primary" x-show="can('make_sales') || can('dispense_prescriptions')" href="{{ route('inventory.sales.new') }}"><span x-html="I('plus',16)"></span>New sale</a></div>

  <div class="flex flex-wrap items-center gap-2">
    <input class="inp !w-56" placeholder="Receipt no., patient or customer…" x-model="q">
    <label class="text-sm text-slate-500">From</label><input type="date" class="inp !w-40" x-model="from"><label class="text-sm text-slate-500">to</label><input type="date" class="inp !w-40" x-model="to">
    <button class="btn btn-sm" @click="preset(0)">Today</button><button class="btn btn-sm" @click="preset(7)">7 days</button><button class="btn btn-sm" @click="preset(30)">30 days</button>
    <select class="inp !w-40" x-model="status"><option value="">Any status</option><option value="completed">Completed</option><option value="partially_refunded">Part refunded</option><option value="refunded">Refunded</option></select>
    <select class="inp !w-40" x-model="method"><option value="">Any payment</option><template x-for="(l, k) in EMR.inv.methods"><option :value="k" x-text="l"></option></template></select>
    <select class="inp !w-44" x-model="user_id" x-show="sellers.length"><option value="">Everybody</option><template x-for="s in sellers"><option :value="s.id" x-text="s.name"></option></template></select>
  </div>

  <div class="grid gap-3 grid-cols-2 lg:grid-cols-6">
    <div class="card"><div class="text-xs text-slate-500">Sales</div><div class="text-xl font-bold" x-text="summary.count"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Gross</div><div class="text-xl font-bold" x-text="money(summary.gross)"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Discounts</div><div class="text-xl font-bold" x-text="money(summary.discounts)"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Refunds</div><div class="text-xl font-bold text-red-700" x-text="money(summary.refunds)"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Net takings</div><div class="text-xl font-bold text-emerald-700" x-text="money(summary.net)"></div></div>
    <div class="card" x-show="summary.profit !== undefined"><div class="text-xs text-slate-500">Profit</div><div class="text-xl font-bold" x-text="money(summary.profit)"></div></div>
  </div>
  <div class="flex flex-wrap gap-2 text-sm"><template x-for="(v, m) in summary.byMethod"><span class="chip"><span x-text="methodLabel(m)"></span>: <b x-text="money(v)"></b></span></template></div>

  <div class="card overflow-x-auto"><table class="tbl">
    <thead><tr><th>Receipt</th><th>When</th><th>Customer</th><th>Sold by</th><th class="text-right">Items</th><th class="text-right">Total</th><th>Paid by</th><th>Status</th></tr></thead>
    <tbody><template x-for="s in rows" :key="s.id"><tr class="click" @click="open(s)">
      <td class="mono font-bold whitespace-nowrap" x-text="s.number"></td><td class="whitespace-nowrap"><span x-text="fmtDate(s.at)"></span> <span class="text-slate-500 mono" x-text="fmtTime(s.at)"></span></td>
      <td><b x-text="s.customer"></b><div class="text-xs text-slate-500" x-show="s.mrn" x-text="s.mrn"></div></td><td x-text="s.soldBy"></td><td class="text-right" x-text="s.items"></td>
      <td class="text-right"><b x-text="money(s.total)"></b><div class="text-xs text-red-700" x-show="s.refunded" x-text="'−' + money(s.refunded) + ' refunded'"></div><div class="text-xs text-slate-500" x-show="s.discount > 0" x-text="'discount ' + money(s.discount)"></div></td>
      <td class="text-xs"><template x-for="m in s.methods"><span class="chip mini" x-text="methodLabel(m)"></span></template></td>
      <td><span class="badge" :class="statusClass(s.status)" x-text="statusText(s.status)"></span></td></tr></template></tbody></table>
    <div class="empty" x-show="!loading && !rows.length">No sales in this range</div>
    <div class="flex items-center gap-2 mt-3" x-show="meta.last_page > 1" x-cloak>
      <button class="btn btn-sm" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">← Prev</button>
      <span class="text-xs text-slate-500" x-text="`Page ${meta.current_page} of ${meta.last_page}`"></span>
      <button class="btn btn-sm" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next →</button></div></div>

  {{-- order details --}}
  <div class="modal-bg" x-show="sale" x-cloak @click.self="sale=null" @keydown.escape.window="sale=null"><div class="modal" style="max-width:760px" x-show="sale">
    <template x-if="sale"><div>
      <div class="flex items-start gap-3"><div><h2 class="text-lg font-bold"><span class="mono" x-text="sale.number"></span> <span class="badge ml-1" :class="statusClass(sale.status)" x-text="statusText(sale.status)"></span></h2>
        <p class="text-slate-500"><span x-text="fmtDateTime(sale.at)"></span> · sold by <b x-text="sale.soldBy"></b> · <span x-text="sale.customer"></span><span x-show="sale.mrn" x-text="' (' + sale.mrn + ')'"></span></p></div><span class="flex-1"></span>
        <button class="btn btn-sm" x-show="sale.can.reprint" @click="receipt(sale)"><span x-html="I('print',14)"></span>Receipt</button></div>
      <table class="tbl my-3"><thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Price</th><th class="text-right">Total</th><th class="text-right" x-show="!refunding">Returned</th><th class="text-right" x-show="refunding">Return</th></tr></thead><tbody>
        <template x-for="l in sale.lines" :key="l.id"><tr><td x-text="l.name"></td><td class="text-right" x-text="qty(l.quantity)"></td><td class="text-right" x-text="money(l.unitPrice)"></td><td class="text-right" x-text="money(l.total)"></td>
          <td class="text-right" x-show="!refunding" x-text="l.returned ? qty(l.returned) : '—'"></td>
          <td class="text-right" x-show="refunding"><input class="inp !w-20 text-right" type="number" min="0" :max="l.returnable" step="any" :disabled="!l.returnable" x-model="rf.qty[l.id]" :placeholder="l.returnable ? '0' : '—'"></td></tr></template></tbody>
        <tfoot><tr><td colspan="3" class="text-right text-slate-500">Subtotal</td><td class="text-right" x-text="money(sale.subtotal)"></td><td></td></tr>
          <tr x-show="sale.discount > 0"><td colspan="3" class="text-right text-slate-500">Discount</td><td class="text-right" x-text="'−' + money(sale.discount)"></td><td></td></tr>
          <tr class="font-bold"><td colspan="3" class="text-right">Total</td><td class="text-right" x-text="money(sale.total)"></td><td></td></tr></tfoot></table>
      <div class="flex flex-wrap gap-2 text-sm mb-3"><template x-for="p in sale.payments"><span class="chip"><span x-text="methodLabel(p.method)"></span> <b x-text="money(p.amount)"></b><span class="text-slate-500" x-show="p.reference" x-text="' · ' + p.reference"></span></span></template>
        <span class="chip" x-show="sale.change > 0">Change given <b x-text="money(sale.change)"></b></span><span class="chip" x-show="sale.reprints">Reprinted <b x-text="sale.reprints"></b>×</span></div>

      <div x-show="sale.returns.length" class="mb-3"><h3 class="font-bold mb-1">Returns</h3>
        <template x-for="r in sale.returns" :key="r.id"><div class="text-sm border-t border-slate-100 py-1.5"><b x-text="qty(r.quantity) + ' × ' + r.item"></b> — refunded <b x-text="money(r.refund)"></b> by <span x-text="methodLabel(r.method)"></span>, <span x-text="r.restocked ? 'back in stock' : 'not restocked'"></span>. <span class="text-slate-500" x-text="r.reason + ' · ' + r.by + ' · ' + fmtDateTime(r.at)"></span></div></template></div>

      <div x-show="refunding" class="bg-slate-50 rounded-lg p-3 mb-3 flex flex-col gap-3">
        <div class="alert bad" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
        <div class="grid gap-3 sm:grid-cols-2"><div><label class="lbl">Refund paid by</label><select class="inp" x-model="rf.method"><template x-for="(l, k) in EMR.inv.methods"><option :value="k" x-text="l"></option></template></select></div>
          <div><label class="lbl">Reason</label><input class="inp" x-model="rf.reason" placeholder="Why is it coming back?"></div></div>
        <label class="flex items-center gap-2"><input type="checkbox" x-model="rf.restock"> Put the goods back in stock (untick if damaged or opened)</label>
        <div class="font-bold">Refund due: <span x-text="money(refundTotal)"></span></div></div>

      <div class="flex gap-2 justify-end"><button class="btn" @click="sale=null">Close</button>
        <button class="btn btn-danger" x-show="sale.can.refund && sale.status !== 'refunded' && !refunding" @click="startRefund()">Return / refund</button>
        <button class="btn" x-show="refunding" @click="refunding=false">Back</button><button class="btn btn-danger" x-show="refunding" :disabled="busy || !refundTotal" @click="submitRefund()">Refund <span x-text="money(refundTotal)"></span></button></div>
    </div></template></div></div>
</div>
</x-app-layout>
