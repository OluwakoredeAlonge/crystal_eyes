<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventory, purchasing and point-of-sale tables.
 *
 * Design notes (modelled on how UbiquePOS tracks stock):
 *  - items.stock_quantity is only ever changed through App\Services\StockLedger, which writes a row to
 *    stock_movements holding the balance after the change. The ledger is therefore always reconcilable.
 *  - Money columns are decimal(12,2); quantities are decimal(12,2) so drops/ml and part-packs can be tracked.
 *  - Vendor balances are derived (goods received minus payments), never stored, so they cannot drift.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category', 40)->nullable();
            $t->string('contact_person')->nullable();
            $t->string('phone', 30);
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->string('payment_terms', 20)->default('immediate');
            $t->decimal('credit_limit', 12, 2)->default(0);
            $t->string('bank_name')->nullable();
            $t->string('account_number', 20)->nullable();
            $t->string('account_name')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index('name');
        });

        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category', 30)->index();
            $t->string('unit', 30)->default('piece');
            $t->text('description')->nullable();
            $t->string('barcode', 64)->nullable()->unique();
            $t->decimal('cost_price', 12, 2)->nullable();
            $t->decimal('price', 12, 2);
            $t->decimal('stock_quantity', 12, 2)->default(0);
            $t->decimal('low_stock_threshold', 12, 2)->nullable();
            $t->decimal('reorder_quantity', 12, 2)->nullable();
            $t->date('expiry_date')->nullable();
            $t->foreignId('default_vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $t->boolean('is_dispensable')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index('name');
        });

        // Every change to stock, oldest to newest. quantity is signed; balance_after is the stock once it was applied.
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->string('type', 20);
            $t->decimal('quantity', 12, 2);
            $t->decimal('balance_after', 12, 2);
            $t->decimal('unit_cost', 12, 2)->nullable();
            $t->string('reason', 60)->nullable();
            $t->string('reference_type', 40)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['item_id', 'created_at']);
            $t->index(['type', 'created_at']);
            $t->index('created_at');
            $t->index(['reference_type', 'reference_id']);
        });

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('draft')->index(); // draft, ordered, partial, received, cancelled
            $t->date('expected_date')->nullable();
            $t->timestamp('ordered_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->decimal('total', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 12, 2);
            $t->decimal('received_quantity', 12, 2)->default(0);
            $t->decimal('unit_cost', 12, 2);
        });

        Schema::create('goods_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $t->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('received_date');
            $t->string('waybill_number')->nullable();
            $t->decimal('total_amount', 12, 2);
            $t->date('due_date')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'received_date']);
        });

        Schema::create('goods_receipt_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 12, 2);
            $t->decimal('unit_cost', 12, 2);
            $t->decimal('total', 12, 2);
        });

        Schema::create('vendor_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $t->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
            $t->date('paid_on');
            $t->decimal('amount', 12, 2);
            $t->string('method', 20);
            $t->string('reference')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamps();
            $t->index(['vendor_id', 'paid_on']);
        });

        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $t->string('customer_name')->nullable();
            $t->decimal('subtotal', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('total', 12, 2);
            $t->decimal('amount_tendered', 12, 2);
            $t->decimal('change_given', 12, 2)->default(0);
            $t->string('status', 20)->default('completed'); // completed, partially_refunded, refunded
            $t->foreignId('sold_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('first_printed_at')->nullable();
            $t->unsignedInteger('reprint_count')->default(0);
            $t->timestamps();
            $t->index('created_at');
            $t->index(['sold_by', 'created_at']);
        });

        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->string('item_name');
            $t->decimal('quantity', 12, 2);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('unit_cost', 12, 2)->nullable();
            $t->decimal('total', 12, 2);
            $t->decimal('returned_quantity', 12, 2)->default(0);
        });

        // Net amounts by method: together they equal sales.total (any change handed back is taken off the cash line).
        Schema::create('sale_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->string('method', 20);
            $t->decimal('amount', 12, 2);
            $t->string('reference')->nullable();
        });

        Schema::create('sale_returns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sale_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 12, 2);
            $t->decimal('refund_amount', 12, 2);
            $t->string('refund_method', 20);
            $t->boolean('restocked')->default(true);
            $t->string('reason')->nullable();
            $t->foreignId('returned_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });

        // One physical count per day. Variances are applied to stock when the count is finalised.
        Schema::create('stock_counts', function (Blueprint $t) {
            $t->id();
            $t->date('count_date')->unique();
            $t->string('status', 12)->default('draft'); // draft, final
            $t->foreignId('counted_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('finalised_at')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_count_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_count_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('expected_quantity', 12, 2)->nullable();
            $t->decimal('counted_quantity', 12, 2);
            $t->decimal('variance', 12, 2)->nullable();
            $t->unique(['stock_count_id', 'item_id']);
        });
    }

    public function down(): void
    {
        foreach (['stock_count_items', 'stock_counts', 'sale_returns', 'sale_payments', 'sale_items', 'sales', 'vendor_payments',
            'goods_receipt_items', 'goods_receipts', 'purchase_order_items', 'purchase_orders', 'stock_movements', 'items', 'vendors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
