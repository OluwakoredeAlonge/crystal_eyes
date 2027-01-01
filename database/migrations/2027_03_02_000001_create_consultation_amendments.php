<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every time a doctor reopens a signed consultation, the version that was signed is kept here. */
    public function up(): void
    {
        Schema::create('consultation_amendments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason', 300)->nullable();
            $t->timestamp('originally_signed_at')->nullable();
            $t->json('snapshot');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_amendments');
    }
};
