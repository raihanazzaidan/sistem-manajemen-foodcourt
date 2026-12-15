<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import { mahasiswaStore } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    hasPassword: { type: Boolean, default: true },
})

const page = usePage()
const user = computed(() => page.props.auth?.user || {})
const student = computed(() => user.value.mahasiswa || {})

const name = ref(user.value.name || 'Mahasiswa UNESA')
const email = computed(() => user.value.email || 'Belum tersedia')
const nim = computed(() => student.value.nim || 'Belum diisi')
const program = ref(student.value.prodi || '')
const faculty = ref(student.value.fakultas || '')
const hasPassword = ref(props.hasPassword)

const initials = computed(() => name.value.trim().split(/\s+/).map(word => word[0]).slice(0, 2).join('').toUpperCase() || 'M')

const savingProfile = ref(false)
const saved = ref(false)
const profileError = ref('')
const securityOpen = ref(false)
const helpOpen = ref(false)
const termsOpen = ref(false)
const privacyOpen = ref(false)
const savingPassword = ref(false)
const passwordMessage = ref('')
const passwordError = ref('')
const savingPreferences = ref(false)
const preferencesSaved = ref(false)
const preferencesError = ref('')
let profileTimer = null
let preferencesTimer = null

const passwordForm = reactive({
    current: '',
    next: '',
    confirmation: '',
})

const storedPreferences = student.value.preferensi_notifikasi || {}
const preferences = reactive({
    orderUpdates: storedPreferences.order_updates ?? true,
    announcements: storedPreferences.announcements ?? true,
    menuRecommendations: storedPreferences.menu_recommendations ?? false,
})

watch(user, nextUser => {
    name.value = nextUser?.name || 'Mahasiswa UNESA'
})

watch(student, nextStudent => {
    program.value = nextStudent?.prodi || ''
    faculty.value = nextStudent?.fakultas || ''
    const nextPrefs = nextStudent?.preferensi_notifikasi || {}
    preferences.orderUpdates = nextPrefs.order_updates ?? true
    preferences.announcements = nextPrefs.announcements ?? true
    preferences.menuRecommendations = nextPrefs.menu_recommendations ?? false
})

watch(() => props.hasPassword, value => {
    hasPassword.value = value
})

async function savePreferences() {
    if (savingPreferences.value) return
    savingPreferences.value = true
    preferencesSaved.value = false
    preferencesError.value = ''

    try {
        await mahasiswaStore.updateNotificationPreferences({
            order_updates: Boolean(preferences.orderUpdates),
            announcements: Boolean(preferences.announcements),
            menu_recommendations: Boolean(preferences.menuRecommendations),
        })
        preferencesSaved.value = true
        router.reload({ only: ['auth'] })
        window.clearTimeout(preferencesTimer)
        preferencesTimer = window.setTimeout(() => {
            preferencesSaved.value = false
        }, 2500)
    } catch (error) {
        preferencesError.value = error.message || 'Gagal menyimpan preferensi notifikasi.'
    } finally {
        savingPreferences.value = false
    }
}

async function saveProfile() {
    if (savingProfile.value) return
    savingProfile.value = true
    saved.value = false
    profileError.value = ''

    try {
        await mahasiswaStore.updateProfile({
            name: name.value.trim(),
            prodi: program.value.trim() || null,
            fakultas: faculty.value.trim() || null,
        })
        saved.value = true
        router.reload({ only: ['auth'] })
        window.clearTimeout(profileTimer)
        profileTimer = window.setTimeout(() => {
            saved.value = false
        }, 3000)
    } catch (error) {
        profileError.value = error.message || 'Gagal memperbarui profil.'
    } finally {
        savingProfile.value = false
    }
}

async function savePassword() {
    if (savingPassword.value) return
    savingPassword.value = true
    passwordMessage.value = ''
    passwordError.value = ''

    try {
        const requestBody = {
            password: passwordForm.next,
            password_confirmation: passwordForm.confirmation,
        }
        if (hasPassword.value) {
            requestBody.current_password = passwordForm.current
        }

        const payload = await mahasiswaStore.updatePassword(requestBody)
        hasPassword.value = true
        passwordMessage.value = payload.message || 'Kata sandi berhasil diperbarui.'
        passwordForm.current = ''
        passwordForm.next = ''
        passwordForm.confirmation = ''
    } catch (error) {
        passwordError.value = error.message || 'Gagal memperbarui kata sandi.'
    } finally {
        savingPassword.value = false
    }
}

