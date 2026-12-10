<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->with(['hd' => 'mhs.unesa.ac.id'])
            ->redirect();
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

        if (! str_ends_with($email, '@mhs.unesa.ac.id')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Login mahasiswa wajib menggunakan email @mhs.unesa.ac.id.']);
        }

        $existingUser = User::where('email', $email)->first();

        if ($existingUser && $existingUser->role !== 'mahasiswa') {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email ini sudah terdaftar sebagai ' . $existingUser->role . '. Silakan masuk menggunakan form manual.']);
        }

        $localPart = Str::before($email, '@');
        preg_match('/\d{8,15}/', $localPart, $matches);
        $nim = $matches[0] ?? $localPart;

        $user = DB::transaction(function () use ($existingUser, $googleUser, $email, $nim) {
            $user = $existingUser ?? new User();

            $user->fill([
                'name' => $googleUser->getName() ?: $nim,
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

        return redirect()->intended(route('customer.home'));
    }
}
