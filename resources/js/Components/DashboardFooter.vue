<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const LOCATION_STORAGE_KEY = 'foodcourt_selected_area'

const page = usePage()
const currentUrl = computed(() => page.url || '')

const dashboardHref = computed(() => {
    if (currentUrl.value.startsWith('/admin')) {
        return '/admin/dashboard'
    }
    if (currentUrl.value.startsWith('/stan')) {
        return '/stan/dashboard'
    }
    return '/mahasiswa/home'
})

const locations = [
    {
        id: 'pusat',
        name: 'Foodcourt Pusat',
        shortLabel: 'Gedung Serbaguna Lt. 1',
        addressLines: [
            'Kampus UNESA 1, Food Court Baseball Unesa,',
            'Jl. Ketintang,',
            'Ketintang, Kec. Gayungan, Surabaya, Jawa Timur 60231',
        ],
        hours: '07.00 – 17.00 WIB',
        facilities: 'Meja 01–20 · QRIS Center · Area Dine-in Indoor',
    },
    {
        id: 'timur',
        name: 'Foodcourt Teknik',
        shortLabel: 'Koridor Fakultas Teknik',
        addressLines: [
            'Kampus UNESA Ketintang, Sayap Timur,',
            'Jl. Ketintang Barat, Ketintang,',
            'Gayungan, Surabaya, Jawa Timur 60231',
        ],
        hours: '07.30 – 16.30 WIB',
        facilities: 'Meja 21–35 · Takeaway Express · Semi-Outdoor',
    },
]

const selectedLocationId = ref('pusat')
const activeModal = ref(null) // 'privacy' | 'terms' | 'guide' | 'report' | null
const reportCategory = ref('Kendala Pembayaran QRIS')
const reportMessage = ref('')
const reportSubmitted = ref(false)

const selectedLocation = computed(
    () => locations.find(loc => loc.id === selectedLocationId.value) || locations[0]
)

function selectLocation(id) {
    selectedLocationId.value = id
    try {
        window.localStorage.setItem(LOCATION_STORAGE_KEY, id)
    } catch {
        // Abaikan jika localStorage tidak tersedia.
    }
}

function openModal(type, category = null) {
    if (category) {
        reportCategory.value = category
    }
    reportSubmitted.value = false
    activeModal.value = type
}

function closeModal() {
    activeModal.value = null
    reportSubmitted.value = false
}

function submitReport() {
    if (!reportMessage.value.trim()) {
        return
    }
    reportSubmitted.value = true
    reportMessage.value = ''
}

function handleEscape(event) {
    if (event.key === 'Escape') {
        closeModal()
    }
}

onMounted(() => {
    try {
        const saved = window.localStorage.getItem(LOCATION_STORAGE_KEY)
        if (saved && locations.some(loc => loc.id === saved)) {
            selectedLocationId.value = saved
        }
    } catch {
        // Abaikan jika localStorage tidak tersedia.
    }
    document.addEventListener('keydown', handleEscape)
})

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleEscape)
})
</script>

