<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Console\Command;

class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';

    protected $description = 'Chuyển các hóa đơn đã phát hành nhưng quá hạn thanh toán sang trạng thái Quá hạn';

    public function handle(): int
    {
        $invoices = Invoice::where('status', InvoiceStatus::Issued)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->get();

        $invoices->each->syncPaymentStatus();

        $this->info("Đã kiểm tra {$invoices->count()} hóa đơn quá hạn.");

        return self::SUCCESS;
    }
}
