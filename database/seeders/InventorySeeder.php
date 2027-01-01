<?php

namespace Database\Seeders;

use App\Models\Consultation;
use App\Models\Item;
use App\Models\Patient;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockCount;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Visit;
use App\Services\PurchasingService;
use App\Services\SaleService;
use App\Services\StockLedger;
use Illuminate\Database\Seeder;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Local/demo inventory: an administrator, vendors, items, weeks of stock movement, sales, orders, and prescriptions waiting to
 * be dispensed. Goes through the same services the app uses, so the ledger adds up exactly. Never run in production.
 */
class InventorySeeder extends Seeder
{
    /** The real "today", fixed once: the simulated clock moves backwards while seeding and today() would follow it. */
    private CarbonImmutable $base;

    public function run(): void
    {
        abort_if(app()->isProduction(), 1, 'InventorySeeder must not run in production.');
        mt_srand(11);
        $this->base = CarbonImmutable::today();

        $admin = User::updateOrCreate(['email' => 'admin@crystaleye.test'], [
            'name' => 'Clinic Administrator', 'role' => 'admin', 'title' => 'Clinic Owner / Manager', 'password' => 'password', 'email_verified_at' => now(),
        ]);
        $grace = User::where('email', 'grace@crystaleye.test')->firstOrFail();
        $amaka = User::where('email', 'amaka@crystaleye.test')->firstOrFail();

        // What each person may do. Nobody has anything until it is granted.
        $grace->grantOnly(['view_inventory', 'make_sales', 'view_sales_history', 'reprint_receipts', 'dispense_prescriptions']);
        $amaka->grantOnly(['view_inventory', 'write_off_stock', 'count_stock', 'view_stock_movements']);
        User::where('email', 'david@crystaleye.test')->first()?->grantOnly(['view_inventory']);
        User::where('email', 'ngozi@crystaleye.test')->first()?->grantOnly(['view_inventory', 'view_stock_movements']);

        $ledger = app(StockLedger::class);
        $buying = app(PurchasingService::class);
        $selling = app(SaleService::class);

        $vendors = $this->vendors();
        $items = $this->items($vendors);

        // ---- opening stock, 45 days ago ----
        $this->at($this->base->subDays(45)->setTime(9, 0), $admin);
        foreach ($items as $spec) {
            if ($spec['opening'] > 0) {
                $ledger->move($spec['model'], StockMovement::OPENING, $spec['opening'], 'Opening stock', null, $spec['model']->cost_price, null, 'OPEN-'.$spec['model']->id, $spec['expiry']);
            }
        }
        // An old batch that has since expired: it cannot be sold, and shows up for write-off.
        $ledger->move(Item::where('name', 'like', 'Ciprofloxacin%')->firstOrFail(), StockMovement::OPENING, 2, 'Opening stock (old batch)', null, 1800, null, 'OPEN-OLD', $this->base->subDays(25)->toDateString());

        // ---- purchasing ----
        $v = $vendors;
        $this->at($this->base->subDays(32)->setTime(10, 0), $admin);
        $po1 = $this->order($admin, $v['medi'], [['Latanoprost', 20], ['Timolol', 20], ['Moxifloxacin', 15], ['Tobramycin', 15], ['Carboxymethylcellulose', 30], ['Prednisolone', 15], ['Brimonidine', 10]], true);
        $this->at($this->base->subDays(30)->setTime(11, 30), $admin);
        $buying->receive($admin, $v['medi'], $this->deliveryFor($po1, paid: 0.5, method: 'transfer', ref: 'TRF-88120', due: 14, waybill: 'WB-20417'), $po1);

        // Later purchasing happens on its own day inside the sales loop below, so every record is created in date order.
        $po = [];
        $events = [
            20 => function () use ($admin, $v, &$po) {
                $this->at($this->base->subDays(20)->setTime(9, 15), $admin);
                $po['opti'] = $this->order($admin, $v['opti'], [['Frame – Metal', 12], ['Frame – Acetate', 12], ['Single vision lenses', 30], ['Progressive lenses', 8]], true);
            },
            18 => function () use ($admin, $v, $buying, &$po) {
                $this->at($this->base->subDays(18)->setTime(14, 0), $admin);
                $buying->receive($admin, $v['opti'], $this->deliveryFor($po['opti'], paid: 1.0, method: 'transfer', ref: 'TRF-88977', waybill: 'OL-5530'), $po['opti']);
            },
            10 => function () use ($admin, $v, $buying) {
                $this->at($this->base->subDays(10)->setTime(16, 20), $admin);
                $buying->pay($admin, $v['medi'], 150000, 'transfer', $this->base->subDays(10)->toDateString(), 'TRF-90311', 'Part settlement');
            },
            7 => function () use ($admin, $v, &$po) {
                $this->at($this->base->subDays(7)->setTime(9, 40), $admin);
                $po['clear'] = $this->order($admin, $v['clear'], [['Fluorescein', 10], ['Disposable gloves', 12], ['Eye pads', 20], ['Alcohol swabs', 15]], true);
            },
            3 => function () use ($admin, $v, $buying, &$po) {
                $this->at($this->base->subDays(3)->setTime(13, 10), $admin);
                $buying->receive($admin, $v['clear'], $this->deliveryFor($po['clear'], partial: 0.6, paid: 0.0, due: 7, waybill: 'CV-2209'), $po['clear']);
            },
        ];

        // ---- sales, returns, write-offs over the last three weeks ----
        $sellers = [$grace, $admin, $grace];
        $methods = ['cash', 'cash', 'transfer', 'pos'];
        $patients = Patient::pluck('id')->all();
        $lastSale = null;
        for ($d = 21; $d >= 0; $d--) {
            $day = $this->base->subDays($d);
            if (isset($events[$d])) {
                $events[$d]();
            }
            if ($day->isSunday()) {
                continue;
            }
            foreach (range(1, $d === 0 ? 2 : mt_rand(2, 5)) as $n) {
                $this->at($day->copy()->setTime(mt_rand(9, 16), mt_rand(0, 59)), $seller = $sellers[array_rand($sellers)]);
                $pool = Item::where('is_active', true)->get()->filter(fn (Item $i) => $i->availableQuantity() > 2)->shuffle()->take(mt_rand(1, 3))->values();
                if ($pool->isEmpty()) {
                    continue;
                }
                $lines = $pool->map(fn (Item $i) => ['item_id' => $i->id, 'quantity' => $i->unit === 'pair' ? 1 : mt_rand(1, 2)])->all();
                $subtotal = collect($lines)->sum(fn ($l) => $l['quantity'] * $pool->firstWhere('id', $l['item_id'])->price);
                $discount = ($seller->isAdmin() && mt_rand(0, 4) === 0) ? round($subtotal * 0.05, 2) : 0;
                $total = $subtotal - $discount;
                $method = $methods[array_rand($methods)];
                $pay = $method === 'cash' ? ceil($total / 500) * 500 : $total;
                $lastSale = $sale = $selling->create($seller, [
                    'items' => $lines, 'discount' => $discount, 'payments' => [['method' => $method, 'amount' => $pay]],
                    'patient_id' => mt_rand(0, 2) === 0 ? $patients[array_rand($patients)] : null,
                    'customer_name' => mt_rand(0, 1) ? null : 'Walk-in',
                ]);
                if ($d === 4 && $n === 1) {
                    $this->at($day->copy()->setTime(17, 5), $admin);
                    $first = $sale->lines->first();
                    $selling->refund($admin, $sale, [['sale_item_id' => $first->id, 'quantity' => 1]], $method, 'Customer changed mind, sealed pack', true);
                }
            }
            if ($d === 12) {
                $this->at($day->copy()->setTime(15, 0), $amaka);
                $this->writeOff($ledger, 'Frame – Acetate', 1, 'Broken');
            }
            if ($d === 8) {
                $this->at($day->copy()->setTime(15, 0), $amaka);
                $this->writeOff($ledger, 'Tobramycin', 1, 'Expired');
            }
            if ($d === 2) {
                $this->at($day->copy()->setTime(11, 0), $amaka);
                $this->writeOff($ledger, 'Fluorescein', 1, 'Used in clinic (procedure, sample)');
            }
            if ($d === 1) {
                // A finalised stock count at the end of yesterday, with one shortage.
            $this->at($day->copy()->setTime(18, 0), $amaka);
            $count = StockCount::create(['count_date' => $this->base->subDay()->toDateString(), 'status' => 'final', 'counted_by' => $amaka->id, 'finalised_at' => now(), 'note' => 'End of day count']);
            foreach (Item::where('is_active', true)->orderBy('id')->limit(10)->get() as $k => $item) {
                $expected = $item->stock_quantity;
                $variance = $k === 3 && $expected >= 1 ? -1.0 : 0.0;
                if ($variance != 0) {
                    $ledger->move($item, StockMovement::COUNT, $variance, 'Daily stock count', $count, null, 'Shortage');
                }
                $count->lines()->create(['item_id' => $item->id, 'expected_quantity' => $expected, 'counted_quantity' => $expected + $variance, 'variance' => $variance]);
            }
            }
        }

        // ---- orders still open, and a draft ----
        $this->at($this->base->setTime(8, 30), $admin);
        $this->order($admin, $v['medi'], [['Atropine', 12], ['Dorzolamide', 10], ['Acetazolamide', 20]], true, expected: $this->base->addDays(4));
        $this->order($admin, $v['opti'], [['Frame – Children', 10], ['Spectacle case', 40]], false);

        // ---- prescriptions signed yesterday, waiting at the dispensary ----
        $this->at($this->base->subDay()->setTime(11, 0), $admin);
        $this->prescribe($patients[4], [['Latanoprost 0.005% eye drops', 'OU', '1 drop', 'Nocte', '30 days'], ['Timolol 0.5% eye drops', 'OU', '1 drop', 'BD', '30 days']], 'Glaucoma review');
        $this->prescribe($patients[5], [['Moxifloxacin 0.5% eye drops', 'OD', '1 drop', 'QDS', '7 days'], ['Prednisolone acetate 1% eye drops', 'OD', '1 drop', 'QDS', '7 days'], ['Artificial tears', 'OU', '1 drop', 'QDS', '14 days']], 'Follow-up');

        Carbon::setTestNow();
        Auth::logout();
    }

