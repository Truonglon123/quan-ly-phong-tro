<?php

namespace App\Models;

use App\Enums\RoomStatus;
use App\Enums\ContractStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\PreventsDeletion;
use App\Models\Concerns\HasPhotos;

class Room extends Model
{
    use HasFactory, PreventsDeletion, HasPhotos;

    public const MAX_PHOTOS = 6;

    public const PHOTO_DISK = 'public';

    protected $fillable = [
        'name',
        'default_rent',
        'max_occupants',
        'status',
        'description',
        'location_id',
        'photos',
    ];

    protected function casts(): array
    {
        return [
            'default_rent' => 'decimal:2',
            'max_occupants' => 'integer',
            'location_id' => 'integer',
            'status' => RoomStatus::class,
            'photos' => 'array',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'room_id');
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class, 'room_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'room_id');
    }

    public function syncStatus(): void
    {
        if (in_array($this->status, [RoomStatus::Maintenance, RoomStatus::Inactive], true)) {
            return;
        }

        $hasActiveContract = $this->contracts()
            ->where('status', ContractStatus::Active)
            ->exists();

        if ($hasActiveContract) {
            $newStatus = RoomStatus::Occupied;
        } elseif ($this->status === RoomStatus::Reserved) {
            return;
        } else {
            $newStatus = RoomStatus::Available;
        }

        if ($this->status !== $newStatus) {
            $this->update(['status' => $newStatus]);
        }
    }

    public function deletionSubject(): string
    {
        return "phòng {$this->name}";
    }

    protected function deletionBlockers(): array
    {
        return [
            'hợp đồng' => $this->contracts()->count(),
            'hợp đồng trong thùng rác' => $this->contracts()->onlyTrashed()->count(),
        ];
    }
}
