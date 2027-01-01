<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            // Clinical records are never cascade-deleted with the patient.
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('visit_date');
            $table->string('visit_time', 5);
            $table->string('type');
            $table->string('status', 20)->default('scheduled');
            $table->string('priority', 20)->default('routine');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();

            $table->index(['visit_date', 'status']);
            $table->index(['patient_id', 'visit_date']);
        });

        Schema::create('triages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('nurse_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('chief_complaint')->nullable();
            $table->json('complaint_tags')->nullable();
            $table->string('onset', 30)->nullable();
            $table->string('duration', 60)->nullable();
            $table->string('laterality', 2)->nullable();
            $table->unsignedTinyInteger('pain')->default(0);
            $table->json('symptoms')->nullable();
            $table->json('red_flags')->nullable();
            $table->string('priority', 20)->default('routine');
            $table->json('vitals')->nullable();
            $table->json('va')->nullable();
            $table->decimal('iop_od', 4, 1)->nullable();
            $table->decimal('iop_os', 4, 1)->nullable();
            $table->string('iop_method', 40)->nullable();
            $table->string('iop_time', 5)->nullable();
            $table->json('pupils')->nullable();
            $table->string('rapd', 4)->default('none');
            $table->json('color_vision')->nullable();
            $table->string('eom')->nullable();
            $table->json('confrontation')->nullable();
            $table->json('autoref')->nullable();
            $table->json('kerato')->nullable();
            $table->json('amsler')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('triages');
        Schema::dropIfExists('visits');
    }
};