    /** Pretend it is this moment, acting as this person. */
    private function at(CarbonInterface $when, User $user): void
    {
        Carbon::setTestNow($when);
        Auth::setUser($user);
    }

    private function vendors(): array
    {
        $mk = fn (string $name, string $cat, string $contact, string $phone, string $terms, float $limit, string $bank, string $acct) => Vendor::create([
            'name' => $name, 'category' => $cat, 'contact_person' => $contact, 'phone' => $phone, 'payment_terms' => $terms, 'credit_limit' => $limit,
            'bank_name' => $bank, 'account_number' => $acct, 'account_name' => $name, 'address' => 'Lagos, Nigeria',
        ]);

        return [
            'medi' => $mk('MediSupply Pharma Ltd', 'Pharmaceuticals', 'Tunde Adebayo', '0803 100 2001', 'net14', 1500000, 'Demo Bank', '0123456789'),
            'opti' => $mk('OptiLens Distributors', 'Optical', 'Ifeoma Nwankwo', '0805 200 3002', 'net30', 2000000, 'Demo Bank', '0234567890'),
            'clear' => $mk('ClearView Surgical Supplies', 'Consumables', 'Yusuf Bello', '0807 300 4003', 'net7', 600000, 'Demo Bank', '0345678901'),
            'wholesale' => $mk('City Pharma Wholesale', 'Pharmaceuticals', 'Grace Obi', '0809 400 5004', 'immediate', 0, 'Demo Bank', '0456789012'),
        ];
    }

