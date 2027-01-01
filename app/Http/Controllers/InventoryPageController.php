<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Support\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Renders the Blade shells for the inventory section; Alpine loads the data from the JSON API. */
class InventoryPageController extends Controller
{
    public function overview(): View
    {
        return view('pages.inventory.overview');
    }

    public function items(): View
    {
        return view('pages.inventory.items');
    }

    public function dailyStock(): View
    {
        return view('pages.inventory.daily-stock');
    }

    public function profit(): View
    {
        return view('pages.inventory.profit');
    }

    public function movements(): View
    {
        return view('pages.inventory.movements');
    }

    public function sales(): View
    {
        return view('pages.inventory.sales');
    }

    public function newSale(Request $request): View
    {
        return view('pages.inventory.sale-new', ['visitId' => $request->integer('visit') ?: null]);
    }

    public function orders(): View
    {
        return view('pages.inventory.orders');
    }

    public function vendors(): View
    {
        return view('pages.inventory.vendors');
    }

    public function dispensing(): View
    {
        return view('pages.inventory.dispensing');
    }

    public function permissions(): View
    {
        return view('pages.inventory.permissions');
    }

    /**
     * The printable receipt. The person who made the sale may open it for a few minutes afterwards without any permission (that is
     * the receipt the customer takes away). After that, opening it is a reprint: it needs "Reprint receipts", is counted on the sale
     * and is written to the activity log.
     */
    public function receipt(Request $request, Sale $sale): View
    {
        $user = $request->user();
        $free = $sale->sold_by === $user->id && $sale->created_at->gte(now()->subMinutes((int) config('inventory.receipt_grace_minutes')));

        if ($free) {
            $sale->first_printed_at ??= now();
            $sale->saveQuietly();
        } else {
            abort_unless($user->hasPermission('reprint_receipts'), 403, 'You have not been given permission to reprint receipts.');
            $sale->increment('reprint_count');
            Audit::log('receipt.reprinted', $sale, ['number' => $sale->number, 'count' => $sale->reprint_count]);
        }

        return view('inventory.receipt', ['sale' => $sale->load(['lines', 'payments', 'seller', 'patient', 'returns']), 'reprint' => ! $free]);
    }
}
