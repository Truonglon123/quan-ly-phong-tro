<?php

namespace App\Filament\Widgets;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Filament\Widgets\Concerns\FiltersByLocation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RoomOverview extends StatsOverviewWidget
{
    use FiltersByLocation;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $totalRooms = $this->roomsQuery()->count();
        $occupied = $this->roomsQuery()->where('status', RoomStatus::Occupied)->count();
        $available = $this->roomsQuery()->where('status', RoomStatus::Available)->count();
        $occupancyRate = $totalRooms > 0 ? round($occupied / $totalRooms * 100) : 0;

        $revenue = (float) $this->paymentsQuery()
            ->whereBetween('paid_at', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->sum('amount');

        $openStatuses = [InvoiceStatus::Issued, InvoiceStatus::Partial, InvoiceStatus::Overdue];

        $billed = (float) $this->invoicesQuery()->whereIn('status', $openStatuses)->sum('total_amount');
        $paid = (float) $this->paymentsQuery()
            ->whereIn('invoice_id', $this->invoicesQuery()->whereIn('status', $openStatuses)->select('invoices.id'))
            ->sum('amount');
        $debt = max(0, $billed - $paid);

        $overdueCount = $this->invoicesQuery()->where('status', InvoiceStatus::Overdue)->count();

        $expiring = $this->contractsQuery()
            ->where('status', ContractStatus::Active)
            ->whereBetween('end_date', [
                today()->toDateString(),
                today()->addDays(30)->toDateString(),
            ])
            ->count();

        return [
            Stat::make('Phòng đang thuê', "{$occupied} / {$totalRooms}")
                ->description("Lấp đầy {$occupancyRate}% · {$available} phòng trống")
                ->color('success'),

            Stat::make('Đã thu tháng này', $this->money($revenue))
                ->description('Tháng ' . now()->format('m/Y'))
                ->color('primary'),

            Stat::make('Công nợ còn lại', $this->money($debt))
                ->description("{$overdueCount} hóa đơn quá hạn")
                ->color($overdueCount > 0 ? 'danger' : ($debt > 0 ? 'warning' : 'success')),

            Stat::make('Hợp đồng sắp hết hạn', $expiring)
                ->description('Trong 30 ngày tới')
                ->color($expiring > 0 ? 'warning' : 'gray'),
        ];
    }

    private function money(float $amount): string
    {
        return number_format($amount, 0, ',', '.') . ' ₫';
    }
}
