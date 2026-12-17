<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AdminProfessionalWorkday extends Model
{
    public const DEFAULT_WEEKDAYS = [1, 2, 3, 4, 5, 6];

    protected $fillable = ['unit_id', 'professional_key', 'period', 'weekdays'];

    protected function casts(): array
    {
        return ['weekdays' => 'array'];
    }
}
