<x-app-layout title="Stock movements">
<div class="flex flex-col gap-4" x-data="invMovements()">
  <div><h1 class="text-2xl font-bold">Stock movements</h1><p class="text-slate-500">Every change to stock — who made it, when, why, and the balance it left.</p></div>
  <div class="flex flex-wrap items-center gap-2">
    <input class="inp !w-56" placeholder="Search item…" x-model="q">
    <select class="inp !w-48" x-model="type"><option value="">All movements</option><template x-for="(l, k) in types"><option :value="k" x-text="l"></option></template></select>
    <label class="text-sm text-slate-500">From</label><input type="date" class="inp !w-40" x-model="from"><label class="text-sm text-slate-500">to</label><input type="date" class="inp !w-40" x-model="to">
    <span class="flex-1"></span><span class="badge b-ok" x-text="'In: +' + qty(summary.in)"></span><span class="badge b-bad" x-text="'Out: −' + qty(summary.out)"></span>
  </div>
  <div class="card overflow-x-auto"><table class="tbl">
    <thead><tr><th>When</th><th>Item</th><th>Movement</th><th class="text-right">Quantity</th><th class="text-right">Balance after</th><th>Reference</th><th>Reason</th><th>By</th></tr></thead>
    <tbody><template x-for="m in rows" :key="m.id"><tr>
      <td class="mono text-xs whitespace-nowrap" x-text="fmtDateTime(m.at)"></td><td><b x-text="m.item"></b></td>
      <td><span class="badge" :class="typeClass(m.type)" x-text="m.typeLabel"></span></td>
      <td class="text-right mono font-bold" :class="m.quantity < 0 ? 'text-red-700' : 'text-emerald-700'" x-text="(m.quantity > 0 ? '+' : '') + qty(m.quantity)"></td>
      <td class="text-right mono" x-text="qty(m.balanceAfter)"></td><td class="mono text-xs" x-text="m.reference || '—'"></td>
      <td class="text-xs"><span x-text="m.reason || ''"></span><span class="text-slate-500" x-show="m.note" x-text="' · ' + m.note"></span></td><td class="text-slate-500" x-text="m.by || 'System'"></td></tr></template></tbody></table>
    <div class="empty" x-show="!loading && !rows.length">No movements in this range</div>
    <div class="flex items-center gap-2 mt-3" x-show="meta.last_page > 1" x-cloak>
      <button class="btn btn-sm" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">← Prev</button>
      <span class="text-xs text-slate-500" x-text="`Page ${meta.current_page} of ${meta.last_page}`"></span>
      <button class="btn btn-sm" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next →</button></div></div>
</div>
</x-app-layout>
