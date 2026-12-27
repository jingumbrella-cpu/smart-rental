<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_no',
        'room_id',
        'tenant_id',
        'move_in_date',
        'duration_months',
        'monthly_rent',
        'deposit_amount',
        'slip_image_path',
        'status',
        'notes',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'contract_id',
    ];

    protected function casts(): array
    {
        return [
            'move_in_date' => 'date',
            'duration_months' => 'integer',
            'monthly_rent' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
