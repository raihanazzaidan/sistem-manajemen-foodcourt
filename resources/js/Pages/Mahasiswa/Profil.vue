<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'

defineOptions({ layout: CustomerLayout })

const page = usePage()
const user = computed(() => page.props.auth?.user || {})
const student = computed(() => user.value.mahasiswa || {})

const name = ref(user.value.name || 'Mahasiswa UNESA')
const email = computed(() => user.value.email || 'Belum tersedia')
const nim = computed(() => student.value.nim || 'Belum diisi')
const program = computed(() => student.value.prodi || 'Belum diisi')
const faculty = computed(() => student.value.fakultas || 'Belum diisi')

const initials = computed(() => name.value.trim().split(/\s+/).map(word => word[0]).slice(0, 2).join('').toUpperCase() || 'M')

const saved = ref(false)
const securityOpen = ref(false)
const helpOpen = ref(false)
const passwordMessage = ref('')

const passwordForm = reactive({
    current: '',
    next: '',
    confirmation: '',
})

const preferences = reactive({
    orderUpdates: true,
    announcements: true,
    menuRecommendations: false,
})

function saveProfile() {
    saved.value = true
    window.setTimeout(() => {
        saved.value = false
    }, 2600)
}

function savePasswordDemo() {
    passwordMessage.value = 'Mode demo: penggantian kata sandi belum dihubungkan ke backend.'
    passwordForm.current = ''
    passwordForm.next = ''
    passwordForm.confirmation = ''
}
</script>

