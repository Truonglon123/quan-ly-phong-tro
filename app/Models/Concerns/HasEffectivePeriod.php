<?php

namespace App\Models\Concerns;

use Illuminate\Validation\ValidationException;

trait HasEffectivePeriod
{
    abstract public function periodScope(): array;

    public static function hasPeriodOverlap(array $scope, string $from, ?string $to, ?int $ignoreId = null): bool
    {
        return static::query()
            ->where($scope)
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->when($to, fn($query) => $query->whereDate('effective_from', '<=', $to))
            ->where(fn($query) => $query
                ->whereNull('effective_to')
                ->orWhereDate('effective_to', '>=', $from))
            ->exists();
    }

    protected static function bootHasEffectivePeriod(): void
    {
        static::saving(function ($model) {
            $from = $model->effective_from?->toDateString();

            if (! $from) {
                return;
            }

            $to = $model->effective_to?->toDateString();

            if (static::hasPeriodOverlap($model->periodScope(), $from, $to, $model->id)) {
                throw ValidationException::withMessages([
                    'effective_from' => 'Khoảng thời gian áp dụng bị trùng với một mức giá khác. Hãy đặt ngày kết thúc cho mức giá cũ trước.',
                ]);
            }
        });
    }
}
