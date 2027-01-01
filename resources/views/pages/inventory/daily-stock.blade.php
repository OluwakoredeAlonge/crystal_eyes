<x-app-layout title="Daily stock count">
<div class="flex flex-col gap-4" x-data="dailyStock()">
  <div class="flex flex-wrap items-center gap-3"><div><h1 class="text-2xl font-bold">Daily stock count</h1><p class="text-slate-500">How every item moved in the day, and the physical count against what the books expect.</p></div><span class="flex-1"></span>
    <div class="flex items-center gap-1"><button class="btn btn-sm" @click="shift(-1)">←</button><input type="date" class="inp !w-44" x-model="date" :max="EMR.today"><button class="btn btn-sm" :disabled="date >= EMR.today" @click="shift(1)">→</button></div></div>

  <div class="card flex flex-wrap items-center gap-3" x-show="d">
    <template x-if="final"><span class="badge b-ok">Count finalised <span x-text="fmtDateTime(d.count.finalisedAt)"></span> by <span x-text="d.count.countedBy"></span></span></template>
    <template x-if="d && d.count && !final"><span class="badge b-warn">Count in progress</span></template>
    <template x-if="d && !d.count && d.isToday"><span class="badge">No count yet today</span></template>
    <template x-if="d && !d.count && !d.isToday"><span class="badge">No count was done on this day</span></template>
    <span class="text-sm text-slate-500" x-show="canCount"><b x-text="entered"></b> counted · <b class="text-red-700" x-text="shortages"></b> short · <b class="text-emerald-700" x-text="surpluses"></b> over</span>
    <span class="flex-1"></span>
    <button class="btn btn-sm" x-show="canCount" @click="fillExpected()">Fill the rest as expected</button>
    <button class="btn" x-show="canCount" :disabled="busy || !entered" @click="save(false)">Save draft</button>
    <button class="btn btn-primary" x-show="canCount" :disabled="busy || !entered" @click="save(true)">Finalise count</button>
  </div>
  <div class="alert bad" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>

  <div class="flex flex-wrap gap-2">
    <input class="inp !w-64" placeholder="Search item…" x-model="q">
    <select class="inp !w-44" x-model="category"><option value="">All categories</option><template x-for="(l, k) in EMR.inv.categories"><option :value="k" x-text="l"></option></template></select>
  </div>

  <div class="card overflow-x-auto"><table class="tbl !text-[13px] [&_td]:!px-2 [&_th]:!px-2">
    <thead><tr><th>Item</th><th class="text-right">Opening</th><th class="text-right">Received</th><th class="text-right">Sold</th><th class="text-right">Returned</th><th class="text-right">Lost</th><th class="text-right">Adjusted</th><th class="text-right">Closing</th>
      <th class="text-right" x-show="canCount || final || (d && d.count)">Counted</th><th class="text-right" x-show="canCount || final || (d && d.count)">Difference</th></tr></thead>
    <tbody>
      <template x-for="r in pageRows" :key="r.itemId"><tr :class="(r.opening || r.received || r.sold || r.returned || r.writtenOff || r.adjusted) ? '' : 'text-slate-500'">
        <td><b x-text="r.name"></b><div class="text-xs text-slate-500" x-text="r.code + ' · ' + r.unit"></div></td>
        <td class="text-right mono" x-text="qty(r.opening)"></td>
        <td class="text-right mono" :class="r.received && 'text-emerald-700'" x-text="r.received ? '+' + qty(r.received) : '·'"></td>
        <td class="text-right mono" x-text="r.sold ? '−' + qty(r.sold) : '·'"></td>
        <td class="text-right mono" x-text="r.returned ? '+' + qty(r.returned) : '·'"></td>
        <td class="text-right mono" :class="r.writtenOff && 'text-red-700'" x-text="r.writtenOff ? '−' + qty(r.writtenOff) : '·'"></td>
        <td class="text-right mono" x-text="r.adjusted ? (r.adjusted > 0 ? '+' : '−') + qty(Math.abs(r.adjusted)) : '·'"></td>
        <td class="text-right mono font-bold" x-text="qty(r.closing)"></td>
        <td class="text-right" x-show="canCount || final || d.count">
          <input x-show="canCount" class="inp !w-20 !px-2 text-right" type="number" min="0" step="any" x-model="counts[r.itemId]" placeholder="—">
          <span x-show="!canCount" class="mono" x-text="r.counted != null ? qty(r.counted) : '—'"></span></td>
        <td class="text-right mono" x-show="canCount || final || d.count"><span x-show="variance(r) !== null" :class="variance(r) < 0 ? 'text-red-700 font-bold' : variance(r) > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400'" x-text="variance(r) > 0 ? '+' + qty(variance(r)) : qty(variance(r))"></span></td>
      </tr></template>
    </tbody>
    <tfoot x-show="d && d.rows.length"><tr class="font-bold"><td>Totals</td><td class="text-right mono" x-text="qty(tot('opening'))"></td><td class="text-right mono" x-text="qty(tot('received'))"></td><td class="text-right mono" x-text="qty(tot('sold'))"></td><td class="text-right mono" x-text="qty(tot('returned'))"></td><td class="text-right mono" x-text="qty(tot('writtenOff'))"></td><td class="text-right mono" x-text="qty(tot('adjusted'))"></td><td class="text-right mono" x-text="qty(tot('closing'))"></td><td colspan="2" x-show="canCount || final || (d && d.count)"></td></tr></tfoot>
  </table><div class="empty" x-show="!loading && d && !d.rows.length">No items</div></div>
  <x-pager meta="pmeta" go="page = " />
  <p class="text-xs text-slate-500 -mt-2" x-show="pmeta.last_page > 1">Totals cover every item, not just this page. Counts you type are kept while you move between pages.</p>

  <div x-show="canCount"><label class="lbl">Note for this count (optional)</label><input class="inp max-w-xl" x-model="note" placeholder="e.g. Counted with Amaka after closing"></div>
  <p class="text-xs text-slate-500" x-show="canCount">Opening + received − sold + returned − written off ± adjusted = closing. Finalising applies each difference to stock as a "Stock count" movement, so the books match the shelf. Only today can be counted.</p>

  <div class="card" x-show="history.length"><div class="card-h"><h3>Recent counts</h3></div>
    <table class="tbl"><thead><tr><th>Date</th><th>Counted by</th><th>Status</th><th class="text-right">Items</th><th class="text-right">Differences</th><th class="text-right">Net</th></tr></thead><tbody>
      <template x-for="h in history" :key="h.id"><tr class="click" @click="date = h.date"><td x-text="fmtDate(h.date)"></td><td x-text="h.countedBy"></td><td><span class="badge" :class="h.status==='final' ? 'b-ok' : 'b-warn'" x-text="h.status==='final' ? 'Final' : 'Draft'"></span></td><td class="text-right" x-text="h.lines"></td><td class="text-right" x-text="h.variances"></td><td class="text-right mono" :class="h.netVariance < 0 && 'text-red-700'" x-text="qty(h.netVariance)"></td></tr></template></tbody></table><x-pager meta="hmeta" go="loadHistory" /></div>
</div>
</x-app-layout>
