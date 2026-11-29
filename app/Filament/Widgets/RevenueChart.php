<?php

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Filament\Widgets\Concerns\FiltersByLocation;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    use FiltersByLocation;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Phải thu và đã thu 6 tháng gần nhất (triệu đồng)';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $months = collect(range(5, 0))
            ->map(fn(int $ago) => now()->startOfMonth()->subMonths($ago));

        $billed = $months->map(fn($month) => $this->toMillions(
            $this->invoicesQuery()
                ->whereNotIn('status', [InvoiceStatus::Draft, InvoiceStatus::Cancelled])
                ->whereBetween('billing_period', [
                    $month->toDateString(),
                    $month->copy()->endOfMonth()->toDateString(),
                ])
                ->sum('total_amount')
        ));

        $collected = $months->map(fn($month) => $this->toMillions(
            $this->paymentsQuery()
                ->whereBetween('paid_at', [
                    $month->toDateString(),
                    $month->copy()->endOfMonth()->toDateString(),
                ])
                ->sum('amount')
        ));

        return [
            'datasets' => [
                [
                    'label' => 'Phải thu (theo kỳ hóa đơn)',
                    'data' => $billed->all(),
                    'backgroundColor' => '#94a3b8',
                ],
                [
                    'label' => 'Đã thu (theo ngày thanh toán)',
                    'data' => $collected->all(),
                    'backgroundColor' => '#10b981',
                ],
            ],
            'labels' => $months->map(fn($month) => $month->format('m/Y'))->all(),
        ];
    }

    private function toMillions(mixed $amount): float
    {
        return round((float) $amount / 1_000_000, 2);
    }
}
