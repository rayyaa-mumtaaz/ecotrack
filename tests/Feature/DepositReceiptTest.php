<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\DropPoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Stage 7.5 — Modul 4: bukti setoran PDF untuk petugas/superadmin dan penyetor.
 */
class DepositReceiptTest extends TestCase
{
    use RefreshDatabase;

    private Deposit $deposit; // milik Rayyaa, di Drop Point Lapangan STS

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->deposit = Deposit::where('deposit_number', 'DEP-20261020-0001')->first();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->first();
    }

    private function assertPdfDownload(TestResponse $response): void
    {
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('bukti-setoran-DEP-20261020-0001.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_officer_can_download_receipt_from_own_drop_point(): void
    {
        $this->assertPdfDownload(
            $this->actingAs($this->user('petugas@ecotrack.com'))->get("/admin/deposits/{$this->deposit->id}/receipt")
        );
    }

    public function test_superadmin_can_download_any_receipt(): void
    {
        $this->assertPdfDownload(
            $this->actingAs($this->user('superadmin@ecotrack.com'))->get("/admin/deposits/{$this->deposit->id}/receipt")
        );
    }

    public function test_officer_from_other_drop_point_is_forbidden(): void
    {
        $otherDropPoint = DropPoint::create(['name' => 'DP Lain', 'address' => 'Jember', 'is_active' => true]);
        $otherOfficer = User::factory()->create(['role' => User::ROLE_ADMIN, 'drop_point_id' => $otherDropPoint->id]);

        $this->actingAs($otherOfficer)->get("/admin/deposits/{$this->deposit->id}/receipt")->assertForbidden();
    }

    public function test_owner_can_download_own_receipt(): void
    {
        $this->assertPdfDownload(
            $this->actingAs($this->user('rayyaa@ecotrack.com'))->get("/my-deposits/{$this->deposit->id}/receipt")
        );
    }

    public function test_other_depositor_is_forbidden(): void
    {
        $tristan = $this->user('tristan@ecotrack.com');

        $this->actingAs($tristan)->get("/my-deposits/{$this->deposit->id}/receipt")->assertForbidden();
        $this->actingAs($tristan)->get("/admin/deposits/{$this->deposit->id}/receipt")->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get("/admin/deposits/{$this->deposit->id}/receipt")->assertRedirect('/login');
        $this->get("/my-deposits/{$this->deposit->id}/receipt")->assertRedirect('/login');
    }

    public function test_detail_pages_show_receipt_button(): void
    {
        $this->actingAs($this->user('petugas@ecotrack.com'))
            ->get("/admin/deposits/{$this->deposit->id}")
            ->assertSee('Cetak Bukti')
            ->assertSee(route('admin.deposits.receipt', $this->deposit));

        $this->actingAs($this->user('rayyaa@ecotrack.com'))
            ->get("/my-deposits/{$this->deposit->id}")
            ->assertSee('Unduh Bukti')
            ->assertSee(route('my-deposits.receipt', $this->deposit));
    }
}
