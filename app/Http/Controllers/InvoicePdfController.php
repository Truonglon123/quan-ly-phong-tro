<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Support\VietQr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class InvoicePdfController extends Controller
{
    public function __invoke(Request $request, Invoice $invoice)
    {
        $invoice->load([
            'contract' => fn($query) => $query->withTrashed()->with(['room.location', 'tenant']),
            'invoiceItems.meterReading',
            'payments',
        ]);

        $contract = $invoice->contract;
        $room = $contract?->room;
        $location = $room?->location;
        $tenant = $contract?->tenant;

        $items = $invoice->invoiceItems
            ->sortBy(fn($item) => array_search($item->item_type, InvoiceItemType::cases(), true))
            ->values();

        $canCollect = ! in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true);

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'contract' => $contract,
            'room' => $room,
            'location' => $location,
            'tenant' => $tenant,
            'items' => $items,
            'payments' => $invoice->payments->sortBy('paid_at')->values(),
            'paid' => $invoice->paidAmount(),
            'remaining' => $invoice->remainingAmount(),
            'qr' => $canCollect ? VietQr::forInvoice($invoice) : null,
        ])
            ->setPaper('a4')
            ->setOption(['defaultFont' => 'DejaVu Sans']);

        $filename = $invoice->invoice_number . '.pdf';

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
