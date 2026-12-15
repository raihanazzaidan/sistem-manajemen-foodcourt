<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StanAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_bank_account_resets_verification_status_while_profile_edit_preserves_it(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Bakso',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
            'bank_name' => 'BRI',
            'bank_account_name' => 'Budi Santoso',
            'bank_account_number' => '1234567890',
            'bank_account_status' => 'terverifikasi',
            'bank_account_note' => 'Sudah cocok',
            'bank_account_verified_at' => now(),
        ]);

        Sanctum::actingAs($penjual);

        // Editing non-bank profile fields preserves verified status
        $this->putJson("/api/stan/{$stan->id}", [
            'nama_stan' => 'Stan Bakso Enak',
        ])->assertOk();

        $stan->refresh();
        $this->assertSame('terverifikasi', $stan->bank_account_status);
        $this->assertNotNull($stan->bank_account_verified_at);

        // Changing bank account resets verification status to menunggu
        $this->putJson("/api/stan/{$stan->id}", [
            'bank_name' => 'BCA',
            'bank_account_name' => 'Budi Santoso',
            'bank_account_number' => '9988776655',
        ])->assertOk();

        $stan->refresh();
        $this->assertSame('menunggu', $stan->bank_account_status);
        $this->assertNull($stan->bank_account_verified_at);
        $this->assertNull($stan->bank_account_note);
    }

    public function test_withdrawal_requires_active_stan_and_verified_bank_account(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);

        $stan = Stan::create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Soto',
            'kategori' => 'makanan berat',
            'status' => 'nonaktif',
            'bank_name' => 'Mandiri',
            'bank_account_name' => 'Siti',
            'bank_account_number' => '1122334455',
            'bank_account_status' => 'menunggu',
        ]);

        $transaksi = Transaksi::create([
            'kode_transaksi' => 'TRX-WD-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 25000,
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'paid_at' => now(),
        ]);

        Pesanan::create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'selesai',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 25000,
        ]);

        Sanctum::actingAs($penjual);

        // Blocked because stan is nonaktif
        $this->postJson('/api/stan/pendapatan/ajukan-pencairan', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['stan']);

        // Activate stan, still blocked because bank is menunggu
        $stan->update(['status' => 'aktif']);

        $this->postJson('/api/stan/pendapatan/ajukan-pencairan', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['rekening']);

        // Verify bank -> withdrawal succeeds
        $stan->update([
            'bank_account_status' => 'terverifikasi',
            'bank_account_verified_at' => now(),
        ]);

        $this->postJson('/api/stan/pendapatan/ajukan-pencairan', [
            'catatan_tenant' => 'Mohon diproses',
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_nominal', 25000)
            ->assertJsonPath('data.status', 'menunggu');
    }

    public function test_public_endpoints_hide_nonaktif_stan_and_its_menus(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $stan = Stan::create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Nonaktif',
            'kategori' => 'minuman',
            'status' => 'nonaktif',
        ]);

        $menu = Menu::create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Es Teh',
            'harga' => 5000,
            'stok' => 10,
            'kategori' => 'minuman',
        ]);

        // Public / mahasiswa gets 404
        Sanctum::actingAs($mahasiswa);
        $this->getJson("/api/stan/{$stan->id}")->assertNotFound();
        $this->getJson("/api/menu/{$menu->id}")->assertNotFound();

        // Owner still gets 200
        Sanctum::actingAs($penjual);
        $this->getJson("/api/stan/{$stan->id}")->assertOk();
        $this->getJson("/api/menu/{$menu->id}")->assertOk();
    }

    public function test_cancelling_paid_online_order_creates_refund_and_completes_multi_stan_transaksi(): void
    {
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);

        $stanA = Stan::create([
            'id_user' => $penjualA->id,
            'nama_stan' => 'Stan A',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);
        $stanB = Stan::create([
            'id_user' => $penjualB->id,
            'nama_stan' => 'Stan B',
            'kategori' => 'minuman',
            'status' => 'aktif',
        ]);

        $menuA = Menu::create([
            'id_stan' => $stanA->id,
            'nama_menu' => 'Nasi Goreng',
            'harga' => 15000,
            'stok' => 5,
            'kategori' => 'makanan',
        ]);

        $transaksi = Transaksi::create([
            'kode_transaksi' => 'TRX-MULTI-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 25000,
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'paid_at' => now(),
        ]);

        $pesananA = Pesanan::create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanA->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 15000,
        ]);
        $pesananA->menuPesanans()->create([
            'id_menu' => $menuA->id,
            'nama_menu' => $menuA->nama_menu,
            'harga' => 15000,
            'jumlah' => 1,
        ]);

        $pesananB = Pesanan::create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanB->id,
            'nomor_antrean' => 'S2-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'sedang diproses',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 10000,
        ]);

        // Stan A cancels its paid online order
        Sanctum::actingAs($penjualA);
        $this->patchJson("/api/stan/pesanan/{$pesananA->id}/status", ['status' => 'dibatalkan'])
            ->assertOk();

        $this->assertSame(6, $menuA->fresh()->stok);
        $this->assertDatabaseHas('refunds', [
            'id_transaksi' => $transaksi->id,
            'id_stan' => $stanA->id,
            'nominal' => 15000,
            'status' => 'pending',
        ]);
        $this->assertSame(1, Refund::where('id_transaksi', $transaksi->id)->count());

        // Stan B completes its order -> parent Transaksi becomes selesai
        Sanctum::actingAs($penjualB);
        $this->patchJson("/api/stan/pesanan/{$pesananB->id}/status", ['status' => 'siap diambil'])->assertOk();
        $this->patchJson("/api/stan/pesanan/{$pesananB->id}/status", ['status' => 'selesai'])->assertOk();

        $this->assertSame('selesai', $transaksi->fresh()->status);
    }

    public function test_walk_in_rejects_foreign_menu_without_decrementing_stock(): void
    {
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        Stan::create([
            'id_user' => $penjualA->id,
            'nama_stan' => 'Stan A',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);
        $stanB = Stan::create([
            'id_user' => $penjualB->id,
            'nama_stan' => 'Stan B',
            'kategori' => 'minuman',
            'status' => 'aktif',
        ]);

        $foreignMenu = Menu::create([
            'id_stan' => $stanB->id,
            'nama_menu' => 'Jus Alpukat',
            'harga' => 12000,
            'stok' => 10,
            'kategori' => 'minuman',
        ]);

        Sanctum::actingAs($penjualA);

        $this->postJson('/api/stan/pesanan/walk-in', [
            'tipe_order' => 'take-away',
            'items' => [
                ['id_menu' => $foreignMenu->id, 'jumlah' => 2],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        $this->assertSame(10, $foreignMenu->fresh()->stok);
    }

    public function test_pesanan_stan_diurutkan_dari_yang_terbaru(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Urutan',
            'kategori' => 'makanan berat',
            'status' => 'aktif',
        ]);

        $lama = Pesanan::create([
            'id_stan' => $stan->id,
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'walk-in',
            'status' => 'sedang diproses',
            'nomor_antrean' => 'S1-001',
            'total_harga' => 15000,
        ]);
        $lama->forceFill(['created_at' => now()->subHour()])->save();

        $baru = Pesanan::create([
            'id_stan' => $stan->id,
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'walk-in',
            'status' => 'sedang diproses',
            'nomor_antrean' => 'S1-002',
            'total_harga' => 20000,
        ]);
        $baru->forceFill(['created_at' => now()])->save();

        Sanctum::actingAs($penjual);

        $apiResponse = $this->getJson('/api/stan/pesanan')
            ->assertOk();
        $apiIds = collect($apiResponse->json('data.pesanans'))->pluck('id')->all();
        $this->assertSame([$baru->id, $lama->id], $apiIds);

        $this->actingAs($penjual)
            ->get('/stan/pesanan')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Stan/Pesanan')
                ->where('pesanans.0.id', $baru->id)
                ->where('pesanans.1.id', $lama->id)
            );
    }
}
