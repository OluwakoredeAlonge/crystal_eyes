<x-app-layout title="Profit & stock value">
<div class="flex flex-col gap-4" x-data="profitStock()">
  <div class="flex flex-wrap items-end gap-3"><div><h1 class="text-2xl font-bold">Profit &amp; stock value</h1><p class="text-slate-500">What the clinic made over a period, and what everything on the shelf is worth today. The two are one picture: profit comes from the stock that sold, value is the stock still waiting to.</p></div></div>

  <div class="card flex flex-wrap items-end gap-3">
    <div class="flex gap-1.5 flex-wrap"><template x-for="p in periods" :key="p[0]"><button type="button" class="pill" :class="isPick(p) && 'active'" @click="pick(p)" x-text="p[0]"></button></template></div>
    <label class="lbl">From<input type="date" class="inp !w-40" x-model="from" :max="to"></label>
    <label class="lbl">To<input type="date" class="inp !w-40" x-model="to" :min="from" :max="EMR.today"></label>
    <span class="text-xs text-slate-500 pb-2">Profit is for this period. Stock value is the shelf today.</span>
  </div>
  <div class="alert bad" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>

  {{-- one strip of numbers for both halves --}}
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <button type="button" class="card text-left hover:border-teal-500" @click="tab = 'profit'"><div class="text-xs text-slate-500" x-text="p.net < 0 ? 'Net loss' : 'Net profit'"></div>
      <div class="text-2xl font-bold" :class="p.net < 0 ? 'text-red-700' : 'text-emerald-700'" x-text="d ? money(p.net) : '–'"></div><div class="text-xs text-slate-400" x-text="d ? 'margin ' + pct(p.netMargin) : ''"></div></button>
    <button type="button" class="card text-left hover:border-teal-500" @click="tab = 'profit'"><div class="text-xs text-slate-500">Revenue</div>
      <div class="text-2xl font-bold" x-text="d ? money(p.revenue) : '–'"></div><div class="text-xs text-slate-400" x-text="d ? p.salesCount + ' sale(s), ' + qty(p.unitsSold) + ' unit(s)' : ''"></div></button>
    <button type="button" class="card text-left hover:border-teal-500" @click="tab = 'stock'"><div class="text-xs text-slate-500">Shelf worth at cost</div>
      <div class="text-2xl font-bold" x-text="d ? money(s.costValue) : '–'"></div><div class="text-xs text-slate-400" x-text="d ? s.items + ' items, ' + qty(s.units) + ' units' : ''"></div></button>
    <button type="button" class="card text-left hover:border-teal-500" @click="tab = 'stock'"><div class="text-xs text-slate-500">Shelf worth at selling price</div>
      <div class="text-2xl font-bold" x-text="d ? money(s.retailValue) : '–'"></div><div class="text-xs text-slate-400" x-text="d ? 'could earn ' + money(s.potentialProfit) + ' profit' : ''"></div></button>
  </div>

  <div class="tabs"><button class="tab" :class="tab==='profit' && 'on'" @click="tab='profit'">Profit</button><button class="tab" :class="tab==='stock' && 'on'" @click="tab='stock'">Stock on the shelf</button></div>

  {{-- ============================ PROFIT ============================ --}}
  <div x-show="tab==='profit'" class="flex flex-col gap-4">
    <div class="grid gap-4 lg:grid-cols-2">
      <div class="card"><div class="card-h"><h3>How it adds up</h3></div>
        <div class="flex flex-col text-sm">
          <div class="flex justify-between py-2"><span>Revenue <span class="block text-xs text-slate-500">what customers paid, after discounts and refunds</span></span><b x-text="money(p.revenue)"></b></div>
          <div class="flex justify-between py-2 border-t border-slate-100"><span>less what those goods cost <span class="block text-xs text-slate-500">the cost saved on each sale</span></span><span x-text="'− ' + money(p.cost)"></span></div>
          <div class="flex justify-between py-2 border-t border-slate-200 bg-slate-50 -mx-4 px-4"><b>Gross profit <span class="font-normal text-xs text-slate-500" x-text="'· margin ' + pct(p.margin)"></span></b><b x-text="money(p.gross)"></b></div>
          <div class="flex justify-between py-2 border-t border-slate-100"><span>less stock written off <span class="block text-xs text-slate-500">expired, broken, lost: at cost</span></span><span x-text="'− ' + money(p.writtenOff)"></span></div>
          <div class="flex justify-between py-2 border-t border-slate-200 bg-slate-50 -mx-4 px-4"><b x-text="p.net < 0 ? 'Net loss' : 'Net profit'"></b><b class="text-lg" :class="p.net < 0 ? 'text-red-700' : 'text-emerald-700'" x-text="money(p.net)"></b></div>
          <div class="alert mt-3" x-show="p.uncosted > 0"><span x-html="I('alert',16)"></span><div>Sales of <b x-text="money(p.uncosted)"></b> were made on items with no cost price, so they are left out of profit rather than guessed at. Set those costs under Items &amp; stock.</div></div>
        </div></div>

      <div class="card"><div class="card-h"><h3>Over time</h3><span class="text-xs text-slate-500 flex items-center gap-3"><span class="flex items-center gap-1"><i class="inline-block w-3 h-3 rounded-sm bg-slate-300"></i>Revenue</span><span class="flex items-center gap-1"><i class="inline-block w-3 h-3 rounded-sm bg-teal-700"></i>Gross profit</span></span></div>
        <div class="flex items-end gap-1 h-44 overflow-x-auto" x-show="d && d.days.length">
          <template x-for="x in (d ? d.days : [])" :key="x.date"><div class="flex flex-col items-center justify-end h-full min-w-[22px] max-w-[56px] flex-1" :title="fmtDate(x.date) + ': revenue ' + money(x.revenue) + ', gross profit ' + money(x.gross)">
            <div class="w-full relative bg-slate-300 rounded-t" :style="`height:${Math.max(2, x.revenue / maxDay * 100)}%`"><div class="absolute bottom-0 left-0 right-0 bg-teal-700 rounded-t" :style="`height:${x.revenue > 0 ? Math.max(0, Math.min(100, x.gross / x.revenue * 100)) : 0}%`"></div></div>
            <div class="text-[10px] text-slate-500 mt-1" x-text="x.date.slice(8) + '/' + x.date.slice(5, 7)"></div></div></template></div>
        <div class="empty" x-show="d && !d.days.length">No sales in this period</div></div>
    </div>

    <div class="card"><div class="card-h"><h3>Where the profit comes from</h3><span class="flex-1"></span>
        <div class="flex gap-1.5"><button type="button" class="pill" :class="by==='products' && 'active'" @click="setBy('products')">Products</button><button type="button" class="pill" :class="by==='categories' && 'active'" @click="setBy('categories')">Categories</button></div>
        <input class="inp !w-48" placeholder="Search…" x-model="pq"></div>
      <div class="overflow-x-auto"><table class="tbl !text-[13px]">
        <thead><tr><th x-text="by==='products' ? 'Product' : 'Category'"></th><th class="text-right">Sold</th><th class="text-right" x-show="by==='products'">Left on shelf</th><th class="text-right">Revenue</th><th class="text-right">Cost</th><th class="text-right">Profit</th><th class="text-right">Margin</th></tr></thead>
        <tbody><template x-for="r in listPage" :key="r.itemId || r.category"><tr>
          <td><b x-text="by==='products' ? r.name : categoryLabel(r.category)"></b><div class="text-xs text-slate-500" x-show="by==='products'" x-text="categoryLabel(r.category)"></div></td>
          <td class="text-right mono" x-text="qty(r.units)"></td><td class="text-right mono" x-show="by==='products'" :class="r.stock <= 0 && 'text-red-700 font-bold'" x-text="qty(r.stock)"></td>
          <td class="text-right mono" x-text="money(r.revenue)"></td>
          <td class="text-right mono" x-text="r.cost > 0 || r.gross !== 0 ? money(r.cost) : (r.uncosted > 0 ? 'no cost price' : money(0))"></td>
          <td class="text-right mono font-bold" :class="r.gross < 0 && 'text-red-700'" x-text="money(r.gross)"></td>
          <td class="text-right mono text-slate-500" x-text="pct(r.margin)"></td></tr></template></tbody>
        <tfoot x-show="list.length"><tr class="font-bold"><td>Total</td><td class="text-right mono" x-text="qty(p.unitsSold)"></td><td x-show="by==='products'"></td><td class="text-right mono" x-text="money(p.allRevenue)"></td><td class="text-right mono" x-text="money(p.cost)"></td><td class="text-right mono" x-text="money(p.gross)"></td><td class="text-right mono" x-text="pct(p.margin)"></td></tr></tfoot>
      </table><div class="empty" x-show="!loading && !list.length">Nothing sold in this period</div></div>
      <x-pager meta="pmeta" go="ppage = " /></div>
  </div>

  {{-- ============================ STOCK ON THE SHELF ============================ --}}
  <div x-show="tab==='stock'" x-cloak class="flex flex-col gap-4">
    <div class="grid gap-4 lg:grid-cols-3">
      <div class="card lg:col-span-2 overflow-x-auto"><div class="card-h"><h3>What the shelf is made of</h3></div>
        <table class="tbl !text-[13px]"><thead><tr><th>Category</th><th class="text-right">Items</th><th class="text-right">Units</th><th class="text-right">At cost</th><th class="text-right">At selling price</th><th class="w-32">Share of value</th></tr></thead>
          <tbody><template x-for="c in (s.byCategory || [])" :key="c.category"><tr><td><b x-text="categoryLabel(c.category)"></b></td><td class="text-right mono" x-text="c.items"></td><td class="text-right mono" x-text="qty(c.units)"></td><td class="text-right mono" x-text="money(c.costValue)"></td><td class="text-right mono" x-text="money(c.retailValue)"></td>
            <td><div class="h-2 bg-slate-100 rounded"><div class="h-2 bg-teal-600 rounded" :style="`width:${share(c.costValue)}%`"></div></div><div class="text-[10px] text-slate-500" x-text="share(c.costValue) + '%'"></div></td></tr></template></tbody>
          <tfoot><tr class="font-bold"><td>Total</td><td class="text-right mono" x-text="s.items"></td><td class="text-right mono" x-text="qty(s.units)"></td><td class="text-right mono" x-text="money(s.costValue)"></td><td class="text-right mono" x-text="money(s.retailValue)"></td><td></td></tr></tfoot></table></div>
      <div class="card"><div class="card-h"><h3>Needs attention</h3></div>
        <div class="flex flex-col gap-2 text-sm">
          <a class="flex justify-between hover:text-teal-700" href="{{ route('inventory.items') }}"><span>Running low</span><b x-text="s.low"></b></a>
          <a class="flex justify-between hover:text-teal-700" href="{{ route('inventory.items') }}"><span>Out of stock</span><b x-text="s.out"></b></a>
          <div class="flex justify-between"><span>Expired stock, at cost <span class="block text-xs text-slate-500">cannot be sold: write it off</span></span><b :class="s.expiredValue > 0 && 'text-red-700'" x-text="money(s.expiredValue)"></b></div>
          <div class="flex justify-between"><span>In stock with no cost price <span class="block text-xs text-slate-500">not counted in the cost value</span></span><b :class="s.noCost > 0 && 'text-amber-700'" x-text="s.noCost"></b></div>
        </div></div>
    </div>

    <div class="card"><div class="card-h"><h3>Where your stock value sits</h3><span class="text-xs text-slate-500">the ten items holding the most money</span></div>
      <div class="flex flex-col gap-1.5"><template x-for="t in (s.top || [])" :key="t.id"><div class="flex items-center gap-3 text-sm"><span class="w-64 truncate" x-text="t.name"></span><div class="flex-1 h-2 bg-slate-100 rounded"><div class="h-2 bg-teal-600 rounded" :style="`width:${share(t.costValue) * 100 / Math.max(1, share((s.top||[{costValue:0}])[0].costValue))}%`"></div></div><span class="mono w-24 text-right" x-text="money(t.costValue)"></span></div></template></div></div>

    <div class="card"><div class="card-h"><h3>Every item, and what it is worth</h3><span class="flex-1"></span>
        <select class="inp !w-44" x-model="vcat"><option value="">All categories</option><template x-for="(l, k) in EMR.inv.categories"><option :value="k" x-text="l"></option></template></select>
        <input class="inp !w-52" placeholder="Search item…" x-model="vq"></div>
      <div class="overflow-x-auto"><table class="tbl !text-[13px]">
        <thead><tr><th><button type="button" @click="sortBy('name')">Item<span x-text="arrow('name')"></span></button></th><th class="text-right"><button type="button" @click="sortBy('quantity')">In stock<span x-text="arrow('quantity')"></span></button></th><th class="text-right">Cost each</th><th class="text-right">Price</th>
          <th class="text-right"><button type="button" @click="sortBy('costValue')">Worth at cost<span x-text="arrow('costValue')"></span></button></th><th class="text-right"><button type="button" @click="sortBy('retailValue')">Worth at price<span x-text="arrow('retailValue')"></span></button></th>
          <th class="text-right"><button type="button" @click="sortBy('soldUnits')">Sold in period<span x-text="arrow('soldUnits')"></span></button></th><th class="text-right"><button type="button" @click="sortBy('profit')">Profit in period<span x-text="arrow('profit')"></span></button></th></tr></thead>
        <tbody><template x-for="r in vrows" :key="r.id"><tr>
          <td><b x-text="r.name"></b><div class="text-xs text-slate-500" x-text="r.code + ' · ' + categoryLabel(r.category)"></div></td>
          <td class="text-right mono"><span x-text="qty(r.quantity)"></span> <span class="text-xs text-slate-500" x-text="r.unit"></span><div class="text-[11px] text-red-700" x-show="r.expired > 0" x-text="qty(r.expired) + ' expired'"></div></td>
          <td class="text-right mono" x-text="r.unitCost === null ? 'not set' : money(r.unitCost)"></td><td class="text-right mono" x-text="money(r.price)"></td>
          <td class="text-right mono font-bold" x-text="r.costValue === null ? '–' : money(r.costValue)"></td><td class="text-right mono" x-text="money(r.retailValue)"></td>
          <td class="text-right mono" x-text="r.soldUnits ? qty(r.soldUnits) : '·'"></td><td class="text-right mono" :class="r.profit < 0 && 'text-red-700'" x-text="r.soldUnits ? money(r.profit) : '·'"></td></tr></template></tbody>
      </table><div class="empty" x-show="!vrows.length">No items match</div></div>
      <x-pager meta="vmeta" go="loadValuation" /></div>
  </div>
</div>
</x-app-layout>