<template>
    <Head title="Profil Mahasiswa · Foodcourt UNESA"/>

    <div class="w-full space-y-5 sm:space-y-6">

        <!-- HEADER HALAMAN -->
        <header class="flex flex-col gap-3 border-b border-[#e1e7ef] pb-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#9a6a12]">Akun Mahasiswa</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-[#172033] sm:text-2xl">Profil dan pengaturan akun</h1>
                <p class="mt-1 text-sm text-[#66758a]">Kelola informasi akademik, preferensi, dan keamanan akun Foodcourt UNESA.</p>
            </div>

            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Akun mahasiswa aktif
            </span>
        </header>

        <!-- GRID UTAMA: PROFIL DAN PENGATURAN -->
        <div class="grid min-w-0 grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(330px,.9fr)] 2xl:gap-5">

            <!-- KOLOM KIRI -->
            <div class="min-w-0 space-y-4">

                <!-- INFORMASI PROFIL -->
                <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">

                    <div class="flex flex-col gap-4 bg-gradient-to-r from-[#edf4fb] to-white p-4 sm:flex-row sm:items-center sm:p-5 lg:p-6">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-4 border-white bg-[#dce9f6] text-xl font-extrabold text-[#0b3c6f] shadow-sm">
                            {{ initials }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-base font-bold text-[#172033] sm:text-lg">{{ name }}</h2>
                            <p class="mt-1 truncate text-sm text-[#66758a]">{{ email }}</p>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">Mahasiswa UNESA</span>
                                <span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-[#66758a] ring-1 ring-inset ring-[#e1e7ef]">NIM {{ nim }}</span>
                            </div>
                        </div>

                        <Link href="/customer/riwayat-pesanan" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-[#d5e0ec] bg-white px-3.5 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#f5f8fc] sm:self-center">
                            <CustomerIcon name="receipt" :size="16"/> Riwayat pesanan
                        </Link>
                    </div>

                    <!-- FORM INFORMASI MAHASISWA -->
                    <form class="space-y-5 p-4 sm:p-5 lg:p-6" @submit.prevent="saveProfile">

                        <div>
                            <div class="mb-3 flex items-center gap-2">
                                <CustomerIcon name="user" :size="18" class="text-[#0b3c6f]"/>
                                <h3 class="text-sm font-bold text-[#172033]">Informasi pribadi</h3>
                            </div>

                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <label class="block">
                                    <span class="text-xs font-semibold text-[#475569]">Nama lengkap</span>
                                    <input v-model="name" type="text" maxlength="255" class="mt-1.5 h-11 w-full rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm text-[#172033] outline-none transition placeholder:text-[#94a3b8] focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10">
                                </label>

                                <label class="block">
                                    <span class="text-xs font-semibold text-[#475569]">Email mahasiswa</span>
                                    <input :value="email" type="email" disabled class="mt-1.5 h-11 w-full cursor-not-allowed rounded-lg border border-[#e5eaf1] bg-[#f5f7fa] px-3.5 text-sm text-[#718096]">
                                </label>

                                <label class="block">
                                    <span class="text-xs font-semibold text-[#475569]">Nomor induk mahasiswa (NIM)</span>
                                    <input :value="nim" type="text" disabled class="mt-1.5 h-11 w-full cursor-not-allowed rounded-lg border border-[#e5eaf1] bg-[#f5f7fa] px-3.5 text-sm text-[#718096]">
                                </label>

                                <label class="block">
                                    <span class="text-xs font-semibold text-[#475569]">Program studi</span>
                                    <input :value="program" type="text" disabled class="mt-1.5 h-11 w-full cursor-not-allowed rounded-lg border border-[#e5eaf1] bg-[#f5f7fa] px-3.5 text-sm text-[#718096]">
                                </label>

                                <label class="block md:col-span-2">
                                    <span class="text-xs font-semibold text-[#475569]">Fakultas</span>
                                    <input :value="faculty" type="text" disabled class="mt-1.5 h-11 w-full rounded-lg border border-[#e5eaf1] bg-[#f5f7fa] px-3.5 text-sm text-[#718096] md:max-w-full">
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 border-t border-[#edf1f6] pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs leading-5 text-[#8290a3]">Mode demo: perubahan nama hanya tersimpan sementara di halaman ini.</p>

                            <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#164d80]">
                                <CustomerIcon name="check" :size="16"/> Simpan perubahan
                            </button>
                        </div>

                        <p v-if="saved" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-700">
                            Perubahan nama tersimpan sementara pada tampilan demo.
                        </p>
                    </form>
                </section>

                <!-- AKTIVITAS DAN AKSES CEPAT -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5 lg:p-6">
                    <div class="flex items-center gap-2">
                        <CustomerIcon name="receipt" :size="18" class="text-[#0b3c6f]"/>
                        <h2 class="text-sm font-bold text-[#172033]">Aktivitas dan akses cepat</h2>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                        <Link href="/customer/riwayat-pesanan" class="group flex min-h-[88px] items-center gap-3 rounded-lg border border-[#e5eaf1] bg-[#fafbfd] p-3.5 transition hover:border-[#bfd0e2] hover:bg-[#f2f6fb]">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#eaf1f8] text-[#0b3c6f]">
                                <CustomerIcon name="receipt" :size="19"/>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-[#172033]">Riwayat pesanan</span>
                                <span class="mt-1 block text-xs text-[#66758a]">Lihat transaksi</span>
                            </span>
                            <CustomerIcon name="chevron-right" :size="16" class="text-[#94a3b8] transition group-hover:translate-x-0.5"/>
                        </Link>

                        <Link href="/customer/cart" class="group flex min-h-[88px] items-center gap-3 rounded-lg border border-[#e5eaf1] bg-[#fafbfd] p-3.5 transition hover:border-[#bfd0e2] hover:bg-[#f2f6fb]">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#eaf1f8] text-[#0b3c6f]">
                                <CustomerIcon name="cart" :size="19"/>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-[#172033]">Keranjang</span>
                                <span class="mt-1 block text-xs text-[#66758a]">Lanjutkan pesanan</span>
                            </span>
                            <CustomerIcon name="chevron-right" :size="16" class="text-[#94a3b8] transition group-hover:translate-x-0.5"/>
                        </Link>

                        <Link href="/customer/menu" class="group flex min-h-[88px] items-center gap-3 rounded-lg border border-[#e5eaf1] bg-[#fafbfd] p-3.5 transition hover:border-[#bfd0e2] hover:bg-[#f2f6fb]">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#eaf1f8] text-[#0b3c6f]">
                                <CustomerIcon name="store" :size="19"/>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-[#172033]">Jelajahi menu</span>
                                <span class="mt-1 block text-xs text-[#66758a]">Cari menu lainnya</span>
                            </span>
                            <CustomerIcon name="chevron-right" :size="16" class="text-[#94a3b8] transition group-hover:translate-x-0.5"/>
                        </Link>
                    </div>
                </section>
            </div>

            <!-- KOLOM KANAN: PENGATURAN AKUN -->
            <aside class="min-w-0 space-y-4">

                <!-- PREFERENSI NOTIFIKASI -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <CustomerIcon name="bell" :size="18" class="text-[#0b3c6f]"/>
                        <div>
                            <h2 class="text-sm font-bold text-[#172033]">Preferensi notifikasi</h2>
                            <p class="mt-0.5 text-xs text-[#66758a]">Atur informasi yang ingin kamu terima.</p>
                        </div>
                    </div>

                    <div class="mt-4 divide-y divide-[#edf1f6]">
                        <label class="flex cursor-pointer items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <span>
                                <span class="block text-sm font-semibold text-[#334155]">Pembaruan pesanan</span>
                                <span class="mt-0.5 block text-xs text-[#8290a3]">Status pesanan dan pembayaran.</span>
                            </span>
                            <input v-model="preferences.orderUpdates" type="checkbox" class="h-5 w-9 shrink-0 cursor-pointer accent-[#0b3c6f]">
                        </label>

                        <label class="flex cursor-pointer items-center justify-between gap-3 py-3">
                            <span>
                                <span class="block text-sm font-semibold text-[#334155]">Pengumuman foodcourt</span>
                                <span class="mt-0.5 block text-xs text-[#8290a3]">Informasi operasional dan layanan.</span>
                            </span>
                            <input v-model="preferences.announcements" type="checkbox" class="h-5 w-9 shrink-0 cursor-pointer accent-[#0b3c6f]">
                        </label>

                        <label class="flex cursor-pointer items-center justify-between gap-3 py-3 last:pb-0">
                            <span>
                                <span class="block text-sm font-semibold text-[#334155]">Rekomendasi menu</span>
                                <span class="mt-0.5 block text-xs text-[#8290a3]">Pilihan menu dari tenant.</span>
                            </span>
                            <input v-model="preferences.menuRecommendations" type="checkbox" class="h-5 w-9 shrink-0 cursor-pointer accent-[#0b3c6f]">
                        </label>
                    </div>

                    <p class="mt-3 rounded-lg bg-[#f5f7fa] px-3 py-2 text-[11px] leading-4 text-[#8290a3]">
                        Preferensi tersimpan sementara di tampilan demo.
                    </p>
                </section>

                <!-- KEAMANAN AKUN -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <CustomerIcon name="user" :size="18" class="text-[#0b3c6f]"/>
                        <div>
                            <h2 class="text-sm font-bold text-[#172033]">Keamanan akun</h2>
                            <p class="mt-0.5 text-xs text-[#66758a]">Kelola akses dan keamanan akun.</p>
                        </div>
                    </div>

                    <button type="button" class="mt-4 flex w-full items-center justify-between gap-3 rounded-lg border border-[#e5eaf1] px-3.5 py-3 text-left transition hover:bg-[#f8fafc]" @click="securityOpen = !securityOpen">
                        <span>
                            <span class="block text-sm font-semibold text-[#334155]">Ubah kata sandi</span>
                            <span class="mt-0.5 block text-xs text-[#8290a3]">Perbarui kata sandi akunmu.</span>
                        </span>
                        <CustomerIcon name="chevron-down" :size="17" class="text-[#66758a] transition" :class="securityOpen ? 'rotate-180' : ''"/>
                    </button>

                    <form v-if="securityOpen" class="mt-3 space-y-3 rounded-lg bg-[#f8fafc] p-3.5" @submit.prevent="savePasswordDemo">
                        <label class="block text-xs font-medium text-[#475569]">
                            Kata sandi saat ini
                            <input v-model="passwordForm.current" type="password" autocomplete="current-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm outline-none focus:border-[#0b3c6f]" placeholder="Kata sandi saat ini">
                        </label>

                        <label class="block text-xs font-medium text-[#475569]">
                            Kata sandi baru
                            <input v-model="passwordForm.next" type="password" autocomplete="new-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm outline-none focus:border-[#0b3c6f]" placeholder="Kata sandi baru">
                        </label>

                        <label class="block text-xs font-medium text-[#475569]">
                            Konfirmasi kata sandi
                            <input v-model="passwordForm.confirmation" type="password" autocomplete="new-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm outline-none focus:border-[#0b3c6f]" placeholder="Ulangi kata sandi baru">
                        </label>

                        <button type="submit" class="h-10 w-full rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white transition hover:bg-[#164d80]">
                            Simpan perubahan demo
                        </button>

                        <p v-if="passwordMessage" class="text-xs leading-5 text-amber-700">{{ passwordMessage }}</p>
                    </form>
                </section>

                <!-- BANTUAN DAN INFORMASI -->
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex items-center gap-2">
                        <CustomerIcon name="help-circle" :size="18" class="text-[#0b3c6f]"/>
                        <div>
                            <h2 class="text-sm font-bold text-[#172033]">Bantuan dan informasi</h2>
                            <p class="mt-0.5 text-xs text-[#66758a]">Informasi penggunaan layanan.</p>
                        </div>
                    </div>

                    <button type="button" class="mt-4 flex w-full items-center justify-between rounded-lg px-1 py-2 text-left text-sm font-semibold text-[#334155] transition hover:text-[#0b3c6f]" @click="helpOpen = !helpOpen">
                        <span>Pusat bantuan Foodcourt UNESA</span>
                        <CustomerIcon name="chevron-down" :size="16" :class="helpOpen ? 'rotate-180' : ''"/>
                    </button>

                    <p v-if="helpOpen" class="rounded-lg bg-[#f5f7fa] px-3 py-3 text-xs leading-5 text-[#66758a]">
                        Untuk kendala pemesanan, pembayaran, atau data akun, hubungi pengelola Foodcourt UNESA melalui kanal bantuan kampus.
                    </p>

                    <div class="mt-2 border-t border-[#edf1f6] pt-2">
                        <div class="flex items-center justify-between gap-3 py-2 text-sm">
                            <span class="text-[#475569]">Syarat penggunaan</span>
                            <span class="text-xs text-[#94a3b8]">Informasi layanan</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-2 text-sm">
                            <span class="text-[#475569]">Kebijakan privasi</span>
                            <span class="text-xs text-[#94a3b8]">Perlindungan data</span>
                        </div>
                    </div>
                </section>

                <!-- LOGOUT -->
                <button type="button" class="flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-rose-200 bg-white px-4 text-sm font-semibold text-rose-600 transition hover:bg-rose-50" @click="router.post('/keluar')">
                    <CustomerIcon name="logout" :size="17"/> Keluar dari akun
                </button>
            </aside>
        </div>
    </div>
</template>