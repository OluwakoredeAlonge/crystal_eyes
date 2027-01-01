<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Diagnosis extends Model
{
    public $timestamps = false;

    protected $table = 'diagnoses';

    protected $fillable = ['code', 'label', 'eye', 'is_primary', 'position'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }
}
