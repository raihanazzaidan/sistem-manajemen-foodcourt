<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\MenuPesanan;
use App\Models\PengaturanStan;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OperasionalDanKetersediaanStanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.client_key' => 'SB-Mid-client-test-key',
            'services.midtrans.is_production' => false,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_penjual_dapat_membaca_dan_memperbarui_pengaturan_operasional(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Nusantara',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($penjual);

        $this->getJson('/api/stan/operasional')
            ->assertOk()
            ->assertJsonPath('data.pengaturan.is_open', true)
            ->assertJsonCount(7, 'data.pengaturan.jam_operasional');

        $payload = [
            'is_open' => false,
            'jam_operasional' => PengaturanStan::defaultWeeklySchedule(),
            'jadwal_khusus' => [
                [
                    'judul' => 'Libur Wisuda',
                    'tanggal_mulai' => now()->addDay()->toDateString(),
                    'tanggal_selesai' => now()->addDays(2)->toDateString(),
                    'jenis' => 'tutup',
                    'jam_buka' => null,
                    'jam_tutup' => null,
                ],
            ],
            'estimasi_siap' => '15-20 mnt',
            'layanan_takeaway' => true,
            'layanan_dinein' => false,
            'suara_notif' => false,
            'catatan_pembeli' => 'Mohon tulis level pedas.',
        ];

        $this->putJson('/api/stan/operasional', $payload)
            ->assertOk()
            ->assertJsonPath('data.pengaturan.is_open', false)
            ->assertJsonPath('data.pengaturan.estimasi_siap', '15-20 mnt')
            ->assertJsonPath('data.pengaturan.layanan_dinein', false)
            ->assertJsonPath('data.pengaturan.suara_notif', false)
            ->assertJsonPath('data.pengaturan.is_currently_open', false);
    }

    public function test_jadwal_khusus_yang_sudah_berjalan_tidak_memblokir_toggle_operasional(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Berkah',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        $existingSpecial = [
            [
                'judul' => 'Event Kampus',
                'tanggal_mulai' => now()->subDay()->toDateString(),
                'tanggal_selesai' => now()->addDay()->toDateString(),
                'jenis' => 'jam_khusus',
                'jam_buka' => '08:00',
                'jam_tutup' => '16:00',
            ],
        ];

        PengaturanStan::query()->create([
            ...PengaturanStan::defaultsForStan((int) $stan->id),
            'jadwal_khusus' => $existingSpecial,
        ]);

        Sanctum::actingAs($penjual);

        $this->putJson('/api/stan/operasional', [
            'is_open' => false,
            'jam_operasional' => PengaturanStan::defaultWeeklySchedule(),
            'jadwal_khusus' => $existingSpecial,
            'estimasi_siap' => '10-15 mnt',
            'layanan_takeaway' => true,
            'layanan_dinein' => true,
            'suara_notif' => true,
            'catatan_pembeli' => null,
        ])->assertOk()->assertJsonPath('data.pengaturan.is_open', false);

        // New special schedule starting in the past must still be rejected.
        $this->putJson('/api/stan/operasional', [
            'is_open' => true,
            'jam_operasional' => PengaturanStan::defaultWeeklySchedule(),
            'jadwal_khusus' => [
                [
                    'judul' => 'Mundur Baru',
                    'tanggal_mulai' => now()->subDays(2)->toDateString(),
                    'tanggal_selesai' => now()->addDay()->toDateString(),
                    'jenis' => 'tutup',
                ],
            ],
            'estimasi_siap' => '10-15 mnt',
            'layanan_takeaway' => true,
            'layanan_dinein' => true,
            'suara_notif' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors(['jadwal_khusus.0.tanggal_mulai']);
    }

    public function test_ketersediaan_stan_divalidasi_pada_walk_in_dan_checkout_online(): void
    {
        config([
            'services.payment_gateway' => 'midtrans',
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.is_production' => false,
        ]);

        // Monday 10:00 WIB (inside default 07:00-17:00 schedule).
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $meja = Meja::query()->create(['nomor' => 'M-01', 'is_active' => true]);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Kopi',
            'kategori' => 'minuman',
            'status' => 'aktif',
        ]);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Es Kopi Susu',
            'deskripsi' => 'Kopi susu gula aren.',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'minuman',
        ]);

        $settings = PengaturanStan::query()->create([
            ...PengaturanStan::defaultsForStan((int) $stan->id),
            'is_open' => false,
        ]);

        // 1. Outlet closed -> walk-in & online checkout rejected.
        Sanctum::actingAs($penjual);
        $this->postJson('/api/stan/pesanan/walk-in', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['stan']);

        Sanctum::actingAs($pembeli);
        $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['stan']);

        // 2. Outlet open, dine-in disabled -> dine-in rejected, take-away allowed.
        $settings->update(['is_open' => true, 'layanan_dinein' => false]);

        Sanctum::actingAs($penjual);
        $this->postJson('/api/stan/pesanan/walk-in', [
            'tipe_order' => 'dine-in',
            'id_meja' => $meja->id,
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['tipe_order']);

        $this->postJson('/api/stan/pesanan/walk-in', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertCreated();

        // 3. Outside weekly operational hours (20:00) -> online checkout rejected.
        Carbon::setTestNow(Carbon::parse('2026-12-14 20:00:00', 'Asia/Jakarta'));
        Sanctum::actingAs($pembeli);
        $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['stan']);

        // 4. Special schedule jam_khusus covering 20:00 -> online checkout succeeds.
        $settings->update([
            'jadwal_khusus' => [
                [
                    'judul' => 'Buka Malam',
                    'tanggal_mulai' => '2026-12-14',
                    'tanggal_selesai' => '2026-12-14',
                    'jenis' => 'jam_khusus',
                    'jam_buka' => '19:00',
                    'jam_tutup' => '22:00',
                ],
            ],
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/*' => Http::response([
                'transaction_status' => 'pending',
                'transaction_id' => 'trx-qris-123',
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://example.com/qris.png'],
                ],
                'qr_string' => '000201010212',
            ], 201),
        ]);

        $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $menu->id, 'jumlah' => 1]],
        ])->assertCreated();
    }

    public function test_katalog_stan_menampilkan_status_buka_dan_alamat_serta_menu_menyimpan_deskripsi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00', 'Asia/Jakarta'));

        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Bakso',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($penjual);

        $this->putJson("/api/stan/{$stan->id}", [
            'alamat' => 'Kantin Blok B No. 4',
        ])->assertOk()->assertJsonPath('data.alamat', 'Kantin Blok B No. 4');

        $menuRes = $this->postJson('/api/menu', [
            'id_stan' => $stan->id,
            'nama_menu' => 'Bakso Urat',
            'deskripsi' => 'Bakso urat sapi asli dengan kuah kaldu.',
            'harga' => 18000,
            'stok' => 15,
            'kategori' => 'makanan',
        ])->assertCreated()
            ->assertJsonPath('data.deskripsi', 'Bakso urat sapi asli dengan kuah kaldu.');

        $menuId = $menuRes->json('data.id');

        $this->putJson("/api/menu/{$menuId}", [
            'deskripsi' => 'Bakso urat jumbo komplit.',
        ])->assertOk()->assertJsonPath('data.deskripsi', 'Bakso urat jumbo komplit.');

        $this->getJson('/api/stan')
            ->assertOk()
            ->assertJsonPath('data.0.alamat', 'Kantin Blok B No. 4')
            ->assertJsonPath('data.0.is_currently_open', true);

        $this->getJson("/api/stan/{$stan->id}")
            ->assertOk()
            ->assertJsonPath('data.is_currently_open', true);
    }

    public function test_halaman_tenant_pesanan_memuat_relasi_menu_dan_transaksi(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $meja = Meja::query()->create(['nomor' => 'M-05', 'is_active' => true]);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Soto',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Soto Ayam',
            'deskripsi' => 'Soto ayam lamongan.',
            'harga' => 14000,
            'stok' => 20,
            'kategori' => 'makanan',
        ]);

        $transaksi = Transaksi::query()->create([
            'id_pembeli' => $pembeli->id,
            'kode_transaksi' => 'TRX-TEST-001',
            'total_bayar' => 14000,
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'paid_at' => now(),
        ]);

        $pesanan = Pesanan::query()->create([
            'id_stan' => $stan->id,
            'id_pembeli' => $pembeli->id,
            'id_meja' => $meja->id,
            'id_transaksi' => $transaksi->id,
            'nomor_antrean' => 1,
            'tipe_pesanan' => 'online',
            'tipe_order' => 'dine-in',
            'total_harga' => 14000,
            'status' => 'sedang diproses',
        ]);

        MenuPesanan::query()->create([
            'id_pesanan' => $pesanan->id,
            'id_menu' => $menu->id,
            'nama_menu' => $menu->nama_menu,
            'harga' => $menu->harga,
            'jumlah' => 1,
        ]);

        $this->actingAs($penjual)
            ->get('/stan/pesanan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stan/Pesanan')
                ->has('pesanans', 1)
                ->where('pesanans.0.transaksi.kode_transaksi', 'TRX-TEST-001')
                ->where('pesanans.0.menu_pesanans.0.menu.deskripsi', 'Soto ayam lamongan.')
            );
    }
}
