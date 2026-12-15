<?php

namespace Tests\Feature;

use App\Models\PengajuanTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PendaftaranTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_daftar_stand_merender_inertia_component(): void
    {
        $this->withoutVite();

        $this->get('/daftar-stand')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pendaftaran/DaftarTenant')
                ->has('categories', 3)
            );
    }

    public function test_calon_tenant_dapat_mendaftar_upload_dokumen_dan_melacak_status(): void
    {
        $this->withoutVite();
        Storage::fake('public');

        $response = $this->post('/daftar-stand', [
            'owner_name' => 'Siti Rahmawati',
            'email' => 'Siti@Usahaku.id',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'ktp_number' => '3578012345678901',
            'stand_name' => 'Dapur Bu Siti',
            'category' => 'Makanan Berat',
            'description' => 'Masakan rumahan halal dan hangat.',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'ktp_file' => UploadedFile::fake()->create('ktp.pdf', 200, 'application/pdf'),
            'nib_file' => UploadedFile::fake()->create('nib.pdf', 200, 'application/pdf'),
            'bank_name' => 'BCA',
            'bank_account_name' => 'Siti Rahmawati',
            'bank_account_number' => '1234567890',
            'agree' => '1',
        ]);

        $application = PengajuanTenant::query()->where('email', 'siti@usahaku.id')->firstOrFail();

        $response->assertRedirect("/status-pendaftaran/{$application->kode_pendaftaran}");
        $this->assertStringStartsWith('REG-', $application->kode_pendaftaran);
        $this->assertSame('terkirim', $application->status);
        $this->assertSame('menunggu', $application->bank_account_status);
        $this->assertTrue(Hash::check('rahasia123', $application->password));
        $this->assertCount(2, $application->documents);

        Storage::disk('public')->assertExists($application->logo_path);
        Storage::disk('public')->assertExists($application->documents[0]['path']);
        Storage::disk('public')->assertExists($application->documents[1]['path']);

        $this->get("/status-pendaftaran/{$application->kode_pendaftaran}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pendaftaran/StatusPendaftaran')
                ->where('application.kodePendaftaran', $application->kode_pendaftaran)
                ->where('application.businessName', 'Dapur Bu Siti')
                ->where('application.status', 'terkirim')
                ->where('application.bankAccountNumber', '••••••7890')
                ->where('application.documents.0', ['key' => 'ktp', 'name' => 'KTP Pemilik'])
                ->where('application.documents.1', ['key' => 'nib', 'name' => 'NIB / Izin Usaha'])
                ->where('notFound', false)
            );

        $this->get('/status-pendaftaran/REG-TIDAK-ADA')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pendaftaran/StatusPendaftaran')
                ->where('application', null)
                ->where('notFound', true)
            );
    }

    public function test_email_pengajuan_aktif_tidak_boleh_duplikat(): void
    {
        Storage::fake('public');

        PengajuanTenant::query()->create([
            'kode_pendaftaran' => 'REG-2026-EXIST1',
            'owner_name' => 'Budi',
            'business_name' => 'Warung Budi',
            'email' => 'budi@usahaku.id',
            'category' => 'Minuman',
            'status' => 'menunggu',
        ]);

        $this->post('/daftar-stand', [
            'owner_name' => 'Budi',
            'email' => 'budi@usahaku.id',
            'phone' => '08123456789',
            'password' => 'rahasia123',
            'ktp_number' => '3578012345678902',
            'stand_name' => 'Warung Budi 2',
            'category' => 'Minuman',
            'ktp_file' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            'nib_file' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            'agree' => '1',
        ])->assertSessionHasErrors('email');
    }

    public function test_pemohon_dapat_memperbarui_pengajuan_revisi_dan_login_setelah_disetujui(): void
    {
        $this->withoutVite();
        Storage::fake('public');

        $application = PengajuanTenant::query()->create([
            'kode_pendaftaran' => 'REG-2026-REV001',
            'owner_name' => 'Dewi',
            'business_name' => 'Kedai Dewi',
            'email' => 'dewi@usahaku.id',
            'password' => 'password123',
            'phone' => '08123456789',
            'ktp_number' => '3578012345678903',
            'category' => 'Makanan Berat',
            'status' => 'revisi',
            'note' => 'Foto KTP buram.',
            'bank_name' => 'BRI',
            'bank_account_name' => 'Dewi',
            'bank_account_number' => '0011223344',
            'bank_account_status' => 'revisi',
        ]);

        $this->post("/daftar-stand/{$application->kode_pendaftaran}/perbarui", [
            'stand_name' => 'Kedai Dewi Baru',
            'ktp_file' => UploadedFile::fake()->create('ktp-baru.pdf', 150, 'application/pdf'),
            'bank_name' => 'BRI',
            'bank_account_name' => 'Dewi Lestari',
            'bank_account_number' => '0011223355',
        ])->assertRedirect("/status-pendaftaran/{$application->kode_pendaftaran}");

        $application->refresh();
        $this->assertSame('menunggu', $application->status);
        $this->assertSame('Kedai Dewi Baru', $application->business_name);
        $this->assertSame('menunggu', $application->bank_account_status);
        $this->assertNull($application->note);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post("/admin/pengajuan-tenant/{$application->id}/setujui")
            ->assertRedirect();

        $approvedUser = User::query()->where('email', 'dewi@usahaku.id')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $approvedUser->password));
    }
}
