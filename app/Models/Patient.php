<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Patient extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'dob', 'sex', 'phone', 'address', 'occupation', 'next_of_kin', 'insurance',
        'allergies', 'systemic', 'ocular_history', 'current_meds', 'family_history',
        'wears_glasses', 'contact_lenses',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date:Y-m-d',
            'allergies' => 'array',
            'systemic' => 'array',
            'ocular_history' => 'array',
            'current_meds' => 'array',
            'family_history' => 'array',
            'wears_glasses' => 'boolean',
            'contact_lenses' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // MRN is derived from the primary key so it is unique and gap-free per insert.
        static::creating(fn (Patient $p) => $p->mrn ??= 'TMP-'.Str::random(12));
        static::created(function (Patient $p) {
            $p->forceFill(['mrn' => sprintf('EYE-%06d', 100 + $p->id)])->saveQuietly();
        });
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
