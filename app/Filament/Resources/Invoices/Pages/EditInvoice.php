<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditInvoice extends EditRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPdf')
                ->label('Xem PDF')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(fn() => route('invoices.pdf', $this->record), shouldOpenInNewTab: true),

            Action::make('downloadPdf')
                ->label('Tải PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn() => route('invoices.pdf', ['invoice' => $this->record, 'download' => 1]), shouldOpenInNewTab: true),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    #[On('refreshInvoice')]
    public function refreshInvoice(): void
    {
        $this->record->refresh();

        $this->data['subtotal'] = number_format((float) $this->record->subtotal, 0, ',', '.');
        $this->data['total_amount'] = number_format((float) $this->record->total_amount, 0, ',', '.');
        $this->data['status'] = $this->record->status->value;
    }

    protected function afterSave(): void
    {
        $this->refreshInvoice();
    }
}
