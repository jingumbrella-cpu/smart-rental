<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'national_id',
        'emergency_contact',
        'address',
        'telegram_chat_id',
        'telegram_username',
        'link_token',
        'telegram_linked_at',
    ];

    protected function casts(): array
    {
        return [
            'telegram_linked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            if (empty($tenant->link_token)) {
                $tenant->link_token = Str::random(32);
            }
        });
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(Contract::class)->where('status', 'active')->latestOfMany();
    }

    public function activeContracts(): HasMany
    {
        return $this->hasMany(Contract::class)->where('status', 'active');
    }

    public function getActiveRoomLabelsAttribute(): string
    {
        $contracts = $this->relationLoaded('activeContracts')
            ? $this->activeContracts
            : $this->activeContracts()->with('room.building')->get();

        $labels = $contracts->map(fn ($c) => $c->room?->full_label)->filter()->unique()->values();

        return $labels->isNotEmpty() ? $labels->implode(', ') : '—';
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function maintenanceTickets(): HasMany
    {
        return $this->hasMany(MaintenanceTicket::class);
    }

    public function isTelegramLinked(): bool
    {
        return ! empty($this->telegram_chat_id);
    }

    public function regenerateLinkToken(): string
    {
        $this->link_token = Str::random(32);
        $this->save();

        return $this->link_token;
    }

    public function getTelegramDeepLinkAttribute(): ?string
    {
        $botUsername = config('rental.telegram.bot_username');
        if (! $botUsername || ! $this->link_token) {
            return null;
        }

        return "https://t.me/{$botUsername}?start={$this->link_token}";
    }
}
