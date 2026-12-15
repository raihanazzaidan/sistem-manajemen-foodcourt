<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OperasionalPenjualDanMejaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payment_gateway' => 'midtrans',
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.is_production' => false,
        ]);
    }

    public function test_publik_hanya_melihat_meja_aktif_dan_admin_bisa_crud_meja(): void
    {
        Meja::query()->create(['nomor' => 'M-01', 'keterangan' => 'Area Depan', 'is_active' => true]);
        Meja::query()->create(['nomor' => 'M-02', 'keterangan' => 'Area Belakang', 'is_active' => false]);

        $this->getJson('/api/meja')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nomor', 'M-01')
            ->assertJsonPath('data.0.nomor_meja', 'M-01');

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $createRes = $this->postJson('/api/admin/meja', [
            'nomor_meja' => 'M-03',
            'keterangan' => 'Area Tengah',
            'is_active' => true,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.nomor', 'M-03')
            ->assertJsonPath('data.keterangan', 'Area Tengah');

        $mejaId = $createRes->json('data.id');

        $this->getJson('/api/admin/meja')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->putJson("/api/admin/meja/{$mejaId}", [
            'keterangan' => 'Area Tengah VIP',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.keterangan', 'Area Tengah VIP')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/admin/meja/{$mejaId}")
            ->assertOk();

        $this->assertSoftDeleted('mejas', ['id' => $mejaId]);
    }

    public function test_beberapa_transaksi_berbeda_dapat_menggunakan_meja_yang_sama_secara_bersamaan(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-trx-shared-table',
                'transaction_status' => 'pending',
                'qr_string' => '000201010212',
                'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                'actions' => [],
            ], 200),
        ]);

        $pembeli1 = User::factory()->create(['role' => 'mahasiswa']);
        $pembeli2 = User::factory()->create(['role' => 'mahasiswa']);
        $penjual = User::factory()->create(['role' => 'penjual']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Nasi Goreng',
            'status' => 'aktif',
        ]);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Nasi Goreng Spesial',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        $mejaAktif = Meja::query()->create([
            'nomor' => 'M-05',
            'keterangan' => 'Area Depan',
            'is_active' => true,
        ]);

        $mejaNonaktif = Meja::query()->create([
            'nomor' => 'M-99',
            'keterangan' => 'Rusak',
            'is_active' => false,
        ]);

        Sanctum::actingAs($pembeli1);
        $this->postJson('/api/checkout', [
            'tipe_order' => 'dine-in',
            'id_meja' => $mejaAktif->id,
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertCreated();

        Sanctum::actingAs($pembeli2);
        $this->postJson('/api/checkout', [
            'tipe_order' => 'dine-in',
            'id_meja' => $mejaAktif->id,
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertCreated();

        $this->postJson('/api/checkout', [
            'tipe_order' => 'dine-in',
            'id_meja' => $mejaNonaktif->id,
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['id_meja']);

        $this->assertTrue($mejaAktif->fresh()->is_active);
    }

    public function test_penjual_mengelola_antrean_dan_status_transaksi_otomatis_selesai_jika_semua_stan_selesai(): void
    {
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        $stanA = Stan::query()->create(['id_user' => $penjualA->id, 'nama_stan' => 'Stan A', 'status' => 'aktif']);
        $stanB = Stan::query()->create(['id_user' => $penjualB->id, 'nama_stan' => 'Stan B', 'status' => 'aktif']);

        $meja = Meja::query()->create(['nomor' => 'M-10', 'is_active' => true]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-TEST-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 30000,
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'paid_at' => now(),
        ]);

        $pesananA = Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanA->id,
            'id_meja' => $meja->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'dine-in',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'total_harga' => 15000,
        ]);

        $pesananB = Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanB->id,
            'id_meja' => null,
            'nomor_antrean' => 'S2-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'total_harga' => 15000,
        ]);

        // Penjual A hanya melihat pesanan miliknya dengan label Meja M-10
        Sanctum::actingAs($penjualA);
        $this->getJson('/api/stan/pesanan')
            ->assertOk()
            ->assertJsonCount(1, 'data.pesanans')
            ->assertJsonPath('data.pesanans.0.id', $pesananA->id)
            ->assertJsonPath('data.pesanans.0.lokasi_pengantaran', 'Meja M-10');

        // Penjual A tidak boleh mengubah pesanan milik Stan B
        $this->patchJson("/api/stan/pesanan/{$pesananB->id}/status", ['status' => 'siap diambil'])
            ->assertForbidden();

        // Penjual A menyelesaikan pesanannya -> transaksi global masih sedang diproses karena Stan B belum selesai
        $this->patchJson("/api/stan/pesanan/{$pesananA->id}/status", ['status' => 'siap diambil'])
            ->assertOk()
            ->assertJsonPath('data.status', 'siap diambil');

        $this->patchJson("/api/stan/pesanan/{$pesananA->id}/status", ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertSame('sedang diproses', $transaksi->fresh()->status);

        // Penjual B menyelesaikan pesanannya -> transaksi global otomatis menjadi selesai
        Sanctum::actingAs($penjualB);
        $this->patchJson("/api/stan/pesanan/{$pesananB->id}/status", ['status' => 'siap diambil'])
            ->assertOk();

        $this->patchJson("/api/stan/pesanan/{$pesananB->id}/status", ['status' => 'selesai'])
            ->assertOk();

        $freshTransaksi = $transaksi->fresh();
        $this->assertSame('selesai', $freshTransaksi->status);
        $this->assertSame('paid', $freshTransaksi->status_pembayaran);
    }

    public function test_penjual_dapat_mencatat_pesanan_walk_in_dan_mengurangi_stok(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create(['id_user' => $penjual->id, 'nama_stan' => 'Stan Bakso', 'status' => 'aktif']);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Bakso Urat',
            'harga' => 14000,
            'stok' => 5,
            'kategori' => 'makanan',
        ]);

        $meja = Meja::query()->create(['nomor' => 'M-03', 'is_active' => true]);

        Sanctum::actingAs($penjual);

        $this->postJson('/api/stan/pesanan/walk-in', [
            'tipe_order' => 'dine-in',
            'id_meja' => $meja->id,
            'items' => [
                ['id_menu' => $menu->id, 'jumlah' => 2, 'catatan' => 'Tanpa seledri'],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.tipe_pesanan', 'walk-in')
            ->assertJsonPath('data.status', 'sedang diproses')
            ->assertJsonPath('data.lokasi_pengantaran', 'Meja M-03')
            ->assertJsonPath('data.total_harga', 28000);

        $this->assertSame(3, $menu->fresh()->stok);
    }

    public function test_scheduler_command_otomatis_expire_transaksi_pending_dan_kembalikan_stok(): void
    {
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create(['id_user' => $penjual->id, 'nama_stan' => 'Stan Mie', 'status' => 'aktif']);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Mie Ayam',
            'harga' => 12000,
            'stok' => 7,
            'kategori' => 'makanan',
        ]);

        $transaksiExpired = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-EXPIRED-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 36000,
            'status_pembayaran' => 'pending',
            'status' => 'menunggu pembayaran',
            'expires_at' => now()->subMinute(),
        ]);

        $pesanan = Pesanan::query()->create([
            'id_transaksi' => $transaksiExpired->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'menunggu pembayaran',
            'total_harga' => 36000,
            'expires_at' => $transaksiExpired->expires_at,
        ]);

        $pesanan->menuPesanans()->create([
            'id_menu' => $menu->id,
            'nama_menu' => $menu->nama_menu,
            'harga' => $menu->harga,
            'jumlah' => 3,
        ]);

        $this->artisan('transaksi:expire-pending')
            ->assertExitCode(0);

        $this->assertSame('expired', $transaksiExpired->fresh()->status_pembayaran);
        $this->assertSame('dibatalkan', $transaksiExpired->fresh()->status);
        $this->assertSame('dibatalkan', $pesanan->fresh()->status);
        $this->assertSame(10, $menu->fresh()->stok);
    }
}