    /** name, category, unit, cost, price, opening stock, low threshold, vendor, dispensable, expiry in days */
    private function items(array $v): array
    {
        $rows = [
            ['Latanoprost 0.005% eye drops 2.5ml', 'medication', 'bottle', 6500, 9500, 6, 8, 'medi', true, 400],
            ['Timolol 0.5% eye drops 5ml', 'medication', 'bottle', 2800, 4200, 6, 8, 'medi', true, 380],
            ['Moxifloxacin 0.5% eye drops 5ml', 'medication', 'bottle', 3200, 4800, 5, 8, 'medi', true, 35],
            ['Tobramycin/Dexamethasone eye drops 5ml', 'medication', 'bottle', 3500, 5200, 4, 6, 'medi', true, 250],
            ['Carboxymethylcellulose 0.5% artificial tears', 'medication', 'bottle', 2500, 3800, 10, 10, 'medi', true, 500],
            ['Ciprofloxacin 0.3% eye drops 5ml', 'medication', 'bottle', 1800, 2800, 12, 6, 'wholesale', true, 300],
            ['Prednisolone acetate 1% eye drops 5ml', 'medication', 'bottle', 4000, 6000, 5, 6, 'medi', true, 280],
            ['Atropine 1% eye drops 5ml', 'medication', 'bottle', 2200, 3500, 4, 5, 'medi', true, 200],
            ['Brimonidine 0.2% eye drops 5ml', 'medication', 'bottle', 5200, 7800, 5, 5, 'medi', true, 330],
            ['Dorzolamide/Timolol eye drops 5ml', 'medication', 'bottle', 9000, 13000, 2, 4, 'medi', true, 360],
            ['Acetazolamide 250mg tablets', 'medication', 'strip', 1200, 2000, 15, 10, 'wholesale', true, 600],
            ['Paracetamol 500mg tablets', 'medication', 'pack', 300, 600, 40, 15, 'wholesale', true, 700],
            ['Frame – Metal (adult)', 'optical', 'piece', 8000, 15000, 5, 4, 'opti', false, null],
            ['Frame – Acetate (adult)', 'optical', 'piece', 7000, 13000, 5, 4, 'opti', false, null],
            ['Frame – Children', 'optical', 'piece', 5500, 10000, 0, 4, 'opti', false, null],
            ['Single vision lenses (pair)', 'optical', 'pair', 6000, 12000, 8, 6, 'opti', false, null],
            ['Progressive lenses (pair)', 'optical', 'pair', 25000, 45000, 2, 3, 'opti', false, null],
            ['Lens cleaning solution 60ml', 'optical', 'bottle', 500, 1200, 20, 8, 'opti', false, 700],
            ['Spectacle case', 'optical', 'piece', 400, 1000, 12, 10, 'opti', false, null],
            ['Contact lens solution 120ml', 'optical', 'bottle', 1800, 3000, 9, 6, 'opti', false, 450],
            ['Fluorescein strips (box of 100)', 'consumable', 'box', 4500, 7000, 3, 3, 'clear', false, 420],
            ['Disposable gloves (box of 100)', 'consumable', 'box', 3000, 4000, 6, 5, 'clear', false, null],
            ['Eye pads (box of 50)', 'consumable', 'box', 2000, 3000, 4, 5, 'clear', false, null],
            ['Alcohol swabs (box of 100)', 'consumable', 'box', 1200, 2000, 8, 5, 'clear', false, 600],
            ['Disposable tonometer prism covers', 'consumable', 'box', 6000, 9000, 2, 2, 'clear', false, null],
            ['Slit-lamp bulb', 'equipment', 'piece', 12000, 18000, 2, 1, 'clear', false, null],
        ];

        return array_map(function ($r) use ($v) {
            $model = Item::create([
                'name' => $r[0], 'category' => $r[1], 'unit' => $r[2], 'cost_price' => $r[3], 'price' => $r[4], 'low_stock_threshold' => $r[6],
                'default_vendor_id' => $v[$r[7]]->id, 'is_dispensable' => $r[8],
            ]);

            return ['model' => $model, 'opening' => $r[5] * 2, 'expiry' => $r[9] ? $this->base->addDays($r[9])->toDateString() : null];
        }, $rows);
    }

