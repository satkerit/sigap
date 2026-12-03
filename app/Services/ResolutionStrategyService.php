<?php

namespace App\Services;

use App\Enums\ResolutionMethodEnum;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola jalur penyelesaian (strategi) beserta eskalasi dan riwayat perpindahannya.
 */
class ResolutionStrategyService
{
    /**
     * Membuat jalur penyelesaian baru (status ACTIVE).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(FinancingCase $case, array $data): ResolutionStrategy
    {
        $data['financing_case_id'] = $case->id;
        $data['status'] ??= 'ACTIVE';
        $data['started_at'] ??= now()->toDateString();

        if (empty($data['category']) && ! empty($data['method'])) {
            $method = $data['method'] instanceof ResolutionMethodEnum
                ? $data['method']
                : ResolutionMethodEnum::from($data['method']);

            $data['category'] = $method->category()->value;
        }

        return ResolutionStrategy::create($data);
    }

    /**
     * Eskalasi jalur: jalur ACTIVE lama ditandai ESCALATED, lalu dibuat jalur ACTIVE baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function escalate(FinancingCase $case, array $data): ResolutionStrategy
    {
        return DB::transaction(function () use ($case, $data) {
            $case->resolutionStrategies()
                ->where('status', 'ACTIVE')
                ->update(['status' => 'ESCALATED']);

            return $this->create($case, $data);
        });
    }

    /**
     * Riwayat seluruh jalur yang pernah ditempuh pada satu kasus.
     *
     * @return Collection<int, ResolutionStrategy>
     */
    public function history(FinancingCase $case): Collection
    {
        return $case->resolutionStrategies()
            ->with('actionLogs')
            ->orderBy('started_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Jalur yang sedang aktif pada sebuah kasus.
     */
    public function active(FinancingCase $case): ?ResolutionStrategy
    {
        return $case->resolutionStrategies()
            ->where('status', 'ACTIVE')
            ->latest('id')
            ->first();
    }
}
