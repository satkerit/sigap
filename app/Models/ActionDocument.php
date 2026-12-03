<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ActionDocument extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'action_log_id',
        'doc_type',
        'file_name',
        'file_path',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnlyDirty()
            ->useLogName('action_document');
    }

    public function actionLog(): BelongsTo
    {
        return $this->belongsTo(ActionLog::class);
    }
}
