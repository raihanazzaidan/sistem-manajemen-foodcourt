<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Meja;
use App\Models\Pesanan;
use App\Models\Stan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_merender_data_real_dari_database(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Kampus']);
        $penjual = User::factory()->create(['role' => 'penjual']);
        $pembeli = User::factory()->create(['role' => 'mahasiswa']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Geprek Juara',
            'status' => 'aktif',
        ]);

        $transaksi = Transaksi::query()->create([
            'kode_transaksi' => 'TRX-INERTIA-001',
            'id_pembeli' => $pembeli->id,
            'total_bayar' => 25000,
            'status_pembayaran' => 'paid',
            'status' => 'selesai',
            'paid_at' => now(),
        ]);

        Pesanan::query()->create([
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

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Admin/Dashboard')
                    ->where('auth.user.name', 'Admin Kampus')
                    ->where('statistics.0.value', '1')
                    ->where('statistics.1.value', '1')
                    ->where('statistics.2.value', 'Rp25.000')
                    ->where('statistics.3.value', 'Rp25.000')
                    ->where('totalDailyOrders', 1)
                    ->where('incomingPayments.0.order', 'TRX-INERTIA-001')
            );
    }

    public function test_admin_tenant_dapat_melihat_mengubah_dan_toggle_status_stan(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create(['role' => 'admin']);
        $penjual = User::factory()->create(['role' => 'penjual', 'name' => 'Pak Budi']);

        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Lama',
            'kategori' => 'makanan berat',
            'status' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->get('/admin/tenant')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Admin/Tenant')
                    ->has('tenants', 1)
                    ->where('tenants.0.name', 'Stan Lama')
                    ->where('tenants.0.status', 'Nonaktif')
            );

        $this->actingAs($admin)
            ->put("/admin/tenant/{$stan->id}", [
                'name' => 'Stan Baru',
                'category' => 'Minuman',
            ])
            ->assertRedirect();

        $this->assertSame('Stan Baru', $stan->fresh()->nama_stan);
        $this->assertSame('minuman', $stan->fresh()->kategori);

        $this->actingAs($admin)
            ->patch("/admin/tenant/{$stan->id}/status")
            ->assertRedirect();

        $this->assertSame('aktif', $stan->fresh()->status);
    }

    public function test_route_inertia_tenant_dan_customer_terproteksi_dan_menerima_props_db(): void
    {
        $this->withoutVite();

        $penjual = User::factory()->create(['role' => 'penjual']);
        $stan = Stan::query()->create([
            'id_user' => $penjual->id,
            'nama_stan' => 'Stan Kopi',
            'status' => 'aktif',
        ]);

        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        Mahasiswa::query()->create([
            'id_user' => $mahasiswa->id,
            'nim' => '25051204171',
            'prodi' => 'Teknik Informatika',
        ]);

        Meja::query()->create(['nomor' => 'M-01', 'is_active' => true]);

        // Mahasiswa dilarang mengakses halaman tenant
        $this->actingAs($mahasiswa)
            ->get('/tenant/dashboard')
            ->assertForbidden();

        // Penjual dapat mengakses halaman tenant dengan relasi stan di shared auth.user
        $this->actingAs($penjual)
            ->get('/tenant/pesanan')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Tenant/Pesanan')
                    ->where('auth.user.stan.id', $stan->id)
                    ->has('mejas', 1)
            );

        // Mahasiswa dapat mengakses halaman customer dengan relasi mahasiswa di shared auth.user
        $this->actingAs($mahasiswa)
            ->get('/mahasiswa/home')
            ->assertOk()
            ->assertInertia(
                fn(Assert $page) => $page
                    ->component('Mahasiswa/Home')
                    ->where('auth.user.mahasiswa.nim', '25051204171')
                    ->has('stans', 1)
            );
    }

    public function test_web_login_admin_berhasil_membuat_session_dan_membuka_dashboard(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create([
            'email' => 'admin@foodcourt.test',
            'role' => 'admin',
            'password' => 'password123',
        ]);

        // Password salah kembali dengan error
        $this->from('/masuk')
            ->post('/masuk', [
                'email' => 'admin@foodcourt.test',
                'password' => 'salah123',
                'role' => 'admin',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('email');

        // Role salah ditolak
        $this->from('/masuk')
            ->post('/masuk', [
                'email' => 'admin@foodcourt.test',
                'password' => 'password123',
                'role' => 'mahasiswa',
            ])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('email');

        // Login admin valid masuk ke dashboard
        $this->post('/masuk', [
            'email' => 'admin@foodcourt.test',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/dashboard')->assertOk();
    }
}
