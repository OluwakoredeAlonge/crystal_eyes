<x-app-layout title="Vendors">
<div class="flex flex-col gap-4" x-data="invVendors()">
  <div class="flex items-center gap-3"><div><h1 class="text-2xl font-bold">Vendors</h1><p class="text-slate-500">The suppliers the clinic buys from, what has been delivered and what is still owed.</p></div><span class="flex-1"></span>
    <button class="btn btn-primary" x-show="can('manage_vendors')" @click="openForm(null)"><span x-html="I('plus',16)"></span>Add vendor</button></div>
  <div class="flex items-center gap-3"><input class="inp !w-72" placeholder="Search vendor, contact or phone…" x-model="q"><span class="flex-1"></span><div class="card !py-2 !px-4"><span class="text-xs text-slate-500">Total owed to vendors</span> <b class="text-lg" :class="totalOwed > 0 && 'text-amber-700'" x-text="money(totalOwed)"></b></div></div>

  <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Vendor</th><th>Contact</th><th>Terms</th><th class="text-right">Credit limit</th><th class="text-right">Owed</th><th></th></tr></thead>
    <tbody><template x-for="v in rows" :key="v.id"><tr :class="v.isActive ? '' : 'opacity-50'">
      <td><b x-text="v.name"></b><div class="text-xs text-slate-500" x-text="v.category || ''"></div></td>
      <td><span x-text="v.contactPerson || '—'"></span><div class="text-xs text-slate-500" x-text="v.phone"></div></td>
      <td x-text="termLabel(v.paymentTerms)"></td><td class="text-right" x-text="v.creditLimit > 0 ? money(v.creditLimit) : 'None'"></td>
      <td class="text-right"><b :class="v.outstanding > 0 && 'text-amber-700'" x-text="money(v.outstanding)"></b></td>
      <td class="text-right whitespace-nowrap"><button class="btn btn-sm" x-show="can('manage_vendors') || can('record_vendor_payments')" @click="ledger(v)">Account</button>
        <button class="btn btn-sm" x-show="can('manage_orders')" @click="window.location.href = url('/inventory/orders')">Orders</button>
        <button class="btn btn-sm" x-show="can('manage_vendors')" @click="openForm(v)">Edit</button></td></tr></template></tbody></table>
    <div class="empty" x-show="!loading && !rows.length">No vendors yet</div></div>
  <x-pager />

  {{-- add / edit --}}
  <div class="modal-bg" x-show="modal==='form'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:760px">
    <h2 class="text-lg font-bold mb-3" x-text="f.id ? 'Edit vendor' : 'Add vendor'"></h2>
    <div class="alert bad mb-3" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
    <div class="grid gap-3 sm:grid-cols-2">
      <div class="sm:col-span-2"><label class="lbl">Business name</label><input class="inp" x-model="f.name"></div>
      <div><label class="lbl">What they supply</label><input class="inp" x-model="f.category" placeholder="Pharmaceuticals, optical…"></div>
      <div><label class="lbl">Contact person</label><input class="inp" x-model="f.contact_person"></div>
      <div><label class="lbl">Phone</label><input class="inp" x-model="f.phone"></div><div><label class="lbl">Email</label><input class="inp" type="email" x-model="f.email"></div>
      <div class="sm:col-span-2"><label class="lbl">Address</label><input class="inp" x-model="f.address"></div>
      <div><label class="lbl">Payment terms</label><select class="inp" x-model="f.payment_terms"><template x-for="(l, k) in EMR.inv.terms"><option :value="k" x-text="l"></option></template></select></div>
      <div><label class="lbl">Credit limit (0 = none)</label><input class="inp" type="number" min="0" x-model="f.credit_limit"></div>
      <div><label class="lbl">Bank</label><input class="inp" x-model="f.bank_name"></div><div><label class="lbl">Account number</label><input class="inp" x-model="f.account_number"></div>
      <div class="sm:col-span-2"><label class="lbl">Account name</label><input class="inp" x-model="f.account_name"></div>
      <div class="sm:col-span-2"><label class="lbl">Notes</label><input class="inp" x-model="f.notes"></div>
      <label class="flex items-center gap-2" x-show="f.id"><input type="checkbox" x-model="f.is_active"> Active (can be ordered from)</label></div>
    <div class="flex gap-2 justify-end mt-4"><button class="btn" @click="modal=null">Cancel</button><button class="btn btn-primary" :disabled="busy" @click="save()">Save vendor</button></div>
  </div></div>

  {{-- account / ledger --}}
  <div class="modal-bg" x-show="modal==='ledger'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:860px"><template x-if="acct"><div>
    <div class="flex items-start gap-3"><div><h2 class="text-lg font-bold" x-text="acct.data.name"></h2><p class="text-slate-500"><span x-text="acct.data.phone"></span> · <span x-text="termLabel(acct.data.paymentTerms)"></span><span x-show="acct.data.accountNumber"> · <span x-text="acct.data.bankName + ' ' + acct.data.accountNumber"></span></span></p></div><span class="flex-1"></span>
      <div class="text-right"><div class="text-xs text-slate-500">Owed now</div><div class="text-2xl font-bold" :class="acct.data.outstanding > 0 && 'text-amber-700'" x-text="money(acct.data.outstanding)"></div><div class="text-xs text-red-700" x-show="acct.overdue > 0" x-text="money(acct.overdue) + ' overdue'"></div></div></div>

    <div class="grid gap-3 sm:grid-cols-2 my-3" x-show="acct.open.length"><div class="sm:col-span-2"><h3 class="font-bold">Unpaid deliveries</h3></div>
      <template x-for="o in acct.open"><div class="border border-slate-200 rounded-lg p-2.5 text-sm"><span class="mono font-bold" x-text="o.ref"></span> <span class="badge b-bad ml-1" x-show="o.overdue">Overdue</span><div class="flex justify-between"><span class="text-slate-500" x-text="'Delivered ' + fmtDate(o.date) + (o.dueDate ? ' · due ' + fmtDate(o.dueDate) : '')"></span><b x-text="money(o.balance)"></b></div></div></template></div>

    <div class="bg-slate-50 rounded-lg p-3 mb-3" x-show="can('record_vendor_payments') && acct.data.outstanding > 0"><h3 class="font-bold mb-2">Record a payment</h3>
      <div class="alert bad mb-2" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
      <div class="grid gap-2 sm:grid-cols-5"><div><label class="lbl">Amount</label><input class="inp" type="number" min="0" step="any" x-model="pay.amount"></div>
        <div><label class="lbl">By</label><select class="inp" x-model="pay.method"><option value="transfer">Transfer</option><option value="cash">Cash</option><option value="pos">POS</option><option value="cheque">Cheque</option></select></div>
        <div><label class="lbl">Date</label><input class="inp" type="date" :max="EMR.today" x-model="pay.paid_on"></div><div><label class="lbl">Reference</label><input class="inp" x-model="pay.reference"></div>
        <div class="flex items-end gap-1"><button class="btn btn-sm" @click="payAll()">All</button><button class="btn btn-primary" :disabled="busy || !pay.amount" @click="submitPay()">Pay</button></div></div></div>

    <h3 class="font-bold mb-1">Account history</h3>
    <div class="max-h-72 overflow-auto"><table class="tbl"><thead><tr><th>Date</th><th>Ref</th><th>Details</th><th class="text-right">Delivered</th><th class="text-right">Paid</th><th class="text-right">Balance</th></tr></thead><tbody>
      <template x-for="r in ledgerRows"><tr><td x-text="fmtDate(r.date)"></td><td class="mono text-xs" x-text="r.ref"></td><td class="text-xs" x-text="r.description"></td><td class="text-right" x-text="r.debit ? money(r.debit) : ''"></td><td class="text-right text-emerald-700" x-text="r.credit ? money(r.credit) : ''"></td><td class="text-right font-bold" x-text="money(r.balance)"></td></tr></template></tbody></table></div>
    <div class="empty" x-show="!acct.ledger.length">No deliveries or payments yet</div>
    <x-pager meta="lmeta" go="lpage = " />
    <div class="flex justify-end gap-2 mt-4"><button class="btn btn-danger btn-sm" x-show="can('manage_vendors')" @click="deactivate(acct.data); modal=null">Switch vendor off</button><button class="btn" @click="modal=null">Close</button></div>
  </div></template></div></div>
</div>
</x-app-layout>
