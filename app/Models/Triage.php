<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Triage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'complaint_tags' => 'array',
            'symptoms' => 'array',
            'red_flags' => 'array',
            'vitals' => 'array',
            'va' => 'array',
            'pupils' => 'array',
            'color_vision' => 'array',
            'confrontation' => 'array',
            'autoref' => 'array',
            'kerato' => 'array',
            'amsler' => 'array',
            'iop_od' => 'float',
            'iop_os' => 'float',
            'pain' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }
}
