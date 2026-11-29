<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\PreventsDeletion;

class Invoice extends Model
{
    use HasFactory, SoftDeletes, PreventsDeletion;

    protected $fillable = [
        'invoice_number',
        'billing_period',
        'issued_at',
        'due_date',
        'subtotal',
        'discount',
        'total_amount',
        'status',
        'note',
        'contract_id',
    ];

    protected function casts(): array
    {
        return [
            'billing_period' => 'date',
            'issued_at' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'contract_id' => 'integer',
            'status' => InvoiceStatus::class,
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'invoice_id');
    }

    protected $attributes = [
        'subtotal' => 0,
        'discount' => 0,
        'total_amount' => 0,
    ];

    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice) {
            $invoice->total_amount = max(
                0,
                (float) $invoice->subtotal - (float) $invoice->discount
            );
        });

        static::saved(function (Invoice $invoice) {
            if ($invoice->wasChanged(['total_amount', 'status', 'due_date'])) {
                $invoice->syncPaymentStatus();
            }
        });

        static::creating(function (Invoice $invoice) {
            if (blank($invoice->invoice_number)) {
                $invoice->invoice_number = static::nextNumber($invoice->billing_period);
            }
        });
    }

    public function recalculateSubtotal(): void
    {
        $this->subtotal = $this->invoiceItems()->sum('amount');
        $this->save();
    }

    public function paidAmount(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function remainingAmount(): float
    {
        return max(0, round((float) $this->total_amount - $this->paidAmount(), 2));
    }

    public function syncPaymentStatus(): void
    {
        if (in_array($this->status, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true)) {
            return;
        }

        $paid = round($this->paidAmount(), 2);
        $total = round((float) $this->total_amount, 2);

        if ($total > 0 && $paid >= $total) {
            $new = InvoiceStatus::Paid;
        } elseif ($paid > 0) {
            $new = InvoiceStatus::Partial;
        } elseif ($this->due_date && $this->due_date->lt(today())) {
            $new = InvoiceStatus::Overdue;
        } else {
            $new = InvoiceStatus::Issued;
        }

        if ($this->status !== $new) {
            $this->forceFill(['status' => $new])->saveQuietly();
        }
    }

    public static function nextNumber(?\Carbon\CarbonInterface $period = null): string
    {
        $period ??= now();
        $prefix = 'HD-' . $period->format('Ym') . '-';

        $max = static::withTrashed()
            ->where('invoice_number', 'like', $prefix . '%')
            ->pluck('invoice_number')
            ->map(fn($number) => substr($number, strlen($prefix)))
            ->filter(fn($suffix) => ctype_digit($suffix))
            ->map(fn($suffix) => (int) $suffix)
            ->max() ?? 0;

        return $prefix . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    public function deletionSubject(): string
    {
        return "hóa đơn {$this->invoice_number}";
    }

    protected function deletionBlockers(): array
    {
        return [
            'khoản thanh toán' => $this->payments()->count(),
        ];
    }
}
