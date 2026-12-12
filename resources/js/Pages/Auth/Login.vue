<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const showPassword = ref(false);
const showForgotNote = ref(false);

const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashError = computed(() => page.props.flash?.error ?? page.props.errors?.google ?? null);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/masuk', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-surface px-4 py-10 text-ink">
        <Head title="Masuk — Foodcourt UNESA" />

        <!-- Brand Header -->
        <div class="mb-6 flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-navy text-lg font-extrabold text-brand shadow-sm">
                U
            </div>
            <div class="leading-tight">
                <p class="text-base font-extrabold tracking-tight text-navy">Foodcourt</p>
                <p class="text-xs font-semibold tracking-wider text-muted">UNESA</p>
            </div>
        </div>

        <!-- Card Login -->
        <div class="w-full max-w-md rounded-3xl border border-line bg-white p-6 shadow-sm sm:p-8">
            <div class="text-center">
                <span class="inline-block rounded-full bg-pill px-3.5 py-1 text-[11px] font-extrabold tracking-wider text-pill-text">
                    PORTAL FOODCOURT UNESA
                </span>
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-ink">
                    Selamat datang kembali
                </h1>
                <p class="mt-1.5 text-sm text-muted">
                    Masuk untuk melanjutkan aktivitasmu.
                </p>
            </div>

            <!-- Flash Messages -->
            <div
                v-if="flashSuccess"
                class="mt-5 rounded-xl border border-success/30 bg-success-bg px-4 py-3 text-xs font-medium text-success"
            >
                {{ flashSuccess }}
            </div>

            <div
                v-if="flashError"
                class="mt-5 rounded-xl border border-danger/30 bg-danger-bg px-4 py-3 text-xs font-medium text-danger"
            >
                {{ flashError }}
            </div>

            <!-- Form Login Manual (Admin & Pemilik Stand) -->
            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div>
                    <label for="email" class="block text-xs font-bold text-ink">
                        Email
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        placeholder="nama@email.com"
                        class="mt-1.5 w-full rounded-xl border border-line bg-white px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/15"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs font-medium text-danger">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-ink">
                        Password
                    </label>
                    <div class="relative mt-1.5">
                        <input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            required
                            placeholder="••••••••"
                            class="w-full rounded-xl border border-line bg-white py-2.5 pl-3.5 pr-24 text-sm text-ink placeholder:text-muted/60 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/15"
                        />
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 px-3.5 text-xs font-bold text-navy hover:opacity-80"
                            @click="showPassword = !showPassword"
                        >
                            {{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-xs font-medium text-danger">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-muted select-none">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-line text-navy focus:ring-navy/20"
                        />
                        <span>Ingat saya</span>
                    </label>

                    <button
                        type="button"
                        class="font-bold text-navy hover:underline"
                        @click="showForgotNote = !showForgotNote"
                    >
                        Lupa password?
                    </button>
                </div>

                <div
                    v-if="showForgotNote"
                    class="rounded-xl border border-line bg-surface p-3 text-xs text-muted"
                >
                    Pemilik stand dapat mengajukan reset password melalui Admin Foodcourt UNESA. Mahasiswa silakan langsung masuk menggunakan akun Google kampus.
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded-xl bg-navy px-4 py-3 text-sm font-extrabold text-white transition hover:opacity-95 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ form.processing ? 'Memproses...' : 'Masuk' }}
                </button>
            </form>

            <!-- Divider -->
            <div class="relative my-6 flex items-center justify-center">
                <div class="w-full border-t border-line"></div>
                <span class="bg-white px-3 text-[11px] font-medium text-muted whitespace-nowrap">
                    atau masuk cepat
                </span>
                <div class="w-full border-t border-line"></div>
            </div>

            <!-- Google OAuth (Gunakan <a> biasa agar browser redirect penuh ke Google tanpa CORS) -->
            <a
                href="/auth/google/redirect"
                class="flex w-full items-center justify-center gap-3 rounded-xl border border-line bg-white px-4 py-2.5 text-left text-xs font-bold text-ink transition hover:bg-surface"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path
                        fill="#4285F4"
                        d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"
                    />
                    <path
                        fill="#34A853"
                        d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"
                    />
                    <path
                        fill="#FBBC05"
                        d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"
                    />
                    <path
                        fill="#EA4335"
                        d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"
                    />
                </svg>
                <span>Masuk dengan Google (Khusus Mahasiswa @mhs.unesa.ac.id)</span>
            </a>

            <!-- Info Pengelola -->
            <div class="mt-6 rounded-2xl border border-line bg-surface p-3.5 text-xs leading-relaxed text-muted">
                <p class="font-bold text-ink">Khusus Pengelola</p>
                <p class="mt-0.5">
                    Admin wajib menggunakan email universitas. Pemilik stand dapat masuk setelah registrasi disetujui.
                </p>
            </div>

            <!-- Link Pendaftaran Stand -->
            <p class="mt-5 text-center text-xs text-muted">
                Belum punya akun?
                <Link href="/daftar-stand" class="font-bold text-navy hover:underline">
                    Daftar sekarang
                </Link>
            </p>
        </div>
    </div>
</template>