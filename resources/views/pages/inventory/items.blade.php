<x-app-layout title="Items & stock">
<div class="flex flex-col gap-4" x-data="invItems()">
  <div class="flex items-center gap-3"><div><h1 class="text-2xl font-bold">Items &amp; stock</h1><p class="text-slate-500">Everything the clinic keeps or sells, with what is on hand.</p></div><span class="flex-1"></span>
    <button class="btn btn-primary" x-show="can('manage_items')" @click="openForm(null)"><span x-html="I('plus',16)"></span>Add item</button></div>

  <div class="grid gap-3 grid-cols-2 lg:grid-cols-5">
    <div class="card"><div class="text-xs text-slate-500">Active items</div><div class="text-xl font-bold" x-text="summary.total"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Running low</div><div class="text-xl font-bold text-amber-700" x-text="summary.low"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Out of stock</div><div class="text-xl font-bold text-red-700" x-text="summary.out"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Expiring / expired</div><div class="text-xl font-bold" x-text="summary.expiring"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Value at selling price</div><div class="text-xl font-bold" x-text="money(summary.retailValue)"></div><div class="text-xs text-slate-500" x-show="summary.costValue !== undefined" x-text="'cost ' + money(summary.costValue)"></div></div>
  </div>

  <div class="flex flex-wrap items-center gap-2">
    <input class="inp !w-64" placeholder="Search name or barcode…" x-model="q">
    <select class="inp !w-44" x-model="category"><option value="">All categories</option><template x-for="(l, k) in EMR.inv.categories"><option :value="k" x-text="l"></option></template></select>
    <select class="inp !w-44" x-model="stock"><option value="">Any stock level</option><option value="low">Running low</option><option value="out">Out of stock</option><option value="expiring">Expiring / expired</option></select>
    <select class="inp !w-40" x-model="active"><option value="1">Active</option><option value="0">Switched off</option><option value="all">All</option></select>
  </div>

  <div class="card overflow-x-auto"><table class="tbl">
    <thead><tr><th>Code</th><th>Item</th><th class="text-right">In stock</th><th class="text-right">Price</th><th class="text-right" x-show="summary.costValue !== undefined">Cost</th><th>Expiry (soonest batch)</th><th></th></tr></thead>
    <tbody><template x-for="i in rows" :key="i.id"><tr :class="i.isActive ? '' : 'opacity-50'">
      <td class="mono text-xs" x-text="i.code"></td>
      <td><b x-text="i.name"></b><div class="text-xs text-slate-500"><span x-text="categoryLabel(i.category)"></span> · <span x-text="i.unit"></span><span x-show="i.isDispensable"> · prescribable</span><span x-show="i.vendor"> · <span x-text="i.vendor"></span></span></div></td>
      <td class="text-right"><span class="badge" :class="i.isOut ? 'b-bad' : i.isLow ? 'b-warn' : 'b-ok'" x-text="qty(i.stockQuantity)"></span><div class="text-xs text-slate-500" x-show="i.isLow || i.isOut" x-text="'re-order at ' + qty(i.lowStockThreshold)"></div></td>
      <td class="text-right" x-text="money(i.price)"></td><td class="text-right" x-show="summary.costValue !== undefined" x-text="money(i.costPrice)"></td>
      <td><span x-show="i.expiryDate" class="badge" :class="i.expiredQuantity > 0 ? 'b-bad' : i.expiresSoon ? 'b-warn' : ''" x-text="'Next ' + fmtDate(i.expiryDate)"></span><span x-show="!i.expiryDate" class="text-slate-400">—</span>
        <div class="text-xs text-red-700 font-semibold" x-show="i.expiredQuantity > 0" x-text="qty(i.expiredQuantity) + ' expired – write off'"></div>
        <button class="text-xs text-teal-700" x-show="i.batchCount" @click="openBatches(i)" x-text="i.batchCount + (i.batchCount === 1 ? ' batch' : ' batches')"></button></td>
      <td class="text-right"><div class="flex flex-wrap gap-1 justify-end min-w-[170px]">
        <button class="btn btn-sm" x-show="can('stock_adjustments') || can('stock_reductions')" @click="openAdjust(i)">Adjust</button>
        <button class="btn btn-sm" x-show="can('write_off_stock')" @click="openWriteOff(i)">Write off</button>
        <button class="btn btn-sm" x-show="can('manage_items')" @click="openForm(i)">Edit</button></div></td></tr></template></tbody></table>
    <div class="empty" x-show="!loading && !rows.length">No items match</div>
    <div class="flex items-center gap-2 mt-3" x-show="meta.last_page > 1" x-cloak>
      <button class="btn btn-sm" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">← Prev</button>
      <span class="text-xs text-slate-500" x-text="`Page ${meta.current_page} of ${meta.last_page}`"></span>
      <button class="btn btn-sm" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next →</button></div></div>

  {{-- add / edit --}}
  <div class="modal-bg" x-show="modal==='form'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:720px">
    <h2 class="text-lg font-bold mb-3" x-text="f.id ? 'Edit item' : 'Add item'"></h2>
    <div class="alert bad mb-3" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
    <div class="grid gap-3 sm:grid-cols-2">
      <div class="sm:col-span-2"><label class="lbl">Name</label><input class="inp" x-model="f.name"></div>
      <div><label class="lbl">Category</label><select class="inp" x-model="f.category"><template x-for="(l, k) in EMR.inv.categories"><option :value="k" x-text="l"></option></template></select></div>
      <div><label class="lbl">Unit</label><select class="inp" x-model="f.unit"><template x-for="u in EMR.inv.units"><option x-text="u"></option></template></select></div>
      <div><label class="lbl">Selling price</label><input class="inp" type="number" min="0" step="0.01" x-model="f.price"></div>
      <div x-show="can('see_costs')"><label class="lbl">Cost price</label><input class="inp" type="number" min="0" step="0.01" x-model="f.cost_price"></div>
      <div><label class="lbl">Re-order level</label><input class="inp" type="number" min="0" step="1" x-model="f.low_stock_threshold" placeholder="Default"></div>
      <div><label class="lbl">Usual order quantity</label><input class="inp" type="number" min="0" x-model="f.reorder_quantity"></div>
      <div><label class="lbl">Barcode</label><input class="inp" x-model="f.barcode"></div>
      <div><label class="lbl">Usual vendor</label><select class="inp" x-model="f.default_vendor_id"><option value="">—</option><template x-for="v in vendors"><option :value="v.id" x-text="v.name"></option></template></select></div>
      <div x-show="!f.id"><label class="lbl">Opening stock</label><input class="inp" type="number" min="0" step="1" x-model="f.openingStock"></div>
      <div x-show="!f.id && Number(f.openingStock) > 0"><label class="lbl">Batch no. of opening stock</label><input class="inp" x-model="f.openingBatch"></div>
      <div x-show="!f.id && Number(f.openingStock) > 0"><label class="lbl">Expiry of opening stock <span x-show="f.category==='medication'" class="text-red-700">*</span></label><input class="inp" type="date" :min="EMR.today" x-model="f.openingExpiry"></div>
      <p class="sm:col-span-2 text-xs text-slate-500" x-show="f.id">Expiry dates belong to batches and are entered when stock is received. See an item's batches from the list.</p>
      <div class="sm:col-span-2"><label class="lbl">Notes</label><input class="inp" x-model="f.description"></div>
      <label class="flex items-center gap-2"><input type="checkbox" x-model="f.is_dispensable"> Can be dispensed against a prescription</label>
      <label class="flex items-center gap-2" x-show="f.id"><input type="checkbox" x-model="f.is_active"> Active (can be sold and ordered)</label>
    </div>
    <div class="flex gap-2 justify-end mt-4"><button class="btn" @click="modal=null">Cancel</button><button class="btn btn-primary" :disabled="busy" @click="save()">Save item</button></div>
  </div></div>

  {{-- batches --}}
  <div class="modal-bg" x-show="modal==='batches'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:720px">
    <h2 class="text-lg font-bold">Batches</h2><p class="text-slate-500 mb-3"><b x-text="target?.name"></b> · sold earliest expiry first; expired batches are never sold.</p>
    <table class="tbl"><thead><tr><th>Batch</th><th>Expiry</th><th class="text-right">Quantity</th><th>Received</th><th>From</th></tr></thead><tbody>
      <template x-for="b in batches" :key="b.id"><tr><td class="mono text-xs" x-text="b.batch || '—'"></td>
        <td><span class="badge" :class="b.expired ? 'b-bad' : b.soon ? 'b-warn' : ''" x-text="b.expiry ? fmtDate(b.expiry) + (b.expired ? ' · expired' : '') : 'No expiry'"></span></td>
        <td class="text-right font-bold" x-text="qty(b.quantity)"></td><td x-text="fmtDate(b.receivedOn)"></td><td class="text-xs" x-text="b.vendor ? b.vendor + ' · ' + b.delivery : 'Opening / adjustment'"></td></tr></template></tbody></table>
    <div class="empty" x-show="!batches.length">No stock on hand</div>
    <div class="flex justify-end mt-4"><button class="btn" @click="modal=null">Close</button></div>
  </div></div>

  {{-- adjust --}}
  <div class="modal-bg" x-show="modal==='adjust'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:460px">
    <h2 class="text-lg font-bold">Adjust stock</h2><p class="text-slate-500 mb-3"><b x-text="target?.name"></b> · now <b x-text="qty(target?.stockQuantity)"></b> <span x-text="target?.unit"></span></p>
    <div class="alert bad mb-3" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
    <div class="flex gap-2 mb-3"><button class="btn" :class="adj.type==='add' && 'btn-primary'" x-show="can('stock_adjustments')" @click="adj.type='add'">Add to stock</button><button class="btn" :class="adj.type==='remove' && 'btn-primary'" x-show="can('stock_reductions')" @click="adj.type='remove'">Remove from stock</button></div>
    <label class="lbl">Quantity</label><input class="inp mb-3" type="number" min="0" step="any" x-model="adj.quantity">
    <label class="lbl">Reason (kept in the stock history)</label><input class="inp" x-model="adj.reason" placeholder="e.g. Recount found extra, returned by patient">
    <div class="flex gap-2 justify-end mt-4"><button class="btn" @click="modal=null">Cancel</button><button class="btn btn-primary" :disabled="busy" @click="saveAdjust()">Apply</button></div>
  </div></div>

  {{-- write off --}}
  <div class="modal-bg" x-show="modal==='writeoff'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:460px">
    <h2 class="text-lg font-bold">Write off stock</h2><p class="text-slate-500 mb-3"><b x-text="target?.name"></b> · now <b x-text="qty(target?.stockQuantity)"></b> <span x-text="target?.unit"></span></p>
    <div class="alert bad mb-3" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
    <label class="lbl">Quantity lost</label><input class="inp mb-3" type="number" min="0" step="any" x-model="wo.quantity">
    <label class="lbl">Why</label><select class="inp mb-3" x-model="wo.reason"><template x-for="(l, k) in EMR.inv.writeOffReasons"><option :value="k" x-text="l"></option></template></select>
    <label class="lbl">Note (optional)</label><input class="inp" x-model="wo.note">
    <div class="flex gap-2 justify-end mt-4"><button class="btn" @click="modal=null">Cancel</button><button class="btn btn-danger" :disabled="busy" @click="saveWriteOff()">Write off</button></div>
  </div></div>
</div>
</x-app-layout>
