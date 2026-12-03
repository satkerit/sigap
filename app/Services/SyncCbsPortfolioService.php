<?php

namespace App\Services;

use App\Enums\CaseStatusEnum;
use App\Models\Branch;
use App\Models\FinancingCase;
use App\Services\Contracts\PortfolioSyncInterface;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi sumber data CBS berbasis seeder (D3). Data disajikan deterministik
 * agar dapat diuji tanpa koneksi Core Banking System nyata; mudah diganti dengan
 * implementasi DB-link/ETL pada produksi.
 */
class SyncCbsPortfolioService implements PortfolioSyncInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function fetch(): array
    {
        return [
            ['account_number' => 'CBS-100001', 'cif_number' => 'CIF-2001', 'debtor_name' => 'H. Ahmad Fauzi', 'branch_code' => 'KC-JKT', 'akad_type' => 'Murabahah', 'initial_category' => 'KOL_5', 'os_pokok' => 350000000, 'os_margin' => 52000000],
            ['account_number' => 'CBS-100002', 'cif_number' => 'CIF-2002', 'debtor_name' => 'Siti Aminah', 'branch_code' => 'KC-JKT', 'akad_type' => 'Musyarakah', 'initial_category' => 'KOL_5', 'os_pokok' => 275000000, 'os_margin' => 41000000],
            ['account_number' => 'CBS-100003', 'cif_number' => 'CIF-2003', 'debtor_name' => 'PT Berkah Abadi', 'branch_code' => 'KC-BDG', 'akad_type' => 'Mudharabah', 'initial_category' => 'WRITE_OFF', 'os_pokok' => 780000000, 'os_margin' => 115000000],
            ['account_number' => 'CBS-100004', 'cif_number' => 'CIF-2004', 'debtor_name' => 'CV Mitra Sejahtera', 'branch_code' => 'KC-BDG', 'akad_type' => 'Murabahah', 'initial_category' => 'KOL_5', 'os_pokok' => 445000000, 'os_margin' => 66000000],
            ['account_number' => 'CBS-100005', 'cif_number' => 'CIF-2005', 'debtor_name' => 'Hj. Nurhayati', 'branch_code' => 'KC-SBY', 'akad_type' => 'Ijarah', 'initial_category' => 'AYDA', 'os_pokok' => 210000000, 'os_margin' => 15000000],
            ['account_number' => 'CBS-100006', 'cif_number' => 'CIF-2006', 'debtor_name' => 'Toko Sumber Rejeki', 'branch_code' => 'KC-SBY', 'akad_type' => 'Murabahah', 'initial_category' => 'WRITE_OFF', 'os_pokok' => 165000000, 'os_margin' => 24000000],
            ['account_number' => 'CBS-100007', 'cif_number' => 'CIF-2007', 'debtor_name' => 'Bapak Sugianto', 'branch_code' => 'KC-MDN', 'akad_type' => 'Murabahah', 'initial_category' => 'KOL_5', 'os_pokok' => 98000000, 'os_margin' => 14500000],
            ['account_number' => 'CBS-100008', 'cif_number' => 'CIF-2008', 'debtor_name' => 'Koperasi Tani Makmur', 'branch_code' => 'KC-MDN', 'akad_type' => 'Musyarakah', 'initial_category' => 'AYDA', 'os_pokok' => 520000000, 'os_margin' => 78000000],
        ];
    }

    /**
     * Menyinkronkan portofolio CBS ke tabel financing_cases (idempotent per account_number).
     *
     * @return array{created: int, updated: int, skipped: int}
     */
    public function sync(): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        $branchIds = Branch::query()->pluck('id', 'code');

        DB::transaction(function () use ($branchIds, &$stats) {
            foreach ($this->fetch() as $row) {
                $branchId = $branchIds[$row['branch_code']] ?? null;

                if ($branchId === null) {
                    $stats['skipped']++;

                    continue;
                }

                $case = FinancingCase::firstOrNew(['account_number' => $row['account_number']]);
                $isNew = ! $case->exists;

                // Data identitas selalu disegarkan dari CBS.
                $case->fill([
                    'cif_number' => $row['cif_number'],
                    'debtor_name' => $row['debtor_name'],
                    'branch_id' => $branchId,
                    'akad_type' => $row['akad_type'],
                    'initial_category' => $row['initial_category'],
                ]);

                // Plafond & outstanding hanya diset saat kasus pertama masuk penanganan.
                // Setelah itu nilainya dibekukan agar tidak menimpa pencatatan pembayaran.
                if ($isNew) {
                    $case->fill([
                        'plafond_pokok' => $row['os_pokok'],
                        'plafond_margin' => $row['os_margin'],
                        'outstanding_awal_pokok' => $row['os_pokok'],
                        'outstanding_awal_margin' => $row['os_margin'],
                        'os_pokok' => $row['os_pokok'],
                        'os_margin' => $row['os_margin'],
                        'total_obligation' => $row['os_pokok'] + $row['os_margin'],
                        'status' => CaseStatusEnum::OPEN,
                    ]);
                }

                $case->save();

                if ($isNew) {
                    $stats['created']++;
                } else {
                    $stats['updated']++;
                }
            }
        });

        return $stats;
    }
}
