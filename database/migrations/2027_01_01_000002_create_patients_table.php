<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('mrn', 20)->unique();
            $table->string('name')->index();
            $table->date('dob');
            $table->char('sex', 1);
            $table->string('phone', 30)->index();
            $table->string('address')->nullable();
            $table->string('occupation')->nullable();
            $table->string('next_of_kin')->nullable();
            $table->string('insurance')->nullable();
            $table->json('allergies')->nullable();
            $table->json('systemic')->nullable();
            $table->json('ocular_history')->nullable();
            $table->json('current_meds')->nullable();
            $table->json('family_history')->nullable();
            $table->boolean('wears_glasses')->default(false);
            $table->boolean('contact_lenses')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
