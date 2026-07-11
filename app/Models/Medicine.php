<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'medicine_code',
        'medicine_name',
        'category',
        'unit',
        'quantity',
        'purchase_price',
        'selling_price',
        'expiry_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
        ];
    }

    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public static function nextCode(): string
    {
        $last = static::withTrashed()->orderByDesc('id')->first();
        $sequence = $last ? ((int) substr($last->medicine_code, 4)) + 1 : 1;

        return sprintf('MED-%04d', $sequence);
    }
}
