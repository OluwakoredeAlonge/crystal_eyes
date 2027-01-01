<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationOrder extends Model
{
    public $timestamps = false;

    protected $fillable = ['drug', 'eye', 'dose', 'frequency', 'duration', 'notes', 'position'];

    protected function casts(): array
    {
        return ['dispensed_at' => 'datetime'];
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }
}
