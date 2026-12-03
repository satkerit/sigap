<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan pembayaran bertahap (angsuran/cicilan) dari debitur.
 *
 * Nilai pokok dan margin pada tabel ini adalah sumber kebenaran atas sisa
 * outstanding kasus: `FinancingCase::os_pokok` dan `os_margin` selalu
 * direkonsiliasi ulang dari total pembayaran yang tercatat.
 */
class CasePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'financing_case_id',
        'payment_date',
        'principal_amount',
        'margin_amount',
        'reference_no',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'principal_amount' => 'decimal:2',
            'margin_amount' => 'decimal:2',
        ];
    }

    public function financingCase(): BelongsTo
    {
        return $this->belongsTo(FinancingCase::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
