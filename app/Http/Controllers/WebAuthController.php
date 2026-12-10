<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class WebAuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim((string) $request->input('email'))),
            ]);
        }

        $role = $request->input('role', 'mahasiswa');

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                Rule::when($role === 'mahasiswa', ['ends_with:@mhs.unesa.ac.id']),
            ],
            'password' => ['required', 'string'],
            'role' => ['nullable', Rule::in(['mahasiswa', 'penjual', 'admin'])],
        ], [
            'email.ends_with' => 'Login mahasiswa wajib menggunakan email domain @mhs.unesa.ac.id.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ], $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->withInput($request->only('email', 'role'));
        }

        $user = $request->user();

        if (! empty($validated['role']) && $user->role !== $validated['role']) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Akun ini tidak terdaftar pada peran yang dipilih.'])
                ->withInput($request->only('email', 'role'));
        }

        // Lapisan pengaman tambahan jika role tidak dikirim dari form
        if ($user->role === 'mahasiswa' && ! str_ends_with(strtolower($user->email), '@mhs.unesa.ac.id')) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Akun mahasiswa harus menggunakan email @mhs.unesa.ac.id.'])
                ->withInput($request->only('email', 'role'));
        }

        $request->session()->regenerate();

        ActivityLogger::log('Login', 'Akun', 'Login ke aplikasi', $user);

        return match ($user->role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'penjual' => redirect()->intended(route('tenant.dashboard')),
            default => redirect()->intended(route('customer.home')),
        };
    }
}
