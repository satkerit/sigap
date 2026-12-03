<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProbationMonitoring extends Model
{
    use HasFactory;

    protected $fillable = [
        'financing_case_id',
        'month_no',
        'is_paid',
        'paid_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'month_no' => 'integer',
            'is_paid' => 'boolean',
            'paid_at' => 'date',
        ];
    }

    public function financingCase(): BelongsTo
    {
        return $this->belongsTo(FinancingCase::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
