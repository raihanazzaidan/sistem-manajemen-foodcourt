<?php

namespace App\Http\Controllers;

use App\Models\EmailDomain;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class WebAuthController extends Controller
{
    public function login(Request $request): Response
    {
        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim((string) $request->input('email'))),
            ]);
        }

        $role = $request->input('role');
        $allowedDomainsLabel = EmailDomain::formattedDomainList();

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                Rule::when($role === 'mahasiswa', [
                    function (string $attribute, mixed $value, Closure $fail) use ($allowedDomainsLabel): void {
                        if (! EmailDomain::isAllowedStudentEmail((string) $value)) {
                            $fail("Login mahasiswa wajib menggunakan email domain {$allowedDomainsLabel}.");
                        }
                    },
                ]),
            ],
            'password' => ['required', 'string'],
            'role' => ['nullable', Rule::in(['mahasiswa', 'penjual', 'admin'])],
        ]);

        if (! Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->withInput($request->only('email', 'role'));
        }

        $user = $request->user();

        if (! empty($validated['role']) && $user->role !== $validated['role']) {
            Auth::guard('web')->logout();

            return back()
                ->withErrors(['email' => 'Akun ini tidak terdaftar pada peran yang dipilih.'])
                ->withInput($request->only('email', 'role'));
        }

        if ($user->role === 'mahasiswa') {
            if (! EmailDomain::isAllowedStudentEmail($user->email)) {
                Auth::guard('web')->logout();

                return back()
                    ->withErrors(['email' => "Akun mahasiswa wajib menggunakan email {$allowedDomainsLabel}."])
                    ->withInput($request->only('email', 'role'));
            }

            if ($user->mahasiswa?->status === 'suspend') {
                Auth::guard('web')->logout();

                return back()
                    ->withErrors(['email' => 'Akun mahasiswa Anda sedang ditangguhkan. Silakan hubungi Admin Foodcourt.'])
                    ->withInput($request->only('email', 'role'));
            }
        }

        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        ActivityLogger::log('Login', 'Akun', 'Login ke aplikasi', $user);

        $targetUrl = match ($user->role) {
            'admin' => route('admin.dashboard'),
            'penjual' => route('stan.dashboard'),
            'mahasiswa' => $request->session()->has('scanned_meja')
                ? route('mahasiswa.menu')
                : route('mahasiswa.home'),
            default => url('/'),
        };

        return Inertia::location($targetUrl);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(route('login'));
    }
}
