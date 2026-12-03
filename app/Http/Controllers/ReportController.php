<?php

namespace App\Http\Controllers;

use App\Exports\CaseListExport;
use App\Exports\LegalPerformanceExport;
use App\Models\FinancingCase;
use App\Models\User;
use App\Services\SettlementCalculatorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Endpoint unduh laporan: ekspor Excel (rekap kinerja Legal & daftar kasus) dan
 * cetak PDF (lembar persetujuan cut-loss & berita acara penyelesaian).
 */
class ReportController extends Controller
{
    /**
     * Ekspor daftar kasus per cabang (filter periode & cabang) ke Excel.
     */
    public function casesExcel(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ]);

        $export = new CaseListExport(
            $this->resolveBranchId($request),
            $validated['start'] ?? null,
            $validated['end'] ?? null,
        );

        return Excel::download($export, 'daftar-kasus-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Ekspor rekap kinerja Legal Corporate per PIC ke Excel.
     */
    public function performanceExcel(Request $request): BinaryFileResponse
    {
        $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $export = new LegalPerformanceExport($this->resolveBranchId($request));

        return Excel::download($export, 'kinerja-legal-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Cetak lembar persetujuan cut-loss untuk satu kasus ke PDF.
     */
    public function settlementPdf(FinancingCase $financingCase): Response
    {
        Gate::authorize('view', $financingCase);

        $financingCase->load(['branch', 'picLegal', 'settlement.approver']);

        $settlement = $financingCase->settlement;
        abort_if($settlement === null, 404, 'Kasus belum memiliki data penyelesaian.');

        $pdf = Pdf::loadView('reports.settlement-approval', [
            'case' => $financingCase,
            'settlement' => $settlement,
            'calculation' => app(SettlementCalculatorService::class)
                ->calculate($financingCase, (float) $settlement->recovered_amount),
        ])->setPaper('a4');

        return $pdf->download("lembar-persetujuan-cutloss-{$financingCase->account_number}.pdf");
    }

    /**
     * Cetak berita acara penyelesaian kasus ke PDF (termasuk kronologi gerak aksi).
     */
    public function beritaAcara(FinancingCase $financingCase): Response
    {
        Gate::authorize('view', $financingCase);

        $financingCase->load([
            'branch',
            'picLegal',
            'settlement.approver',
            'resolutionStrategies' => fn ($query) => $query->orderBy('started_at'),
            'resolutionStrategies.actionLogs' => fn ($query) => $query->orderBy('action_date'),
            'resolutionStrategies.actionLogs.creator',
        ]);

        $pdf = Pdf::loadView('reports.berita-acara', [
            'case' => $financingCase,
            'settlement' => $financingCase->settlement,
        ])->setPaper('a4');

        return $pdf->download("berita-acara-{$financingCase->account_number}.pdf");
    }

    /**
     * Tentukan batas cabang: pengawas boleh memilih cabang mana pun, peran lain
     * terikat pada cabangnya sendiri.
     */
    private function resolveBranchId(Request $request): ?int
    {
        $user = $request->user();

        if (! $user->hasAnyRole(User::OVERSEER_ROLES)) {
            return $user->branch_id;
        }

        return $request->integer('branch_id') ?: null;
    }
}
