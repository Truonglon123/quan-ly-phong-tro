<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ElectricityRate;
use App\Models\FeeRate;
use App\Models\WaterRate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContractPdfController extends Controller
{
    public function __invoke(Request $request, Contract $contract)
    {
        $contract->load([
            'room.location.user',
            'room.assets',
            'tenant',
            'contractOccupants.tenant',
        ]);

        $room = $contract->room;
        $location = $room?->location;

        $electricity = null;
        $water = null;
        $fees = collect();

        if ($location) {
            $dates = array_unique([
                $contract->start_date->toDateString(),
                today()->toDateString(),
            ]);

            foreach ($dates as $date) {
                $electricity ??= $this->effective(
                    ElectricityRate::query()->where('location_id', $location->id),
                    $date
                )->first();

                $water ??= $this->effective(
                    WaterRate::query()
                        ->where('location_id', $location->id)
                        ->where('billing_method', $contract->water_billing_method),
                    $date
                )->first();

                if ($fees->isEmpty()) {
                    $fees = $this->effective(
                        FeeRate::query()
                            ->with('feeType')
                            ->where('location_id', $location->id)
                            ->whereHas('feeType', fn($query) => $query->where('is_active', true)),
                        $date
                    )->get()->unique('fee_type_id')->values();
                }
            }
        }

        $months = (int) round(
            $contract->start_date->diffInMonths($contract->end_date->copy()->addDay())
        );

        $pdf = Pdf::loadView('contracts.pdf', [
            'contract' => $contract,
            'room' => $room,
            'location' => $location,
            'owner' => $location?->user,
            'tenant' => $contract->tenant,
            'occupants' => $contract->contractOccupants->sortBy('start_date')->values(),
            'assets' => $room?->assets ?? collect(),
            'electricity' => $electricity,
            'water' => $water,
            'fees' => $fees,
            'months' => $months,
        ])
            ->setPaper('a4')
            ->setOption(['defaultFont' => 'DejaVu Sans']);

        $filename = 'hop-dong-' . Str::slug($contract->contract_number) . '.pdf';

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    private function effective(Builder $query, string $date): Builder
    {
        return $query
            ->whereDate('effective_from', '<=', $date)
            ->where(fn($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date))
            ->orderByDesc('effective_from');
    }
}
