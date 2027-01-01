<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Item;
use App\Models\MedicationOrder;
use App\Models\Patient;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private function person(array $permissions = [], string $role = 'frontdesk'): User
    {
        $u = User::factory()->create(['role' => $role]);
        $u->grantOnly($permissions);

        return $u;
    }

    private function item(array $over = []): Item
    {
        $item = Item::create($over + ['name' => 'Timolol 0.5% drops', 'category' => 'medication', 'unit' => 'bottle', 'cost_price' => 1000, 'price' => 1500, 'is_dispensable' => true]);
        app(\App\Services\StockLedger::class)->move($item, StockMovement::OPENING, 10, 'Opening stock');

        return $item->fresh();
    }

    private function sell(User $by, Item $item, float $qty = 2, array $over = [])
    {
        return $this->actingAs($by)->postJson('/api/inventory/sales', $over + [
            'items' => [['item_id' => $item->id, 'quantity' => $qty]],
            'payments' => [['method' => 'cash', 'amount' => $item->price * $qty]],
        ]);
    }

    /** Stock on hand must always equal the sum of its movements and the balance on the last one. */
    private function assertLedgerBalances(): void
    {
        foreach (Item::all() as $i) {
            $this->assertEqualsWithDelta((float) StockMovement::where('item_id', $i->id)->sum('quantity'), $i->stock_quantity, 0.001, "{$i->name} stock differs from its movements");
            $this->assertEqualsWithDelta((float) StockMovement::where('item_id', $i->id)->latest('id')->value('balance_after'), $i->stock_quantity, 0.001);
            $this->assertEqualsWithDelta((float) \App\Models\ItemBatch::where('item_id', $i->id)->sum('quantity'), $i->stock_quantity, 0.001, "{$i->name} batches differ from its stock");
        }
    }

    // ---------------------------------------------------------------- permissions

    public function test_nothing_is_allowed_without_a_permission(): void
    {
        $nobody = $this->person();
        $item = $this->item();

        $this->actingAs($nobody)->get('/inventory')->assertForbidden();
        $this->actingAs($nobody)->getJson('/api/inventory/items')->assertForbidden();
        $this->actingAs($nobody)->postJson('/api/inventory/sales', ['items' => [['item_id' => $item->id, 'quantity' => 1]], 'payments' => [['method' => 'cash', 'amount' => 1500]]])->assertForbidden();
        $this->actingAs($nobody)->getJson('/api/inventory/vendors')->assertForbidden();
        $this->actingAs($nobody)->getJson('/api/inventory/movements')->assertForbidden();
    }

    public function test_each_permission_opens_only_its_own_doors(): void
    {
        $seller = $this->person(['make_sales']);
        $item = $this->item();

        $this->actingAs($seller)->get('/inventory/sales/new')->assertOk();
        $this->actingAs($seller)->get('/inventory/movements')->assertForbidden();
        $this->actingAs($seller)->get('/inventory/permissions')->assertForbidden();
        $this->actingAs($seller)->postJson("/api/inventory/items/{$item->id}/adjust", ['type' => 'add', 'quantity' => 5, 'reason' => 'test'])->assertForbidden();
        $this->actingAs($seller)->postJson('/api/inventory/vendors', ['name' => 'X', 'phone' => '1', 'payment_terms' => 'net7'])->assertForbidden();
    }

    public function test_adding_and_removing_stock_are_separate_permissions(): void
    {
        $item = $this->item();
        $adder = $this->person(['stock_adjustments']);
        $remover = $this->person(['stock_reductions']);

        $this->actingAs($adder)->postJson("/api/inventory/items/{$item->id}/adjust", ['type' => 'add', 'quantity' => 3, 'reason' => 'Found in store'])->assertOk();
        $this->actingAs($adder)->postJson("/api/inventory/items/{$item->id}/adjust", ['type' => 'remove', 'quantity' => 1, 'reason' => 'Oops'])->assertForbidden();
        $this->actingAs($remover)->postJson("/api/inventory/items/{$item->id}/adjust", ['type' => 'remove', 'quantity' => 1, 'reason' => 'Damaged'])->assertOk();
        $this->assertEquals(12, $item->fresh()->stock_quantity);
        $this->assertLedgerBalances();
    }

    public function test_only_the_owner_can_change_permissions_and_it_is_audited(): void
    {
        $admin = User::factory()->create(['role' => 'doctor']);
        $admin->forceFill(['is_owner' => true, 'owner_slot' => 1])->save();
        $manager = User::factory()->create(['role' => 'admin']);
        $this->actingAs($manager)->putJson('/api/inventory/permissions/'.$manager->id, ['permissions' => []])->assertForbidden();
        $staff = $this->person();
        $this->actingAs($staff)->putJson("/api/inventory/permissions/{$staff->id}", ['permissions' => ['make_sales']])->assertForbidden();

        $this->actingAs($admin)->putJson("/api/inventory/permissions/{$staff->id}", ['permissions' => ['make_sales', 'view_inventory']])->assertOk();
        $this->assertTrue($staff->fresh()->hasPermission('make_sales'));
        $this->assertFalse($staff->fresh()->hasPermission('give_discounts'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'permissions.updated']);

        $this->actingAs($admin)->putJson("/api/inventory/permissions/{$staff->id}", ['permissions' => ['not_a_real_one']])->assertUnprocessable();
        $this->actingAs($admin)->putJson("/api/inventory/permissions/{$admin->id}", ['permissions' => []])->assertUnprocessable();
    }

    public function test_administrator_is_not_a_clinical_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->assertTrue($admin->hasPermission('manage_vendors'));
        $this->assertFalse($admin->canViewClinical());
        $this->actingAs($admin)->get('/inventory')->assertOk();
        $this->actingAs($admin)->get('/nursing')->assertForbidden();
        $this->actingAs($admin)->get('/doctor')->assertForbidden();
    }

    // ---------------------------------------------------------------- selling

    public function test_a_sale_takes_stock_out_and_gives_a_receipt(): void
    {
        $seller = $this->person(['make_sales', 'view_sales_history']);
        $item = $this->item();

        $res = $this->sell($seller, $item, 2, ['payments' => [['method' => 'cash', 'amount' => 5000]]])->assertCreated();
        $this->assertEquals(2000.0, $res->json('data.change'));
        $this->assertEquals(8, $item->fresh()->stock_quantity);

        $sale = Sale::first();
        $this->assertEquals(3000.0, (float) $sale->total);
        // Change comes off the cash line so payments add up to the total.
        $this->assertEquals(3000.0, (float) $sale->payments()->sum('amount'));
        $this->assertDatabaseHas('stock_movements', ['item_id' => $item->id, 'type' => 'sale', 'quantity' => -2, 'balance_after' => 8, 'user_id' => $seller->id]);

        $this->actingAs($seller)->get("/inventory/sales/{$sale->id}/receipt")->assertOk()->assertSee($sale->number)->assertSee('Timolol');
        $this->assertLedgerBalances();
    }

    public function test_prices_come_from_the_server_not_the_browser(): void
    {
        $seller = $this->person(['make_sales']);
        $item = $this->item();
        $this->sell($seller, $item, 1, ['items' => [['item_id' => $item->id, 'quantity' => 1, 'unit_price' => 1, 'price' => 1]], 'payments' => [['method' => 'cash', 'amount' => 1500]]])->assertCreated();
        $this->assertEquals(1500.0, (float) Sale::first()->total);
    }

    public function test_cannot_oversell_and_nothing_is_recorded_when_it_fails(): void
    {
        $seller = $this->person(['make_sales']);
        $item = $this->item();
        $this->sell($seller, $item, 11)->assertUnprocessable();
        $this->assertEquals(10, $item->fresh()->stock_quantity);
        $this->assertSame(0, Sale::count());
        $this->assertLedgerBalances();
    }

    public function test_payment_must_cover_the_total(): void
    {
        $seller = $this->person(['make_sales']);
        $this->sell($seller, $this->item(), 2, ['payments' => [['method' => 'cash', 'amount' => 100]]])->assertUnprocessable()->assertJsonValidationErrors('payments');
        $this->assertSame(0, Sale::count());
    }

    public function test_discounts_need_their_own_permission(): void
    {
        $item = $this->item();
        $plain = $this->person(['make_sales']);
        $this->sell($plain, $item, 2, ['discount' => 500])->assertForbidden();

        $boss = $this->person(['make_sales', 'give_discounts']);
        $this->sell($boss, $item, 2, ['discount' => 500, 'payments' => [['method' => 'transfer', 'amount' => 2500]]])->assertCreated();
        $this->assertEquals(2500.0, (float) Sale::first()->total);
        $this->sell($boss, $item, 1, ['discount' => 99999])->assertUnprocessable();
    }

    public function test_sales_history_is_limited_to_your_own_unless_permitted(): void
    {
        $item = $this->item();
        $a = $this->person(['make_sales', 'view_sales_history']);
        $b = $this->person(['make_sales', 'view_sales_history']);
        $manager = $this->person(['view_all_sales']);
        $this->sell($a, $item, 1)->assertCreated();
        $this->sell($b, $item, 1)->assertCreated();

        $this->assertCount(1, $this->actingAs($a)->getJson('/api/inventory/sales')->json('data'));
        $this->assertCount(2, $this->actingAs($manager)->getJson('/api/inventory/sales')->json('data'));
        $theirs = Sale::where('sold_by', $b->id)->first();
        $this->actingAs($a)->getJson("/api/inventory/sales/{$theirs->id}")->assertNotFound();
        $this->actingAs($a)->getJson('/api/inventory/sales/export')->assertForbidden();
    }

    public function test_costs_and_profit_are_hidden_without_see_costs(): void
    {
        $item = $this->item();
        $viewer = $this->person(['view_inventory']);
        $accountant = $this->person(['view_inventory', 'see_costs']);
        $this->assertArrayNotHasKey('costPrice', $this->actingAs($viewer)->getJson('/api/inventory/items')->json('data.0'));
        $this->assertEquals(1000.0, $this->actingAs($accountant)->getJson('/api/inventory/items')->json('data.0.costPrice'));
        $this->assertArrayNotHasKey('costValue', $this->actingAs($viewer)->getJson('/api/inventory/items')->json('summary'));
    }

    // ---------------------------------------------------------------- receipts

    public function test_reprinting_an_old_receipt_needs_permission_and_is_logged(): void
    {
        $item = $this->item();
        $seller = $this->person(['make_sales']);
        $this->sell($seller, $item, 1)->assertCreated();
        $sale = Sale::first();

        // Just sold: the seller can open it freely.
        $this->actingAs($seller)->get("/inventory/sales/{$sale->id}/receipt")->assertOk();
        $this->assertSame(0, $sale->fresh()->reprint_count);

        // Later, without permission, it is refused; with permission it is counted and audited.
        $this->travel(2)->hours();
        $this->actingAs($seller)->get("/inventory/sales/{$sale->id}/receipt")->assertForbidden();
        $clerk = $this->person(['view_sales_history', 'reprint_receipts']);
        $this->actingAs($clerk)->get("/inventory/sales/{$sale->id}/receipt")->assertOk()->assertSee('REPRINT');
        $this->assertSame(1, $sale->fresh()->reprint_count);
        $this->assertDatabaseHas('activity_logs', ['action' => 'receipt.reprinted']);
    }

    // ---------------------------------------------------------------- returns

    public function test_a_return_can_put_goods_back_and_refunds_the_discounted_share(): void
    {
        $item = $this->item();
        $boss = $this->person(['make_sales', 'give_discounts', 'process_returns', 'view_all_sales']);
        $this->sell($boss, $item, 4, ['discount' => 600, 'payments' => [['method' => 'cash', 'amount' => 5400]]])->assertCreated();
        $sale = Sale::first()->load('lines');
        $line = $sale->lines->first();

        $this->actingAs($boss)->postJson("/api/inventory/sales/{$sale->id}/refund", ['lines' => [['sale_item_id' => $line->id, 'quantity' => 5]], 'method' => 'cash', 'reason' => 'Too many', 'restock' => true])->assertUnprocessable();
        $this->actingAs($boss)->postJson("/api/inventory/sales/{$sale->id}/refund", ['lines' => [['sale_item_id' => $line->id, 'quantity' => 2]], 'method' => 'cash', 'reason' => 'Changed mind', 'restock' => true])->assertOk();

        // 2 of 4 lines at 1500, less the 10% discount share: 2 × 1500 × 0.9 = 2700
        $this->assertEquals(2700.0, (float) $sale->returns()->sum('refund_amount'));
        $this->assertEquals(8, $item->fresh()->stock_quantity); // 10 - 4 + 2
        $this->assertSame('partially_refunded', $sale->fresh()->status);

        $this->actingAs($boss)->postJson("/api/inventory/sales/{$sale->id}/refund", ['lines' => [['sale_item_id' => $line->id, 'quantity' => 2]], 'method' => 'cash', 'reason' => 'Damaged', 'restock' => false])->assertOk();
        $this->assertEquals(8, $item->fresh()->stock_quantity); // not restocked
        $this->assertSame('refunded', $sale->fresh()->status);
        $this->assertLedgerBalances();
    }

    public function test_returns_need_their_permission(): void
    {
        $item = $this->item();
        $seller = $this->person(['make_sales', 'view_sales_history']);
        $this->sell($seller, $item, 1)->assertCreated();
        $sale = Sale::first();
        $this->actingAs($seller)->postJson("/api/inventory/sales/{$sale->id}/refund", ['lines' => [['sale_item_id' => $sale->lines()->first()->id, 'quantity' => 1]], 'method' => 'cash', 'reason' => 'x y z', 'restock' => true])->assertForbidden();
    }

    // ---------------------------------------------------------------- purchasing

    private function vendor(array $over = []): Vendor
    {
        return Vendor::create($over + ['name' => 'MediSupply', 'phone' => '0803', 'payment_terms' => 'net14']);
    }

    public function test_receiving_an_order_adds_stock_owes_the_vendor_and_can_be_paid(): void
    {
        $buyer = $this->person(['manage_orders', 'receive_stock', 'record_vendor_payments', 'manage_vendors']);
        $item = $this->item();
        $vendor = $this->vendor();

        $order = $this->actingAs($buyer)->postJson('/api/inventory/purchase-orders', [
            'vendor_id' => $vendor->id, 'send' => true, 'lines' => [['item_id' => $item->id, 'quantity' => 10, 'unit_cost' => 1100]],
        ])->assertCreated()->json('data');
        $this->assertSame('ordered', $order['status']);
        $this->assertEquals(11000.0, $order['total']);

        // Part delivery
        $this->actingAs($buyer)->postJson("/api/inventory/purchase-orders/{$order['id']}/receive", ['received_date' => today()->toDateString(), 'lines' => [['item_id' => $item->id, 'quantity' => 6, 'unit_cost' => 1100, 'expiry_date' => today()->addYear()->toDateString()]]])->assertOk()->assertJsonPath('data.status', 'partial');
        $this->assertEquals(16, $item->fresh()->stock_quantity);
        $this->assertEquals(1100.0, (float) $item->fresh()->cost_price);
        $this->assertEquals(6600.0, $vendor->fresh()->outstanding());

        // Cannot receive more than outstanding
        $this->actingAs($buyer)->postJson("/api/inventory/purchase-orders/{$order['id']}/receive", ['received_date' => today()->toDateString(), 'lines' => [['item_id' => $item->id, 'quantity' => 5, 'unit_cost' => 1100, 'expiry_date' => today()->addYear()->toDateString()]]])->assertUnprocessable();

        // Rest, paid on the day
        $this->actingAs($buyer)->postJson("/api/inventory/purchase-orders/{$order['id']}/receive", ['received_date' => today()->toDateString(), 'payment_amount' => 4400, 'payment_method' => 'transfer', 'lines' => [['item_id' => $item->id, 'quantity' => 4, 'unit_cost' => 1100, 'expiry_date' => today()->addYear()->toDateString()]]])->assertOk()->assertJsonPath('data.status', 'received');
        $this->assertEquals(6600.0, $vendor->fresh()->outstanding());

        // Pay it off; cannot overpay
        $this->actingAs($buyer)->postJson("/api/inventory/vendors/{$vendor->id}/payments", ['amount' => 9999, 'method' => 'cash', 'paid_on' => today()->toDateString()])->assertUnprocessable();
        $this->actingAs($buyer)->postJson("/api/inventory/vendors/{$vendor->id}/payments", ['amount' => 6600, 'method' => 'transfer', 'paid_on' => today()->toDateString()])->assertOk();
        $this->assertEquals(0.0, $vendor->fresh()->outstanding());
        $this->assertLedgerBalances();
    }

    public function test_the_vendor_credit_limit_is_enforced(): void
    {
        $buyer = $this->person(['receive_stock']);
        $item = $this->item();
        $vendor = $this->vendor(['credit_limit' => 5000]);
        $this->actingAs($buyer)->postJson('/api/inventory/receipts', ['vendor_id' => $vendor->id, 'received_date' => today()->toDateString(), 'lines' => [['item_id' => $item->id, 'quantity' => 10, 'unit_cost' => 1000, 'expiry_date' => today()->addYear()->toDateString()]]])->assertUnprocessable()->assertJsonValidationErrors('vendor');
        $this->assertEquals(10, $item->fresh()->stock_quantity);
    }

    public function test_receiving_and_ordering_are_separate_permissions(): void
    {
        $item = $this->item();
        $vendor = $this->vendor();
        $orderer = $this->person(['manage_orders']);
        $order = $this->actingAs($orderer)->postJson('/api/inventory/purchase-orders', ['vendor_id' => $vendor->id, 'send' => true, 'lines' => [['item_id' => $item->id, 'quantity' => 1, 'unit_cost' => 10]]])->assertCreated()->json('data');
        $this->actingAs($orderer)->postJson("/api/inventory/purchase-orders/{$order['id']}/receive", ['received_date' => today()->toDateString(), 'lines' => [['item_id' => $item->id, 'quantity' => 1, 'unit_cost' => 10]]])->assertForbidden();
        // Only drafts can be edited
        $this->actingAs($orderer)->putJson("/api/inventory/purchase-orders/{$order['id']}", ['vendor_id' => $vendor->id, 'lines' => [['item_id' => $item->id, 'quantity' => 1, 'unit_cost' => 10]]])->assertStatus(409);
    }

    // ---------------------------------------------------------------- counts and reports

    public function test_the_daily_report_adds_up(): void
    {
        $seller = $this->person(['make_sales']);
        $viewer = $this->person(['view_stock_movements', 'write_off_stock']);
        $this->travelTo(now()->subDays(2));
        $item = $this->item();

        $this->travelTo(now()->addDay());
        $this->sell($seller, $item, 2)->assertCreated();
        $this->travelBack();
        $this->sell($seller, $item, 3)->assertCreated();
        $this->actingAs($viewer)->postJson("/api/inventory/items/{$item->id}/write-off", ['quantity' => 1, 'reason' => 'broken'])->assertOk();

        $day = today()->toDateString();
        $report = $this->actingAs($viewer)->getJson("/api/inventory/daily-stock?from={$day}&to={$day}")->assertOk();
        $row = collect($report->json('rows'))->firstWhere('itemId', $item->id);
        $this->assertEquals(3, $report->json('totals.sold'));
        // nothing is typed in any more: the old counting endpoints are gone
        $this->actingAs($viewer)->postJson('/api/inventory/stock-count', ['lines' => []])->assertNotFound();
        $this->actingAs($viewer)->getJson('/api/inventory/daily-stock?from=2020-01-01&to=2020-06-01')->assertStatus(422);
        $this->assertEquals(8, $row['opening']);
        $this->assertEquals(3, $row['sold']);
        $this->assertEquals(1, $row['writtenOff']);
        $this->assertEquals(4, $row['closing']);
        $this->assertEqualsWithDelta($row['closing'], $row['opening'] + $row['received'] - $row['sold'] + $row['returned'] - $row['writtenOff'] + $row['adjusted'], 0.001);
    }

    public function test_a_write_off_cannot_take_stock_below_zero(): void
    {
        $viewer = $this->person(['write_off_stock']);
        $item = $this->item();
        $this->actingAs($viewer)->postJson("/api/inventory/items/{$item->id}/write-off", ['quantity' => 11, 'reason' => 'expired'])->assertUnprocessable();
        $this->assertEquals(10, $item->fresh()->stock_quantity);
    }

    // ---------------------------------------------------------------- the EMR link

    private function signedPrescription(bool $signed = true): array
    {
        $patient = Patient::create(['name' => 'Rx Patient', 'dob' => '1970-01-01', 'sex' => 'M', 'phone' => '0800']);
        $visit = Visit::create(['patient_id' => $patient->id, 'provider_id' => User::factory()->create(['role' => 'doctor'])->id, 'visit_date' => today(), 'visit_time' => '09:00', 'type' => 'Review', 'status' => 'completed', 'priority' => 'routine', 'checked_in_at' => now()]);
        $c = Consultation::create(['visit_id' => $visit->id, 'doctor_id' => $visit->provider_id]);
        if ($signed) {
            $c->forceFill(['signed_at' => now()])->save();
        }
        $med = $c->medications()->create(['drug' => 'Timolol 0.5% eye drops', 'eye' => 'OU', 'dose' => '1 drop', 'frequency' => 'BD', 'duration' => '30 days', 'position' => 0]);

        return [$visit, $med, $patient];
    }

    public function test_dispensing_sells_a_prescribed_drug_and_links_it_to_the_visit(): void
    {
        $pharm = $this->person(['dispense_prescriptions']);
        $item = $this->item();
        [$visit, $med, $patient] = $this->signedPrescription();

        $queue = $this->actingAs($pharm)->getJson('/api/inventory/dispensing')->assertOk()->json('data');
        $this->assertSame($visit->id, $queue[0]['visitId']);
        $this->assertSame($item->id, $queue[0]['medications'][0]['matches'][0]['id']);
        $this->assertArrayNotHasKey('hpi', $queue[0]);

        $this->actingAs($pharm)->postJson('/api/inventory/sales', ['visit_id' => $visit->id, 'items' => [['item_id' => $item->id, 'quantity' => 1, 'medication_order_id' => $med->id]], 'payments' => [['method' => 'cash', 'amount' => 1500]]])->assertCreated();

        $this->assertNotNull($med->fresh()->dispensed_at);
        $this->assertEquals(9, $item->fresh()->stock_quantity);
        $this->assertSame($patient->id, Sale::first()->patient_id);
        $this->assertSame($visit->id, Sale::first()->visit_id);

        // Cannot be dispensed twice
        $this->actingAs($pharm)->postJson('/api/inventory/sales', ['visit_id' => $visit->id, 'items' => [['item_id' => $item->id, 'quantity' => 1, 'medication_order_id' => $med->id]], 'payments' => [['method' => 'cash', 'amount' => 1500]]])->assertUnprocessable();
        $this->assertEquals(9, $item->fresh()->stock_quantity);
        $this->actingAs($pharm)->getJson('/api/inventory/dispensing')->assertJsonCount(0, 'data');
    }

    public function test_dispense_only_staff_cannot_sell_other_things_and_unsigned_rx_is_hidden(): void
    {
        $pharm = $this->person(['dispense_prescriptions']);
        $item = $this->item();
        $other = $this->item(['name' => 'Spectacle case', 'category' => 'optical', 'is_dispensable' => false]);
        [$visit, $med] = $this->signedPrescription();
        $this->actingAs($pharm)->postJson('/api/inventory/sales', ['items' => [['item_id' => $other->id, 'quantity' => 1]], 'payments' => [['method' => 'cash', 'amount' => 1500]]])->assertForbidden();

        $this->signedPrescription(false);
        $this->actingAs($pharm)->getJson('/api/inventory/dispensing')->assertJsonCount(1, 'data');
    }

    public function test_a_prescription_from_another_visit_cannot_be_dispensed(): void
    {
        $pharm = $this->person(['dispense_prescriptions']);
        $item = $this->item();
        [$v1, $med1] = $this->signedPrescription();
        [$v2] = $this->signedPrescription();
        $this->actingAs($pharm)->postJson('/api/inventory/sales', ['visit_id' => $v2->id, 'items' => [['item_id' => $item->id, 'quantity' => 1, 'medication_order_id' => $med1->id]], 'payments' => [['method' => 'cash', 'amount' => 1500]]])->assertUnprocessable();
        $this->assertNull($med1->fresh()->dispensed_at);
    }

    public function test_the_seeded_demo_books_balance(): void
    {
        $this->seed();
        $this->assertGreaterThan(20, Item::count());
        $this->assertGreaterThan(20, Sale::count());
        $this->assertLedgerBalances();
        $this->assertTrue(User::where('email', 'admin@crystaleye.test')->first()->isAdmin());
    }

    // ---------------------------------------------------------------- batches and expiry

    private function batch(Item $item, float $qty, ?string $expiry, ?string $number = null): void
    {
        app(\App\Services\StockLedger::class)->move($item, StockMovement::RECEIPT, $qty, null, null, 100, null, $number, $expiry);
    }

    public function test_a_delivery_becomes_a_batch_with_its_expiry_and_medicines_need_one(): void
    {
        $buyer = $this->person(['receive_stock']);
        $item = $this->item();
        $vendor = $this->vendor();
        $line = fn ($extra) => ['vendor_id' => $vendor->id, 'received_date' => today()->toDateString(), 'lines' => [['item_id' => $item->id, 'quantity' => 5, 'unit_cost' => 100] + $extra]];

        $this->actingAs($buyer)->postJson('/api/inventory/receipts', $line([]))->assertUnprocessable();
        $this->actingAs($buyer)->postJson('/api/inventory/receipts', $line(['expiry_date' => today()->subDay()->toDateString()]))->assertUnprocessable();
        $this->actingAs($buyer)->postJson('/api/inventory/receipts', $line(['expiry_date' => today()->addMonths(8)->toDateString(), 'batch_number' => 'LOT-77']))->assertCreated();

        $this->assertDatabaseHas('item_batches', ['item_id' => $item->id, 'batch_number' => 'LOT-77', 'quantity' => 5]);
        $this->assertDatabaseHas('goods_receipt_items', ['batch_number' => 'LOT-77']);
        $this->assertEquals(15, $item->fresh()->stock_quantity);
        $this->assertLedgerBalances();
    }

    public function test_sales_take_the_soonest_expiring_batch_first(): void
    {
        $item = $this->item(['name' => 'Frame', 'category' => 'optical']); // 10 with no expiry
        $this->batch($item, 5, today()->addMonths(9)->toDateString(), 'LATE');
        $this->batch($item, 5, today()->addMonths(2)->toDateString(), 'SOON');
        $seller = $this->person(['make_sales']);

        $this->sell($seller, $item, 7)->assertCreated();

        // SOON (5) goes first, then LATE (2 of 5); the undated batch is last resort
        $this->assertEquals(0, \App\Models\ItemBatch::where('batch_number', 'SOON')->value('quantity'));
        $this->assertEquals(3, \App\Models\ItemBatch::where('batch_number', 'LATE')->value('quantity'));
        $this->assertEquals(10, \App\Models\ItemBatch::whereNull('batch_number')->value('quantity'));
        $this->assertSame(2, \Illuminate\Support\Facades\DB::table('stock_movement_batches')->where('quantity', '<', 0)->count());
        $this->assertLedgerBalances();
    }

    public function test_expired_stock_cannot_be_sold_but_can_be_written_off(): void
    {
        $item = $this->item(); // 10, undated
        $this->batch($item, 4, today()->subDays(3)->toDateString(), 'OLD');
        $seller = $this->person(['make_sales', 'write_off_stock']);

        $item = $item->fresh();
        $this->assertEquals(14, $item->stock_quantity);
        $this->assertEquals(4, $item->expiredQuantity());
        $this->assertEquals(10, $item->availableQuantity());

        $this->sell($seller, $item, 10)->assertCreated(); // the 10 good ones
        $this->sell($seller, $item, 1)->assertUnprocessable()->assertJsonValidationErrors('items'); // only expired left
        $this->assertEquals(4, $item->fresh()->stock_quantity);
        $this->assertTrue($item->fresh()->isOut());

        $this->actingAs($seller)->postJson("/api/inventory/items/{$item->id}/write-off", ['quantity' => 4, 'reason' => 'expired'])->assertOk();
        $this->assertEquals(0, $item->fresh()->stock_quantity);
        $this->assertLedgerBalances();
    }

    public function test_a_return_goes_back_into_the_batch_it_came_from(): void
    {
        $item = $this->item(['name' => 'Frame', 'category' => 'optical']);
        $this->batch($item, 5, today()->addMonths(3)->toDateString(), 'SOON');
        $boss = $this->person(['make_sales', 'process_returns', 'view_all_sales']);
        $this->sell($boss, $item, 2)->assertCreated(); // SOON is the earliest dated; undated is last
        $sale = Sale::first();
        $this->assertEquals(3, \App\Models\ItemBatch::where('batch_number', 'SOON')->value('quantity'));

        $this->actingAs($boss)->postJson("/api/inventory/sales/{$sale->id}/refund", ['lines' => [['sale_item_id' => $sale->lines()->first()->id, 'quantity' => 2]], 'method' => 'cash', 'reason' => 'Changed mind', 'restock' => true])->assertOk();
        $this->assertEquals(5, \App\Models\ItemBatch::where('batch_number', 'SOON')->value('quantity'));
        $this->assertLedgerBalances();
    }

    public function test_item_batches_are_listed_soonest_first(): void
    {
        $viewer = $this->person(['view_inventory']);
        $item = $this->item(['name' => 'Frame', 'category' => 'optical']);
        $this->batch($item, 2, today()->addMonths(8)->toDateString(), 'B-LATE');
        $this->batch($item, 3, today()->addDays(20)->toDateString(), 'B-SOON');
        $rows = $this->actingAs($viewer)->getJson("/api/inventory/items/{$item->id}/batches")->assertOk()->json('data');
        $this->assertSame(['B-SOON', 'B-LATE', null], array_column($rows, 'batch'));
        $this->assertTrue($rows[0]['soon']);
    }

    public function test_doctors_see_whether_a_drug_can_be_dispensed_and_nothing_more(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor']);
        $nurse = User::factory()->create(['role' => 'nurse']);
        $item = $this->item(['name' => 'Latanoprost 0.005% eye drops', 'low_stock_threshold' => 3]); // 10 in stock
        $low = $this->item(['name' => 'Moxifloxacin 0.5% eye drops', 'low_stock_threshold' => 20]);
        $gone = Item::create(['name' => 'Atropine 1% eye drops', 'category' => 'medication', 'unit' => 'bottle', 'price' => 900, 'is_dispensable' => true]);
        $this->batch($gone, 4, today()->subDay()->toDateString()); // what is left has expired

        $drugs = ['Latanoprost 0.005% eye drops', 'Moxifloxacin 0.5%', 'Atropine 1%', 'Some unknown drug'];
        $res = $this->actingAs($doctor)->postJson('/api/stock-hints', ['drugs' => $drugs])->assertOk();
        $this->assertSame(['Latanoprost 0.005% eye drops' => 'in_stock', 'Moxifloxacin 0.5%' => 'low', 'Atropine 1%' => 'out', 'Some unknown drug' => 'not_stocked'], $res->json('hints'));
        $this->assertStringNotContainsString('price', $res->getContent());
        $this->actingAs($nurse)->postJson('/api/stock-hints', ['drugs' => $drugs])->assertForbidden();
    }

    public function test_the_sale_screen_can_load_the_whole_catalogue_including_what_is_out_of_stock(): void
    {
        $seller = $this->person(['make_sales']);
        foreach (range(1, 25) as $n) {
            Item::create(['name' => sprintf('Tile item %02d', $n), 'category' => 'optical', 'unit' => 'pair', 'price' => 1000]);
        }
        $sold = $this->item(['name' => 'Tile item with stock']); // 10 in stock

        $normal = $this->actingAs($seller)->getJson('/api/inventory/items/lookup')->assertOk()->json('data');
        $this->assertCount(20, $normal); // the quick search keeps its small limit

        $all = $this->actingAs($seller)->getJson('/api/inventory/items/lookup?all=1')->assertOk()->json('data');
        $this->assertGreaterThanOrEqual(26, count($all));
        $out = collect($all)->firstWhere('name', 'Tile item 01');
        $this->assertEquals(0, $out['availableQuantity']); // greyed out on the screen, not hidden
        $this->assertArrayNotHasKey('costPrice', $out);      // a seller without cost access never gets costs
        $this->assertEquals(10, collect($all)->firstWhere('id', $sold->id)['availableQuantity']);
    }

    public function test_long_lists_come_in_pages_but_dropdowns_can_still_ask_for_everyone(): void
    {
        $buyer = $this->person(['manage_vendors', 'view_stock_movements']);
        foreach (range(1, 30) as $n) {
            Vendor::create(['name' => sprintf('Supplier %02d', $n), 'phone' => '080'.$n, 'payment_terms' => 'net14']);
        }

        // the vendors screen asks for a page
        $p1 = $this->actingAs($buyer)->getJson('/api/inventory/vendors?page=1')->assertOk();
        $this->assertCount(25, $p1->json('data'));
        $this->assertSame(2, $p1->json('meta.last_page'));
        $this->assertSame(30, $p1->json('meta.total'));
        $this->assertCount(5, $this->actingAs($buyer)->getJson('/api/inventory/vendors?page=2')->json('data'));
        // searching narrows the pages too
        $this->assertSame(1, $this->actingAs($buyer)->getJson('/api/inventory/vendors?page=1&q=Supplier 07')->json('meta.total'));
        // a dropdown that sends no page still gets the whole list
        $this->assertCount(30, $this->actingAs($buyer)->getJson('/api/inventory/vendors?active=1')->json('data'));
    }

    public function test_the_dispensing_queue_is_paged_when_asked(): void
    {
        $pharm = $this->person(['dispense_prescriptions']);
        $p = $this->actingAs($pharm)->getJson('/api/inventory/dispensing?page=1')->assertOk();
        $this->assertSame(1, $p->json('meta.current_page'));
        $this->assertSame(0, $p->json('meta.total'));
    }

    public function test_profit_and_stock_value_are_worked_out_from_the_sales(): void
    {
        $seller = $this->person(['make_sales', 'give_discounts', 'write_off_stock']);
        $boss = $this->person(['see_costs']);
        $item = $this->item(); // cost 1000, price 1500, 10 on the shelf

        $this->sell($seller, $item, 3)->assertCreated();                                   // revenue 4500, cost 3000
        $this->sell($seller, $item, 2, ['discount' => 300, 'payments' => [['method' => 'cash', 'amount' => 3000]]])->assertCreated(); // revenue 2700, cost 2000
        $this->actingAs($seller)->postJson("/api/inventory/items/{$item->id}/write-off", ['quantity' => 1, 'reason' => 'broken'])->assertOk(); // loses 1000

        // sold with no cost price: kept out of profit, but shown
        $free = Item::create(['name' => 'Mystery item', 'category' => 'other', 'unit' => 'piece', 'price' => 500]);
        app(\App\Services\StockLedger::class)->move($free, StockMovement::OPENING, 5, 'Opening stock');
        $this->sell($seller, $free->fresh(), 1)->assertCreated();

        $d = today()->toDateString();
        $r = $this->actingAs($boss)->getJson("/api/inventory/profit?from={$d}&to={$d}")->assertOk();
        $this->assertEquals(7200, $r->json('profit.revenue'));
        $this->assertEquals(5000, $r->json('profit.cost'));
        $this->assertEquals(2200, $r->json('profit.gross'));
        $this->assertEquals(1000, $r->json('profit.writtenOff'));
        $this->assertEquals(1200, $r->json('profit.net'));
        $this->assertEquals(500, $r->json('profit.uncosted'));
        $this->assertSame(3, $r->json('profit.salesCount'));
        $this->assertEquals(2200, collect($r->json('products'))->firstWhere('itemId', $item->id)['gross']);

        // the shelf: 4 of the first item left (10 - 3 - 2 - 1), 4 of the second, which has no cost
        $this->assertEquals(4000, $r->json('stock.costValue'));
        $this->assertEquals(4 * 1500 + 4 * 500, $r->json('stock.retailValue'));
        $this->assertSame(1, $r->json('stock.noCost'));

        // the same lines feed the valuation table, so the two views agree
        $v = $this->actingAs($boss)->getJson("/api/inventory/stock-valuation?from={$d}&to={$d}&q=Timolol")->assertOk();
        $row = $v->json('data.0');
        $this->assertEquals(4, $row['quantity']);
        $this->assertEquals(4000, $row['costValue']);
        $this->assertEquals(5, $row['soldUnits']);
        $this->assertEquals(2200, $row['profit']);

        // only people allowed to see costs get any of it
        $nosy = $this->person(['make_sales', 'view_inventory']);
        $this->actingAs($nosy)->getJson('/api/inventory/profit')->assertForbidden();
        $this->actingAs($nosy)->getJson('/api/inventory/stock-valuation')->assertForbidden();
        $this->actingAs($nosy)->get('/inventory/profit')->assertForbidden();
        $this->actingAs($boss)->get('/inventory/profit')->assertOk()->assertSee('Profit &amp; stock value', false);
    }
}
