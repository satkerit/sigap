<?php

namespace App\Services\Contracts;

/**
 * Kontrak sumber data portofolio pembiayaan bermasalah dari Core Banking System (CBS).
 * Implementasi nyata dapat berupa koneksi DB-link, ETL, atau CSV; saat ini diisi seeder.
 */
interface PortfolioSyncInterface
{
    /**
     * Mengambil sekumpulan baris portofolio bermasalah dari sumber CBS.
     *
     * @return list<array<string, mixed>>
     */
    public function fetch(): array;
}
