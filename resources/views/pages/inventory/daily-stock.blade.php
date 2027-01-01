<x-app-layout title="Daily stock report">
<div class="flex flex-col gap-4" x-data="dailyStock()">
  <div class="flex flex-wrap items-end gap-3"><div><h1 class="text-2xl font-bold">Daily stock report</h1><p class="text-slate-500">How every item moved over the days you pick: what it started at, what came in, what went out and why, and what it is now. It is worked out from the stock ledger, so there is nothing to count or type.</p></div><span class="flex-1"></span>
    @if (auth()->user()->hasPermission('see_costs'))<a class="btn" href="{{ route('inventory.profit') }}#stock"><span x-html="I('coins',16)"></span>Stock value &amp; profit</a>@endif</div>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="card"><div class="text-xs text-slate-500">Items that moved</div><div class="text-2xl font-bold" x-text="d ? d.totals.active : '–'"></div><div class="text-xs text-slate-400" x-text="label"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Units sold</div><div class="text-2xl font-bold" x-text="d ? qty(d.totals.sold) : '–'"></div><div class="text-xs text-slate-400" x-text="d && d.totals.returned ? 'after ' + qty(d.totals.returned) + ' returned' : 'in the period'"></div></div>
    <div class="card"><div class="text-xs text-slate-500">Received</div><div class="text-2xl font-bold text-emerald-700" x-text="d ? '+' + qty(d.totals.received) : '–'"></div><div class="text-xs text-slate-400">from vendors</div></div>
    <div class="card"><div class="text-xs text-slate-500">Written off &amp; adjusted</div><div class="text-2xl font-bold" x-text="d ? qty(d.totals.writtenOff) + ' / ' + (d.totals.adjusted > 0 ? '+' : '') + qty(d.totals.adjusted) : '–'"></div><div class="text-xs text-slate-400">lost / manual changes</div></div>
  </div>

  <div class="card flex flex-wrap items-end gap-3">
    <div class="flex gap-1.5 flex-wrap"><template x-for="p in periods" :key="p[0]"><button type="button" class="pill" :class="isPick(p) && 'active'" @click="pick(p)" x-text="p[0]"></button></template></div>
    <label class="lbl">From<input type="date" class="inp !w-40" x-model="from" :max="to"></label>
    <label class="lbl">To<input type="date" class="inp !w-40" x-model="to" :min="from" :max="EMR.today"></label>
    <label class="lbl">Category<select class="inp !w-44" x-model="category"><option value="">All categories</option><template x-for="(l, k) in EMR.inv.categories"><option :value="k" x-text="l"></option></template></select></label>
    <label class="lbl">Item<input class="inp !w-52" placeholder="Search item…" x-model="q"></label>
    <label class="flex items-center gap-2 text-sm pb-2"><input type="checkbox" x-model="moved"> Only items that moved</label>
  </div>
  <div class="alert bad" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>

  <div class="card overflow-x-auto"><table class="tbl !text-[13px]">
    <thead><tr><th>Item</th><th>Category</th><th class="text-right">Opening</th><th class="text-right">Received</th><th class="text-right">Sold</th><th class="text-right">Returned</th><th class="text-right">Written off</th><th class="text-right">Adjusted</th><th class="text-right">Closing</th></tr></thead>
    <tbody><template x-for="r in pageRows" :key="r.itemId"><tr :class="(r.received || r.sold || r.returned || r.writtenOff || r.adjusted) ? '' : 'text-slate-500'">
      <td><b x-text="r.name"></b><div class="text-xs text-slate-500" x-text="r.code + ' · ' + r.unit"></div></td>
      <td class="text-slate-500" x-text="categoryLabel(r.category)"></td>
      <td class="text-right mono" x-text="qty(r.opening)"></td>
      <td class="text-right mono" :class="r.received && 'text-emerald-700'" x-text="r.received ? '+' + qty(r.received) : '·'"></td>
      <td class="text-right mono" x-text="r.sold ? '−' + qty(r.sold) : '·'"></td>
      <td class="text-right mono" x-text="r.returned ? '+' + qty(r.returned) : '·'"></td>
      <td class="text-right mono" :class="r.writtenOff && 'text-red-700'" x-text="r.writtenOff ? '−' + qty(r.writtenOff) : '·'"></td>
      <td class="text-right mono" x-text="r.adjusted ? (r.adjusted > 0 ? '+' : '−') + qty(Math.abs(r.adjusted)) : '·'"></td>
      <td class="text-right mono font-bold" x-text="qty(r.closing)"></td></tr></template></tbody>
    <tfoot><template x-if="d && d.rows.length"><tr class="font-bold"><td>Totals</td><td></td><td class="text-right mono" x-text="qty(d.totals.opening)"></td><td class="text-right mono" x-text="qty(d.totals.received)"></td><td class="text-right mono" x-text="qty(d.totals.sold)"></td><td class="text-right mono" x-text="qty(d.totals.returned)"></td><td class="text-right mono" x-text="qty(d.totals.writtenOff)"></td><td class="text-right mono" x-text="qty(d.totals.adjusted)"></td><td class="text-right mono" x-text="qty(d.totals.closing)"></td></tr></template></tfoot>
  </table><div class="empty" x-show="loading">Loading…</div><div class="empty" x-show="!loading && d && !rows.length">Nothing matches</div></div>
  <x-pager meta="pmeta" go="page = " />
  <p class="text-xs text-slate-500">Opening + received + returned − sold − written off ± adjusted = closing. Totals cover every item in the filter, not just this page. A range can be up to 31 days.</p>
</div>
</x-app-layout>
