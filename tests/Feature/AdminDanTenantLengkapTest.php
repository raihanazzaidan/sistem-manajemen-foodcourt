<?php

namespace Tests\Feature;

use App\Models\EmailDomain;
use App\Models\PengajuanPencairan;
use App\Models\PengajuanTenant;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDanTenantLengkapTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menerima_notifikasi_tindakan_dan_dapat_logout(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Utama']);
        $penjual = User::factory()->create(['role' => 'penjual']);

        PengajuanTenant::query()->create([
            'kode_pendaftaran' => 'REG-001',
            'owner_name' => 'Calon Penjual',
            'business_name' => 'Stan Bakso',
            'email' => 'bakso@example.com',
            'category' => 'makanan berat',
            'status' => 'terkirim',
        ]);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Soto',
            'status' => 'aktif',
            'bank_name' => 'BRI',
            'bank_account_name' => 'Pak Soto',
            'bank_account_number' => '1234567890',
            'bank_account_status' => 'menunggu',
        ]);

        PengajuanPencairan::query()->create([
            'kode_pengajuan' => 'WD-20261211-0001',
            'id_stan' => $stan->id,
            'id_user' => $penjual->id,
            'jumlah_pesanan' => 1,
            'total_nominal' => 20000,
            'pesanan_ids' => [1],
            'bank_name' => 'BRI',
            'bank_account_name' => 'Pak Soto',
            'bank_account_number' => '1234567890',
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('adminNotifications.pendingCount', 3)
                ->has('adminNotifications.items', 3)
            );

        // Non-admin tidak menerima prop adminNotifications
        $this->actingAs($penjual)
            ->get('/stan/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('adminNotifications', null)
            );

        // Logout admin
        $this->actingAs($admin, 'web')
            ->post('/keluar')
            ->assertRedirect(route('login'));

        $this->assertGuest('web');
    }

    public function test_admin_domain_email_mengatur_validasi_login_dan_registrasi_mahasiswa(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin']);

        // Buka halaman Domain Email -> memastikan default mhs.unesa.ac.id terbuat
        $this->actingAs($admin)
            ->get('/admin/domain-email')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/DomainEmail')
                ->has('domains', 2)
            );

        $defaultDomain = EmailDomain::query()->where('domain', 'mhs.unesa.ac.id')->firstOrFail();

        // Tidak boleh menonaktifkan domain aktif satu-satunya
        $this->actingAs($admin)
            ->patch("/admin/domain-email/{$defaultDomain->id}/status")
            ->assertSessionHasErrors('domain');

        $this->assertTrue($defaultDomain->fresh()->is_active);

        // Tambah domain baru aktif: student.unesa.ac.id
        $this->actingAs($admin)
            ->post('/admin/domain-email', [
                'domain' => '@student.unesa.ac.id',
                'keterangan' => 'Domain mahasiswa baru',
                'is_active' => true,
            ])
            ->assertRedirect();

        $newDomain = EmailDomain::query()->where('domain', 'student.unesa.ac.id')->firstOrFail();
        $this->assertTrue($newDomain->is_active);

        // Mahasiswa dengan domain baru dapat registrasi via API dan login via Web
        $this->post('/keluar');

        $this->postJson('/api/register', [
            'name' => 'Mahasiswa Baru',
            'email' => 'andi@student.unesa.ac.id',
            'password' => 'password123',
            'role' => 'mahasiswa',
            'nim' => '25051204999',
            'prodi' => 'Teknik Informatika',
        ])->assertCreated();

        $this->post('/masuk', [
            'email' => 'andi@student.unesa.ac.id',
            'password' => 'password123',
            'role' => 'mahasiswa',
        ])->assertRedirect(route('mahasiswa.home'));

        $this->post('/keluar');

        // Nonaktifkan student.unesa.ac.id -> login ditolak
        $this->actingAs($admin)
            ->patch("/admin/domain-email/{$newDomain->id}/status")
            ->assertRedirect();

        $this->assertFalse($newDomain->fresh()->is_active);

        $this->post('/keluar');

        $this->from('/masuk')
            ->post('/masuk', [
                'email' => 'andi@student.unesa.ac.id',
                'password' => 'password123',
                'role' => 'mahasiswa',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('email');
    }

    public function test_tenant_dapat_memperbarui_telepon_rekening_melihat_pengumuman_dan_mengajukan_pencairan(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin']);
        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Ayam Bakar',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        Pengumuman::query()->create([
            'judul' => 'Jadwal Operasional Ujian',
            'isi' => 'Foodcourt buka pukul 07.00 WIB.',
            'created_by' => $admin->id,
        ]);

        // 1. Pengumuman terkirim ke Tenant/Dashboard
        $this->actingAs($penjual)
            ->get('/stan/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stan/Dashboard')
                ->has('pengumumans', 1)
                ->where('pengumumans.0.judul', 'Jadwal Operasional Ujian')
            );

        $headers = [
            'Referer' => 'http://localhost:8000',
            'X-Requested-With' => 'XMLHttpRequest',
        ];

        // 2. Pengajuan pencairan gagal bila rekening belum diisi
        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-WD-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 35000,
            'status_pembayaran' => 'paid',
            'status' => 'selesai',
            'paid_at' => now(),
        ]);

        $pesanan = Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'nomor_antrean' => 'S1-010',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'selesai',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 35000,
        ]);

        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->postJson('/api/stan/pendapatan/ajukan-pencairan', [])
            ->assertStatus(422);

        // 3. Tenant memperbarui telepon & rekening bank di Pengaturan Toko
        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->putJson("/api/stan/{$stan->id}", [
                'nama_stan' => 'Stan Ayam Bakar Madu',
                'phone' => '081234567890',
                'kategori' => 'makanan berat',
                'bank_name' => 'BNI',
                'bank_account_name' => 'Budi Ayam Bakar',
                'bank_account_number' => '0987654321',
            ])
            ->assertOk()
            ->assertJsonPath('data.phone', '081234567890')
            ->assertJsonPath('data.bank_name', 'BNI')
            ->assertJsonPath('data.bank_account_status', 'menunggu');

        // Admin memverifikasi rekening bank sebelum tenant mengajukan pencairan
        $this->actingAs($admin)
            ->patch("/admin/tenant/{$stan->id}/rekening/verifikasi")
            ->assertRedirect();

        // 4. Tenant mengajukan pencairan dana
        $withdrawRes = $this->actingAs($penjual)
            ->withHeaders($headers)
            ->postJson('/api/stan/pendapatan/ajukan-pencairan', [
                'catatan_tenant' => 'Mohon dicairkan sore ini',
            ])
            ->assertCreated()
            ->assertJsonPath('data.total_nominal', 35000)
            ->assertJsonPath('data.status', 'menunggu');

        $pengajuanId = $withdrawRes->json('data.id');

        // Duplikat pengajuan saat masih menunggu harus ditolak
        $this->actingAs($penjual)
            ->withHeaders($headers)
            ->postJson('/api/stan/pendapatan/ajukan-pencairan', [])
            ->assertStatus(422);

        // 5. Admin menolak terlebih dahulu, lalu tenant mengajukan ulang & admin menyetujui
        $this->actingAs($admin)
            ->withHeaders($headers)
            ->postJson("/api/admin/settlement/pengajuan/{$pengajuanId}/tolak", [
                'catatan_admin' => 'Mohon konfirmasi nomor rekening',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'ditolak');

        $this->assertSame('belum_dicairkan', $pesanan->fresh()->status_settlement);

        $secondWithdraw = $this->actingAs($penjual)
            ->withHeaders($headers)
            ->postJson('/api/stan/pendapatan/ajukan-pencairan', [
                'catatan_tenant' => 'Rekening sudah benar',
            ])
            ->assertCreated();

        $secondId = $secondWithdraw->json('data.id');

        $this->actingAs($admin)
            ->withHeaders($headers)
            ->postJson("/api/admin/settlement/pengajuan/{$secondId}/setujui", [
                'catatan_admin' => 'Sudah ditransfer via BNI',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'disetujui');

        $this->assertSame('sudah_dicairkan', $pesanan->fresh()->status_settlement);
    }
}
