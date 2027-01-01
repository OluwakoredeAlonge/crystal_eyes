<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** "QDS" is not in the prescription frequency list ("QID" is), so the dropdown could not show it. */
    public function up(): void
    {
        DB::table('medication_orders')->where('frequency', 'QDS')->update(['frequency' => 'QID']);
    }

    public function down(): void
    {
        // not reversible: the value was never a valid choice
    }
};
