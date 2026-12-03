<?php

namespace App\Models;

use App\Enums\SettlementApprovalStatusEnum;
use App\Enums\SettlementOutcomeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CaseSettlement extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'financing_case_id',
        'outcome_type',
        'recovered_amount',
        'cutloss_amount',
        'settlement_date',
        'approval_status',
        'submitted_by',
        'approved_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'outcome_type' => SettlementOutcomeEnum::class,
            'approval_status' => SettlementApprovalStatusEnum::class,
            'recovered_amount' => 'decimal:2',
            'cutloss_amount' => 'decimal:2',
            'settlement_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnlyDirty()
            ->useLogName('case_settlement');
    }

    public function financingCase(): BelongsTo
    {
        return $this->belongsTo(FinancingCase::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
