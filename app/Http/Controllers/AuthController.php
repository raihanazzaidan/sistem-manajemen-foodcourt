<?php

namespace App\Http\Controllers;

use App\Models\EmailDomain;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $role = $request->input('role', 'mahasiswa');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['nullable', Rule::in(['mahasiswa', 'penjual'])],
        ];

        if ($role === 'mahasiswa') {
            $allowedDomainsLabel = EmailDomain::formattedDomainList();
            $rules['email'][] = function (string $attribute, mixed $value, Closure $fail) use ($allowedDomainsLabel): void {
                if (! EmailDomain::isAllowedStudentEmail((string) $value)) {
                    $fail("Registrasi mahasiswa wajib menggunakan email domain {$allowedDomainsLabel}.");
                }
            };
            $rules['nim'] = ['required', 'string', 'max:50', 'unique:mahasiswas,nim'];
            $rules['prodi'] = ['required', 'string', 'max:255'];
        }

        $validated = $request->validate($rules);

        $user = DB::transaction(function () use ($validated, $role) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $role,
            ]);

            if ($role === 'mahasiswa') {
                $user->mahasiswa()->create([
                    'nim' => $validated['nim'],
                    'prodi' => $validated['prodi'],
                ]);
            }

            return $user;
        });

        if ($user->role === 'mahasiswa') {
            $user->load('mahasiswa');
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'data' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $this->loadRoleRelation($user);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'data' => $user,
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $this->loadRoleRelation($user);

        return response()->json([
            'success' => true,
            'message' => 'Data profil berhasil diambil.',
            'data' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    public function webLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        $request->session()->forget('url.intended');

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'penjual' => redirect()->route('tenant.dashboard'),
            'mahasiswa' => redirect()->route('mahasiswa.home'),
            default => redirect('/'),
        };
    }

    public function webLogout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function loadRoleRelation(User $user): void
    {
        if ($user->role === 'mahasiswa') {
            $user->load('mahasiswa');
        } elseif ($user->role === 'penjual') {
            $user->load('stan');
        }
    }
}
