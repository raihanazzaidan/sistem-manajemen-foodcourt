<?php

namespace App\Http\Controllers;

use App\Models\EmailDomain;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim((string) $request->input('email'))),
            ]);
        }

        $allowedDomainsLabel = EmailDomain::formattedDomainList();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
                function (string $attribute, mixed $value, Closure $fail) use ($allowedDomainsLabel): void {
                    if (! EmailDomain::isAllowedStudentEmail((string) $value)) {
                        $fail("Registrasi mahasiswa wajib menggunakan email domain {$allowedDomainsLabel}.");
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['nullable', Rule::in(['mahasiswa'])],
            'nim' => ['required', 'string', 'max:50', 'unique:mahasiswas,nim'],
            'prodi' => ['required', 'string', 'max:255'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'mahasiswa',
            ]);

            $user->mahasiswa()->create([
                'nim' => $validated['nim'],
                'prodi' => $validated['prodi'],
            ]);

            return $user;
        });

        $user->load('mahasiswa');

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
        if ($request->filled('email')) {
            $request->merge([
                'email' => strtolower(trim((string) $request->input('email'))),
            ]);
        }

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

        if ($user->role === 'mahasiswa') {
            if (! EmailDomain::isAllowedStudentEmail($user->email)) {
                $allowedDomainsLabel = EmailDomain::formattedDomainList();

                return response()->json([
                    'success' => false,
                    'message' => "Akun mahasiswa wajib menggunakan email {$allowedDomainsLabel}.",
                ], 403);
            }

            $user->loadMissing('mahasiswa');

            if ($user->mahasiswa !== null && $user->mahasiswa->status !== 'aktif') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun mahasiswa Anda sedang tidak aktif. Silakan hubungi Admin Foodcourt.',
                ], 403);
            }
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
        $token = $request->user()?->currentAccessToken();

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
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
