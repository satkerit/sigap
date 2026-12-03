<?php

namespace App\Exports;

use App\Models\FinancingCase;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Ekspor daftar kasus pembiayaan bermasalah (filter periode & cabang).
 * Query memakai eager loading agar tidak terjadi N+1 saat ekspor (T5.4).
 */
class CaseListExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?int $branchId = null,
        private readonly ?string $startDate = null,
        private readonly ?string $endDate = null,
    ) {}

    public function query(): Builder
    {
        return FinancingCase::query()
            ->with(['branch', 'picLegal'])
            ->when($this->branchId, fn (Builder $query) => $query->where('branch_id', $this->branchId))
            ->when($this->startDate, fn (Builder $query) => $query->whereDate('created_at', '>=', $this->startDate))
            ->when($this->endDate, fn (Builder $query) => $query->whereDate('created_at', '<=', $this->endDate))
            ->orderBy('branch_id')
            ->orderBy('id');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No. Akad', 'CIF', 'Debitur', 'Cabang', 'PIC Legal', 'Akad',
            'Kategori Awal', 'OS Pokok', 'OS Margin', 'Total Kewajiban',
            'Status', 'Target Selesai',
        ];
    }

    /**
     * @param  FinancingCase  $row
     * @return array<int, mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $row->account_number,
            $row->cif_number,
            $row->debtor_name,
            $row->branch?->name,
            $row->picLegal?->name ?? '-',
            $row->akad_type,
            $row->initial_category?->label(),
            (float) $row->os_pokok,
            (float) $row->os_margin,
            (float) $row->total_obligation,
            $row->status?->label(),
            $row->target_completion_date?->format('d/m/Y'),
        ];
    }
}
