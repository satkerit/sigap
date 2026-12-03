<?php

namespace App\Exports;

use App\Models\User;
use App\Services\LegalKpiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Ekspor rekap kinerja Legal Corporate per PIC (kasus, recovery, SLA).
 */
class LegalPerformanceExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?int $branchId = null,
    ) {}

    public function collection(): Enumerable
    {
        return new Collection(app(LegalKpiService::class)->perPic($this->branchId, 1000));
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['PIC Legal', 'Cabang', 'Total Kasus', 'Kasus Selesai', 'Recovery (Rp)', 'SLA (%)'];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, mixed>
     */
    public function map(mixed $row): array
    {
        /** @var User $user */
        $user = $row['user'];

        return [
            $user->name,
            $user->branch?->name ?? '-',
            $row['total_cases'],
            $row['completed_cases'],
            (float) $row['recovery'],
            $row['sla_compliance'],
        ];
    }
}
