<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('hpi')->nullable();
            $table->text('ros')->nullable();
            $table->json('slit')->nullable();
            $table->json('fundus')->nullable();
            $table->json('drawings')->nullable();
            $table->json('refraction')->nullable();
            $table->boolean('cycloplegic')->default(false);
            $table->text('glasses_advice')->nullable();
            $table->text('plan')->nullable();
            $table->text('counselling')->nullable();
            $table->string('follow_up', 40)->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->string('code', 12)->index();
            $table->string('label');
            $table->string('eye', 2);
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('medication_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->string('drug');
            $table->string('eye', 2);
            $table->string('dose');
            $table->string('frequency', 30);
            $table->string('duration', 30);
            $table->string('notes')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('clinical_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // investigation | procedure | referral
            $table->string('name');
            $table->string('eye', 2)->nullable();
            $table->boolean('urgent')->default(false);
            $table->string('status', 20)->default('ordered');
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('clinical_orders');
        Schema::dropIfExists('medication_orders');
        Schema::dropIfExists('diagnoses');
        Schema::dropIfExists('consultations');
    }
};
