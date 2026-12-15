<?php

namespace Tests\Feature;

use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WebhookLog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IpaymuCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private string $testVa = '0000001234567890';

    private string $testApiKey = 'SANDBOX-IPAYMU-API-KEY-TEST';

    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan pengujian berjalan di hari kerja & jam operasional stan (Senin 12:00 WIB)
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00', 'Asia/Jakarta'));

        config([
            'services.payment_gateway' => 'ipaymu',
            'services.ipaymu.va' => $this->testVa,
            'services.ipaymu.api_key' => $this->testApiKey,
            'services.ipaymu.is_production' => false,
        ]);
    }

    /**
     * @return array{pembeli: User, stan: Stan, menu: Menu, meja: Meja}
     */
    private function seedCheckoutFixtures(): array
    {
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);
        $penjual = User::factory()->create(['role' => 'penjual']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Bakso Test',
            'status' => 'aktif',
        ]);

        $menu = Menu::query()->create([
            'id_stan' => $stan->id,
            'nama_menu' => 'Bakso Urat',
            'harga' => 15000,
            'stok' => 10,
            'kategori' => 'makanan',
        ]);

        $meja = Meja::query()->create([
            'nomor' => 'M-10',
            'status' => 'tersedia',
        ]);

        return [
            'pembeli' => $pembeli,
            'stan' => $stan,
            'menu' => $menu,
            'meja' => $meja,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signWebhookPayload(array $payload): string
    {
        $json = (string) json_encode($payload, JSON_UNESCAPED_SLASHES);

        return hash_hmac('sha256', $json, $this->testVa);
    }

    public function test_checkout_with_ipaymu_stores_payment_url_and_reference(): void
    {
        Http::fake([
            'https://sandbox.ipaymu.com/api/v2/payment' => Http::response([
                'Status' => 200,
                'Success' => true,
                'Message' => 'success',
                'Data' => [
                    'SessionID' => 'sess-ipaymu-001',
                    'Url' => 'https://sandbox-payment.ipaymu.com/sess-ipaymu-001',
                ],
            ], 200),
        ]);

        $fixtures = $this->seedCheckoutFixtures();
        Sanctum::actingAs($fixtures['pembeli']);

        $response = $this->postJson('/api/checkout', [
            'tipe_order' => 'dine-in',
            'id_meja' => $fixtures['meja']->id,
            'items' => [
                [
                    'id_menu' => $fixtures['menu']->id,
                    'jumlah' => 2,
                    'catatan' => 'Tanpa seledri',
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment_gateway', 'ipaymu')
            ->assertJsonPath('data.payment_url', 'https://sandbox-payment.ipaymu.com/sess-ipaymu-001')
            ->assertJsonPath('data.payment_reference', 'sess-ipaymu-001')
            ->assertJsonPath('data.total_bayar', 30000);

        $this->assertDatabaseHas('transaksis', [
            'id_pembeli' => $fixtures['pembeli']->id,
            'payment_gateway' => 'ipaymu',
            'payment_url' => 'https://sandbox-payment.ipaymu.com/sess-ipaymu-001',
            'payment_reference' => 'sess-ipaymu-001',
            'status_pembayaran' => 'pending',
        ]);

        $this->assertDatabaseHas('menus', [
            'id' => $fixtures['menu']->id,
            'stok' => 8,
        ]);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://sandbox.ipaymu.com/api/v2/payment'
                && $request->hasHeader('va', $this->testVa)
                && $request->hasHeader('signature')
                && $request->hasHeader('timestamp');
        });
    }

    public function test_checkout_failure_401_from_ipaymu_returns_502_and_rolls_back_transaction(): void
    {
        Http::fake([
            'https://sandbox.ipaymu.com/api/v2/payment' => Http::response([
                'Status' => 401,
                'Success' => false,
                'Message' => 'Unauthorized signature',
            ], 401),
        ]);

        $fixtures = $this->seedCheckoutFixtures();
        Sanctum::actingAs($fixtures['pembeli']);

        $response = $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [
                [
                    'id_menu' => $fixtures['menu']->id,
                    'jumlah' => 2,
                ],
            ],
        ]);

        $response->assertStatus(502)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('transaksis', 0);
        $this->assertDatabaseCount('pesanans', 0);
        $this->assertDatabaseHas('menus', [
            'id' => $fixtures['menu']->id,
            'stok' => 10,
        ]);
    }

    public function test_webhook_with_valid_signature_and_confirmed_paid_status_marks_transaction_paid(): void
    {
        $fixtures = $this->seedCheckoutFixtures();
        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-IPAYMU-PAID-001',
            'id_pembeli' => $fixtures['pembeli']->id,
            'total_bayar' => 30000,
            'status_pembayaran' => 'pending',
            'status' => 'menunggu pembayaran',
            'payment_gateway' => 'ipaymu',
            'payment_url' => 'https://sandbox-payment.ipaymu.com/sess-001',
            'payment_reference' => 'sess-001',
            'expires_at' => now()->addMinutes(15),
        ]);

        Pesanan::query()->create([
            'id_transaksi' => $transaksi->id,
            'id_pembeli' => $fixtures['pembeli']->id,
            'id_stan' => $fixtures['stan']->id,
            'nomor_antrean' => 'S1-001',
            'tipe_order' => 'take-away',
            'tipe_pesanan' => 'online',
            'status' => 'menunggu pembayaran',
            'status_settlement' => 'belum_dicairkan',
            'total_harga' => 30000,
        ]);

        Http::fake([
            'https://sandbox.ipaymu.com/api/v2/transaction' => Http::response([
                'Status' => 200,
                'Success' => true,
                'Message' => 'success',
                'Data' => [
                    'TransactionId' => 98765,
                    'SessionId' => 'sess-001',
                    'ReferenceId' => 'TRX-IPAYMU-PAID-001',
                    'Status' => 1,
                    'StatusDesc' => 'Berhasil',
                    'PaidStatus' => 'paid',
                ],
            ], 200),
        ]);

        $payload = [
            'trx_id' => '98765',
            'sid' => 'sess-001',
            'reference_id' => 'TRX-IPAYMU-PAID-001',
            'status' => 'berhasil',
            'status_code' => 1,
        ];

        $response = $this->withHeaders([
            'X-Signature' => $this->signWebhookPayload($payload),
        ])->postJson('/api/webhooks/ipaymu', $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status_pembayaran', 'paid');

        $this->assertDatabaseHas('transaksis', [
            'id' => $transaksi->id,
            'status_pembayaran' => 'paid',
            'status' => 'sedang diproses',
            'payment_reference' => '98765',
        ]);

        $this->assertDatabaseHas('pesanans', [
            'id_transaksi' => $transaksi->id,
            'status' => 'sedang diproses',
        ]);

        $this->assertDatabaseHas('webhook_logs', [
            'kode_transaksi' => 'TRX-IPAYMU-PAID-001',
            'processing_status' => 'Normal',
        ]);
    }

    public function test_webhook_returns_404_when_transaction_not_found(): void
    {
        $payload = [
            'trx_id' => '99999',
            'reference_id' => 'TRX-TIDAK-ADA',
            'status' => 'berhasil',
            'status_code' => 1,
        ];

        $response = $this->withHeaders([
            'X-Signature' => $this->signWebhookPayload($payload),
        ])->postJson('/api/webhooks/ipaymu', $payload);

        $response->assertNotFound()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('webhook_logs', [
            'kode_transaksi' => 'TRX-TIDAK-ADA',
            'processing_status' => 'Bermasalah',
        ]);
    }

    public function test_webhook_with_invalid_signature_returns_403_and_does_not_change_status(): void
    {
        $fixtures = $this->seedCheckoutFixtures();
        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-IPAYMU-SIG-001',
            'id_pembeli' => $fixtures['pembeli']->id,
            'total_bayar' => 30000,
            'status_pembayaran' => 'pending',
            'status' => 'menunggu pembayaran',
            'payment_gateway' => 'ipaymu',
            'payment_reference' => 'sess-sig-001',
            'expires_at' => now()->addMinutes(15),
        ]);

        $payload = [
            'trx_id' => '88888',
            'reference_id' => 'TRX-IPAYMU-SIG-001',
            'status' => 'berhasil',
            'status_code' => 1,
        ];

        $response = $this->withHeaders([
            'X-Signature' => 'signature-palsu',
        ])->postJson('/api/webhooks/ipaymu', $payload);

        $response->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('transaksis', [
            'id' => $transaksi->id,
            'status_pembayaran' => 'pending',
            'status' => 'menunggu pembayaran',
        ]);

        $this->assertDatabaseHas('webhook_logs', [
            'kode_transaksi' => 'TRX-IPAYMU-SIG-001',
            'processing_status' => 'Bermasalah',
        ]);
    }

    public function test_expired_and_cancelled_statuses_restore_menu_stock(): void
    {
        $fixtures = $this->seedCheckoutFixtures();
        Sanctum::actingAs($fixtures['pembeli']);

        // Buat 2 transaksi via checkout (masing-masing beli 2 item -> stok 10 -> 8 -> 6)
        Http::fake([
            'https://sandbox.ipaymu.com/api/v2/payment' => Http::sequence()
                ->push([
                    'Status' => 200,
                    'Success' => true,
                    'Data' => ['SessionID' => 'sess-exp', 'Url' => 'https://sandbox-payment.ipaymu.com/sess-exp'],
                ], 200)
                ->push([
                    'Status' => 200,
                    'Success' => true,
                    'Data' => ['SessionID' => 'sess-can', 'Url' => 'https://sandbox-payment.ipaymu.com/sess-can'],
                ], 200),
            'https://sandbox.ipaymu.com/api/v2/transaction' => Http::sequence()
                ->push([
                    'Status' => 200,
                    'Success' => true,
                    'Data' => ['TransactionId' => 111, 'Status' => -2, 'StatusDesc' => 'Expired'],
                ], 200)
                ->push([
                    'Status' => 200,
                    'Success' => true,
                    'Data' => ['TransactionId' => 222, 'Status' => 2, 'StatusDesc' => 'Batal'],
                ], 200),
        ]);

        $kodeExpired = $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $fixtures['menu']->id, 'jumlah' => 2]],
        ])->assertCreated()->json('data.kode_transaksi');

        $kodeCancelled = $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $fixtures['menu']->id, 'jumlah' => 2]],
        ])->assertCreated()->json('data.kode_transaksi');

        $this->assertDatabaseHas('menus', ['id' => $fixtures['menu']->id, 'stok' => 6]);

        $expiredPayload = ['trx_id' => '111', 'reference_id' => $kodeExpired, 'status' => 'expired', 'status_code' => -2];
        $this->withHeaders(['X-Signature' => $this->signWebhookPayload($expiredPayload)])
            ->postJson('/api/webhooks/ipaymu', $expiredPayload)
            ->assertOk()
            ->assertJsonPath('data.status_pembayaran', 'expired');

        $this->assertDatabaseHas('menus', ['id' => $fixtures['menu']->id, 'stok' => 8]);

        $cancelledPayload = ['trx_id' => '222', 'reference_id' => $kodeCancelled, 'status' => 'batal', 'status_code' => 2];
        $this->withHeaders(['X-Signature' => $this->signWebhookPayload($cancelledPayload)])
            ->postJson('/api/webhooks/ipaymu', $cancelledPayload)
            ->assertOk()
            ->assertJsonPath('data.status_pembayaran', 'cancelled');

        $this->assertDatabaseHas('menus', ['id' => $fixtures['menu']->id, 'stok' => 10]);
    }

    public function test_duplicate_webhook_is_idempotent_and_does_not_double_restore_stock(): void
    {
        $fixtures = $this->seedCheckoutFixtures();
        Sanctum::actingAs($fixtures['pembeli']);

        Http::fake([
            'https://sandbox.ipaymu.com/api/v2/payment' => Http::response([
                'Status' => 200,
                'Success' => true,
                'Data' => ['SessionID' => 'sess-dup', 'Url' => 'https://sandbox-payment.ipaymu.com/sess-dup'],
            ], 200),
            'https://sandbox.ipaymu.com/api/v2/transaction' => Http::response([
                'Status' => 200,
                'Success' => true,
                'Data' => ['TransactionId' => 333, 'Status' => -2, 'StatusDesc' => 'Expired'],
            ], 200),
        ]);

        $kode = $this->postJson('/api/checkout', [
            'tipe_order' => 'take-away',
            'items' => [['id_menu' => $fixtures['menu']->id, 'jumlah' => 3]],
        ])->assertCreated()->json('data.kode_transaksi');

        $this->assertDatabaseHas('menus', ['id' => $fixtures['menu']->id, 'stok' => 7]);

        $payload = ['trx_id' => '333', 'reference_id' => $kode, 'status' => 'expired', 'status_code' => -2];
        $headers = ['X-Signature' => $this->signWebhookPayload($payload)];

        // Kirim webhook pertama
        $this->withHeaders($headers)
            ->postJson('/api/webhooks/ipaymu', $payload)
            ->assertOk()
            ->assertJsonPath('data.status_pembayaran', 'expired');

        // Kirim webhook kedua (duplikat)
        $this->withHeaders($headers)
            ->postJson('/api/webhooks/ipaymu', $payload)
            ->assertOk()
            ->assertJsonPath('data.status_pembayaran', 'expired');

        // Stok hanya boleh kembali satu kali (7 + 3 = 10, bukan 13)
        $this->assertDatabaseHas('menus', ['id' => $fixtures['menu']->id, 'stok' => 10]);
        $this->assertSame(2, WebhookLog::query()->where('kode_transaksi', $kode)->count());
    }
}
