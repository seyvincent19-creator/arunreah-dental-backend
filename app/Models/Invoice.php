<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    public const UNPAID = 'unpaid';
    public const PARTIAL = 'partial';
    public const PAID = 'paid';
    public const CANCELLED = 'cancelled';

    protected $fillable = [
        'invoice_number',
        'patient_id',
        'created_by',
        'invoice_date',
        'subtotal',
        'discount_amount',
        'total_amount',
        'status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function amountPaid(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function refreshStatus(): void
    {
        if ($this->status === self::CANCELLED) {
            return;
        }

        $paid = $this->amountPaid();

        $status = match (true) {
            $paid <= 0 => self::UNPAID,
            $paid >= (float) $this->total_amount => self::PAID,
            default => self::PARTIAL,
        };

        $this->update(['status' => $status]);
    }

    public static function nextNumber(): string
    {
        $last = static::withTrashed()->orderByDesc('id')->first();
        $sequence = $last ? ((int) substr($last->invoice_number, 4)) + 1 : 1;

        return sprintf('INV-%05d', $sequence);
    }
}
