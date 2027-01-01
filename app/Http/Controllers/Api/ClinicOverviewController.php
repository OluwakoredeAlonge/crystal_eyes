<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Item;
use App\Models\Patient;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Visit;
use Illuminate\Http\JsonResponse;

/** Live numbers for the owner's Overview page: one small block of facts per sidebar menu. Owner only (see routes). */
class ClinicOverviewController extends Controller
{
    public function index(): JsonResponse
    {
        $today = today();
        $day = fn (string $date) => Visit::onDate($date);
        $status = fn (string ...$s) => $day($today->toDateString())->whereIn('status', $s)->count();
        $money = fn ($n) => '₦'.number_format((float) $n, 0);

        $items = Item::where('is_active', true)->get();
        $salesToday = Sale::whereDate('created_at', $today);
        $salesMonth = Sale::where('created_at', '>=', $today->copy()->startOfMonth());
        $owed = Vendor::withSum('receipts', 'total_amount')->withSum('payments', 'amount')->get()
            ->sum(fn ($v) => (float) $v->receipts_sum_total_amount - (float) $v->payments_sum_amount);
        $staff = User::where('is_active', true);

        return response()->json(['cards' => [
            'dashboard' => ['stats' => [['Visits today', $day($today->toDateString())->count()], ['Completed', $status('completed')]]],
            'nursing' => ['badge' => $status('waiting', 'triage'), 'stats' => [['Waiting for triage', $status('waiting')], ['In triage', $status('triage')]]],
            'doctor' => ['badge' => $status('ready'), 'stats' => [['Ready for the doctor', $status('ready')], ['In consultation', $status('in-consult')]]],
            'registration' => ['stats' => [['New patients today', Patient::whereDate('created_at', $today)->count()], ['Checked in today', Visit::whereDate('checked_in_at', $today)->count()]]],
            'schedule' => ['stats' => [['Booked today', $day($today->toDateString())->count()], ['Tomorrow', $day($today->copy()->addDay()->toDateString())->count()]]],
            'patients' => ['stats' => [['Patients on file', Patient::count()], ['New this month', Patient::where('created_at', '>=', $today->copy()->startOfMonth())->count()]]],
            'visits' => ['stats' => [['All visits', Visit::count()], ['This month', Visit::where('visit_date', '>=', $today->copy()->startOfMonth()->toDateString())->count()]]],

            'inv-overview' => ['stats' => [['Items', $items->count()], ['Low or out', $items->filter(fn ($i) => $i->isLow() || $i->isOut())->count()]]],
            'new-sale' => ['stats' => [['Sales today', (clone $salesToday)->count()], ['Taken today', $money((clone $salesToday)->sum('total'))]]],
            'dispensing' => ['badge' => $waiting = Consultation::whereNotNull('signed_at')->where('signed_at', '>=', now()->subDays(14))
                ->whereHas('medications', fn ($q) => $q->whereNull('dispensed_at'))->count(), 'stats' => [['Prescriptions waiting', $waiting]]],
            'sales' => ['stats' => [['Sales this month', (clone $salesMonth)->count()], ['Worth', $money((clone $salesMonth)->sum('total'))]]],
            'items' => ['stats' => [['Out of stock', $items->filter->isOut()->count()], ['Expiring soon', $items->filter->expiresSoon()->count()]]],
            'daily' => ['stats' => [['Items that moved today', StockMovement::whereDate('created_at', $today)->distinct('item_id')->count('item_id')]]],
            'profit' => ['stats' => [['Stock at cost', $money($items->sum(fn ($i) => (float) $i->stock_quantity * (float) ($i->cost_price ?? 0)))], ['Stock at selling price', $money($items->sum(fn ($i) => (float) $i->stock_quantity * (float) $i->price))]]],
            'movements' => ['stats' => [['Movements today', StockMovement::whereDate('created_at', $today)->count()]]],
            'orders' => ['stats' => [['Open orders', PurchaseOrder::whereIn('status', [PurchaseOrder::ORDERED, PurchaseOrder::PARTIAL])->count()]]],
            'vendors' => ['stats' => [['Vendors', Vendor::where('is_active', true)->count()], ['Owed to them', $money($owed)]]],

            'staff' => ['stats' => [['Active staff', (clone $staff)->count()], ['Yet to sign in', (clone $staff)->where('must_change_password', true)->count()]]],
            'permissions' => ['stats' => [['People with inventory access', (clone $staff)->where('role', '!=', User::ROLE_ADMIN)->where('is_owner', false)->get()->filter(fn ($u) => ! empty($u->permissions))->count()]]],
        ]]);
    }
}
