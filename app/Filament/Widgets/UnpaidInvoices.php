<?php

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Widgets\Concerns\FiltersByLocation;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class UnpaidInvoices extends TableWidget
{
    use FiltersByLocation;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Hóa đơn cần thu')
            ->query(fn(): Builder => $this->invoicesQuery()
                ->with(['contract.room.location', 'contract.tenant'])
                ->whereIn('status', [InvoiceStatus::Issued, InvoiceStatus::Partial, InvoiceStatus::Overdue])
                ->orderByRaw('due_date is null')
                ->orderBy('due_date')
                ->limit(10))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Số hóa đơn'),

                TextColumn::make('contract.room.name')
                    ->label('Phòng')
                    ->description(fn($record) => $record->contract?->room?->location?->name),

                TextColumn::make('contract.tenant.full_name')
                    ->label('Người thuê'),

                TextColumn::make('due_date')
                    ->label('Hạn thanh toán')
                    ->date('d/m/Y')
                    ->placeholder('Không có')
                    ->color(fn($record) => $record->due_date && $record->due_date->lt(today()) ? 'danger' : null),

                TextColumn::make('remaining')
                    ->label('Còn nợ')
                    ->state(fn($record) => $record->remainingAmount())
                    ->money('VND'),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge(),
            ])
            ->recordUrl(fn($record) => InvoiceResource::getUrl('edit', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Không có hóa đơn nào cần thu')
            ->emptyStateDescription('Tất cả hóa đơn đã phát hành đều đã được thanh toán.');
    }
}
