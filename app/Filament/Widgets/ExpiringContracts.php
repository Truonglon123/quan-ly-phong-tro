<?php

namespace App\Filament\Widgets;

use App\Enums\ContractStatus;
use App\Filament\Resources\Contracts\ContractResource;
use App\Filament\Widgets\Concerns\FiltersByLocation;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ExpiringContracts extends TableWidget
{
    use FiltersByLocation;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Hợp đồng sắp hết hạn (30 ngày tới)')
            ->query(fn(): Builder => $this->contractsQuery()
                ->with(['room.location', 'tenant'])
                ->where('status', ContractStatus::Active)
                ->whereBetween('end_date', [
                    today()->toDateString(),
                    today()->addDays(30)->toDateString(),
                ])
                ->orderBy('end_date')
                ->limit(10))
            ->columns([
                TextColumn::make('contract_number')
                    ->label('Số hợp đồng'),

                TextColumn::make('room.name')
                    ->label('Phòng')
                    ->description(fn($record) => $record->room?->location?->name),

                TextColumn::make('tenant.full_name')
                    ->label('Người đứng tên'),

                TextColumn::make('tenant.phone')
                    ->label('Số điện thoại')
                    ->copyable(),

                TextColumn::make('end_date')
                    ->label('Ngày kết thúc')
                    ->date('d/m/Y'),

                TextColumn::make('days_left')
                    ->label('Còn lại')
                    ->state(fn($record) => (int) today()->diffInDays($record->end_date, false))
                    ->formatStateUsing(fn($state) => $state <= 0 ? 'Hết hạn hôm nay' : "{$state} ngày")
                    ->badge()
                    ->color(fn($state) => $state <= 7 ? 'danger' : 'warning'),
            ])
            ->recordUrl(fn($record) => ContractResource::getUrl('edit', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Không có hợp đồng nào sắp hết hạn')
            ->emptyStateDescription('Không có hợp đồng nào kết thúc trong 30 ngày tới.');
    }
}
