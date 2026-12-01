<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory, PreventsDeletion;

    protected $fillable = [
        'name',
        'address',
        'description',
        'user_id',
        'bank_bin',
        'bank_account_number',
        'bank_account_name',
        'contact_phone',
        'invoice_note',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class, 'location_id');
    }

    public function electricityRates(): HasMany
    {
        return $this->hasMany(ElectricityRate::class, 'location_id');
    }

    public function waterRates(): HasMany
    {
        return $this->hasMany(WaterRate::class, 'location_id');
    }

    public function feeRates(): HasMany
    {
        return $this->hasMany(FeeRate::class, 'location_id');
    }

    public function deletionSubject(): string
    {
        return "khu trọ {$this->name}";
    }

    protected function deletionBlockers(): array
    {
        $roomIds = $this->rooms()->select('id');

        return [
            'hợp đồng thuộc các phòng của khu này' => Contract::query()->whereIn('room_id', $roomIds)->count(),
            'hợp đồng trong thùng rác thuộc các phòng của khu này' => Contract::onlyTrashed()->whereIn('room_id', $roomIds)->count(),
        ];
    }
}
