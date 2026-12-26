<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MeterReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'contract_id',
        'billing_month',
        'reading_date',
        'prev_electricity',
        'curr_electricity',
        'electricity_usage',
        'prev_water',
        'curr_water',
        'water_usage',
        'recorded_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reading_date' => 'date',
            'prev_electricity' => 'decimal:2',
            'curr_electricity' => 'decimal:2',
            'electricity_usage' => 'decimal:2',
            'prev_water' => 'decimal:2',
            'curr_water' => 'decimal:2',
            'water_usage' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MeterReading $reading) {
            $reading->electricity_usage = max(0, (float) $reading->curr_electricity - (float) $reading->prev_electricity);
            $reading->water_usage = max(0, (float) $reading->curr_water - (float) $reading->prev_water);
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
