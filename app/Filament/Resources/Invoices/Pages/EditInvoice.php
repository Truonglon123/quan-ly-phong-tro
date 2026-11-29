<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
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
