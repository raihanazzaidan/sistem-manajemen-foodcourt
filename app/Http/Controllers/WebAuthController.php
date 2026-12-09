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
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'role' => ['nullable', Rule::in(['mahasiswa', 'penjual', 'admin'])],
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

        $request->session()->regenerate();

        ActivityLogger::log('Login', 'Akun', 'Login ke aplikasi', $user);

        return match ($user->role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'penjual' => redirect()->intended(route('tenant.dashboard')),
            default => redirect()->intended(route('customer.home')),
        };
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
