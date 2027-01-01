<x-app-layout title="New sale">
<div class="flex flex-col gap-4" x-data="saleNew(@js($visitId))">
  <div><h1 class="text-2xl font-bold">New sale</h1><p class="text-slate-500" x-text="rx ? 'Dispensing the prescription for ' + rx.patient.name : 'Sell items and print the receipt.'"></p></div>

  {{-- sale complete --}}
  <div class="card max-w-xl" x-show="done" x-cloak>
    <h2 class="text-lg font-bold text-emerald-700">Sale complete</h2>
    <p class="mt-1"><span class="mono font-bold" x-text="done?.number"></span> · <b x-text="money(done?.total)"></b> <span x-show="done?.change > 0">· change <b x-text="money(done?.change)"></b></span></p>
    <p class="text-sm text-slate-500 mt-1">The receipt opened in a new window. If it was blocked, use the button below.</p>
    <div class="flex gap-2 mt-3"><button class="btn" @click="window.open(url(done.receiptUrl), '_blank', 'width=420,height=700')"><span x-html="I('print',16)"></span>Open receipt</button><button class="btn btn-primary" @click="again()">Start another sale</button></div>
  </div>

  <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_330px] xl:grid-cols-[minmax(0,1fr)_400px]" x-show="!done">
    <div class="flex flex-col gap-4">
      {{-- prescription to dispense --}}
      <div class="card" x-show="rx"><div class="card-h"><h3>Prescribed drugs</h3><span class="text-xs text-slate-500" x-show="rx" x-text="rx?.doctor + ' · signed ' + fmtDateTime(rx?.signedAt)"></span></div>
        <div class="alert bad mb-2" x-show="rx && rx.patient.allergies.length">Allergies: <b x-text="rx?.patient.allergies.join(', ')"></b></div>
        <template x-for="m in (rx ? rx.medications : [])" :key="m.id"><div class="border-t border-slate-100 py-2">
          <div class="flex items-start gap-2"><div class="flex-1"><b x-text="m.drug"></b> <span class="badge" x-text="m.eye"></span><div class="text-xs text-slate-500" x-text="[m.dose, m.frequency, m.duration, m.notes].filter(Boolean).join(' · ')"></div></div>
            <span class="badge b-ok" x-show="m.dispensed">Dispensed</span><span class="badge b-brand" x-show="inCart(m)">In basket</span></div>
          <div class="flex flex-wrap gap-1.5 mt-1.5" x-show="!m.dispensed && !inCart(m)">
            <template x-for="c in m.matches" :key="c.id"><button class="btn btn-sm !whitespace-normal text-left" :disabled="c.stock <= 0" @click="pickMatch(m, {id: c.id, name: c.name, unit: c.unit, price: c.price, stock: c.stock})"><span x-text="c.name"></span> · <span x-text="money(c.price)"></span> · <span :class="c.stock <= 0 && 'text-red-700'" x-text="c.stock > 0 ? qty(c.stock) + ' in stock' : 'out of stock'"></span></button></template>
            <span class="text-xs text-amber-700" x-show="!m.matches.length">Not in the stock list — supply it separately or add the item under Items &amp; stock.</span></div></div></template>
      </div>

      {{-- products: tap a tile to add it; the green number on the tile is how many are in the basket --}}
      <div class="card" x-show="canSell"><div class="card-h"><h3>Products</h3><span class="text-xs text-slate-500" x-text="itemsLoading ? 'Loading…' : tiles.length + ' shown'"></span></div>
        <div class="relative"><span class="absolute left-3 top-2.5 text-slate-400" x-html="I('search',16)"></span><input class="inp pl-9" placeholder="Search products, or scan a barcode and press Enter…" x-model="q" @keydown.enter.prevent="scan()" autocomplete="off" spellcheck="false"></div>
        <p class="text-xs mt-1.5 min-h-[1rem] text-amber-700" role="status" aria-live="polite" x-text="scanNote"></p>
        <div class="flex gap-2 overflow-x-auto pb-1 mt-1" x-show="categories.length > 1">
          <button type="button" class="pill" :class="cat === 'all' && 'active'" @click="cat = 'all'">All</button>
          <template x-for="c in categories" :key="c.key"><button type="button" class="pill" :class="cat === c.key && 'active'" @click="cat = c.key" x-text="c.label"></button></template></div>
        <div class="till-tiles mt-3">
          <template x-for="i in tiles" :key="i.id">
            <button type="button" class="ts-tile" :class="{ out: (i.availableQuantity ?? 0) <= 0, picked: countOf(i) > 0, bump: flashId === i.id }" :aria-disabled="(i.availableQuantity ?? 0) <= 0" @click="tap(i)" :title="(i.availableQuantity ?? 0) > 0 ? 'Add ' + i.name : tileState(i)">
              <span class="ts-inc" x-show="countOf(i) > 0" x-text="qty(countOf(i))"></span>
              <span class="ts-nm" x-text="i.name"></span>
              <span><span class="ts-pr" x-text="money(i.price)"></span><br><span class="ts-st" :class="(i.availableQuantity ?? 0) > 0 && left(i) <= (i.lowStockThreshold ?? 0) && 'low'" x-text="tileState(i)"></span></span>
            </button></template></div>
        <div class="empty" x-show="!itemsLoading && !tiles.length">No products match</div></div>
      <div class="card" x-show="!canSell && !rx"><div class="empty">You can dispense prescribed drugs from the <a class="text-teal-700" href="{{ route('inventory.dispensing') }}">dispensing queue</a>.</div></div>
    </div>

    {{-- basket --}}
    <div class="card flex flex-col gap-3 h-fit lg:sticky lg:top-20"><div class="card-h"><h3>Basket</h3></div>
      <div class="empty" x-show="!cart.length">Nothing added yet</div>
      <template x-for="(l, i) in cart" :key="l.itemId"><div class="border-b border-slate-100 pb-2.5">
        <div class="flex items-start gap-2"><div class="flex-1 min-w-0"><div class="font-semibold leading-snug" x-text="l.name"></div><div class="text-xs text-slate-500" x-text="money(l.price) + ' each · ' + qty(l.stock) + ' in stock'"></div></div>
          <button class="text-slate-400 hover:text-red-600 mt-0.5" title="Remove" @click="remove(i)" x-html="I('trash',16)"></button></div>
        <div class="flex items-center gap-1 mt-1.5"><button type="button" class="qty-btn" title="One less" @click="step(l, -1)">−</button>
          <input class="inp !w-14 text-center !px-1" type="number" min="0.01" :max="l.stock" step="any" x-model="l.quantity" @change="clamp(l)">
          <button type="button" class="qty-btn plus" title="One more" :disabled="Number(l.quantity) >= l.stock" @click="step(l, 1)">+</button>
          <div class="flex-1 text-right font-bold" x-text="money(l.price * l.quantity)"></div></div></div></template>

      <div x-show="cart.length" class="flex flex-col gap-3">
        <div class="relative" x-show="!rx"><label class="lbl">Customer (optional)</label>
          <template x-if="patient"><div class="flex items-center gap-2"><span class="chip"><b x-text="patient.name"></b> <span class="text-slate-500" x-text="patient.mrn"></span></span><button class="text-xs text-slate-500" @click="patient=null">change</button></div></template>
          <template x-if="!patient"><div><input class="inp mb-1" placeholder="Search a registered patient…" x-model="pq" autocomplete="off"><div class="sug" x-show="phits.length" x-cloak><template x-for="p in phits" :key="p.id"><button @click="pickPatient(p)"><b x-text="p.mrn"></b><span x-text="p.name"></span></button></template></div>
            <input class="inp" placeholder="…or type a name (walk-in)" x-model="customer"></div></template></div>
        <div x-show="canDiscount"><label class="lbl">Discount</label><input class="inp" type="number" min="0" step="any" x-model="discount" placeholder="0"></div>

        <div class="flex flex-col gap-1 text-sm"><div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span x-text="money(subtotal)"></span></div>
          <div class="flex justify-between" x-show="Number(discount) > 0"><span class="text-slate-500">Discount</span><span x-text="'−' + money(discount)"></span></div>
          <div class="flex justify-between text-xl font-bold"><span>Total</span><span x-text="money(total)"></span></div></div>

        <div><label class="lbl">Payment</label>
          <template x-for="(p, n) in payments" :key="n"><div class="flex gap-1.5 mb-1.5"><select class="inp !w-36" x-model="p.method"><template x-for="(l, k) in EMR.inv.methods"><option :value="k" x-text="l"></option></template></select>
            <input class="inp text-right" type="number" min="0" step="any" x-model="p.amount" placeholder="Amount"><button class="btn btn-sm" title="Pay the rest with this" @click="payRest(p)">Rest</button></div></template>
          <button class="text-xs text-teal-700" @click="addPay()">+ Split payment</button></div>

        <div class="flex justify-between text-sm" x-show="tendered > 0"><span class="text-slate-500" x-text="change >= 0 ? 'Change to give' : 'Still to pay'"></span><b :class="change < 0 ? 'text-red-700' : 'text-emerald-700'" x-text="money(Math.abs(change))"></b></div>
        <div class="alert bad" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
        <button class="btn btn-primary w-full justify-center !py-2.5" :disabled="!ready" @click="submit()"><span x-html="I('check',16)"></span>Complete sale &amp; print receipt</button>
      </div>
    </div>
  </div>
</div>
</x-app-layout>
