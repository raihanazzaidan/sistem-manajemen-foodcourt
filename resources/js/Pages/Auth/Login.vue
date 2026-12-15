
<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { usePwaInstall } from '../../Composables/usePwaInstall';

const { canInstallPwa, promptInstallPwa } = usePwaInstall();

const page = usePage();
const showPassword = ref(false);
const showForgotNote = ref(false);

const flashSuccess = computed(() => page.props.flash?.success ?? null);
const flashWarning = computed(() => page.props.flash?.warning ?? null);
const flashError = computed(() => page.props.flash?.error ?? page.props.errors?.google ?? null);
const scannedMeja = computed(() => page.props.scannedMeja ?? null);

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
    <Head title="Masuk — Foodcourt UNESA"/>

    <main class="login-page relative min-h-screen overflow-hidden bg-[#082f56] lg:flex">
        <svg class="absolute h-0 w-0" aria-hidden="true">
            <defs>
                <clipPath id="foodcourt-desktop-clip" clipPathUnits="objectBoundingBox">
                    <path d="M0 0 H.88 C.97 0 .90 .12 .91 .25 C.92 .38 .99 .50 .93 .62 C.88 .74 .82 .85 .87 .95 C.89 .98 .92 1 .90 1 H0 Z"/>
                </clipPath>

                <clipPath id="foodcourt-mobile-clip" clipPathUnits="objectBoundingBox">
                    <path d="M0 0 H1 V.89 C.83 .94 .68 .87 .50 .92 C.32 .98 .16 .89 0 .94 Z"/>
                </clipPath>
            </defs>
        </svg>

        <section class="foodcourt-image pointer-events-none relative z-20 h-[230px] w-full overflow-hidden sm:h-[260px] lg:absolute lg:inset-y-0 lg:left-0 lg:h-full lg:w-[64%] lg:overflow-visible">
            <img
                src="/images/eatery-unesa.webp"
                alt="Ilustrasi Foodcourt UNESA"
                class="foodcourt-image-content h-full w-full"
            >

            <svg
                class="absolute inset-0 h-full w-full lg:hidden"
                viewBox="0 0 1000 260"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <path
                    d="M1000 231 C830 244 680 226 500 239 C320 255 160 231 0 244"
                    fill="none"
                    stroke="#f5b800"
                    stroke-width="3"
                    vector-effect="non-scaling-stroke"
                />
            </svg>

            <svg
                class="absolute inset-0 hidden h-full w-full lg:block"
                viewBox="0 0 1000 1000"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <path
                    d="M880 0 C970 0 900 120 910 250 C920 380 990 500 930 620 C880 740 820 850 870 950 C890 980 920 1000 900 1000"
                    fill="none"
                    stroke="#f5b800"
                    stroke-width="3"
                    vector-effect="non-scaling-stroke"
                />
            </svg>
        </section>

        <section class="relative z-10 flex min-h-[calc(100vh-230px)] w-full items-center justify-center bg-[#082f56] px-5 py-10 sm:min-h-[calc(100vh-260px)] sm:px-8 lg:ml-auto lg:min-h-screen lg:w-[42%] lg:px-10 lg:py-8">
            <div class="relative z-10 w-full max-w-[390px]">
                <div class="mb-8">
                    <p class="text-[35px] font-bold uppercase text-[#f5b800]">
                        FOODCOURT UNESA
                    </p>

                    <h1 class="mt-1 text-[30px] font-extrabold tracking-tight text-white sm:text-[34px]">
                        LOGIN
                    </h1>
                </div>

                <!-- FLASH SUCCESS -->
                <div
                    v-if="flashSuccess"
                    class="mb-5 rounded-xl border border-emerald-300/20 bg-emerald-400/10 px-4 py-3 text-xs font-medium text-emerald-200"
                >
                    {{ flashSuccess }}
                </div>

                <!-- FLASH WARNING -->
                <div
                    v-if="flashWarning"
                    class="mb-5 rounded-xl border border-amber-300/25 bg-amber-400/15 px-4 py-3 text-xs font-medium text-amber-100"
                >
                    {{ flashWarning }}
                </div>

                <!-- INFO MEJA DARI QR -->
                <div
                    v-if="scannedMeja"
                    class="mb-5 rounded-xl border border-sky-300/25 bg-sky-400/15 px-4 py-3 text-xs font-medium text-sky-100"
                >
                    Terhubung ke <span class="font-bold text-white">Meja {{ scannedMeja.nomor }}</span><span v-if="scannedMeja.keterangan"> ({{ scannedMeja.keterangan }})</span>. Silakan masuk untuk langsung memesan.
                </div>

                <!-- FLASH ERROR -->
                <div
                    v-if="flashError"
                    class="mb-5 rounded-xl border border-rose-300/20 bg-rose-400/10 px-4 py-3 text-xs font-medium text-rose-200"
                >
                    {{ flashError }}
                </div>

                <form class="space-y-5" @submit.prevent="submit">

                    <div>
                        <label for="email" class="mb-2 block text-[13px] font-semibold text-white">
                            Email
                        </label>

                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            placeholder="nama@email.com"
                            class="h-12 w-full rounded-xl border border-white/10 bg-[#e8f0fe] px-4 text-[13px] text-[#172033] outline-none transition placeholder:text-[#8a9ab0] focus:border-[#f5b800] focus:ring-4 focus:ring-[#f5b800]/15"
                        >

                        <p v-if="form.errors.email" class="mt-1.5 text-xs font-medium text-rose-200">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-[13px] font-semibold text-white">
                            Password
                        </label>

                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                required
                                placeholder="••••••••"
                                class="h-12 w-full rounded-xl border border-white/10 bg-[#e8f0fe] py-3 pl-4 pr-24 text-[13px] text-[#172033] outline-none transition placeholder:text-[#8a9ab0] focus:border-[#f5b800] focus:ring-4 focus:ring-[#f5b800]/15"
                            >

                            <button
                                type="button"
                                class="absolute inset-y-0 right-0 px-4 text-[11px] font-bold text-[#0b3c6f] hover:underline"
                                @click="showPassword = !showPassword"
                            >
                                {{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}
                            </button>
                        </div>

                        <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-rose-200">
                            {{ form.errors.password }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-[12px]">
                        <label class="flex cursor-pointer items-center gap-2 text-[#d2deeb]">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-white/30 accent-[#f5b800]"
                            >
                            Ingat saya
                        </label>

                        <button
                            type="button"
                            class="font-semibold text-[#f5b800] hover:underline"
                            @click="showForgotNote = !showForgotNote"
                        >
                            Lupa password?
                        </button>
                    </div>

                    <div
                        v-if="showForgotNote"
                        class="rounded-xl border border-white/10 bg-white/[0.07] p-3 text-xs leading-5 text-[#d2deeb]"
                    >
                        Pemilik stand dapat mengajukan reset password melalui Admin Foodcourt UNESA. Mahasiswa silakan masuk menggunakan akun Google kampus.
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex h-[48px] w-full items-center justify-center rounded-xl bg-[#f5b800] text-[14px] font-extrabold text-[#082f56] shadow-sm transition hover:bg-[#ffca2c] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? 'Memproses...' : 'MASUK' }}
                    </button>
                </form>

                <div class="relative my-7 flex items-center justify-center">
                    <div class="w-full border-t border-white/20"></div>
                    <span class="absolute whitespace-nowrap bg-[#082f56] px-3 text-[11px] text-[#bdcddd]">
                        atau
                    </span>
                </div>

                <!-- button login google -->
                <a
                    href="/auth/google/redirect"
                    class="flex min-h-[49px] w-full items-center justify-center gap-3 rounded-xl border border-[#dce4ee] bg-white px-4 py-3 text-center text-[12px] font-semibold text-[#172033] transition hover:bg-[#f1f5f9]"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                    </svg>

                    <span>Masuk dengan Google (@mhs.unesa.ac.id)</span>
                </a>

                <!-- INFORMASI PENGELOLA -->
                <!-- <div class="mt-5 rounded-xl border border-white/10 bg-white/[0.07] p-4">
                    <p class="text-[12px] font-bold text-white">
                        Khusus Pengelola
                    </p>

                    <p class="mt-1 text-[11px] leading-[18px] text-[#c6d5e5]">
                        Admin wajib menggunakan email universitas. Pemilik stand dapat masuk setelah registrasi disetujui.
                    </p>
                </div> -->

                <!-- daftar stan -->
                <div class="mt-6 space-y-2 text-center text-[12px] text-[#c6d5e5]">
                    <p>
                        Belum punya akun?
                        <Link href="/daftar-stand" class="font-bold text-[#f5b800] hover:underline">
                            Daftar sekarang
                        </Link>
                    </p>
                    <p>
                        Sudah mendaftar stand?
                        <Link href="/status-pendaftaran" class="font-bold text-[#f5b800] hover:underline">
                            Cek status pendaftaran
                        </Link>
                    </p>
                    <button
                        v-if="canInstallPwa"
                        type="button"
                        class="mt-3 inline-flex items-center justify-center rounded-lg border border-white/25 bg-white/10 px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-white/20"
                        @click="promptInstallPwa"
                    >
                        Install Aplikasi Foodcourt UNESA
                    </button>
                </div>
            </div>
        </section>
    </main>
</template>

<style scoped>
.login-page {
    font-family: Inter, Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.login-page input,
.login-page button,
.login-page a {
    font-family: inherit;
}

.foodcourt-image-content {
    display: block;
    object-fit: cover;

    /* Prioritaskan logo di sudut kiri atas */
    object-position: left top;

    /* Lengkungan bawah mobile */
    clip-path: url(#foodcourt-mobile-clip);
}

@media (min-width: 1024px) {
    .foodcourt-image-content {
        /* Logo tetap berada di area yang tidak terpotong */
        object-position: left top;

        /* Lengkungan kanan desktop */
        clip-path: url(#foodcourt-desktop-clip);
    }
}
</style>
