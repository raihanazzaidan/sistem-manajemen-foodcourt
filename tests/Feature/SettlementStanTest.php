<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettlementStanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_multi_stan_revenue_recap_and_settle_funds_per_stan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        $stanA = Stan::query()->create([
            'id_user' => $penjualA->id,
            'nama_stan' => 'Stan Bakso Malang',
            'status' => 'aktif',
        ]);

        $stanB = Stan::query()->create([
            'id_user' => $penjualB->id,
            'nama_stan' => 'Stan Jus Buah',
            'status' => 'aktif',
        ]);

        // Transaksi 1: SUDAH LUNAS (paid) mencakup Stan A (30.000) & Stan B (15.000)
        $transaksiPaid = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-PAID-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 45000,
            'status_pembayaran' => 'paid',
            'paid_at' => now(),
        ]);

        $pesananPaidA = Pesanan::query()->create([
            'id_transaksi' => $transaksiPaid->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanA->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'dine-in',
            'tipe_pesanan' => 'online',
            'status' => 'selesai',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 30000,
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksiPaid->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanB->id,
            'nomor_antrean' => 'S2-001',
            'tipe_order' => 'dine-in',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 15000,
        ]);

        // Transaksi 2: BELUM LUNAS (pending) — TIDAK BOLEH masuk hitungan pendapatan / settlement!
        $transaksiPending = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-PEND-002',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 50000,
            'status_pembayaran' => 'pending',
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksiPending->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanA->id,
            'nomor_antrean' => 'S1-002',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'menunggu pembayaran',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 50000,
        ]);

        Sanctum::actingAs($admin);

        // 1. Cek rekap global seluruh stan sebelum pencairan
        $this->getJson('/api/admin/settlement')
            ->assertOk()
            ->assertJsonPath('data.ringkasan_foodcourt.total_pendapatan_lunas', 45000)
            ->assertJsonPath('data.ringkasan_foodcourt.total_belum_dicairkan', 45000)
            ->assertJsonPath('data.ringkasan_foodcourt.total_sudah_dicairkan', 0)
            ->assertJsonPath('data.ringkasan_foodcourt.total_pesanan_lunas', 2);

        // 2. Cairkan dana khusus untuk Stan A
        $this->postJson("/api/admin/settlement/stan/{$stanA->id}/cairkan")
            ->assertOk()
            ->assertJsonPath('data.jumlah_pesanan_dicairkan', 1)
            ->assertJsonPath('data.total_dana_dicairkan', 30000);

        $this->assertSame('sudah_dicairkan', $pesananPaidA->fresh()->status_settlement);

        // 3. Cek ulang rekap global setelah Stan A dicairkan (tersisa Stan B Rp15.000 belum cair)
        $this->getJson('/api/admin/settlement')
            ->assertOk()
            ->assertJsonPath('data.ringkasan_foodcourt.total_pendapatan_lunas', 45000)
            ->assertJsonPath('data.ringkasan_foodcourt.total_belum_dicairkan', 15000)
            ->assertJsonPath('data.ringkasan_foodcourt.total_sudah_dicairkan', 30000);

        // 4. Mencairkan ulang Stan A saat saldo belum cair sudah Rp0 harus ditolak (422)
        $this->postJson("/api/admin/settlement/stan/{$stanA->id}/cairkan")
            ->assertUnprocessable();
    }

    public function test_penjual_only_sees_their_own_stan_revenue_and_cannot_access_admin_settlement(): void
    {
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        $stanA = Stan::query()->create(['id_user' => $penjualA->id, 'nama_stan' => 'Stan A', 'status' => 'aktif']);
        $stanB = Stan::query()->create(['id_user' => $penjualB->id, 'nama_stan' => 'Stan B', 'status' => 'aktif']);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-PAID-002',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 55000,
            'status_pembayaran' => 'paid',
            'paid_at' => now(),
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanA->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'selesai',
            'status_settlement' => 'sudah_dicairkan',
            'total_harga' => 35000,
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanB->id,
            'nomor_antrean' => 'S2-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 20000,
        ]);

        // Login sebagai Penjual A
        Sanctum::actingAs($penjualA);

        $this->getJson('/api/penjual/pendapatan')
            ->assertOk()
            ->assertJsonPath('data.stan.id', $stanA->id)
            ->assertJsonPath('data.ringkasan.total_pendapatan', 35000)
            ->assertJsonPath('data.ringkasan.saldo_sudah_dicairkan', 35000)
            ->assertJsonPath('data.ringkasan.saldo_belum_dicairkan', 0)
            ->assertJsonCount(1, 'data.pesanans');

        $this->getJson('/api/penjual/pendapatan?status_settlement=belum_dicairkan')
            ->assertOk()
            ->assertJsonCount(0, 'data.pesanans');

        // Penjual A tidak boleh mengakses endpoint pencairan Admin
        $this->getJson('/api/admin/settlement')->assertForbidden();
        $this->postJson("/api/admin/settlement/stan/{$stanA->id}/cairkan")->assertForbidden();
    }
}
