<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\WaterBillingMethod;
use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Observers\ContractObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Validation\ValidationException;

#[ObservedBy([ContractObserver::class])]

class Contract extends Model
{
    use HasFactory, SoftDeletes, PreventsDeletion;

    protected $fillable = [
        'contract_number',
        'start_date',
        'end_date',
        'agreed_rent',
        'deposit_amount',
        'max_occupants',
        'water_billing_method',
        'status',
        'note',
        'room_id',
        'tenant_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'agreed_rent' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'max_occupants' => 'integer',
            'room_id' => 'integer',
            'tenant_id' => 'integer',
            'water_billing_method' => WaterBillingMethod::class,
            'status' => ContractStatus::class,
        ];
    }

    public static function hasOverlap(int $roomId, string $start, string $end, ?int $ignoreId = null): bool
    {
        return static::query()
            ->where('room_id', $roomId)
            ->whereIn('status', ['DRAFT', 'ACTIVE'])
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->exists();
    }

    protected static function booted(): void
    {
        static::saving(function (Contract $contract) {
            if (! in_array($contract->status, [ContractStatus::Draft, ContractStatus::Active], true)) {
                return;
            }

            if (! $contract->room_id || ! $contract->start_date || ! $contract->end_date) {
                return;
            }

            if (static::hasOverlap(
                $contract->room_id,
                $contract->start_date->toDateString(),
                $contract->end_date->toDateString(),
                $contract->id,
            )) {
                throw ValidationException::withMessages([
                    'room_id' => 'Phòng này đã có hợp đồng khác (nháp hoặc đang hiệu lực) trùng khoảng thời gian.',
                ]);
            }
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function contractOccupants(): HasMany
    {
        return $this->hasMany(ContractOccupant::class, 'contract_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'contract_id');
    }

    public function deletionSubject(): string
    {
        return "hợp đồng {$this->contract_number}";
    }

    protected function deletionBlockers(): array
    {
        return [
            'hóa đơn' => $this->invoices()->count(),
            'hóa đơn trong thùng rác' => $this->invoices()->onlyTrashed()->count(),
        ];
    }
}
