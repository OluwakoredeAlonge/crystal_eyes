<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicalOrder extends Model
{
    public $timestamps = false;

    protected $fillable = ['kind', 'name', 'eye', 'urgent', 'status', 'position'];

    protected function casts(): array
    {
        return ['urgent' => 'boolean'];
    }
}
