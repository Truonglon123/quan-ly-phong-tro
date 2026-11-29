<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class ContractOccupant extends Model
{
    use HasFactory;

    protected $fillable = [
        'contract_id',
        'tenant_id',
        'start_date',
        'end_date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'contract_id' => 'integer',
            'tenant_id' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public static function problem(
        int $contractId,
        int $tenantId,
        ?string $start,
        ?string $end,
        ?int $ignoreId = null,
    ): ?string {
        $contract = Contract::find($contractId);

        if (! $contract) {
            return null;
        }

        if ($contract->tenant_id === $tenantId) {
            return 'Người này là người đứng tên hợp đồng, không cần thêm vào danh sách ở cùng.';
        }

        $duplicated = static::query()
            ->where('contract_id', $contractId)
            ->where('tenant_id', $tenantId)
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->when($start, fn($query) => $query->where(
                fn($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $start)
            ))
            ->when($end, fn($query) => $query->whereDate('start_date', '<=', $end))
            ->exists();

        if ($duplicated) {
            return 'Người này đã có trong danh sách ở cùng của hợp đồng trong khoảng thời gian này.';
        }

        $stillLiving = ! $end || $end >= today()->toDateString();

        if ($stillLiving) {
            $current = static::query()
                ->where('contract_id', $contractId)
                ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
                ->where(fn($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
                ->count();

            if (1 + $current + 1 > $contract->max_occupants) {
                return "Hợp đồng chỉ cho phép tối đa {$contract->max_occupants} người ở (gồm cả người đứng tên).";
            }
        }

        return null;
    }

    protected static function booted(): void
    {
        static::saving(function (ContractOccupant $occupant) {
            $message = static::problem(
                $occupant->contract_id,
                $occupant->tenant_id,
                $occupant->start_date?->toDateString(),
                $occupant->end_date?->toDateString(),
                $occupant->id,
            );

            if ($message) {
                throw ValidationException::withMessages(['tenant_id' => $message]);
            }
        });
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
