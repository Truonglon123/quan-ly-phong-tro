<?php

namespace App\Filament\Widgets\Concerns;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;

trait FiltersByLocation
{
    use InteractsWithPageFilters;

    protected function selectedLocationId(): ?int
    {
        $filters = match (true) {
            property_exists($this, 'pageFilters') => $this->pageFilters ?? [],
            property_exists($this, 'filters') => $this->filters ?? [],
            default => [],
        };

        $id = $filters['location_id'] ?? null;

        return filled($id) ? (int) $id : null;
    }

    protected function roomsQuery(): Builder
    {
        return Room::query()->when(
            $this->selectedLocationId(),
            fn(Builder $query, int $id) => $query->where('rooms.location_id', $id)
        );
    }

    protected function contractsQuery(): Builder
    {
        return Contract::query()->when(
            $this->selectedLocationId(),
            fn(Builder $query, int $id) => $query->whereHas('room', fn($room) => $room->where('location_id', $id))
        );
    }

    protected function invoicesQuery(): Builder
    {
        return Invoice::query()->when(
            $this->selectedLocationId(),
            fn(Builder $query, int $id) => $query->whereHas(
                'contract',
                fn($contract) => $contract
                    ->withTrashed()
                    ->whereHas('room', fn($room) => $room->where('location_id', $id))
            )
        );
    }

    protected function paymentsQuery(): Builder
    {
        return Payment::query()->when(
            $this->selectedLocationId(),
            fn(Builder $query, int $id) => $query->whereHas(
                'invoice',
                fn($invoice) => $invoice
                    ->withTrashed()
                    ->whereHas(
                        'contract',
                        fn($contract) => $contract
                            ->withTrashed()
                            ->whereHas('room', fn($room) => $room->where('location_id', $id))
                    )
            )
        );
    }
}