function logout() {
    mahasiswaStore.reset()
    router.post('/keluar')
}

onBeforeUnmount(() => {
    window.clearTimeout(profileTimer)
    window.clearTimeout(preferencesTimer)
})
</script>

<template>
    <Head title="Profil Mahasiswa · Foodcourt UNESA"/>

    <div class="w-full space-y-6">

        <!-- HEADER HALAMAN -->
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PROFIL &amp; PENGATURAN AKUN</h1>

            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Akun mahasiswa aktif
            </span>
        </header>

        <!-- GRID UTAMA: PROFIL DAN PENGATURAN -->
        <div class="grid min-w-0 grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1.55fr)_minmax(340px,.9fr)]">

            <!-- KOLOM KIRI -->
            <div class="min-w-0 space-y-5">

                <!-- INFORMASI PROFIL -->
                <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">

                    <div class="flex flex-col gap-4 bg-gradient-to-r from-[#edf4fb] to-white p-4 sm:flex-row sm:items-center sm:p-5 lg:p-6">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-4 border-white bg-[#dce9f6] text-xl font-extrabold text-[#0b3c6f] shadow-sm">
                            {{ initials }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-lg font-bold text-[#111827]">{{ name }}</h2>
                            <p class="mt-1 truncate text-sm text-[#66758a]">{{ email }}</p>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Mahasiswa UNESA</span>
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-[#66758a] ring-1 ring-inset ring-[#e1e7ef]">NIM {{ nim }}</span>
                            </div>
                        </div>

                        <Link href="/mahasiswa/riwayat-pesanan" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-[#d5e0ec] bg-white px-4 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#f5f8fc] sm:self-center">
                            <MahasiswaIcon name="receipt" :size="16"/> Riwayat pesanan
                        </Link>
                    </div>

                    <!-- FORM INFORMASI MAHASISWA -->
                    <form class="space-y-5 p-4 sm:p-5 lg:p-6" @submit.prevent="saveProfile">

                        <div>
                            <div class="mb-4 flex items-center gap-2">
                                <MahasiswaIcon name="user" :size="18" class="text-[#0b3c6f]"/>
                                <h3 class="text-base font-bold text-[#111827]">Informasi pribadi</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <label class="block">
                                    <span class="text-sm font-semibold text-[#111827]">Nama lengkap</span>
                                    <input v-model="name" type="text" maxlength="255" class="mt-1.5 h-11 w-full rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm text-[#111827] outline-none transition placeholder:text-[#94a3b8] focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10">
                                </label>

                                <label class="block">
                                    <span class="text-sm font-semibold text-[#111827]">Email mahasiswa</span>
                                    <input :value="email" type="email" disabled class="mt-1.5 h-11 w-full cursor-not-allowed rounded-lg border border-[#e5eaf1] bg-[#f5f7fa] px-3.5 text-sm text-[#66758a]">
                                </label>

                                <label class="block">
                                    <span class="text-sm font-semibold text-[#111827]">Nomor induk mahasiswa (NIM)</span>
                                    <input :value="nim" type="text" disabled class="mt-1.5 h-11 w-full cursor-not-allowed rounded-lg border border-[#e5eaf1] bg-[#f5f7fa] px-3.5 text-sm text-[#66758a]">
                                </label>

                                <label class="block">
                                    <span class="text-sm font-semibold text-[#111827]">Program studi</span>
                                    <input v-model="program" type="text" maxlength="100" placeholder="Contoh: S1 Teknik Informatika" class="mt-1.5 h-11 w-full rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm text-[#111827] outline-none transition placeholder:text-[#94a3b8] focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10">
                                </label>

                                <label class="block md:col-span-2">
                                    <span class="text-sm font-semibold text-[#111827]">Fakultas</span>
                                    <input v-model="faculty" type="text" maxlength="100" placeholder="Contoh: Fakultas Teknik" class="mt-1.5 h-11 w-full rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm text-[#111827] outline-none transition placeholder:text-[#94a3b8] focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10 md:max-w-full">
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 border-t border-[#edf1f6] pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs leading-5 text-[#66758a]">Perubahan profil akan langsung tersimpan ke akunmu.</p>

                            <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#164d80] disabled:bg-slate-300" :disabled="savingProfile">
                                <MahasiswaIcon name="check" :size="16"/> {{ savingProfile ? 'Menyimpan...' : 'Simpan perubahan' }}
                            </button>
                        </div>

                        <p v-if="profileError" class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm font-medium text-rose-700">
                            {{ profileError }}
                        </p>

                        <p v-if="saved" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-medium text-emerald-700">
                            Profil mahasiswa berhasil diperbarui.
                        </p>
                    </form>
                </section>

                <!-- AKTIVITAS DAN AKSES CEPAT -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5 lg:p-6">
                    <div class="flex items-center gap-2">
                        <MahasiswaIcon name="receipt" :size="18" class="text-[#0b3c6f]"/>
                        <h2 class="text-base font-bold text-[#111827]">Aktivitas dan akses cepat</h2>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                        <Link href="/mahasiswa/riwayat-pesanan" class="group flex min-h-[88px] items-center gap-3 rounded-lg border border-[#e5eaf1] bg-[#fafbfd] p-3.5 transition hover:border-[#bfd0e2] hover:bg-[#f2f6fb]">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#eaf1f8] text-[#0b3c6f]">
                                <MahasiswaIcon name="receipt" :size="19"/>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-[#111827]">Riwayat pesanan</span>
                                <span class="mt-1 block text-xs text-[#66758a]">Lihat transaksi</span>
                            </span>
                            <MahasiswaIcon name="chevron-right" :size="16" class="text-[#94a3b8] transition group-hover:translate-x-0.5"/>
                        </Link>

                        <Link href="/mahasiswa/cart" class="group flex min-h-[88px] items-center gap-3 rounded-lg border border-[#e5eaf1] bg-[#fafbfd] p-3.5 transition hover:border-[#bfd0e2] hover:bg-[#f2f6fb]">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#eaf1f8] text-[#0b3c6f]">
                                <MahasiswaIcon name="cart" :size="19"/>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-[#111827]">Keranjang</span>
                                <span class="mt-1 block text-xs text-[#66758a]">Lanjutkan pesanan</span>
                            </span>
                            <MahasiswaIcon name="chevron-right" :size="16" class="text-[#94a3b8] transition group-hover:translate-x-0.5"/>
                        </Link>

                        <Link href="/mahasiswa/menu" class="group flex min-h-[88px] items-center gap-3 rounded-lg border border-[#e5eaf1] bg-[#fafbfd] p-3.5 transition hover:border-[#bfd0e2] hover:bg-[#f2f6fb]">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#eaf1f8] text-[#0b3c6f]">
                                <MahasiswaIcon name="store" :size="19"/>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-[#111827]">Jelajahi menu</span>
                                <span class="mt-1 block text-xs text-[#66758a]">Cari menu lainnya</span>
                            </span>
                            <MahasiswaIcon name="chevron-right" :size="16" class="text-[#94a3b8] transition group-hover:translate-x-0.5"/>
                        </Link>
                    </div>
                </section>
            </div>

            <!-- KOLOM KANAN: PENGATURAN AKUN -->
            <aside class="min-w-0 space-y-5">

                <!-- PREFERENSI NOTIFIKASI -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <MahasiswaIcon name="bell" :size="18" class="text-[#0b3c6f]"/>
                        <div>
                            <h2 class="text-base font-bold text-[#111827]">Preferensi notifikasi</h2>
                            <p class="mt-0.5 text-xs text-[#66758a]">Atur informasi yang ingin kamu terima.</p>
                        </div>
                    </div>

                    <div class="mt-4 divide-y divide-[#edf1f6]">
                        <label class="flex cursor-pointer items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <span>
                                <span class="block text-sm font-semibold text-[#111827]">Pembaruan pesanan</span>
                                <span class="mt-0.5 block text-xs text-[#66758a]">Status pesanan dan pembayaran.</span>
                            </span>
                            <input v-model="preferences.orderUpdates" type="checkbox" class="h-5 w-9 shrink-0 cursor-pointer accent-[#0b3c6f]" :disabled="savingPreferences" @change="savePreferences">
                        </label>

                        <label class="flex cursor-pointer items-center justify-between gap-3 py-3">
                            <span>
                                <span class="block text-sm font-semibold text-[#111827]">Pengumuman foodcourt</span>
                                <span class="mt-0.5 block text-xs text-[#66758a]">Informasi operasional dan layanan.</span>
                            </span>
                            <input v-model="preferences.announcements" type="checkbox" class="h-5 w-9 shrink-0 cursor-pointer accent-[#0b3c6f]" :disabled="savingPreferences" @change="savePreferences">
                        </label>

                        <label class="flex cursor-pointer items-center justify-between gap-3 py-3 last:pb-0">
                            <span>
                                <span class="block text-sm font-semibold text-[#111827]">Rekomendasi menu</span>
                                <span class="mt-0.5 block text-xs text-[#66758a]">Pilihan menu dari tenant.</span>
                            </span>
                            <input v-model="preferences.menuRecommendations" type="checkbox" class="h-5 w-9 shrink-0 cursor-pointer accent-[#0b3c6f]" :disabled="savingPreferences" @change="savePreferences">
                        </label>
                    </div>

                    <p v-if="preferencesError" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs leading-5 text-rose-700">
                        {{ preferencesError }}
                    </p>
                    <p v-else-if="preferencesSaved" class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs leading-5 text-emerald-700">
                        Preferensi notifikasi berhasil disimpan.
                    </p>
                    <p v-else class="mt-3 rounded-lg bg-[#f5f7fa] px-3 py-2 text-xs leading-5 text-[#66758a]">
                        {{ savingPreferences ? 'Menyimpan preferensi...' : 'Perubahan preferensi disimpan otomatis ke akunmu.' }}
                    </p>
                </section>

                <!-- KEAMANAN AKUN -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <MahasiswaIcon name="user" :size="18" class="text-[#0b3c6f]"/>
                        <div>
                            <h2 class="text-base font-bold text-[#111827]">Keamanan akun</h2>
                            <p class="mt-0.5 text-xs text-[#66758a]">Kelola akses dan keamanan akun.</p>
                        </div>
                    </div>

                    <button type="button" class="mt-4 flex w-full items-center justify-between gap-3 rounded-lg border border-[#e5eaf1] px-3.5 py-3 text-left transition hover:bg-[#f8fafc]" @click="securityOpen = !securityOpen">
                        <span>
                            <span class="block text-sm font-semibold text-[#111827]">{{ hasPassword ? 'Ubah kata sandi' : 'Atur kata sandi' }}</span>
                            <span class="mt-0.5 block text-xs text-[#66758a]">{{ hasPassword ? 'Perbarui kata sandi akunmu.' : 'Buat kata sandi lokal untuk akun Google.' }}</span>
                        </span>
                        <MahasiswaIcon name="chevron-down" :size="17" class="text-[#66758a] transition" :class="securityOpen ? 'rotate-180' : ''"/>
                    </button>

                    <form v-if="securityOpen" class="mt-3 space-y-3 rounded-lg bg-[#f8fafc] p-3.5" @submit.prevent="savePassword">
                        <p v-if="!hasPassword" class="rounded-lg border border-[#dce4ee] bg-white px-3 py-2 text-xs leading-5 text-[#475569]">
                            Akun ini login melalui Google dan belum memiliki kata sandi lokal. Kamu dapat langsung membuat kata sandi baru di bawah ini.
                        </p>

                        <label v-if="hasPassword" class="block text-sm font-medium text-[#111827]">
                            Kata sandi saat ini
                            <input v-model="passwordForm.current" type="password" autocomplete="current-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]" placeholder="Kata sandi saat ini">
                        </label>

                        <label class="block text-sm font-medium text-[#111827]">
                            Kata sandi baru
                            <input v-model="passwordForm.next" type="password" autocomplete="new-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]" placeholder="Kata sandi baru (minimal 8 karakter)">
                        </label>

                        <label class="block text-sm font-medium text-[#111827]">
                            Konfirmasi kata sandi
                            <input v-model="passwordForm.confirmation" type="password" autocomplete="new-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]" placeholder="Ulangi kata sandi baru">
                        </label>

                        <button type="submit" class="h-10 w-full rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:bg-slate-300" :disabled="savingPassword">
                            {{ savingPassword ? 'Menyimpan...' : (hasPassword ? 'Perbarui kata sandi' : 'Simpan kata sandi') }}
                        </button>

                        <p v-if="passwordError" class="text-xs leading-5 text-rose-700">{{ passwordError }}</p>
                        <p v-if="passwordMessage" class="text-xs leading-5 text-emerald-700">{{ passwordMessage }}</p>
                    </form>
                </section>

                <!-- BANTUAN DAN INFORMASI -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <MahasiswaIcon name="help-circle" :size="18" class="text-[#0b3c6f]"/>
                        <div>
                            <h2 class="text-base font-bold text-[#111827]">Bantuan dan informasi</h2>
                            <p class="mt-0.5 text-xs text-[#66758a]">Informasi penggunaan layanan.</p>
                        </div>
                    </div>

                    <button type="button" class="mt-4 flex w-full items-center justify-between rounded-lg px-1 py-2 text-left text-sm font-semibold text-[#111827] transition hover:text-[#0b3c6f]" :aria-expanded="helpOpen" @click="helpOpen = !helpOpen">
                        <span>Pusat bantuan Foodcourt UNESA</span>
                        <MahasiswaIcon name="chevron-down" :size="16" class="transition-transform" :class="helpOpen ? 'rotate-180' : ''"/>
                    </button>

                    <div v-if="helpOpen" class="mt-1 rounded-lg bg-[#f5f7fa] p-3 text-xs leading-5 text-[#66758a]">
                        <p>
                            Untuk kendala pemesanan, pembayaran, atau data akun, hubungi pengelola Foodcourt UNESA melalui kanal bantuan kampus.
                        </p>
                        <div class="mt-3 border-t border-[#e2e8f0] pt-2.5">
                            <p class="font-semibold text-[#111827]">Hubungi Kami :</p>
                            <div class="mt-2 space-y-1.5">
                                <a
                                    href="mailto:unesafoodcourt@gmail.com?subject=Bantuan%20Foodcourt%20UNESA"
                                    class="flex items-center gap-2.5 rounded-md px-2 py-1.5 text-xs font-medium text-[#111827] transition hover:bg-white hover:text-[#0b3c6f]"
                                >
                                    <MahasiswaIcon name="mail" :size="16" class="text-[#0b3c6f]"/>
                                    <span>unesafoodcourt@gmail.com</span>
                                </a>
                                <a
                                    href="https://wa.me/6281331033055"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex items-center gap-2.5 rounded-md px-2 py-1.5 text-xs font-medium text-[#111827] transition hover:bg-white hover:text-[#059669]"
                                >
                                    <MahasiswaIcon name="whatsapp" :size="16" class="text-[#059669]"/>
                                    <span>+62 813-3103-3055</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="mt-2 border-t border-[#edf1f6] pt-2">
                        <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg px-1 py-2 text-left text-sm transition hover:text-[#0b3c6f]" :aria-expanded="termsOpen" @click="termsOpen = !termsOpen">
                            <span class="font-medium text-[#111827]">Syarat penggunaan</span>
                            <span class="flex items-center gap-1.5 text-xs text-[#66758a]">
                                <span>Informasi layanan</span>
                                <MahasiswaIcon name="chevron-down" :size="15" class="transition-transform" :class="termsOpen ? 'rotate-180' : ''"/>
                            </span>
                        </button>

                        <div v-if="termsOpen" class="mt-1 mb-2 rounded-lg bg-[#f5f7fa] p-3 text-xs leading-5 text-[#66758a]">
                            <p class="font-semibold text-[#111827]">Ketentuan Penggunaan Layanan Foodcourt UNESA</p>
                            <ul class="mt-2 list-disc space-y-1.5 pl-4">
                                <li>
                                    <span class="font-medium text-[#111827]">Akun &amp; Akses:</span> Layanan ini ditujukan bagi mahasiswa dan sivitas akademika UNESA menggunakan akun email resmi/terdaftar. Anda bertanggung jawab penuh menjaga kerahasiaan kata sandi serta seluruh aktivitas pada akun Anda.
                                </li>
                                <li>
                                    <span class="font-medium text-[#111827]">Pemesanan &amp; Antrean:</span> Pemesanan menu dapat dilakukan untuk layanan <em>Dine-in</em> (dengan pemilihan nomor meja) maupun <em>Takeaway</em>. Ketersediaan stok dan waktu penyiapan mengikuti status masing-masing stan.
                                </li>
                                <li>
                                    <span class="font-medium text-[#111827]">Pembayaran QRIS:</span> Transaksi nontunai melalui QRIS memiliki batas waktu pembayaran. Apabila melewati batas waktu sebelum pembayaran terkonfirmasi, sistem akan membatalkan pesanan secara otomatis dan mengembalikan stok menu.
                                </li>
                                <li>
                                    <span class="font-medium text-[#111827]">Pembatalan &amp; Refund:</span> Pembatalan mandiri hanya berlaku selama pesanan berstatus menunggu pembayaran. Pengajuan pengembalian dana (<em>refund</em>) untuk transaksi yang sudah dibayar akan diverifikasi terlebih dahulu oleh admin Foodcourt UNESA.
                                </li>
                                <li>
                                    <span class="font-medium text-[#111827]">Penggunaan Wajar:</span> Pengguna dilarang melakukan pemesanan fiktif, penyalahgunaan sistem, atau tindakan yang mengganggu operasional stan dan layanan kampus.
                                </li>
                            </ul>
                        </div>

                        <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg px-1 py-2 text-left text-sm transition hover:text-[#0b3c6f]" :aria-expanded="privacyOpen" @click="privacyOpen = !privacyOpen">
                            <span class="font-medium text-[#111827]">Kebijakan privasi</span>
                            <span class="flex items-center gap-1.5 text-xs text-[#66758a]">
                                <span>Perlindungan data</span>
                                <MahasiswaIcon name="chevron-down" :size="15" class="transition-transform" :class="privacyOpen ? 'rotate-180' : ''"/>
                            </span>
                        </button>

                        <div v-if="privacyOpen" class="mt-1 rounded-lg bg-[#f5f7fa] p-3 text-xs leading-5 text-[#66758a]">
                            <p class="font-semibold text-[#111827]">Perlindungan Data Pribadi Mahasiswa</p>
                            <ul class="mt-2 list-disc space-y-1.5 pl-4">
                                <li>
                                    <span class="font-medium text-[#111827]">Data yang Dikumpulkan:</span> Kami menyimpan data identitas akun (nama, email, NIM, program studi, fakultas, serta ID Google bila masuk dengan Google), riwayat pesanan &amp; transaksi, preferensi notifikasi, serta log aktivitas keamanan akun.
                                </li>
                                <li>
                                    <span class="font-medium text-[#111827]">Tujuan Penggunaan:</span> Data digunakan untuk memproses pesanan dan nomor antrean di stan, memverifikasi pembayaran QRIS dan pengajuan <em>refund</em>, menyampaikan pembaruan status pesanan/pengumuman sesuai preferensi Anda, serta menjaga keamanan sistem.
                                </li>
                                <li>
                                    <span class="font-medium text-[#111827]">Keamanan &amp; Pihak Terkait:</span> Kata sandi disimpan dalam bentuk terenkripsi (<em>hash</em>). Informasi pesanan hanya diteruskan kepada stan terkait, admin pengelola Foodcourt UNESA, dan mitra gerbang pembayaran (<em>payment gateway</em>) untuk pemrosesan QRIS, tanpa diperjualbelikan kepada pihak ketiga.
                                </li>
                                <li>
                                    <span class="font-medium text-[#111827]">Kendali Pengguna:</span> Anda dapat memperbarui nama, program studi, fakultas, kata sandi, dan preferensi notifikasi kapan saja melalui halaman Profil ini, atau menghubungi Pusat Bantuan Foodcourt UNESA untuk permintaan terkait data akun.
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- LOGOUT -->
                <button type="button" class="flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-rose-200 bg-white px-4 text-sm font-semibold text-rose-600 transition hover:bg-rose-50" @click="logout">
                    <MahasiswaIcon name="logout" :size="17"/> Keluar dari akun
                </button>
            </aside>
        </div>
    </div>
</template>