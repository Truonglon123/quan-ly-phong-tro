<?php

namespace App\Models\Concerns;

use Illuminate\Validation\ValidationException;

trait HasEffectivePeriod
{
    abstract public function periodScope(): array;

    public static function hasPeriodOverlap(
        array $scope,
        string $from,
        ?string $to,
        ?int $ignoreId = null,
        bool $creating = false,
    ): bool {
        $autoClose = $creating && $to === null;

        return static::query()
            ->where($scope)
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->when($to, fn($query) => $query->whereDate('effective_from', '<=', $to))
            ->where(fn($query) => $query
                ->whereNull('effective_to')
                ->orWhereDate('effective_to', '>=', $from))
            ->when($autoClose, fn($query) => $query->where(fn($q) => $q
                ->whereNotNull('effective_to')
                ->orWhereDate('effective_from', '>=', $from)))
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

            if (static::hasPeriodOverlap($model->periodScope(), $from, $to, $model->id, ! $model->exists)) {
                throw ValidationException::withMessages([
                    'effective_from' => 'Khoảng thời gian áp dụng bị trùng với một mức giá khác. Để áp dụng giá mới từ ngày này trở đi, hãy để trống ngày kết thúc, hệ thống sẽ tự đóng mức giá cũ.',
                ]);
            }
        });

        static::created(function ($model) {
            if ($model->effective_to !== null || ! $model->effective_from) {
                return;
            }

            $closeAt = $model->effective_from->copy()->subDay();

            static::query()
                ->where($model->periodScope())
                ->where('id', '!=', $model->id)
                ->whereNull('effective_to')
                ->whereDate('effective_from', '<', $model->effective_from->toDateString())
                ->get()
                ->each(fn($old) => $old->update(['effective_to' => $closeAt]));
        });
    }
}
