<?php

namespace Tests\Feature;

use App\Livewire\Cases\CaseWorkspace;
use App\Models\Branch;
use App\Models\CasePayment;
use App\Models\FinancingCase;
use App\Models\User;
use App\Services\PaymentService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class CasePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function headUser(): User
    {
        $user = User::factory()->create(['branch_id' => null]);
        $user->assignRole('Head of Legal');

        return $user;
    }

    private function makeCase(float $pokok = 1_000_000, float $margin = 200_000): FinancingCase
    {
        $branch = Branch::factory()->create();

        return FinancingCase::factory()->create([
            'branch_id' => $branch->id,
            'os_pokok' => $pokok,
            'os_margin' => $margin,
            'total_obligation' => $pokok + $margin,
        ]);
    }

    public function test_pembayaran_bertahap_langsung_mengurangi_outstanding(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->headUser());

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openPaymentModal')
            ->set('payment_principal', '300000')
            ->set('payment_margin', '50000')
            ->set('payment_date', '2026-12-01')
            ->call('savePayment')
            ->assertHasNoErrors()
            ->assertSet('showPaymentModal', false);

        $case->refresh();

        $this->assertSame('700000.00', $case->os_pokok);
        $this->assertSame('150000.00', $case->os_margin);
        $this->assertSame('850000.00', $case->total_obligation);
        $this->assertDatabaseCount('case_payments', 1);
    }

    public function test_pembayaran_tidak_boleh_melebihi_sisa_outstanding(): void
    {
        $case = $this->makeCase(pokok: 100_000, margin: 0);
        $this->actingAs($this->headUser());

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openPaymentModal')
            ->set('payment_principal', '150000')
            ->set('payment_date', '2026-12-01')
            ->call('savePayment')
            ->assertHasErrors(['payment_principal']);

        $this->assertDatabaseCount('case_payments', 0);
        $this->assertSame('100000.00', $case->refresh()->os_pokok);
    }

    public function test_koreksi_pembayaran_menyesuaikan_outstanding_berdasarkan_selisih(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->headUser());

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openPaymentModal')
            ->set('payment_principal', '300000')
            ->set('payment_margin', '0')
            ->set('payment_date', '2026-12-01')
            ->call('savePayment');

        $payment = CasePayment::query()->firstOrFail();

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openPaymentModal', $payment->id)
            ->set('payment_principal', '400000')
            ->call('savePayment')
            ->assertHasNoErrors();

        $this->assertSame('600000.00', $case->refresh()->os_pokok);
        $this->assertSame('400000.00', $payment->refresh()->principal_amount);
    }

    public function test_menghapus_pembayaran_mengembalikan_outstanding(): void
    {
        $case = $this->makeCase();
        $this->actingAs($this->headUser());

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openPaymentModal')
            ->set('payment_principal', '250000')
            ->set('payment_margin', '100000')
            ->set('payment_date', '2026-12-01')
            ->call('savePayment');

        $payment = CasePayment::query()->firstOrFail();

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('deletePayment', $payment->id);

        $case->refresh();

        $this->assertSame('1000000.00', $case->os_pokok);
        $this->assertSame('200000.00', $case->os_margin);
        $this->assertDatabaseCount('case_payments', 0);
    }

    public function test_legal_officer_bukan_pic_tidak_dapat_mencatat_pembayaran(): void
    {
        $case = $this->makeCase();
        $officer = User::factory()->create(['branch_id' => $case->branch_id]);
        $officer->assignRole('Legal Officer');
        $this->actingAs($officer);

        $this->assertFalse(Gate::forUser($officer)->allows('update', $case));

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openPaymentModal');

        $this->assertDatabaseCount('case_payments', 0);
    }

    public function test_outstanding_awal_tetap_dan_berjalan_mengikuti_tanggal_transaksi(): void
    {
        $case = $this->makeCase(pokok: 1_000_000, margin: 200_000);
        $user = $this->headUser();
        $payments = app(PaymentService::class);

        // Pembayaran bertanggal 10 hari ke depan: belum jatuh tempo hari ini.
        $payments->record($case, [
            'payment_date' => today()->addDays(10)->toDateString(),
            'principal_amount' => 400000,
            'margin_amount' => 0,
        ], $user);

        $case->refresh();

        // Snapshot outstanding saat masuk penanganan beku.
        $this->assertSame('1000000.00', $case->outstanding_awal_pokok);
        $this->assertSame('200000.00', $case->outstanding_awal_margin);

        // Outstanding berjalan hari ini belum terpengaruh transaksi masa depan.
        $this->assertSame('1000000.00', $case->os_pokok);

        // Namun pada tanggal transaksi, outstanding sudah berkurang (time-aware).
        [$pokok, $margin] = $payments->outstandingAsOf($case, today()->addDays(10));
        $this->assertSame(600000.0, $pokok);
        $this->assertSame(200000.0, $margin);
    }

    public function test_plafond_awal_dapat_diubah_dan_outstanding_berjalan_disesuaikan(): void
    {
        $case = $this->makeCase(pokok: 1_000_000, margin: 200_000);
        $user = $this->headUser();
        $payments = app(PaymentService::class);

        $payments->record($case, [
            'payment_date' => '2026-12-01',
            'principal_amount' => 100000,
            'margin_amount' => 0,
        ], $user);

        $payments->updatePlafond($case, 800000, 150000);

        $case->refresh();

        $this->assertSame('800000.00', $case->plafond_pokok);
        $this->assertSame('150000.00', $case->plafond_margin);
        $this->assertSame('700000.00', $case->os_pokok);
        $this->assertSame('150000.00', $case->os_margin);
    }
}
