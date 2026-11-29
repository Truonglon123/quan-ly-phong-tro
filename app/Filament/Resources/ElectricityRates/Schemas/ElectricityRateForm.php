<?php

namespace App\Filament\Resources\ElectricityRates\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use App\Models\ElectricityRate;
use Closure;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ElectricityRateForm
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

                TextInput::make('price_per_unit')
                    ->label('Đơn giá điện')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->suffix('₫/kWh'),

                DatePicker::make('effective_from')
                    ->label('Áp dụng từ ngày')
                    ->required()
                    ->rules([
                        fn(Get $get, ?Model $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record) {
                            $location = $get('location_id');

                            if (! $value || ! $location) {
                                return;
                            }

                            $to = $get('effective_to');

                            if (ElectricityRate::hasPeriodOverlap(
                                ['location_id' => $location],
                                Carbon::parse($value)->toDateString(),
                                $to ? Carbon::parse($to)->toDateString() : null,
                                $record?->id,
                                ! $record,
                            )) {
                                $fail('Khoảng thời gian này trùng với một mức giá điện khác của khu trọ. Để áp dụng giá mới từ ngày này trở đi, hãy để trống ngày kết thúc.');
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
