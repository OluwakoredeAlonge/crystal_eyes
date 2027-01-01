<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Visit extends Model
{
    use HasFactory;

    public const STATUSES = ['scheduled', 'waiting', 'triage', 'ready', 'in-consult', 'completed', 'no-show'];

    public const PRIORITIES = ['routine', 'urgent', 'emergency'];

    public const TYPES = ['New patient', 'Follow-up', 'Emergency', 'Routine eye exam', 'Post-op review', 'Diabetic screening', 'Glaucoma review', 'Refraction / glasses'];

    protected $fillable = ['patient_id', 'provider_id', 'visit_date', 'visit_time', 'type', 'status', 'priority', 'checked_in_at'];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date:Y-m-d',
            'checked_in_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function triage(): HasOne
    {
        return $this->hasOne(Triage::class);
    }

    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }

    public function scopeOnDate($query, string $date)
    {
        return $query->whereDate('visit_date', $date);
    }

    public function isStatus(string ...$s): bool
    {
        return in_array($this->status, $s, true);
    }
}
