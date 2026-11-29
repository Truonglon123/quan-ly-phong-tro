<?php

namespace App\Filament\Pages;

use App\Models\Location;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Bảng điều khiển';

    protected static ?string $navigationLabel = 'Bảng điều khiển';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Select::make('location_id')
                            ->label('Lấy dữ liệu Khu trọ')
                            ->options(fn() => Location::query()->orderBy('name')->pluck('name', 'id'))
                            ->placeholder('Tất cả khu trọ'),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
