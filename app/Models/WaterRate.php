<?php

namespace App\Models;

use App\Enums\WaterBillingMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\HasEffectivePeriod;

class WaterRate extends Model
{
    use HasFactory, HasEffectivePeriod;

    protected $fillable = [
        'billing_method',
        'price_per_unit',
        'effective_from',
        'effective_to',
        'note',
        'location_id',
    ];

    protected function casts(): array
    {
        return [
            'price_per_unit' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'location_id' => 'integer',
            'billing_method' => WaterBillingMethod::class,
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function periodScope(): array
    {
        return [
            'location_id' => $this->location_id,
            'billing_method' => $this->billing_method instanceof \BackedEnum
                ? $this->billing_method->value
                : $this->billing_method,
        ];
    }
}
