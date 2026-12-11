<?php

namespace App\Http\Controllers;

use App\Models\EmailDomain;
use App\Services\ActivityLogger;
use Closure;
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
        if ($user->role === 'mahasiswa' && ! EmailDomain::isAllowedStudentEmail($user->email)) {
            Auth::guard('web')->logout();

            return back()
                ->withErrors(['email' => "Akun mahasiswa harus menggunakan email {$allowedDomainsLabel}."])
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
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