<template>
    <footer class="mt-10 w-full shrink-0 bg-[#082d54] text-white print:hidden">
        <!-- Bagian Atas: Brand Bar + Grid 4 Kolom -->
        <div class="bg-[#0b3c6f]">
            <div class="mx-auto w-full max-w-7xl px-6 pt-9 pb-8 sm:px-10 lg:px-12">
            <div class="flex flex-col gap-3 border-b border-white/10 pb-7 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center sm:h-14 sm:w-14">
                        <img src="/images/unesa.webp" alt="Logo Universitas Negeri Surabaya" class="h-full w-full object-contain" />
                    </div>
                    <div class="min-w-0 leading-tight">
                        <span class="block whitespace-nowrap text-[15px] font-extrabold leading-tight tracking-wide text-white sm:text-[20px]">
                            FOODCOURT UNESA
                        </span>
                        <span class="mt-1 block text-[11px] font-medium text-[#d7e2ef]">
                            Sistem Manajemen Kuliner Kampus Terpadu
                        </span>
                    </div>
                </div>

                <span class="text-xs font-extrabold tracking-wide text-white sm:text-sm">
                    #KulinerKampusUNESA
                </span>
            </div>

            <!-- Grid 4 Kolom Utama -->
            <div class="mt-8 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-12">
                <!-- Kolom 1: Lokasi & Call Center -->
                <div class="lg:col-span-4">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-white">
                        Lokasi &amp; Call Center
                    </h3>
                    <div class="mt-3.5 space-y-1 text-xs leading-relaxed text-[#d7e2ef]">
                        <p v-for="line in selectedLocation.addressLines" :key="line">{{ line }}</p>
                    </div>

                    <ul class="mt-4 space-y-2.5 text-xs text-[#d7e2ef]">
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="20" height="16" x="2" y="4" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg>
                            </span>
                            <a href="mailto:unesafoodcourt@gmail.com" class="font-medium transition hover:text-white">
                                unesafoodcourt@gmail.com
                            </a>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                            </span>
                            <a href="tel:+6281331033055" class="font-medium transition hover:text-white">
                                +62 813-3103-3055
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Kolom 2: Navigasi -->
                <div class="lg:col-span-2">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-white">
                        Navigasi
                    </h3>
                    <ul class="mt-3.5 space-y-2.5 text-xs text-[#d7e2ef]">
                        <li>
                            <Link :href="dashboardHref" class="transition hover:text-white">
                                Beranda Dashboard
                            </Link>
                        </li>
                        <li>
                            <button type="button" class="transition hover:text-white" @click="openModal('guide')">
                                Panduan Sistem
                            </button>
                        </li>
                        <li>
                            <button type="button" class="transition hover:text-white" @click="openModal('terms')">
                                Syarat Penggunaan
                            </button>
                        </li>
                        <li>
                            <button type="button" class="transition hover:text-white" @click="openModal('privacy')">
                                Kebijakan Privasi
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Kolom 3: Layanan Sistem -->
                <div class="lg:col-span-2">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-white">
                        Layanan Kami
                    </h3>
                    <ul class="mt-3.5 space-y-2.5 text-xs text-[#d7e2ef]">
                        <li>
                            <button type="button" class="text-left transition hover:text-white" @click="openModal('guide')">
                                Pesan via Online
                            </button>
                        </li>
                        <li>
                            <button type="button" class="text-left transition hover:text-white" @click="openModal('guide')">
                                Pembayaran QRIS
                            </button>
                        </li>
                        <li>
                            <button type="button" class="text-left transition hover:text-white" @click="openModal('guide')">
                                Pantau Status Pesanan
                            </button>
                        </li>
                        <li>
                            <button type="button" class="text-left transition hover:text-white" @click="openModal('report', 'Saran & Masukan Pengelola')">
                                Kemitraan Stan Kampus
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Kolom 4: Hubungi Pengelola + Ikon Kontak -->
                <div class="lg:col-span-4">
                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-white">
                        Laporkan Kendala / Hubungi Pengelola
                    </h3>
                    <p class="mt-3 text-xs leading-relaxed text-[#d7e2ef]">
                        Mengalami kendala pembayaran QRIS atau pesanan? Segera hubungi pengelola.
                    </p>

                    <!-- Ikon Kontak & Tagar -->
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <a
                                href="mailto:unesafoodcourt@gmail.com"
                                title="Email Pengelola"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white hover:text-[#0b3c6f]"
                                aria-label="Email Pengelola"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="20" height="16" x="2" y="4" rx="2" />
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                </svg>
                            </a>
                            <a
                                href="tel:+6281331033055"
                                title="Telepon Pengelola"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white hover:text-[#0b3c6f]"
                                aria-label="Telepon Pengelola"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>

        <!-- Bar Bawah Lebih Gelap (Two-Tone Split, menerus sampai bawah) -->
        <div class="border-t border-white/10 bg-[#082d54]">
            <div class="mx-auto w-full max-w-7xl px-6 pt-4 pb-5 text-[11px] text-[#c7d7eb] sm:px-10 lg:px-12">
                <div class="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                    <button type="button" class="transition hover:text-white" @click="openModal('terms')">
                        Syarat Penggunaan
                    </button>
                    <button type="button" class="transition hover:text-white" @click="openModal('privacy')">
                        Kebijakan Privasi
                    </button>
                </div>
                <p class="mt-4 text-left">&copy; 2026 SIMAFO. Sistem Manajemen Foodcourt</p>
            </div>
        </div>

        <!-- Modal Ringan (Privasi, Ketentuan, Panduan, Laporan Kendala) -->
        <div
            v-if="activeModal"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-[#0b1c30]/60 p-4 backdrop-blur-[1px]"
            @click.self="closeModal"
        >
            <div class="flex max-h-[82vh] w-full max-w-lg flex-col rounded-2xl bg-white p-6 text-[#0b1c30] shadow-2xl">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-[#e3e8ef] pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-[#0b3c6f]">
                            <template v-if="activeModal === 'privacy'">Kebijakan Privasi</template>
                            <template v-else-if="activeModal === 'terms'">Syarat Penggunaan</template>
                            <template v-else-if="activeModal === 'guide'">Panduan Sistem Foodcourt</template>
                            <template v-else>Laporkan Kendala / Hubungi Pengelola</template>
                        </h3>
                        <p class="mt-0.5 text-xs text-[#6b7a8f]">
                            <template v-if="activeModal === 'privacy'">Perlindungan data</template>
                            <template v-else-if="activeModal === 'terms'">Informasi layanan</template>
                            <template v-else>{{ selectedLocation.name }} · {{ selectedLocation.facilities }}</template>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-[#6b7a8f] transition hover:bg-[#f1f5f9] hover:text-[#0b1c30]"
                        aria-label="Tutup"
                        @click="closeModal"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                    </button>
                </div>

                <div class="mt-4 overflow-y-auto pr-1">
                    <div v-if="activeModal === 'privacy'" class="rounded-xl bg-[#f5f7fa] p-4 text-xs leading-relaxed text-[#66758a]">
                        <p class="font-semibold text-[#111827]">Perlindungan Data Pribadi Mahasiswa</p>
                        <ul class="mt-2.5 list-disc space-y-2 pl-4">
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

                    <div v-else-if="activeModal === 'terms'" class="rounded-xl bg-[#f5f7fa] p-4 text-xs leading-relaxed text-[#66758a]">
                        <p class="font-semibold text-[#111827]">Ketentuan Penggunaan Layanan Foodcourt UNESA</p>
                        <ul class="mt-2.5 list-disc space-y-2 pl-4">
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

                    <div v-else-if="activeModal === 'guide'" class="space-y-2.5 text-xs leading-relaxed text-[#475569]">
                        <p><strong class="text-[#0b3c6f]">Mahasiswa:</strong> Pilih area foodcourt, jelajahi menu stan, lakukan checkout QRIS, dan pantau status pesanan hingga siap diambil.</p>
                        <p><strong class="text-[#0b3c6f]">Stan / Tenant:</strong> Kelola ketersediaan menu, terima pesanan masuk, dan perbarui status antrean secara real-time.</p>
                        <p><strong class="text-[#0b3c6f]">Admin:</strong> Pantau seluruh pesanan, kelola tenant, meja QR, pengumuman, dan unduh laporan foodcourt.</p>
                    </div>

                    <div v-else>
                        <div v-if="reportSubmitted" class="rounded-xl bg-[#e8f7ef] p-4 text-xs text-[#12a05c]">
                            <p class="font-bold">Laporan tercatat!</p>
                            <p class="mt-1">Tim pengelola {{ selectedLocation.name }} akan menindaklanjuti kendala Anda. Kontak langsung: +62 813-3103-3055 atau unesafoodcourt@gmail.com.</p>
                        </div>
                        <form v-else class="space-y-3" @submit.prevent="submitReport">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-[#0b1c30]">Kategori Kendala</label>
                                <select
                                    v-model="reportCategory"
                                    class="w-full rounded-xl border border-[#e3e8ef] bg-white px-3 py-2 text-xs text-[#0b1c30] outline-none focus:border-[#0b3c6f]"
                                >
                                    <option>Kendala Pembayaran QRIS</option>
                                    <option>Pesanan Terlambat / Salah Menu</option>
                                    <option>Masalah Teknis Akun / Stan</option>
                                    <option>Saran &amp; Masukan Pengelola</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-bold text-[#0b1c30]">Detail Kendala</label>
                                <textarea
                                    v-model="reportMessage"
                                    rows="3"
                                    required
                                    placeholder="Tuliskan nomor pesanan, nama stan, atau kendala yang dialami..."
                                    class="w-full rounded-xl border border-[#e3e8ef] bg-white px-3 py-2 text-xs text-[#0b1c30] outline-none focus:border-[#0b3c6f]"
                                ></textarea>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-1">
                                <button
                                    type="button"
                                    class="rounded-xl border border-[#e3e8ef] px-4 py-2 text-xs font-bold text-[#6b7a8f] transition hover:bg-[#f7f9fb]"
                                    @click="closeModal"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="rounded-xl bg-[#0b3c6f] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#00294f]"
                                >
                                    Kirim ke Pengelola
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</template>
