<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_mahasiswa_can_login_with_google_when_prodi_is_null(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-123456');
        $socialiteUser->shouldReceive('getEmail')->andReturn('budi.25051204177@mhs.unesa.ac.id');
        $socialiteUser->shouldReceive('getName')->andReturn('Budi Santoso');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('mahasiswa.home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi.25051204177@mhs.unesa.ac.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('google-123456', $user->google_id);

        $mahasiswa = Mahasiswa::where('id_user', $user->id)->first();
        $this->assertNotNull($mahasiswa);
        $this->assertSame('25051204177', $mahasiswa->nim);
        $this->assertNull($mahasiswa->prodi);
    }

    public function test_non_unesa_email_is_rejected_on_google_callback(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getEmail')->andReturn('user@gmail.com');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
