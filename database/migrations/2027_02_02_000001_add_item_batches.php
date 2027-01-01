<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stock is held in batches so each delivery keeps its own expiry date. items.stock_quantity stays the total of its batches.
        Schema::create('item_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->string('batch_number', 60)->nullable();
            $t->date('expiry_date')->nullable();
            $t->decimal('quantity', 12, 2)->default(0);
            $t->date('received_on');
            $t->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('unit_cost', 12, 2)->nullable();
            $t->timestamps();
            $t->index(['item_id', 'expiry_date']);
        });

        // Which batches a movement took from or added to.
        Schema::create('stock_movement_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_movement_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_batch_id')->constrained()->cascadeOnDelete();
            $t->decimal('quantity', 12, 2);
        });

        Schema::table('goods_receipt_items', function (Blueprint $t) {
            $t->string('batch_number', 60)->nullable();
            $t->date('expiry_date')->nullable();
        });

        // Existing stock becomes one batch per item, keeping the item's old single expiry date.
        foreach (DB::table('items')->where('stock_quantity', '>', 0)->get() as $i) {
            DB::table('item_batches')->insert([
                'item_id' => $i->id, 'batch_number' => null, 'expiry_date' => $i->expiry_date, 'quantity' => $i->stock_quantity,
                'received_on' => now()->toDateString(), 'unit_cost' => $i->cost_price, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('goods_receipt_items', fn (Blueprint $t) => $t->dropColumn(['batch_number', 'expiry_date']));
        Schema::dropIfExists('stock_movement_batches');
        Schema::dropIfExists('item_batches');
    }
};
