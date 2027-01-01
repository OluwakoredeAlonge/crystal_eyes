<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What an individual staff member has been allowed to do in inventory (see User::PERMISSIONS).
        // Nothing is granted by default: the clinic administrator ticks each one.
        Schema::table('users', function (Blueprint $t) {
            $t->json('permissions')->nullable()->after('title');
        });

        // A prescribed drug is "dispensed" once it has been sold against the visit it was prescribed on.
        Schema::table('medication_orders', function (Blueprint $t) {
            $t->timestamp('dispensed_at')->nullable();
            $t->foreignId('dispensed_sale_item_id')->nullable()->constrained('sale_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('medication_orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('dispensed_sale_item_id');
            $t->dropColumn('dispensed_at');
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('permissions'));
    }
};
