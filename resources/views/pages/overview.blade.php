@php
    // One card per sidebar menu: [key, route, icon, title, what it is for, search words]
    $sections = [
        'Workspace' => [
            ['dashboard', 'dashboard', 'home', 'Dashboard', "Today's clinic at a glance: the queue, the patient pipeline and the most common diagnoses."],
            ['nursing', 'nursing', 'activity', 'Nursing station', 'Check patients in and record triage and pre-tests. Opened by nurses and the front desk.', false],
            ['doctor', 'doctor', 'steth', 'Consultation room', 'Patients ready for the doctor, and the examination, diagnosis and prescription.'],
        ],
        'Front desk' => [
            ['registration', 'registration', 'userplus', 'Register / check-in', 'Register a new patient, or check in a booked appointment.'],
            ['schedule', 'schedule', 'cal', 'Appointments', 'The day\'s bookings. Book, move and check in patients.'],
            ['patients', 'patients', 'users', 'Patients', 'Search patients and open their full record, history and trends.'],
        ],
        'Records' => [
            ['visits', 'visits', 'list', 'Visit history', 'Every past and current visit, with its status.'],
        ],
        'Inventory' => [
            ['inv-overview', 'inventory.overview', 'layers', 'Inventory overview', 'Stock, sales and purchasing at a glance, with the items that need attention.'],
            ['new-sale', 'inventory.sales.new', 'cart', 'New sale', 'Sell items to a customer by tapping products, then print the receipt.'],
            ['dispensing', 'inventory.dispensing', 'pill', 'Dispensing', 'Drugs the doctors prescribed, waiting to be given out and sold.'],
            ['sales', 'inventory.sales', 'receipt', 'Sales history', 'Every sale and receipt, with refunds and reprints.'],
            ['items', 'inventory.items', 'box', 'Items & stock', 'Everything the clinic stocks: quantities, prices, batches and expiry dates.'],
            ['daily', 'inventory.daily', 'clipboard', 'Daily stock report', 'How every item moved over any days you pick: opening, received, sold, written off and closing. Nothing to type.'],
            ['profit', 'inventory.profit', 'coins', 'Profit & stock value', 'Profit for any period, and what everything on the shelf is worth at cost and at selling price.'],
            ['movements', 'inventory.movements', 'swap', 'Stock movements', 'The full ledger of how stock came in, went out and changed.'],
            ['orders', 'inventory.orders', 'truck', 'Purchase orders', 'Order from vendors and book in the deliveries.'],
            ['vendors', 'inventory.vendors', 'users', 'Vendors', 'Suppliers, what they have delivered and what is still owed.'],
        ],
        'Administration' => [
            ['staff', 'staff', 'users', 'Staff & access', 'Add staff, edit roles, switch accounts on or off and reset passwords.'],
            ['permissions', 'inventory.permissions', 'shield', 'Permissions by person', 'Choose what each person may do with stock, sales and purchasing.'],
        ],
    ];
    $texts = collect($sections)->flatten(1)->map(fn ($c) => $c[3].' '.$c[4])->values();
@endphp
<x-app-layout title="Overview">
<div class="flex flex-col gap-6" x-data="overviewPage({{ \Illuminate\Support\Js::from($texts) }})">
  <div class="flex items-end gap-3 flex-wrap"><div><h1 class="text-2xl font-bold">Overview</h1><p class="text-slate-500">Every part of the clinic in one place. Pick a card to open it; the numbers are live.</p></div>
    <span class="flex-1"></span><input class="inp !w-64" placeholder="Find a menu…" x-model="q"></div>

  @foreach ($sections as $title => $cards)
  <section x-show="anyIn({{ \Illuminate\Support\Js::from(array_map(fn ($c) => $c[3].' '.$c[4], $cards)) }})" x-cloak>
    <div class="text-[11px] uppercase tracking-widest text-slate-400 font-semibold mb-2">{{ $title }}</div>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      @foreach ($cards as $c)
        @php $open = $c[5] ?? true; @endphp
        <{{ $open ? 'a href='.route($c[1]) : 'div' }} class="card ov-card {{ $open ? '' : 'opacity-70' }}" x-show="match({{ \Illuminate\Support\Js::from($c[3].' '.$c[4]) }})" x-cloak>
          <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-700 grid place-items-center shrink-0"><span x-html="I('{{ $c[2] }}', 20)"></span></div>
            <div class="flex-1 min-w-0"><div class="flex items-center gap-2"><b class="text-[15px]">{{ $c[3] }}</b>
              <span class="badge b-warn" x-show="badge('{{ $c[0] }}') > 0" x-cloak x-text="badge('{{ $c[0] }}')"></span></div>
              <p class="text-[13px] text-slate-500 mt-0.5">{{ $c[4] }}</p></div>
          </div>
          <div class="flex flex-wrap gap-x-5 gap-y-1 mt-3 pt-3 border-t border-slate-100 min-h-[2.6rem]">
            <template x-for="s in stats('{{ $c[0] }}')" :key="s[0]"><div><div class="text-lg font-bold leading-tight" x-text="s[1]"></div><div class="text-[11px] text-slate-500" x-text="s[0]"></div></div></template>
            <div class="text-xs text-slate-400 self-center" x-show="loading">Loading…</div>
          </div>
          <div class="text-xs font-semibold mt-3 {{ $open ? 'text-teal-700' : 'text-slate-400' }}">{{ $open ? 'Open →' : 'Not available to your account' }}</div>
        </{{ $open ? 'a' : 'div' }}>
      @endforeach
    </div>
  </section>
  @endforeach
  <div class="empty" x-show="none" x-cloak>No menu matches "<span x-text="q"></span>"</div>
</div>
</x-app-layout>
