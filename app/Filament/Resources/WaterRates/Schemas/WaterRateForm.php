<?php

namespace App\Filament\Resources\WaterRates\Schemas;

use App\Enums\WaterBillingMethod;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use App\Models\WaterRate;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class WaterRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('location_id')
                    ->label('Khu trọ')
                    ->relationship('location', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('billing_method')
                    ->label('Cách tính nước')
                    ->options(WaterBillingMethod::class)
                    ->default(WaterBillingMethod::Meter)
                    ->required()
                    ->live(),

                TextInput::make('price_per_unit')
                    ->label('Đơn giá nước')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->suffix(function (Get $get): string {
                        $method = $get('billing_method');
                        $method = $method instanceof WaterBillingMethod ? $method->value : $method;

                        return $method === 'PER_PERSON' ? '₫/người/tháng' : '₫/m³';
                    }),

                DatePicker::make('effective_from')
                    ->label('Áp dụng từ ngày')
                    ->required()
                    ->rules([
                        fn(Get $get, ?Model $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record) {
                            $location = $get('location_id');
                            $method = $get('billing_method');
                            $method = $method instanceof WaterBillingMethod ? $method->value : $method;

                            if (! $value || ! $location || ! $method) {
                                return;
                            }

                            $to = $get('effective_to');

                            if (WaterRate::hasPeriodOverlap(
                                ['location_id' => $location, 'billing_method' => $method],
                                Carbon::parse($value)->toDateString(),
                                $to ? Carbon::parse($to)->toDateString() : null,
                                $record?->id,
                                ! $record,
                            )) {
                                $fail('Khoảng thời gian này trùng với một mức giá nước cùng cách tính của khu trọ. Để áp dụng giá mới từ ngày này trở đi, hãy để trống ngày kết thúc.');
                            }
                        },
                    ])
                    ->native(false)
                    ->helperText('Khi tạo mức giá mới mà để trống ngày kết thúc, mức giá cũ đang áp dụng sẽ tự kết thúc vào ngày trước ngày này.')
                    ->displayFormat('d/m/Y')
                    ->default(now()),

                DatePicker::make('effective_to')
                    ->label('Áp dụng đến ngày')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->afterOrEqual('effective_from')
                    ->helperText('Để trống nếu giá này đang áp dụng và chưa có ngày kết thúc.')
                    ->validationMessages([
                        'after_or_equal' => 'Ngày kết thúc không được trước ngày bắt đầu.',
                    ]),

                Textarea::make('note')
                    ->label('Ghi chú')
                    ->columnSpanFull(),
            ]);
    }
}
