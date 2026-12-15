<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\PengajuanTenant;
use App\Models\PengaturanPembayaran;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrioritasDuaBusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_menghormati_pengaturan_qris_enabled_dan_expiry_minutes(): void
    {
        config([
            'services.payment_gateway' => 'midtrans',
            'services.midtrans.server_key' => 'SB-Mid-server-test-123',
            'services.midtrans.is_production' => false,
        ]);

        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Test',
            'status' => 'aktif',
        ]);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        PengaturanPembayaran::current()->update([
            'qris_enabled' => false,
            'qris_expiry_minutes' => 45,
        ]);

        Sanctum::actingAs($pembeli);

        $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [
                ['id_menu' => $menu->id, 'jumlah' => 1],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        PengaturanPembayaran::current()->update([
            'qris_enabled' => true,
            'qris_expiry_minutes' => 45,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-45m-001',
                'qr_string' => '000201010212',
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://example.test/qr.png'],
                ],
            ], 201),
        ]);

        $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [
                ['id_menu' => $menu->id, 'jumlah' => 1],
            ],
        ])->assertCreated()
            ->assertJsonPath('success', true);

        Http::assertSent(function ($request): bool {
            return $request['custom_expiry']['expiry_duration'] === 45;
        });
    }

    public function test_auto_expire_command_menghormati_auto_cancel_expired(): void
    {
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-EXP-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 20000,
            'status_pembayaran' => 'pending',
            'status' => 'menunggu pembayaran',
            'expires_at' => now()->subMinutes(5),
        ]);

        PengaturanPembayaran::current()->update([
            'auto_cancel_expired' => false,
        ]);

        $this->artisan('transaksi:expire-pending')->assertSuccessful();
        $this->assertDatabaseHas('transaksis', [
            'id' => $transaksi->id,
            'status_pembayaran' => 'pending',
        ]);

        PengaturanPembayaran::current()->update([
            'auto_cancel_expired' => true,
        ]);

        $this->artisan('transaksi:expire-pending')->assertSuccessful();
        $this->assertDatabaseHas('transaksis', [
            'id' => $transaksi->id,
            'status_pembayaran' => 'expired',
        ]);
    }

    public function test_pembeli_dapat_mengajukan_refund_untuk_transaksi_paid(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $otherPembeli = User::factory()->create(['role' => 'mahasiswa']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Minuman',
            'status' => 'aktif',
        ]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-REF-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 25000,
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
            'total_harga' => 25000,
        ]);

        Sanctum::actingAs($otherPembeli);
        $this->postJson('/api/transaksi/TRX-REF-001/refund', [
            'alasan' => 'Bukan milik saya',
        ])->assertForbidden();

        Sanctum::actingAs($pembeli);
        $this->postJson('/api/transaksi/TRX-REF-001/refund', [
            'alasan' => 'Menu habis setelah dibayar',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.nominal', 25000);

        $this->postJson('/api/transaksi/TRX-REF-001/refund', [
            'alasan' => 'Ajukan ulang',
        ])->assertStatus(422);
    }

    public function test_admin_dapat_menyetujui_menolak_pengajuan_tenant_dan_reset_password(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin']);

        $applicationApprove = PengajuanTenant::query()->create([
            'owner_name' => 'Siti Rahmawati',
            'business_name' => 'Dapur Bu Siti',
            'email' => 'siti@usahaku.test',
            'phone' => '08123456789',
            'category' => 'Makanan',
            'status' => 'menunggu',
            'bank_name' => 'BCA',
            'bank_account_name' => 'Siti Rahmawati',
            'bank_account_number' => '1234567890',
            'bank_account_status' => 'terverifikasi',
        ]);

        $this->actingAs($admin)
            ->post("/admin/pengajuan-tenant/{$applicationApprove->id}/setujui")
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_tenants', [
            'id' => $applicationApprove->id,
            'status' => 'disetujui',
        ]);

        $this->assertDatabaseHas('stans', [
            'nama_stan' => 'Dapur Bu Siti',
            'status' => 'aktif',
            'bank_account_number' => '1234567890',
        ]);

        $penjualUser = User::query()->where('email', 'siti@usahaku.test')->firstOrFail();
        $oldPasswordHash = $penjualUser->password;
        $stan = Stan::query()->where('id_user', $penjualUser->id)->firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/tenant/{$stan->id}/reset-password")
            ->assertRedirect();

        $penjualUser->refresh();
        $this->assertNotSame($oldPasswordHash, $penjualUser->password);
        $this->assertTrue(Hash::needsRehash($penjualUser->password) === false);

        $applicationReject = PengajuanTenant::query()->create([
            'owner_name' => 'Budi',
            'business_name' => 'Warung Budi',
            'email' => 'budi@usahaku.test',
            'category' => 'Minuman',
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/pengajuan-tenant/{$applicationReject->id}/keputusan", [
                'status' => 'ditolak',
                'catatan' => 'Dokumen izin usaha belum valid.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_tenants', [
            'id' => $applicationReject->id,
            'status' => 'ditolak',
            'note' => 'Dokumen izin usaha belum valid.',
        ]);
    }

    public function test_endpoint_pengumuman_aktif_hanya_mengembalikan_pengumuman_yang_sedang_tayang(): void
    {
        Pengumuman::query()->create([
            'judul' => 'Sedang Tayang',
            'isi' => 'Buka normal',
            'mulai' => now()->subDay()->toDateString(),
            'selesai' => now()->addDay()->toDateString(),
        ]);

        Pengumuman::query()->create([
            'judul' => 'Tanpa Batas Waktu',
            'isi' => 'Selalu tampil',
            'mulai' => null,
            'selesai' => null,
        ]);

        Pengumuman::query()->create([
            'judul' => 'Belum Mulai',
            'isi' => 'Terjadwal',
            'mulai' => now()->addDays(2)->toDateString(),
            'selesai' => now()->addDays(5)->toDateString(),
        ]);

        Pengumuman::query()->create([
            'judul' => 'Sudah Berakhir',
            'isi' => 'Kedaluwarsa',
            'mulai' => now()->subDays(5)->toDateString(),
            'selesai' => now()->subDay()->toDateString(),
        ]);

        $this->getJson('/api/pengumuman')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['judul' => 'Belum Mulai'])
            ->assertJsonMissing(['judul' => 'Sudah Berakhir']);
    }
}
