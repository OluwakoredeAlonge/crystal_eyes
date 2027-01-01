<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_owner')->default(false);
            // 1 for the owner and NULL for everybody else. Being unique, the database itself refuses a second owner.
            $t->unsignedTinyInteger('owner_slot')->nullable()->unique();
            $t->boolean('is_active')->default(true);
            $t->boolean('must_change_password')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_owner', 'owner_slot', 'is_active', 'must_change_password']));
    }
};
