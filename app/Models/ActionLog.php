<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ActionLog extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'resolution_strategy_id',
        'created_by',
        'stage_code',
        'stage_title',
        'description',
        'action_date',
        'next_action_date',
        'legal_cost',
    ];

    protected function casts(): array
    {
        return [
            'action_date' => 'date',
            'next_action_date' => 'date',
            'legal_cost' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnlyDirty()
            ->useLogName('action_log');
    }

    public function resolutionStrategy(): BelongsTo
    {
        return $this->belongsTo(ResolutionStrategy::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ActionDocument::class);
    }
}
