<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\InvoiceStatus;
use Illuminate\Validation\ValidationException;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'amount',
        'payment_method',
        'paid_at',
        'reference',
        'note',
        'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
            'invoice_id' => 'integer',
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public static function problem(int $invoiceId, float $amount, ?int $ignoreId = null): ?string
    {
        $invoice = Invoice::find($invoiceId);

        if (! $invoice) {
            return null;
        }

        if (in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true)) {
            return 'Hóa đơn nháp hoặc đã hủy không nhận thanh toán. Hãy phát hành hóa đơn trước.';
        }

        $paid = (float) static::query()
            ->where('invoice_id', $invoiceId)
            ->when($ignoreId, fn($query) => $query->where('id', '!=', $ignoreId))
            ->sum('amount');

        $remaining = round((float) $invoice->total_amount - $paid, 2);

        if (round($amount, 2) > $remaining) {
            return 'Số tiền vượt quá số còn nợ (' . number_format(max(0, $remaining), 0, ',', '.') . ' ₫).';
        }

        return null;
    }

    protected static function booted(): void
    {
        static::saving(function (Payment $payment) {
            $message = static::problem(
                $payment->invoice_id,
                (float) $payment->amount,
                $payment->id,
            );

            if ($message) {
                throw ValidationException::withMessages(['amount' => $message]);
            }
        });

        static::saved(fn(Payment $payment) => $payment->invoice?->syncPaymentStatus());

        static::deleted(fn(Payment $payment) => $payment->invoice?->syncPaymentStatus());
    }
}
