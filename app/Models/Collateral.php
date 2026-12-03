<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Collateral extends Model
{
    use HasFactory;

    protected $fillable = [
        'financing_case_id',
        'type',
        'certificate_no',
        'market_value',
        'liquidation_value',
        'is_ayda',
    ];

    protected function casts(): array
    {
        return [
            'market_value' => 'decimal:2',
            'liquidation_value' => 'decimal:2',
            'is_ayda' => 'boolean',
        ];
    }

    public function financingCase(): BelongsTo
    {
        return $this->belongsTo(FinancingCase::class);
    }
}
