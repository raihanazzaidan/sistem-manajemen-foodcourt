<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MidtransQrisCheckoutTest extends TestCase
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

    public function test_multi_stan_checkout_creates_single_qris_transaction_and_splits_orders_per_stan(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'QRIS transaction is created',
                'transaction_id' => 'mid-trx-001',
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'qr_string' => '00020101021226670016COM.NOBUBANK.WWW...',
                'expiry_time' => now()->addMinutes(15)->format('Y-m-d H:i:s'),
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/mid-trx-001/qr-code',
                    ],
                ],
            ], 200),
        ]);

        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        $stanA = Stan::query()->create([
            'id_user' => $penjualA->id,
            'nama_stan' => 'Stan Ayam Geprek',
            'status' => 'aktif',
        ]);

        $stanB = Stan::query()->create([
            'id_user' => $penjualB->id,
            'nama_stan' => 'Stan Es Teh Jumbo',
            'status' => 'aktif',
        ]);

        $menuA = Menu::query()->create([
            'id_stan' => $stanA->id,
            'nama_menu' => 'Ayam Geprek Pedas',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        $menuB = Menu::query()->create([
            'id_stan' => $stanB->id,
            'nama_menu' => 'Es Teh Manis',
            'harga' => 5000,
            'stok' => 20,
            'kategori' => 'minuman',
        ]);

        $meja = Meja::query()->create([
            'nomor' => 'M-01',
            'status' => 'tersedia',
        ]);

        Sanctum::actingAs($pembeli);

        // Tambah item dari 2 stan berbeda ke keranjang
        $this->postJson('/api/keranjang/items', [
            'id_menu' => $menuA->id,
            'jumlah' => 2,
            'catatan' => 'Level 3',
        ])->assertCreated();

        $this->postJson('/api/keranjang/items', [
            'id_menu' => $menuB->id,
            'jumlah' => 2,
            'catatan' => 'Less sugar',
        ])->assertCreated();

        // Checkout keranjang (total = 2 * 15000 + 2 * 5000 = 40000)
        $response = $this->postJson('/api/checkout', [
            'tipe_order' => 'dine-in',
            'id_meja' => $meja->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_bayar', 40000)
            ->assertJsonPath('data.status_pembayaran', 'pending')
            ->assertJsonPath('data.midtrans_transaction_id', 'mid-trx-001')
            ->assertJsonPath('data.qr_url', 'https://api.sandbox.midtrans.com/v2/qris/mid-trx-001/qr-code')
            ->assertJsonCount(2, 'data.pesanans');

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
                && $request['payment_type'] === 'qris'
                && $request['transaction_details']['gross_amount'] === 40000;
        });

        // Pastikan stok berkurang dan keranjang dikosongkan
        $this->assertSame(8, $menuA->fresh()->stok);
        $this->assertSame(18, $menuB->fresh()->stok);
        $this->assertDatabaseCount('item_keranjangs', 0);

        // Pastikan rincian harga masing-masing stan tercatat terpisah
        $this->assertDatabaseHas('pesanans', [
            'id_stan' => $stanA->id,
            'total_harga' => 30000,
            'status' => 'menunggu pembayaran',
            'status_settlement' => 'belum_dicairkan',
        ]);
        $this->assertDatabaseHas('pesanans', [
            'id_stan' => $stanB->id,
            'total_harga' => 10000,
            'status' => 'menunggu pembayaran',
            'status_settlement' => 'belum_dicairkan',
        ]);
    }

    public function test_webhook_verifies_signature_and_updates_all_multi_stan_orders_to_processing(): void
    {
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjualA = User::factory()->create(['role' => 'penjual']);
        $penjualB = User::factory()->create(['role' => 'penjual']);

        $stanA = Stan::query()->create(['id_user' => $penjualA->id, 'nama_stan' => 'Stan A', 'status' => 'aktif']);
        $stanB = Stan::query()->create(['id_user' => $penjualB->id, 'nama_stan' => 'Stan B', 'status' => 'aktif']);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-20261209-TEST1',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 45000,
            'status_pembayaran' => 'pending',
        ]);

        $pesananA = Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanA->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'menunggu pembayaran',
            'total_harga' => 25000,
        ]);

        $pesananB = Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stanB->id,
            'nomor_antrean' => 'S2-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'menunggu pembayaran',
            'total_harga' => 20000,
        ]);

        // Signature palsu harus ditolak 403
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'TRX-20261209-TEST1',
            'status_code' => '200',
            'gross_amount' => '45000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertForbidden();

        // Signature valid harus melunasi transaksi & mengubah kedua pesanan stan menjadi 'sedang diproses'
        $validSignature = hash('sha512', 'TRX-20261209-TEST1'.'200'.'45000.00'.'SB-Mid-server-test-key');

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'TRX-20261209-TEST1',
            'status_code' => '200',
            'gross_amount' => '45000.00',
            'transaction_id' => 'mid-trx-settlement-01',
            'transaction_status' => 'settlement',
            'settlement_time' => '2026-12-09 17:55:00',
            'signature_key' => $validSignature,
        ])->assertOk()
            ->assertJsonPath('data.status_pembayaran', 'paid');

        $this->assertSame('paid', $transaksi->fresh()->status_pembayaran);
        $this->assertNotNull($transaksi->fresh()->paid_at);
        $this->assertSame('sedang diproses', $pesananA->fresh()->status);
        $this->assertSame('sedang diproses', $pesananB->fresh()->status);
    }

    public function test_polling_status_endpoint_restores_stock_when_qris_expires(): void
    {
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create(['id_user' => $penjual->id, 'nama_stan' => 'Stan Mie', 'status' => 'aktif']);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Mie Ayam Bakso',
            'harga' => 18000,
            'stok' => 5,
            'kategori' => 'makanan',
        ]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-20261209-EXP01',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 36000,
            'status_pembayaran' => 'pending',
        ]);

        $pesanan = Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $pembeli->id,
            'id_stan' => $stan->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'menunggu pembayaran',
            'total_harga' => 36000,
        ]);

        $pesanan->menuPesanans()->create([
            'id_menu' => $menu->id,
            'nama_menu' => $menu->nama_menu,
            'harga' => 18000,
            'jumlah' => 2,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/TRX-20261209-EXP01/status' => Http::response([
                'status_code' => '407',
                'transaction_status' => 'expire',
                'order_id' => 'TRX-20261209-EXP01',
            ], 200),
        ]);

        Sanctum::actingAs($pembeli);

        $this->getJson('/api/transaksi/TRX-20261209-EXP01/status')
            ->assertOk()
            ->assertJsonPath('data.status_pembayaran', 'expired')
            ->assertJsonPath('data.is_paid', false);

        $this->assertSame('expired', $transaksi->fresh()->status_pembayaran);
        $this->assertSame('dibatalkan', $pesanan->fresh()->status);
        $this->assertSame(7, $menu->fresh()->stok);
    }
}
