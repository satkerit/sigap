<?php

namespace App\Services;

use App\Models\CasePayment;
use App\Models\FinancingCase;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mekanisme pencatatan pembayaran bertahap dan pencatatan outstanding.
 *
 * Tiga angka outstanding yang dipisahkan:
 * 1. Plafond awal (plafond_pokok / plafond_margin) — nilai pembiayaan sejak akad,
 *    tidak berubah oleh pembayaran.
 * 2. Outstanding awal (outstanding_awal_pokok / _margin) — sisa saat kasus masuk
 *    penanganan legal; beku sampai penanganan selesai.
 * 3. Outstanding berjalan (os_pokok / os_margin) — dinamis:
 *
 *        outstanding berjalan = plafond − Σ pembayaran dengan tanggal ≤ tanggal acuan
 *
 *    Karena berbasis tanggal transaksi, outstanding otomatis mengecil seiring waktu
 *    dan dapat direkonstruksi untuk tanggal historis (time-aware).
 *
 * Riwayat pembayaran di `case_payments` adalah sumber kebenaran; os_pokok/os_margin
 * hanya cache yang selalu direkonsiliasi setelah setiap perubahan.
 */
class PaymentService
{
    /**
     * Mencatat pembayaran baru, lalu merekonsiliasi outstanding berjalan.
     *
     * @param  array{payment_date: string, principal_amount: float|int|string, margin_amount: float|int|string, reference_no?: string|null, notes?: string|null}  $data
     */
    public function record(FinancingCase $case, array $data, User $recorder): CasePayment
    {
        return DB::transaction(function () use ($case, $data, $recorder) {
            $principal = round((float) $data['principal_amount'], 2);
            $margin = round((float) $data['margin_amount'], 2);

            $this->assertPaymentAmount($principal, $margin);
            $this->assertWithinPlafond($case, null, $principal, $margin);

            $payment = $case->payments()->create([
                'payment_date' => $data['payment_date'],
                'principal_amount' => $principal,
                'margin_amount' => $margin,
                'reference_no' => ($data['reference_no'] ?? null) ?: null,
                'notes' => ($data['notes'] ?? null) ?: null,
                'recorded_by' => $recorder->id,
            ]);

            $this->reconcile($case);

            return $payment->refresh();
        });
    }

    /**
     * Mengoreksi pembayaran yang sudah tercatat. Outstanding tidak perlu disesuaikan
     * manual karena selalu dihitung ulang dari riwayat pembayaran.
     *
     * @param  array{payment_date: string, principal_amount: float|int|string, margin_amount: float|int|string, reference_no?: string|null, notes?: string|null}  $data
     */
    public function update(FinancingCase $case, CasePayment $payment, array $data): CasePayment
    {
        return DB::transaction(function () use ($case, $payment, $data) {
            $newPrincipal = round((float) $data['principal_amount'], 2);
            $newMargin = round((float) $data['margin_amount'], 2);

            $this->assertPaymentAmount($newPrincipal, $newMargin);
            $this->assertWithinPlafond($case, $payment, $newPrincipal, $newMargin);

            $payment->update([
                'payment_date' => $data['payment_date'],
                'principal_amount' => $newPrincipal,
                'margin_amount' => $newMargin,
                'reference_no' => ($data['reference_no'] ?? null) ?: null,
                'notes' => ($data['notes'] ?? null) ?: null,
            ]);

            $this->reconcile($case);

            return $payment->refresh();
        });
    }

    /**
     * Menghapus pembayaran; outstanding berjalan kembali membesar otomatis.
     */
    public function delete(FinancingCase $case, CasePayment $payment): void
    {
        DB::transaction(function () use ($case, $payment) {
            $payment->delete();

            $this->reconcile($case);
        });
    }

    /**
     * Ringkasan pencatatan outstanding untuk tampilan kasus.
     *
     * @return array{
     *     plafond_pokok: float, plafond_margin: float, plafond_total: float,
     *     awal_pokok: float, awal_margin: float, awal_total: float,
     *     pokok: float, margin: float, total: float,
     *     paid_pokok: float, paid_margin: float, paid_total: float,
     *     progress: float
     * }
     */
    public function summary(FinancingCase $case, ?CarbonInterface $asOf = null): array
    {
        $asOf = $asOf ? Carbon::parse($asOf) : Carbon::today();

        $plafondPokok = (float) ($case->plafond_pokok ?? $case->outstanding_awal_pokok ?? $case->os_pokok);
        $plafondMargin = (float) ($case->plafond_margin ?? $case->outstanding_awal_margin ?? $case->os_margin);

        [$paidPokok, $paidMargin] = $this->paidUntil($case, $asOf);

        $pokok = max(0.0, round($plafondPokok - $paidPokok, 2));
        $margin = max(0.0, round($plafondMargin - $paidMargin, 2));
        $plafondTotal = round($plafondPokok + $plafondMargin, 2);
        $paidTotal = round($paidPokok + $paidMargin, 2);

        return [
            'plafond_pokok' => round($plafondPokok, 2),
            'plafond_margin' => round($plafondMargin, 2),
            'plafond_total' => $plafondTotal,
            'awal_pokok' => round((float) ($case->outstanding_awal_pokok ?? $plafondPokok), 2),
            'awal_margin' => round((float) ($case->outstanding_awal_margin ?? $plafondMargin), 2),
            'awal_total' => round((float) ($case->outstanding_awal_pokok ?? $plafondPokok) + (float) ($case->outstanding_awal_margin ?? $plafondMargin), 2),
            'pokok' => $pokok,
            'margin' => $margin,
            'total' => round($pokok + $margin, 2),
            'paid_pokok' => $paidPokok,
            'paid_margin' => $paidMargin,
            'paid_total' => $paidTotal,
            'progress' => $plafondTotal > 0 ? min(100, round($paidTotal / $plafondTotal * 100, 1)) : 0.0,
        ];
    }

