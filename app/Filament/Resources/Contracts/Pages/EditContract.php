<?php

namespace App\Filament\Resources\Contracts\Pages;

use App\Filament\Resources\Contracts\ContractResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditContract extends EditRecord
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPdf')
                ->label('Xem PDF')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn() => route('contracts.pdf', $this->record), shouldOpenInNewTab: true),

            Action::make('downloadPdf')
                ->label('Tải PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn() => route('contracts.pdf', ['contract' => $this->record, 'download' => 1]), shouldOpenInNewTab: true),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
