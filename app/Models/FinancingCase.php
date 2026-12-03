<?php

namespace App\Models;

use App\Enums\CaseStatusEnum;
use App\Enums\PortfolioCategoryEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class FinancingCase extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'account_number',
        'cif_number',
        'debtor_name',
        'branch_id',
        'pic_legal_id',
        'akad_type',
        'initial_category',
        'os_pokok',
        'os_margin',
        'total_obligation',
        'plafond_pokok',
        'plafond_margin',
        'outstanding_awal_pokok',
        'outstanding_awal_margin',
        'status',
        'target_completion_date',
    ];

    protected function casts(): array
    {
        return [
            'initial_category' => PortfolioCategoryEnum::class,
            'status' => CaseStatusEnum::class,
            'os_pokok' => 'decimal:2',
            'os_margin' => 'decimal:2',
            'total_obligation' => 'decimal:2',
            'plafond_pokok' => 'decimal:2',
            'plafond_margin' => 'decimal:2',
            'outstanding_awal_pokok' => 'decimal:2',
            'outstanding_awal_margin' => 'decimal:2',
            'target_completion_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnlyDirty()
            ->useLogName('financing_case');
    }

    /**
     * Lengkapi plafond & snapshot outstanding awal bila belum terisi. Snapshot
     * diambil saat kasus pertama kali masuk penanganan legal dan tidak diubah lagi.
     */
    protected static function booted(): void
    {
        static::creating(function (self $case) {
            $case->plafond_pokok ??= $case->os_pokok ?? 0;
            $case->plafond_margin ??= $case->os_margin ?? 0;
            $case->outstanding_awal_pokok ??= $case->os_pokok ?? 0;
            $case->outstanding_awal_margin ??= $case->os_margin ?? 0;
        });
    }

    /**
     * Batasi query sesuai hak akses pengguna: pengawas melihat semua, peran lain
     * hanya kasus pada cabangnya atau yang ditugaskan kepadanya.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(User::OVERSEER_ROLES)) {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($user) {
            $inner->where('branch_id', $user->branch_id)
                ->orWhere('pic_legal_id', $user->id);
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function picLegal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_legal_id');
    }

    public function collaterals(): HasMany
    {
        return $this->hasMany(Collateral::class);
    }

    public function resolutionStrategies(): HasMany
    {
        return $this->hasMany(ResolutionStrategy::class);
    }

    public function actionLogs(): HasManyThrough
    {
        return $this->hasManyThrough(ActionLog::class, ResolutionStrategy::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CasePayment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function settlement(): HasOne
    {
        return $this->hasOne(CaseSettlement::class);
    }

    public function probationMonitorings(): HasMany
    {
        return $this->hasMany(ProbationMonitoring::class);
    }
}
