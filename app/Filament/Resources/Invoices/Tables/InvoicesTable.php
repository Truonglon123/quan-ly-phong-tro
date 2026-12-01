<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Số hóa đơn')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('contract.room.name')
                    ->label('Phòng')
                    ->description(fn($record) => $record->contract?->tenant?->full_name)
                    ->searchable(),

                TextColumn::make('billing_period')
                    ->label('Kỳ')
                    ->date('m/Y')
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('Tổng phải trả')
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('remaining')
                    ->label('Còn nợ')
                    ->state(fn($record) => $record->remainingAmount())
                    ->money('VND'),

                TextColumn::make('due_date')
                    ->label('Hạn thanh toán')
                    ->date('d/m/Y')
                    ->placeholder('Không có')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge(),
            ])
            ->defaultSort('billing_period', 'desc')
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(InvoiceStatus::class),
                SelectFilter::make('room')
                    ->label('Phòng')
                    ->relationship('contract.room', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('viewPdf')
                    ->label('Xem PDF')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn(Invoice $record) => route('invoices.pdf', $record), shouldOpenInNewTab: true),

                Action::make('downloadPdf')
                    ->label('Tải PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn(Invoice $record) => route('invoices.pdf', ['invoice' => $record, 'download' => 1]), shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
