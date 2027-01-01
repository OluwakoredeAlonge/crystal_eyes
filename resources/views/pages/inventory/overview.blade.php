<x-app-layout title="Inventory">
<div class="flex flex-col gap-4" x-data="invOverview()">
  <div><h1 class="text-2xl font-bold">Inventory</h1><p class="text-slate-500">What is on the shelf, what is selling, and what needs attention.</p></div>

  <template x-if="d">
  <div class="flex flex-col gap-4">
    <div class="grid gap-3 grid-cols-2 lg:grid-cols-4">
      <div class="card"><div class="text-xs text-slate-500">Items in stock list</div><div class="text-2xl font-bold" x-text="d.stock.items"></div></div>
      <div class="card"><div class="text-xs text-slate-500">Running low / out</div><div class="text-2xl font-bold"><span class="text-amber-700" x-text="d.stock.low"></span> <span class="text-slate-300">/</span> <span class="text-red-700" x-text="d.stock.out"></span></div></div>
      <div class="card"><div class="text-xs text-slate-500">Expiring soon or expired</div><div class="text-2xl font-bold" :class="d.stock.expiring ? 'text-red-700' : ''" x-text="d.stock.expiring"></div></div>
      <div class="card"><div class="text-xs text-slate-500">Stock value <span x-show="d.stock.costValue !== undefined">(selling / cost)</span></div>
        <div class="text-xl font-bold" x-text="money(d.stock.retailValue)"></div><div class="text-sm text-slate-500" x-show="d.stock.costValue !== undefined" x-text="'cost ' + money(d.stock.costValue)"></div></div>
    </div>

    <div class="grid gap-3 grid-cols-2 lg:grid-cols-4">
      <div class="card" x-show="d.today"><div class="text-xs text-slate-500" x-text="d.today?.scope === 'everybody' ? 'Sales today (everybody)' : 'Your sales today'"></div><div class="text-2xl font-bold" x-text="money(d.today?.total)"></div><div class="text-sm text-slate-500" x-text="d.today?.sales + ' sale(s)'"></div></div>
      <a class="card block hover:border-teal-500" x-show="d.openOrders !== undefined" href="{{ route('inventory.orders') }}"><div class="text-xs text-slate-500">Orders awaiting delivery</div><div class="text-2xl font-bold" x-text="d.openOrders"></div></a>
      <a class="card block hover:border-teal-500" x-show="d.owed !== undefined" href="{{ route('inventory.vendors') }}"><div class="text-xs text-slate-500">Owed to vendors</div><div class="text-2xl font-bold" :class="d.owed > 0 ? 'text-amber-700' : ''" x-text="money(d.owed)"></div></a>
      <a class="card block hover:border-teal-500" x-show="d.countToday" href="{{ route('inventory.daily') }}"><div class="text-xs text-slate-500">Today's stock count</div>
        <div class="text-lg font-bold" x-text="{not_started:'Not started', draft:'In progress', final:'Finalised'}[d.countToday]"></div></a>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
      <div class="card"><div class="card-h"><h3>Needs re-ordering</h3></div>
        <table class="tbl"><tbody>
          <template x-for="i in d.attention" :key="i.id"><tr><td><b x-text="i.name"></b></td><td class="text-right"><span class="badge" :class="i.out ? 'b-bad' : 'b-warn'" x-text="i.out ? 'Out of stock' : qty(i.stock) + ' ' + i.unit + ' left'"></span></td></tr></template>
        </tbody></table><div class="empty" x-show="!d.attention.length">Everything is comfortably stocked</div></div>
      <div class="card"><div class="card-h"><h3>Expiry watch (by batch)</h3></div>
        <table class="tbl"><tbody>
          <template x-for="i in d.expiring" :key="i.id"><tr><td><b x-text="i.name"></b><div class="text-xs text-slate-500" x-text="qty(i.stock) + ' in this batch' + (i.batch ? ' · ' + i.batch : '')"></div></td><td class="text-right"><span class="badge" :class="i.expired ? 'b-bad' : 'b-warn'" x-text="(i.expired ? 'Expired ' : 'Expires ') + fmtDate(i.expiry)"></span></td></tr></template>
        </tbody></table><div class="empty" x-show="!d.expiring.length">Nothing is close to expiry</div></div>
    </div>

    <div class="card" x-show="d.recent"><div class="card-h"><h3>Latest stock movements</h3><a class="text-sm text-teal-700" href="{{ route('inventory.movements') }}">See all →</a></div>
      <table class="tbl"><tbody><template x-for="m in d.recent"><tr><td class="mono text-xs" x-text="fmtDateTime(m.at)"></td><td x-text="m.item"></td><td><span class="badge" x-text="m.typeLabel"></span></td>
        <td class="mono text-right" :class="m.quantity < 0 ? 'text-red-700' : 'text-emerald-700'" x-text="(m.quantity > 0 ? '+' : '') + qty(m.quantity)"></td><td class="text-slate-500" x-text="m.by"></td></tr></template></tbody></table></div>
  </div>
  </template>
  <div class="empty" x-show="loading">Loading…</div>
</div>
</x-app-layout>
