<?php

namespace App\Filament\Widgets;

use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Filament\Widgets\Concerns\FiltersByLocation;
use App\Models\ContractOccupant;
use App\Models\Location;
use App\Models\Tenant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TotalsOverview extends StatsOverviewWidget
{
    use FiltersByLocation;

    protected static ?int $sort = 0;

    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $locationId = $this->selectedLocationId();
        $location = $locationId ? Location::find($locationId) : null;

        $countRooms = fn(RoomStatus ...$statuses) => $this->roomsQuery()
            ->whereIn('status', $statuses)
            ->count();

        $totalRooms = $this->roomsQuery()->count();
        $available = $countRooms(RoomStatus::Available);
        $occupied = $countRooms(RoomStatus::Occupied);
        $reserved = $countRooms(RoomStatus::Reserved);
        $unavailable = $countRooms(RoomStatus::Maintenance, RoomStatus::Inactive);

        $activeContracts = fn() => $this->contractsQuery()->where('status', ContractStatus::Active);

        $holders = $activeContracts()->count();

        $coResidents = ContractOccupant::query()
            ->whereIn('contract_id', $activeContracts()->select('contracts.id'))
            ->whereDate('start_date', '<=', today())
            ->where(fn($query) => $query
                ->whereNull('end_date')
                ->orWhereDate('end_date', '>=', today()))
            ->count();

        $residents = $holders + $coResidents;

        $capacity = (int) $this->roomsQuery()
            ->whereNotIn('status', [RoomStatus::Maintenance, RoomStatus::Inactive])
            ->sum('max_occupants');

        $draftContracts = $this->contractsQuery()->where('status', ContractStatus::Draft)->count();

        $tenants = $locationId
            ? Tenant::whereHas('contracts', fn($contract) => $contract
                ->withTrashed()
                ->whereHas('room', fn($room) => $room->where('location_id', $locationId)))->count()
            : Tenant::count();

        return [
            Stat::make('Khu trọ', $location?->name ?? Location::count())
                ->description($location ? ($location->address ?: 'Khu trọ đang chọn') : 'Đang quản lý')
                ->color('primary'),

            Stat::make('Tổng số phòng', $totalRooms)
                ->description("{$available} trống · {$occupied} đang thuê · {$reserved} đặt cọc · {$unavailable} sửa chữa/ngừng")
                ->color('info'),

            Stat::make('Người đang ở', $residents)
                ->description("{$holders} đứng tên + {$coResidents} ở cùng")
                ->color('success'),

            Stat::make('Sức chứa', $capacity)
                ->description("Đang ở {$residents} / {$capacity} người")
                ->color($capacity > 0 && $residents > $capacity ? 'danger' : 'gray'),

            Stat::make('Hợp đồng đang hiệu lực', $holders)
                ->description("{$draftContracts} hợp đồng nháp")
                ->color('success'),

            Stat::make('Hồ sơ người thuê', $tenants)
                ->description($location ? 'Đã từng thuê ở khu này' : 'Tổng số đã lưu')
                ->color('gray'),
        ];
    }
}
