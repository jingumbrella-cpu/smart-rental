<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'address',
        'floors',
        'default_electricity_rate',
        'default_water_rate',
        'electricity_rate_type',
        'water_rate_type',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'floors' => 'integer',
            'default_electricity_rate' => 'decimal:4',
            'default_water_rate' => 'decimal:4',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