    /** Raise an order for items found by the start of their name. */
    private function order(User $by, Vendor $vendor, array $lines, bool $send, ?CarbonInterface $expected = null): PurchaseOrder
    {
        $order = PurchaseOrder::create([
            'vendor_id' => $vendor->id, 'created_by' => $by->id, 'expected_date' => $expected, 'status' => $send ? PurchaseOrder::ORDERED : PurchaseOrder::DRAFT,
            'ordered_at' => $send ? now() : null,
        ]);
        $total = 0;
        foreach ($lines as [$name, $qty]) {
            $item = Item::where('name', 'like', $name.'%')->firstOrFail();
            $order->lines()->create(['item_id' => $item->id, 'quantity' => $qty, 'unit_cost' => $item->cost_price]);
            $total += $qty * $item->cost_price;
        }
        $order->update(['total' => $total]);

        return $order;
    }

    /** A delivery payload for an order: the whole order, or a fraction of each line, with part or all paid on the day. */
    private function deliveryFor(PurchaseOrder $po, float $paid = 0.0, float $partial = 1.0, ?string $method = null, ?string $ref = null, ?int $due = null, ?string $waybill = null): array
    {
        $lines = $po->lines->map(fn ($l) => ['item_id' => $l->item_id, 'quantity' => floor($l->quantity * $partial), 'unit_cost' => $l->unit_cost,
            'batch_number' => 'B'.$l->item_id.'-'.now()->format('ymd'),
            // Medicines and consumables arrive dated; frames, lenses and equipment do not expire.
            'expiry_date' => in_array(Item::find($l->item_id)->category, ['medication', 'consumable'], true) ? $this->base->addDays(420)->toDateString() : null])->filter(fn ($l) => $l['quantity'] > 0)->values()->all();
        $total = collect($lines)->sum(fn ($l) => $l['quantity'] * $l['unit_cost']);

        return [
            'lines' => $lines, 'received_date' => now()->toDateString(), 'waybill_number' => $waybill, 'due_date' => $due ? now()->addDays($due)->toDateString() : null,
            'payment_amount' => round($total * $paid, 2), 'payment_method' => $paid > 0 ? $method : null, 'payment_reference' => $ref,
        ];
    }

    private function writeOff(StockLedger $ledger, string $name, float $qty, string $reason): void
    {
        $item = Item::where('name', 'like', $name.'%')->firstOrFail();
        $ledger->move($item, StockMovement::WRITE_OFF, -$qty, $reason, null, $item->cost_price);
    }

    private function prescribe(int $patientId, array $meds, string $type): void
    {
        $visit = Visit::create([
            'patient_id' => $patientId, 'provider_id' => User::where('email', 'ngozi@crystaleye.test')->value('id'), 'visit_date' => $this->base->subDay(),
            'visit_time' => '11:00', 'type' => $type, 'status' => 'completed', 'priority' => 'routine', 'checked_in_at' => now()->subHour(),
        ]);
        $c = Consultation::create(['visit_id' => $visit->id, 'doctor_id' => $visit->provider_id, 'plan' => 'Medication as prescribed.', 'follow_up' => '1 month', 'signed_at' => now()]);
        foreach ($meds as $i => [$drug, $eye, $dose, $freq, $dur]) {
            $c->medications()->create(['drug' => $drug, 'eye' => $eye, 'dose' => $dose, 'frequency' => $freq, 'duration' => $dur, 'position' => $i]);
        }
    }
}
