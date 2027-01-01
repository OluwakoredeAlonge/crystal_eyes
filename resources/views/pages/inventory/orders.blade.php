<x-app-layout title="Purchase orders">
<div class="flex flex-col gap-4" x-data="invOrders()">
  <div class="flex items-center gap-3"><div><h1 class="text-2xl font-bold">Purchase orders</h1><p class="text-slate-500">What has been ordered from vendors, what has arrived, and what is still outstanding.</p></div><span class="flex-1"></span>
    <button class="btn" x-show="can('receive_stock')" @click="startStandalone()"><span x-html="I('truck',16)"></span>Receive without an order</button>
    <button class="btn btn-primary" x-show="can('manage_orders')" @click="newOrder()"><span x-html="I('plus',16)"></span>New order</button></div>

  <div class="tabs"><button class="tab" :class="tab==='orders' && 'on'" @click="tab='orders'">Orders</button><button class="tab" :class="tab==='deliveries' && 'on'" @click="tab='deliveries'">Deliveries received</button></div>

  <div x-show="tab==='orders'" class="flex flex-col gap-3">
    <div class="flex flex-wrap gap-2"><button class="chip" :class="status==='' && 'on'" @click="status=''">All</button>
      <template x-for="s in ['draft','ordered','partial','received','cancelled']"><button class="chip" :class="status===s && 'on'" @click="status=s"><span x-text="statusText(s)"></span> <b x-text="counts[s] || 0"></b></button></template></div>
    <div class="card overflow-x-auto"><table class="tbl">
      <thead><tr><th>Order</th><th>Vendor</th><th>Raised</th><th>Expected</th><th class="text-right">Lines</th><th class="text-right">Value</th><th>Status</th></tr></thead>
      <tbody><template x-for="o in rows" :key="o.id"><tr class="click" @click="view(o.id)"><td class="mono font-bold whitespace-nowrap" x-text="o.number"></td><td x-text="o.vendor"></td>
        <td><span x-text="fmtDate(o.createdAt)"></span><div class="text-xs text-slate-500" x-text="o.createdBy"></div></td><td x-text="fmtDate(o.expectedDate)"></td><td class="text-right" x-text="o.lines"></td><td class="text-right" x-text="money(o.total)"></td>
        <td><span class="badge" :class="statusClass(o.status)" x-text="statusText(o.status)"></span></td></tr></template></tbody></table>
      <div class="empty" x-show="!loading && !rows.length">No orders</div>
      <div class="flex items-center gap-2 mt-3" x-show="meta.last_page > 1" x-cloak><button class="btn btn-sm" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">← Prev</button><span class="text-xs text-slate-500" x-text="`Page ${meta.current_page} of ${meta.last_page}`"></span><button class="btn btn-sm" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next →</button></div></div>
  </div>

  <div x-show="tab==='deliveries'" x-cloak class="card overflow-x-auto"><table class="tbl">
    <thead><tr><th>Delivery</th><th>Date</th><th>Vendor</th><th>Waybill</th><th>Order</th><th class="text-right">Value</th><th>Received by</th></tr></thead>
    <tbody><template x-for="r in deliveries" :key="r.id"><tr class="click" @click="viewDelivery(r.id)"><td class="mono font-bold" x-text="r.number"></td><td x-text="fmtDate(r.date)"></td><td x-text="r.vendor"></td><td x-text="r.waybill || '—'"></td><td class="mono" x-text="r.order || 'No order'"></td><td class="text-right" x-text="money(r.total)"></td><td x-text="r.receivedBy"></td></tr></template></tbody></table>
    <div class="empty" x-show="!deliveries.length">No deliveries yet</div>
    <x-pager meta="dmeta" go="loadDeliveries" /></div>

  {{-- order detail --}}
  <div class="modal-bg" x-show="modal==='detail'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:800px"><template x-if="order"><div>
    <div class="flex items-start gap-3"><div><h2 class="text-lg font-bold"><span class="mono" x-text="order.number"></span> <span class="badge ml-1" :class="statusClass(order.status)" x-text="statusText(order.status)"></span></h2>
      <p class="text-slate-500"><b x-text="order.vendor"></b> · raised <span x-text="fmtDate(order.createdAt)"></span> by <span x-text="order.createdBy"></span><span x-show="order.expectedDate"> · expected <span x-text="fmtDate(order.expectedDate)"></span></span></p></div></div>
    <table class="tbl my-3"><thead><tr><th>Item</th><th class="text-right">Ordered</th><th class="text-right">Received</th><th class="text-right">Still due</th><th class="text-right">Unit cost</th><th class="text-right">Total</th></tr></thead><tbody>
      <template x-for="l in order.items" :key="l.id"><tr><td x-text="l.name"></td><td class="text-right" x-text="qty(l.quantity)"></td><td class="text-right" x-text="qty(l.received)"></td><td class="text-right" :class="l.remaining > 0 && order.status !== 'draft' ? 'font-bold text-amber-700' : ''" x-text="qty(l.remaining)"></td><td class="text-right" x-text="money(l.unitCost)"></td><td class="text-right" x-text="money(l.total)"></td></tr></template></tbody>
      <tfoot><tr class="font-bold"><td colspan="5" class="text-right">Order value</td><td class="text-right" x-text="money(order.total)"></td></tr></tfoot></table>
    <p class="text-sm text-slate-500 mb-2" x-show="order.notes" x-text="order.notes"></p>
    <div x-show="order.receipts.length" class="mb-3"><h3 class="font-bold mb-1">Deliveries against this order</h3><template x-for="r in order.receipts" :key="r.id"><div class="text-sm border-t border-slate-100 py-1.5"><span class="mono font-bold" x-text="r.number"></span> · <span x-text="fmtDate(r.date)"></span> · <b x-text="money(r.total)"></b> · received by <span x-text="r.by"></span></div></template></div>
    <div class="flex flex-wrap gap-2 justify-end"><button class="btn" @click="modal=null">Close</button>
      <button class="btn" x-show="order.status==='draft' && can('manage_orders')" @click="editOrder(order)">Edit</button>
      <button class="btn btn-primary" x-show="order.status==='draft' && can('manage_orders')" @click="act('send','Order sent to vendor')">Send to vendor</button>
      <button class="btn btn-danger" x-show="['draft','ordered'].includes(order.status) && can('manage_orders')" @click="cancel()">Cancel order</button>
      <button class="btn btn-primary" x-show="['ordered','partial'].includes(order.status) && can('receive_stock')" @click="startReceive(order)"><span x-html="I('truck',16)"></span>Receive delivery</button></div>
  </div></template></div></div>

  {{-- raise / edit order --}}
  <div class="modal-bg" x-show="modal==='order'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:800px">
    <h2 class="text-lg font-bold mb-3" x-text="f.id ? 'Edit order' : 'New purchase order'"></h2>
    <div class="alert bad mb-3" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
    <div class="grid gap-3 sm:grid-cols-2 mb-3"><div><label class="lbl">Vendor</label><select class="inp" x-model="f.vendor_id"><template x-for="v in vendors"><option :value="v.id" x-text="v.name"></option></template></select></div>
      <div><label class="lbl">Expected on</label><input class="inp" type="date" :min="EMR.today" x-model="f.expected_date"></div></div>
    <div class="relative mb-2"><label class="lbl">Add item</label><input class="inp" placeholder="Search the stock list…" x-model="iq" autocomplete="off"><div class="sug" x-show="ihits.length" x-cloak><template x-for="i in ihits" :key="i.id"><button @click="addLine(f.lines, i)"><b x-text="i.code"></b><span x-text="i.name"></span><span class="text-slate-500" x-text="qty(i.stockQuantity) + ' in stock'"></span></button></template></div></div>
    <table class="tbl"><thead><tr><th>Item</th><th class="text-right w-28">Quantity</th><th class="text-right w-32">Unit cost</th><th class="text-right">Total</th><th></th></tr></thead><tbody>
      <template x-for="(l, n) in f.lines" :key="l.item_id"><tr><td x-text="l.name"></td><td><input class="inp text-right" type="number" min="0" step="any" x-model="l.quantity"></td><td><input class="inp text-right" type="number" min="0" step="any" x-model="l.unit_cost"></td><td class="text-right" x-text="money(l.quantity * l.unit_cost)"></td><td><button class="text-slate-400 hover:text-red-600" @click="f.lines.splice(n, 1)" x-html="I('trash',16)"></button></td></tr></template></tbody>
      <tfoot><tr class="font-bold"><td colspan="3" class="text-right">Order value</td><td class="text-right" x-text="money(lineTotal(f.lines))"></td><td></td></tr></tfoot></table>
    <div class="empty" x-show="!f.lines.length">Search above to add the items you need</div>
    <label class="lbl mt-3">Notes for the vendor</label><input class="inp" x-model="f.notes">
    <div class="flex gap-2 justify-end mt-4"><button class="btn" @click="modal=null">Cancel</button><button class="btn" :disabled="busy || !f.lines.length" @click="saveOrder(false)">Save as draft</button><button class="btn btn-primary" :disabled="busy || !f.lines.length" @click="saveOrder(true)">Save &amp; send to vendor</button></div>
  </div></div>

  {{-- receive a delivery --}}
  <div class="modal-bg" x-show="modal==='receive'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:1020px"><template x-if="rcv"><div>
    <h2 class="text-lg font-bold mb-1" x-text="rcv.orderId ? 'Receive delivery against ' + order.number : 'Receive a delivery'"></h2>
    <p class="text-slate-500 mb-3">Booking it in adds the goods to stock and the cost to what the clinic owes the vendor. Enter the expiry date from the pack for every medicine: each delivery is kept as its own batch.</p>
    <div class="alert bad mb-3" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
    <div class="grid gap-3 sm:grid-cols-4 mb-3">
      <div class="sm:col-span-2" x-show="!rcv.orderId"><label class="lbl">Vendor</label><select class="inp" x-model="rcv.vendorId"><template x-for="v in vendors"><option :value="v.id" x-text="v.name"></option></template></select></div>
      <div><label class="lbl">Received on</label><input class="inp" type="date" :max="EMR.today" x-model="rcv.received_date"></div>
      <div><label class="lbl">Waybill / invoice no.</label><input class="inp" x-model="rcv.waybill_number"></div>
      <div><label class="lbl">Payment due</label><input class="inp" type="date" x-model="rcv.due_date"></div></div>
    <div class="relative mb-2" x-show="!rcv.orderId"><label class="lbl">Add item</label><input class="inp" placeholder="Search the stock list…" x-model="iq" autocomplete="off"><div class="sug" x-show="ihits.length" x-cloak><template x-for="i in ihits" :key="i.id"><button @click="addLine(rcv.lines, i)"><b x-text="i.code"></b><span x-text="i.name"></span></button></template></div></div>
    <table class="tbl"><thead><tr><th>Item</th><th class="text-right" x-show="rcv.orderId">Still due</th><th class="text-right w-24">Received now</th><th class="text-right w-28">Unit cost</th><th class="w-32">Batch no.</th><th class="w-40">Expiry</th><th class="text-right">Total</th><th x-show="!rcv.orderId"></th></tr></thead><tbody>
      <template x-for="(l, n) in rcv.lines" :key="l.item_id"><tr><td x-text="l.name"></td><td class="text-right" x-show="rcv.orderId" x-text="qty(l.max)"></td><td><input class="inp text-right" type="number" min="0" :max="l.max" step="any" x-model="l.quantity"></td><td><input class="inp text-right" type="number" min="0" step="any" x-model="l.unit_cost"></td><td><input class="inp" x-model="l.batch_number" placeholder="Optional"></td><td><input class="inp" type="date" :min="EMR.today" x-model="l.expiry_date"></td><td class="text-right" x-text="money(l.quantity * l.unit_cost)"></td><td x-show="!rcv.orderId"><button class="text-slate-400 hover:text-red-600" @click="rcv.lines.splice(n, 1)" x-html="I('trash',16)"></button></td></tr></template></tbody>
      <tfoot><tr class="font-bold"><td :colspan="rcv.orderId ? 6 : 5" class="text-right">Delivery value</td><td class="text-right" x-text="money(lineTotal(rcv.lines))"></td><td x-show="!rcv.orderId"></td></tr></tfoot></table>
    <div class="grid gap-3 sm:grid-cols-3 mt-3" x-show="can('record_vendor_payments')"><div><label class="lbl">Paid on delivery (optional)</label><input class="inp" type="number" min="0" step="any" x-model="rcv.payment_amount" placeholder="0 — pay later"></div>
      <div><label class="lbl">Paid by</label><select class="inp" x-model="rcv.payment_method"><option value="transfer">Bank transfer</option><option value="cash">Cash</option><option value="pos">POS / card</option><option value="cheque">Cheque</option></select></div>
      <div><label class="lbl">Payment reference</label><input class="inp" x-model="rcv.payment_reference"></div></div>
    <div class="flex gap-2 justify-end mt-4"><button class="btn" @click="modal = rcv.orderId ? 'detail' : null">Cancel</button><button class="btn btn-primary" :disabled="busy || !rcv.lines.length" @click="submitReceive()">Book in delivery</button></div>
  </div></template></div></div>

  {{-- delivery detail --}}
  <div class="modal-bg" x-show="modal==='delivery'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:760px"><template x-if="delivery"><div>
    <h2 class="text-lg font-bold"><span class="mono" x-text="delivery.number"></span></h2><p class="text-slate-500 mb-3"><b x-text="delivery.vendor"></b> · <span x-text="fmtDate(delivery.date)"></span> · waybill <span x-text="delivery.waybill || '—'"></span> · received by <span x-text="delivery.receivedBy"></span></p>
    <table class="tbl"><thead><tr><th>Item</th><th>Batch</th><th>Expiry</th><th class="text-right">Qty</th><th class="text-right">Unit cost</th><th class="text-right">Total</th></tr></thead><tbody><template x-for="l in delivery.items"><tr><td x-text="l.name"></td><td class="mono text-xs" x-text="l.batch || '—'"></td><td x-text="l.expiry ? fmtDate(l.expiry) : '—'"></td><td class="text-right" x-text="qty(l.quantity)"></td><td class="text-right" x-text="money(l.unitCost)"></td><td class="text-right" x-text="money(l.total)"></td></tr></template></tbody><tfoot><tr class="font-bold"><td colspan="5" class="text-right">Total</td><td class="text-right" x-text="money(delivery.total)"></td></tr></tfoot></table>
    <div class="flex justify-end mt-4"><button class="btn" @click="modal=null">Close</button></div></div></template></div></div>
</div>
</x-app-layout>
