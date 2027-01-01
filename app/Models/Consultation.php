<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    protected $guarded = ['id', 'signed_at'];

    protected function casts(): array
    {
        return [
            'slit' => 'array',
            'fundus' => 'array',
            'drawings' => 'array',
            'refraction' => 'array',
            'cycloplegic' => 'boolean',
            'signed_at' => 'datetime',
        ];
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null;
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(Diagnosis::class)->orderBy('position');
    }

    public function medications(): HasMany
    {
        return $this->hasMany(MedicationOrder::class)->orderBy('position');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(ClinicalOrder::class)->orderBy('position');
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(ConsultationAmendment::class)->latest('id');
    }
}
