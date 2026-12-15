<?php

namespace App\Http\Controllers;

use App\Models\EmailDomain;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $domains = EmailDomain::allowedStudentDomains();
        /** @var GoogleProvider $driver */
        $driver = Socialite::driver('google');

        if (count($domains) === 1) {
            $driver->with(['hd' => $domains[0]]);
        }

        return $driver->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Autentikasi Google dibatalkan atau gagal. Silakan coba lagi.']);
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));

        if (! EmailDomain::isAllowedStudentEmail($email)) {
            $allowedLabel = EmailDomain::formattedDomainList();

            return redirect()->route('login')
                ->withErrors(['email' => "Login mahasiswa wajib menggunakan email {$allowedLabel}."]);
        }

        $existingUser = User::where('email', $email)->first();

        if ($existingUser && $existingUser->role !== 'mahasiswa') {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email ini sudah terdaftar sebagai '.$existingUser->role.'. Silakan masuk menggunakan form manual.']);
        }

        if ($existingUser !== null) {
            $existingUser->loadMissing('mahasiswa');

            if ($existingUser->mahasiswa !== null && $existingUser->mahasiswa->status !== 'aktif') {
                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun mahasiswa Anda sedang tidak aktif. Silakan hubungi Admin Foodcourt.']);
            }
        }

        $localPart = Str::before($email, '@');
        preg_match('/\d{8,15}/', $localPart, $matches);
        $nim = $matches[0] ?? $localPart;

        $user = DB::transaction(function () use ($existingUser, $googleUser, $email, $nim): User {
            $user = $existingUser ?? new User;

            $user->fill([
                'name' => $existingUser?->name ?: ($googleUser->getName() ?: $nim),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'role' => 'mahasiswa',
            ]);
            $user->email_verified_at ??= now();
            $user->save();

            Mahasiswa::firstOrCreate(
                ['id_user' => $user->id],
                [
                    'nim' => $nim,
                    'prodi' => null,
                ]
            );

            return $user;
        });

        Auth::login($user, true);
        request()->session()->regenerate();

        if (request()->session()->has('scanned_meja')) {
            return redirect()->route('mahasiswa.menu');
        }

        return redirect()->intended(route('mahasiswa.home'));
    }
}
