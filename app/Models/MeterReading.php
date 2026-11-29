<?php

namespace App\Models;

use App\Enums\MeterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class MeterReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'meter_type',
        'reading_date',
        'previous_reading',
        'current_reading',
        'consumption',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'room_id' => 'integer',
            'reading_date' => 'date',
            'previous_reading' => 'decimal:3',
            'current_reading' => 'decimal:3',
            'consumption' => 'decimal:3',
            'meter_type' => MeterType::class,
        ];
    }

    public static function problem(
        int $roomId,
        string $type,
        string $date,
        float $previous,
        ?int $ignoreId = null,
    ): ?string {
        $query = static::query()
            ->where('room_id', $roomId)
            ->where('meter_type', $type)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId));

        if ((clone $query)->whereDate('reading_date', $date)->exists()) {
            return 'Phòng này đã có chỉ số loại này được ghi trong ngày đã chọn.';
        }

        if ($ignoreId) {
            return null;
        }

        $last = (clone $query)
            ->orderByDesc('reading_date')
            ->orderByDesc('id')
            ->first();

        if (! $last) {
            return null;
        }

        if ($date < $last->reading_date->toDateString()) {
            return 'Ngày ghi phải sau lần ghi gần nhất (' . $last->reading_date->format('d/m/Y') . ').';
        }

        if (abs($previous - (float) $last->current_reading) > 0.0005) {
            return 'Chỉ số cũ phải bằng chỉ số mới của lần ghi trước (' . (float) $last->current_reading . ').';
        }

        return null;
    }

    protected static function booted(): void
    {
        static::saving(function (MeterReading $reading) {
            $type = $reading->meter_type instanceof MeterType
                ? $reading->meter_type->value
                : $reading->meter_type;

            $message = static::problem(
                $reading->room_id,
                $type,
                $reading->reading_date->toDateString(),
                (float) $reading->previous_reading,
                $reading->id,
            );

            if ($message) {
                throw ValidationException::withMessages(['reading_date' => $message]);
            }

            $reading->consumption = round(
                (float) $reading->current_reading - (float) $reading->previous_reading,
                3
            );
        });
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}