    /**
     * Outstanding berjalan pada tanggal tertentu (default hari ini).
     *
     * @return array{0: float, 1: float}
     */
    public function outstandingAsOf(FinancingCase $case, ?CarbonInterface $asOf = null): array
    {
        $asOf = $asOf ? Carbon::parse($asOf) : Carbon::today();

        $plafondPokok = (float) ($case->plafond_pokok ?? $case->os_pokok);
        $plafondMargin = (float) ($case->plafond_margin ?? $case->os_margin);

        [$paidPokok, $paidMargin] = $this->paidUntil($case, $asOf);

        return [
            max(0.0, round($plafondPokok - $paidPokok, 2)),
            max(0.0, round($plafondMargin - $paidMargin, 2)),
        ];
    }

    /**
     * Menyimpan ulang plafond dan merekonsiliasi outstanding berjalan.
     * Bila $syncInitial true (kasus masih OPEN / belum masuk penanganan), snapshot
     * outstanding awal ikut diperbarui; setelah penanganan berjalan snapshot beku.
     */
    public function updatePlafond(FinancingCase $case, float $pokok, float $margin, bool $syncInitial = false): FinancingCase
    {
        if ($pokok < 0 || $margin < 0) {
            throw new InvalidArgumentException('Plafond tidak boleh negatif.');
        }

        return DB::transaction(function () use ($case, $pokok, $margin, $syncInitial) {
            $attributes = [
                'plafond_pokok' => round($pokok, 2),
                'plafond_margin' => round($margin, 2),
            ];

            if ($syncInitial) {
                $attributes['outstanding_awal_pokok'] = round($pokok, 2);
                $attributes['outstanding_awal_margin'] = round($margin, 2);
            }

            $case->update($attributes);
            $case->refresh();

            // Outstanding awal saat masuk penanganan = plafond − pembayaran sebelum tanggal mulai.
            if (! $syncInitial && $case->outstanding_awal_pokok === null) {
                [$awalPokok, $awalMargin] = $this->outstandingAsOf($case);
                $case->update([
                    'outstanding_awal_pokok' => $awalPokok,
                    'outstanding_awal_margin' => $awalMargin,
                ]);
            }

            $this->reconcile($case);

            return $case->refresh();
        });
    }

    /**
     * Hitung ulang os_pokok/os_margin dari plafond dikurangi seluruh pembayaran
     * sampai hari ini, lalu simpan sebagai cache outstanding berjalan.
     */
    public function reconcile(FinancingCase $case): FinancingCase
    {
        [$pokok, $margin] = $this->outstandingAsOf($case->refresh());

        $case->update([
            'os_pokok' => $pokok,
            'os_margin' => $margin,
            'total_obligation' => round($pokok + $margin, 2),
            // Snapshot outstanding awal ikut terisi bila belum pernah diset saat registrasi.
            'outstanding_awal_pokok' => $case->outstanding_awal_pokok ?? $pokok,
            'outstanding_awal_margin' => $case->outstanding_awal_margin ?? $margin,
        ]);

        return $case;
    }

    /**
     * Total pembayaran (pokok, margin) dengan tanggal ≤ tanggal acuan.
     *
     * @return array{0: float, 1: float}
     */
    private function paidUntil(FinancingCase $case, CarbonInterface $asOf): array
    {
        $totals = $case->payments()
            ->reorder()
            ->whereDate('payment_date', '<=', $asOf->toDateString())
            ->selectRaw('COALESCE(SUM(principal_amount), 0) as pokok, COALESCE(SUM(margin_amount), 0) as margin')
            ->first();

        return [round((float) $totals->pokok, 2), round((float) $totals->margin, 2)];
    }

    private function assertPaymentAmount(float $principal, float $margin): void
    {
        if ($principal < 0 || $margin < 0) {
            throw new InvalidArgumentException('Nominal pembayaran tidak boleh negatif.');
        }

        if ($principal + $margin <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari nol.');
        }
    }

    /**
     * Pastikan akumulasi pembayaran tidak melebihi plafond pokok/margin.
     * Pembayaran yang sedang dikoreksi dikecualikan dari akumulasi lama.
     */
    private function assertWithinPlafond(FinancingCase $case, ?CasePayment $exclude, float $principal, float $margin): void
    {
        // reorder() membuang ORDER BY bawaan relasi; agregat tanpa GROUP BY tidak
        // boleh menyertakan kolom non-agregat pada PostgreSQL.
        $query = $case->payments()->reorder();

        if ($exclude !== null) {
            $query->whereKeyNot($exclude->getKey());
        }

        $totals = $query
            ->selectRaw('COALESCE(SUM(principal_amount), 0) as pokok, COALESCE(SUM(margin_amount), 0) as margin')
            ->first();

        $plafondPokok = (float) ($case->plafond_pokok ?? $case->os_pokok);
        $plafondMargin = (float) ($case->plafond_margin ?? $case->os_margin);

        if (round((float) $totals->pokok + $principal, 2) > $plafondPokok) {
            throw new InvalidArgumentException('Akumulasi pembayaran pokok melebihi plafond pokok.');
        }

        if (round((float) $totals->margin + $margin, 2) > $plafondMargin) {
            throw new InvalidArgumentException('Akumulasi pembayaran margin melebihi plafond margin.');
        }
    }
}
