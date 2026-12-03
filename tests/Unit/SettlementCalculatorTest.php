<?php

namespace Tests\Unit;

use App\Enums\SettlementOutcomeEnum;
use App\Models\FinancingCase;
use App\Services\SettlementCalculatorService;
use Tests\TestCase;

class SettlementCalculatorTest extends TestCase
{
    private SettlementCalculatorService $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new SettlementCalculatorService;
    }

    private function case(float $pokok, float $margin, ?float $total = null): FinancingCase
    {
        return new FinancingCase([
            'os_pokok' => $pokok,
            'os_margin' => $margin,
            'total_obligation' => $total ?? ($pokok + $margin),
        ]);
    }

    public function test_pelunasan_penuh_saat_recovery_menutup_seluruh_kewajiban(): void
    {
        $result = $this->calculator->calculate($this->case(1000, 200), 1200);

        $this->assertSame(SettlementOutcomeEnum::LUNAS_PENUH, $result['outcome_type']);
        $this->assertSame(0.0, $result['cutloss_amount']);
        $this->assertSame(1000.0, $result['recovered_pokok']);
        $this->assertSame(200.0, $result['recovered_margin']);
    }

    public function test_cutloss_dialokasikan_ke_pokok_terlebih_dahulu(): void
    {
        $result = $this->calculator->calculate($this->case(1000, 200), 1100);

        $this->assertSame(SettlementOutcomeEnum::PELUNASAN_CUTLOSS, $result['outcome_type']);
        $this->assertSame(100.0, $result['cutloss_amount']);
        $this->assertSame(1000.0, $result['recovered_pokok']);
        $this->assertSame(100.0, $result['recovered_margin']);
    }

    public function test_recovery_di_bawah_pokok_belum_menyentuh_margin(): void
    {
        $result = $this->calculator->calculate($this->case(1000, 200), 500);

        $this->assertSame(500.0, $result['recovered_pokok']);
        $this->assertSame(0.0, $result['recovered_margin']);
        $this->assertSame(700.0, $result['cutloss_amount']);
    }

    public function test_recovery_melebihi_kewajiban_dipotong_sebatas_total(): void
    {
        $result = $this->calculator->calculate($this->case(1000, 200), 5000);

        $this->assertSame(1200.0, $result['recovered_amount']);
        $this->assertSame(0.0, $result['cutloss_amount']);
        $this->assertSame(SettlementOutcomeEnum::LUNAS_PENUH, $result['outcome_type']);
    }

    public function test_total_kewajiban_nol_memakai_jumlah_pokok_dan_margin(): void
    {
        $result = $this->calculator->calculate($this->case(800, 200, 0), 1000);

        $this->assertSame(1000.0, $result['total_obligation']);
        $this->assertSame(0.0, $result['cutloss_amount']);
        $this->assertSame(SettlementOutcomeEnum::LUNAS_PENUH, $result['outcome_type']);
    }
}
