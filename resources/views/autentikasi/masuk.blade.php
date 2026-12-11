@php
// Aman walau route halaman lain belum dibuat anggota lain.
$forgotUrl = Route::has('password.request') ? route('password.request') : '#';
$registerUrl = Route::has('daftar.penjual') ? route('daftar.penjual') : '#';
$adminUrl = Route::has('admin.dashboard') ? route('admin.dashboard') : '';
$studentDomains = \App\Models\EmailDomain::allowedStudentDomains();
$studentDomainLabel = \App\Models\EmailDomain::formattedDomainList();
@endphp
<x-layouts.tamu title="Masuk">
    <div x-data="formMasuk({
            demo: false,
            adminUrl: @js($adminUrl),
            email: @js(old('email', '')),
            role: @js(old('role', 'mahasiswa')),
            serverError: @js($errors->first('email')),
            studentDomains: @js($studentDomains),
        })">

        <p class="mb-5 rounded-full bg-pill py-2 text-center text-[11px] font-extrabold tracking-wide text-pill-text">
            PORTAL FOODCOURT UNESA
        </p>

        <h1 class="text-[28px] font-medium leading-tight text-navy">Selamat datang kembali</h1>
        <p class="mt-2 text-sm text-muted">Masuk untuk melanjutkan aktivitasmu.</p>

        <div class="mt-6 grid grid-cols-3 gap-1 rounded-xl bg-surface p-1" role="tablist" aria-label="Pilih peran">
            <template x-for="(r, key) in roles" :key="key">
                <button type="button" role="tab" :aria-selected="role === key" @click="setRole(key)"
                    class="rounded-lg px-2 py-2.5 text-xs font-semibold transition"
                    :class="role === key ? 'bg-white text-navy shadow-sm' : 'text-ink/70 hover:text-navy'"
                    x-text="r.label"></button>
            </template>
        </div>

        <form x-ref="form" method="POST" action="{{ url('/masuk') }}" class="mt-5 space-y-4"
            @submit.prevent="submit" novalidate>
            @csrf
            <input type="hidden" name="role" :value="role">

            <div>
                <label for="email" class="field-label">Email universitas</label>
                <input id="email" name="email" type="email" x-model="email" :placeholder="current.placeholder"
                    autocomplete="username" class="field-input" :class="{ 'is-invalid': errors.email }"
                    :aria-invalid="!!errors.email">
                <p class="field-error" x-show="errors.email" x-text="errors.email" x-cloak role="alert"></p>
            </div>

            <div>
                <label for="password" class="field-label">Password</label>
                <div class="relative">
                    <input id="password" name="password" :type="showPassword ? 'text' : 'password'" x-model="password"
                        placeholder="••••••••" autocomplete="current-password"
                        class="field-input pr-28" :class="{ 'is-invalid': errors.password }"
                        :aria-invalid="!!errors.password">
                    <button type="button" @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-4 text-xs font-bold text-navy hover:underline"
                        x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'"></button>
                </div>
                <p class="field-error" x-show="errors.password" x-text="errors.password" x-cloak role="alert"></p>
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex cursor-pointer items-center gap-2 text-ink/80">
                    <input type="checkbox" name="remember" x-model="remember" class="size-4 rounded border-line accent-navy">
                    Ingat saya
                </label>
                <a href="{{ $forgotUrl }}" class="font-bold text-navy hover:underline">Lupa password?</a>
            </div>

            <button type="submit" class="btn-primary" :disabled="locked">
                Masuk sebagai&nbsp;<span x-text="current.label"></span>
            </button>

            <p class="alert-danger" x-show="locked" x-text="lockMessage" x-cloak role="alert"></p>
            <p class="alert-success" x-show="demoMessage" x-text="demoMessage" x-cloak role="status"></p>
        </form>

        <div x-show="role === 'mahasiswa'" x-cloak class="mt-4">
            <div class="relative my-4 flex items-center">
                <div class="flex-grow border-t border-gray-200"></div>
                <span class="mx-3 flex-shrink text-xs text-gray-400">atau masuk cepat</span>
                <div class="flex-grow border-t border-gray-200"></div>
            </div>

            <a href="{{ route('google.redirect') }}"
                class="flex w-full items-center justify-center gap-2.5 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z" />
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z" />
                    <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z" />
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z" />
                </svg>
                <span>Masuk dengan Google UNESA ({{ $studentDomainLabel }})</span>
            </a>
        </div>

        <div class="mt-6 border-t border-line pt-4 text-xs">
            <p class="font-bold text-ink">Khusus Pengelola</p>
            <p class="mt-1 leading-relaxed text-muted">
                Admin wajib menggunakan email universitas. Pemilik stand dapat masuk setelah registrasi disetujui.
            </p>
            <p class="mt-4 text-center text-muted">
                Belum punya akun?
                <a href="{{ $registerUrl }}" class="font-bold text-navy hover:underline">Daftar sekarang</a>
            </p>
        </div>
    </div>
</x-layouts.tamu>