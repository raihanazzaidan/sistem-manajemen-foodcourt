<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\MenuPesanan;
use App\Models\PengajuanTenant;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminBackendEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_mengelola_pengaturan_pembayaran_monitoring_dan_refund(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Aulia Putri']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Kedai Nusantara',
            'status' => 'aktif',
        ]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-PAY-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 30000,
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'paid_at' => now(),
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'total_harga' => 30000,
        ]);

        $refundPending = Refund::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'kode_transaksi' => $transaksi->kode_transaksi,
            'alasan' => 'Pesanan dibatalkan tenant',
            'nominal' => 30000,
            'status' => 'pending',
        ]);

        $refundSecond = Refund::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'kode_transaksi' => 'TRX-PAY-002',
            'alasan' => 'Salah pesan menu',
            'nominal' => 15000,
            'status' => 'pending',
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/pengaturan-pembayaran')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.settings.qris_expiry_minutes', 15);

        $this->putJson('/api/admin/pengaturan-pembayaran', [
            'qris_enabled' => false,
            'qris_expiry_minutes' => 30,
            'payment_timeout_minutes' => 60,
            'auto_cancel_expired' => true,
            'allow_repayment' => false,
            'max_payment_attempts' => 3,
            'payment_instructions' => 'Scan QRIS sebelum batas waktu berakhir.',
        ])->assertOk()
            ->assertJsonPath('data.settings.qris_expiry_minutes', 30)
            ->assertJsonPath('data.settings.payment_timeout_minutes', 60);

        $this->getJson('/api/admin/pembayaran/transaksi?search=TRX-PAY-001')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.nama_tenant', 'Kedai Nusantara');

        $this->getJson('/api/admin/pembayaran/refund')
            ->assertOk()
            ->assertJsonCount(2, 'data.items');

        $this->postJson("/api/admin/pembayaran/refund/{$refundPending->id}/setujui")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/admin/pembayaran/refund/{$refundSecond->id}/tolak", [
            'alasan' => 'Pesanan sudah selesai dibuat',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.alasan_penolakan', 'Pesanan sudah selesai dibuat');

        config()->set('services.payment_gateway', 'ipaymu');

        $this->getJson('/api/admin/pembayaran/integrasi')
            ->assertOk()
            ->assertJsonPath('data.integration.provider', 'iPaymu');

        $this->getJson('/api/admin/pembayaran/log-aktivitas')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_admin_dapat_memverifikasi_rekening_tenant_dan_pengajuan_tenant(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin']);
        $penjual = User::factory()->create(['role' => 'penjual', 'name' => 'Bu Siti']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Dapur Bu Siti',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
            'bank_name' => 'BCA',
            'bank_account_name' => 'Siti Rahmawati',
            'bank_account_number' => '1234567890',
            'bank_account_status' => 'menunggu',
        ]);

        $application = PengajuanTenant::query()->create([
            'owner_name' => 'Andi Wijaya',
            'business_name' => 'Bakso Mas Andi',
            'email' => 'andi@example.test',
            'phone' => '08123456789',
            'category' => 'Makanan Berat',
            'status' => 'menunggu',
            'bank_name' => 'Mandiri',
            'bank_account_name' => 'Andi Wijaya',
            'bank_account_number' => '9876543210',
            'bank_account_status' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->get('/admin/tenant')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Tenant')
                ->has('tenants', 1)
                ->has('applications', 1)
                ->where('tenants.0.bankStatus', 'menunggu')
                ->where('applications.0.businessName', 'Bakso Mas Andi')
            );

        $this->actingAs($admin)
            ->patch("/admin/tenant/{$stan->id}/rekening/verifikasi")
            ->assertRedirect();

        $this->assertDatabaseHas('stans', [
            'id' => $stan->id,
            'bank_account_status' => 'terverifikasi',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/pengajuan-tenant/{$application->id}/rekening/verifikasi")
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_tenants', [
            'id' => $application->id,
            'bank_account_status' => 'terverifikasi',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/pengajuan-tenant/{$application->id}/rekening/revisi", [
                'catatan' => 'Nomor rekening tidak sesuai buku tabungan.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_tenants', [
            'id' => $application->id,
            'bank_account_status' => 'revisi',
            'bank_account_note' => 'Nomor rekening tidak sesuai buku tabungan.',
        ]);
    }

    public function test_admin_dapat_mengelola_mahasiswa_monitoring_pesanan_dan_pengumuman(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin']);
        $penjual = User::factory()->create(['role' => 'penjual']);
        $studentUser = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Citra Maharani',
            'email' => 'citra.2301003@mhs.unesa.ac.id',
        ]);

        $mahasiswa = Mahasiswa::query()->create([
            'id_user' => $studentUser->id,
            'nim' => '2301003',
            'prodi' => 'S1 Teknik Informatika',
            'fakultas' => 'Fakultas Teknik',
            'status' => 'aktif',
        ]);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Fresh Drink',
            'status' => 'aktif',
        ]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-MHS-001',
            'id_pembeli' => $studentUser->id,
            'total_bayar' => 15000,
            'status_pembayaran' => 'paid',
            'status' => 'selesai',
            'paid_at' => now(),
        ]);

        $pesanan = Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $studentUser->id,
            'id_stan' => $stan->id,
            'nomor_antrean' => 'S1-009',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'selesai',
            'total_harga' => 15000,
        ]);

        MenuPesanan::query()->create([
            'id_pesanan' => $pesanan->id,
            'nama_menu' => 'Jus Alpukat',
            'jumlah' => 1,
            'harga' => 15000,
        ]);

        $this->actingAs($admin)
            ->get('/admin/mahasiswa')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Mahasiswa')
                ->has('students', 1)
                ->where('students.0.nim', '2301003')
                ->where('students.0.status', 'Aktif')
            );

        $this->actingAs($admin)
            ->patch("/admin/mahasiswa/{$mahasiswa->id}/status")
            ->assertRedirect();

        $this->assertDatabaseHas('mahasiswas', [
            'id' => $mahasiswa->id,
            'status' => 'suspend',
        ]);

        $this->actingAs($admin)
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Pesanan')
                ->has('transactions', 1)
                ->where('transactions.0.kode_transaksi', 'TRX-MHS-001')
                ->where('transactions.0.pesanans.0.stan.nama_stan', 'Fresh Drink')
            );

        $this->actingAs($admin)
            ->post('/admin/pengumuman', [
                'judul' => 'Jam Operasional Baru',
                'isi' => 'Foodcourt buka pukul 07.00 - 17.00 WIB.',
                'mulai' => '2026-12-11',
                'selesai' => '2026-12-31',
            ])
            ->assertRedirect();

        $pengumuman = Pengumuman::query()->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/pengumuman')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Pengumuman')
                ->has('pengumumans', 1)
                ->where('pengumumans.0.judul', 'Jam Operasional Baru')
            );

        $this->actingAs($admin)
            ->put("/admin/pengumuman/{$pengumuman->id}", [
                'judul' => 'Jam Operasional Diperpanjang',
                'isi' => 'Foodcourt buka hingga pukul 18.00 WIB.',
                'mulai' => '2026-12-11',
                'selesai' => '2026-12-31',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pengumumans', [
            'id' => $pengumuman->id,
            'judul' => 'Jam Operasional Diperpanjang',
        ]);

        $this->actingAs($admin)
            ->delete("/admin/pengumuman/{$pengumuman->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('pengumumans', [
            'id' => $pengumuman->id,
        ]);
    }

    public function test_non_admin_ditolak_mengakses_endpoint_admin_baru(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        Sanctum::actingAs($mahasiswa);

        $this->getJson('/api/admin/pengaturan-pembayaran')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin/mahasiswa')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin/pesanan')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin/pengumuman')->assertForbidden();
    }
}
