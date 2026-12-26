<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_no',
        'contract_id',
        'room_id',
        'tenant_id',
        'meter_reading_id',
        'billing_month',
        'room_rent',
        'electricity_cost',
        'water_cost',
        'extra_services',
        'total_amount',
        'paid_amount',
        'due_date',
        'status',
        'pdf_path',
        'sent_at',
        'queue_dispatch_ms',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'room_rent' => 'decimal:2',
            'electricity_cost' => 'decimal:2',
            'water_cost' => 'decimal:2',
            'extra_services' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
            'sent_at' => 'datetime',
            'queue_dispatch_ms' => 'integer',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function meterReading(): BelongsTo
    {
        return $this->belongsTo(MeterReading::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getBalanceDueAttribute(): float
    {
        return max(0, round((float) $this->total_amount - (float) $this->paid_amount, 2));
    }

    public function refreshPaymentStatus(): void
    {
        $approvedTotal = (float) $this->payments()->where('status', 'approved')->sum('amount');
        $this->paid_amount = round($approvedTotal, 2);

        if ($this->paid_amount >= (float) $this->total_amount) {
            $this->status = 'paid';
        } elseif ($this->paid_amount > 0) {
            $this->status = 'partial';
        } elseif ($this->due_date && $this->due_date->isPast()) {
            $this->status = 'overdue';
        } else {
            $this->status = 'unpaid';
        }

        $this->save();
    }
}
