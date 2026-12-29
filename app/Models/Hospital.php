<?php

namespace App\Models;

use App\Enums\HospitalType;
use Database\Factories\HospitalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'type', 'phone', 'division', 'district', 'address', 'latitude', 'longitude', 'has_emergency'])]
class Hospital extends Model
{
    /** @use HasFactory<HospitalFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => HospitalType::class,
            'has_emergency' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
