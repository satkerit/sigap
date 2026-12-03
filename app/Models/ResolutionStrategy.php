<?php

namespace App\Models;

use App\Enums\ResolutionCategoryEnum;
use App\Enums\ResolutionMethodEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ResolutionStrategy extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'financing_case_id',
        'category',
        'method',
        'court_case_no',
        'court_name',
        'status',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ResolutionCategoryEnum::class,
            'method' => ResolutionMethodEnum::class,
            'started_at' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnlyDirty()
            ->useLogName('resolution_strategy');
    }

    public function financingCase(): BelongsTo
    {
        return $this->belongsTo(FinancingCase::class);
    }

    public function actionLogs(): HasMany
    {
        return $this->hasMany(ActionLog::class);
    }
}
