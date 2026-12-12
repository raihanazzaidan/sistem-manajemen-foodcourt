<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { imageUrl, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const page = usePage()
const user = computed(() => page.props.auth?.user || {})
const stan = ref(props.stan ? { ...props.stan } : null)

const activeTab = ref('profil')
const form = ref({
    nama_stan: props.stan?.nama_stan || '',
    deskripsi: props.stan?.deskripsi || '',
    kategori: props.stan?.kategori || 'makanan berat',
    bank_name: props.stan?.bank_name || '',
    bank_account_name: props.stan?.bank_account_name || '',
    bank_account_number: props.stan?.bank_account_number || '',
})

const selectedLogo = ref(null)
const fileInput = ref(null)
const saving = ref(false)
const savingOps = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const previewUrl = ref('')

const ops = ref({
    is_open: true,
    jam_buka: '07:00',
    jam_tutup: '17:00',
    hari_buka: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum'],
    estimasi_siap: '10-15 mnt',
    layanan_takeaway: true,
    layanan_dinein: true,
    suara_notif: true,
    catatan_pembeli: '',
})

const storageKey = computed(() => `tenant_store_ops_${stan.value?.id || 'guest'}`)

const tabs = [
    { id: 'profil', label: 'Profil Toko' },
    { id: 'rekening', label: 'Rekening' },
    { id: 'operasional', label: 'Operasional' },
    { id: 'notifikasi', label: 'Pesanan & Suara' },
    { id: 'akun', label: 'Akun Pengelola' },
]

const categories = [
    { label: 'Makanan Berat', value: 'makanan berat' },
    { label: 'Makanan Ringan', value: 'makanan ringan' },
    { label: 'Minuman', value: 'minuman' },
]

const daysList = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']
const prepOptions = ['5-10 mnt', '10-15 mnt', '15-20 mnt', '20-30 mnt']

watch(selectedLogo, file => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = file ? URL.createObjectURL(file) : ''
})

onBeforeUnmount(() => previewUrl.value && URL.revokeObjectURL(previewUrl.value))

onMounted(() => {
    try {
        const saved = localStorage.getItem(storageKey.value)
        if (saved) ops.value = { ...ops.value, ...JSON.parse(saved) }
    } catch {
        // Abaikan jika localStorage tidak tersedia
    }
})

function onLogoChange(event) {
    selectedLogo.value = event.target.files?.[0] || null
}

function toggleDay(day) {
    if (ops.value.hari_buka.includes(day)) {
        if (ops.value.hari_buka.length > 1) ops.value.hari_buka = ops.value.hari_buka.filter(d => d !== day)
    } else {
        ops.value.hari_buka.push(day)
    }
}

function saveOpsSettings() {
    savingOps.value = true
    errorMessage.value = ''
    successMessage.value = ''
    try {
        localStorage.setItem(storageKey.value, JSON.stringify(ops.value))
        successMessage.value = 'Pengaturan operasional & notifikasi toko disimpan.'
    } catch {
        errorMessage.value = 'Gagal menyimpan pengaturan lokal.'
    } finally {
        savingOps.value = false
    }
}

function testNotificationSound() {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext
        if (!AudioCtx) return
        const ctx = new AudioCtx()
        const now = ctx.currentTime
        ;[880, 1174.66].forEach((freq, idx) => {
            const osc = ctx.createOscillator()
            const gain = ctx.createGain()
            osc.type = 'sine'
            osc.frequency.setValueAtTime(freq, now + idx * 0.12)
            gain.gain.setValueAtTime(0.08, now + idx * 0.12)
            gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.12 + 0.25)
            osc.connect(gain)
            gain.connect(ctx.destination)
            osc.start(now + idx * 0.12)
            osc.stop(now + idx * 0.12 + 0.25)
        })
    } catch {
        
    }
}

async function saveProfile() {
    errorMessage.value = ''
    successMessage.value = ''

    if (!stan.value?.id) { errorMessage.value = 'Data stan belum tersedia untuk akun ini.'; return }
    if (!form.value.nama_stan.trim()) { errorMessage.value = 'Nama stan wajib diisi.'; return }
    if (!categories.some(c => c.value === form.value.kategori)) { errorMessage.value = 'Kategori stan tidak valid.'; return }
    if (selectedLogo.value && selectedLogo.value.size > 2 * 1024 * 1024) { errorMessage.value = 'Ukuran logo maksimal 2 MB.'; return }

    const bankFields = [form.value.bank_name, form.value.bank_account_name, form.value.bank_account_number].map(value => String(value || '').trim())
    if (bankFields.some(Boolean) && bankFields.some(value => !value)) {
        errorMessage.value = 'Lengkapi nama bank, nama pemilik rekening, dan nomor rekening.'
        activeTab.value = 'rekening'
        return
    }

    saving.value = true
    try {
        const body = new FormData()
        body.append('_method', 'PUT')
        body.append('nama_stan', form.value.nama_stan.trim())
        body.append('deskripsi', form.value.deskripsi.trim())
        body.append('kategori', form.value.kategori)
        body.append('bank_name', bankFields[0])
        body.append('bank_account_name', bankFields[1])
        body.append('bank_account_number', bankFields[2])
        if (selectedLogo.value) body.append('logo', selectedLogo.value)

        const payload = await tenantRequest(`/api/stan/${stan.value.id}`, { method: 'POST', body })
        stan.value = payload.data || stan.value
        form.value.nama_stan = stan.value.nama_stan || form.value.nama_stan
        form.value.deskripsi = stan.value.deskripsi || ''
        form.value.kategori = stan.value.kategori || form.value.kategori
        form.value.bank_name = stan.value.bank_name || ''
        form.value.bank_account_name = stan.value.bank_account_name || ''
        form.value.bank_account_number = stan.value.bank_account_number || ''
        selectedLogo.value = null
        if (fileInput.value) fileInput.value.value = ''
        successMessage.value = payload.message || 'Profil stan berhasil diperbarui.'
    } catch (error) {
        errorMessage.value = error.message || 'Profil stan gagal diperbarui.'
    } finally {
        saving.value = false
    }
}

</script>

<template>
    <Head title="Pengaturan Toko" />

    <div class="w-full space-y-5 sm:space-y-6">
        <section>
            <h2 class="text-xl font-bold tracking-tight text-[#111827] sm:text-2xl">Pengaturan Toko</h2>
            <p class="mt-1 text-xs text-[#64748b] sm:text-sm">Kelola profil, rekening, dan operasional stan.</p>
        </section>

        <div v-if="!stan" class="rounded-xl border border-[#fde68a] bg-[#fffbeb] px-4 py-3 text-xs text-[#b45309] sm:text-sm">
            Akun ini belum memiliki stan yang terhubung. Hubungi administrator untuk mengaktifkan toko.
        </div>
        <div v-if="successMessage" class="flex items-center justify-between gap-2 rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3 text-xs text-[#15803d] sm:text-sm">
            <p>{{ successMessage }}</p>
            <button type="button" @click="successMessage = ''" class="px-1 font-bold">✕</button>
        </div>
        <div v-if="errorMessage" class="rounded-xl border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-xs text-[#b91c1c] sm:text-sm">
            {{ errorMessage }}
        </div>

        <!-- Kartu Status Toko / GrabMerchant -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-3.5">
                    <div class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-xl border border-[#dce4ee] bg-[#edf3fa] text-lg font-bold text-[#0b3c6f] sm:h-16 sm:w-16">
                        <img v-if="previewUrl" :src="previewUrl" alt="Pratinjau logo" class="h-full w-full object-cover">
                        <img v-else-if="stan?.logo" :src="imageUrl(stan.logo)" alt="Logo stan" class="h-full w-full object-cover">
                        <span v-else>{{ (form.nama_stan || 'S').trim().slice(0, 1).toUpperCase() }}</span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="truncate text-base font-bold text-[#111827] sm:text-lg">{{ form.nama_stan || 'Nama Stan' }}</h3>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="stan?.status === 'aktif' ? 'bg-[#ecfdf5] text-[#15803d]' : 'bg-[#fffbeb] text-[#b45309]'"
                            >
                                {{ stan?.status === 'aktif' ? 'Terverifikasi' : 'Menunggu Aktivasi' }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-[#64748b] sm:text-sm">
                            {{ ops.is_open ? `Buka • ${ops.jam_buka}–${ops.jam_tutup}` : 'Tutup Sementara' }} • Estimasi {{ ops.estimasi_siap }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-xl bg-[#f5f7fa] px-4 py-2.5 sm:justify-end">
                    <div>
                        <p class="text-xs font-bold text-[#111827] sm:text-sm">{{ ops.is_open ? 'Toko Buka' : 'Toko Tutup' }}</p>
                        <p class="text-[11px] text-[#64748b]">{{ ops.is_open ? 'Menerima pesanan' : 'Jeda sementara' }}</p>
                    </div>
                    <button
                        type="button"
                        @click="ops.is_open = !ops.is_open; saveOpsSettings()"
                        class="relative h-6 w-11 shrink-0 rounded-full transition-colors"
                        :class="ops.is_open ? 'bg-[#15803d]' : 'bg-[#cbd5e1]'"
                        aria-label="Ubah status buka tutup toko"
                    >
                        <span
                            class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform"
                            :class="ops.is_open ? 'translate-x-5' : 'translate-x-0'"
                        ></span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Baris Tab Tunggal -->
        <div class="flex flex-nowrap gap-2 overflow-x-auto pb-0.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                @click="activeTab = tab.id"
                class="h-9 shrink-0 rounded-full px-4 text-xs font-semibold transition sm:text-sm"
                :class="activeTab === tab.id ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569] hover:bg-[#f8fafc]'"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- Profil Toko -->
        <section v-if="activeTab === 'profil'" class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <form class="space-y-4" @submit.prevent="saveProfile">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f6] pb-4">
                    <div>
                        <h3 class="text-base font-bold text-[#111827] sm:text-lg">Identitas & Tampilan Stan</h3>
                        <p class="mt-0.5 text-xs text-[#64748b] sm:text-sm">Informasi ini tampil di katalog pembeli Foodcourt UNESA.</p>
                    </div>
                    <label class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#edf3fa] px-4 text-xs font-semibold text-[#0b3c6f] hover:bg-[#dce8f6] sm:text-sm">
                        <span>Ubah Logo</span>
                        <input ref="fileInput" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="onLogoChange">
                    </label>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Nama stan</label>
                    <input
                        v-model="form.nama_stan"
                        type="text"
                        placeholder="Contoh: Warung Mbak Sari"
                        class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none focus:border-[#0b3c6f]"
                    >
                </div>

                <div>
                    <div class="mb-1.5 flex justify-between">
                        <label class="text-xs font-semibold text-[#334155] sm:text-sm">Deskripsi singkat</label>
                        <span class="text-xs text-[#94a3b8]">{{ form.deskripsi.length }}/255</span>
                    </div>
                    <textarea
                        v-model="form.deskripsi"
                        rows="3"
                        maxlength="255"
                        placeholder="Ceritakan menu andalan atau keunggulan stan..."
                        class="w-full rounded-lg border border-[#dce4ee] p-3.5 text-sm outline-none focus:border-[#0b3c6f]"
                    ></textarea>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Kategori stan</label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <button
                            v-for="cat in categories"
                            :key="cat.value"
                            type="button"
                            @click="form.kategori = cat.value"
                            class="h-10 rounded-lg border text-xs font-semibold transition sm:text-sm"
                            :class="form.kategori === cat.value ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] bg-white text-[#475569]'"
                        >
                            {{ cat.label }}
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#edf1f6] pt-4">
                    <p class="text-xs text-[#64748b]">Status aktivasi stan dikelola oleh administrator.</p>
                    <button
                        type="submit"
                        :disabled="saving || !stan"
                        class="h-10 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50 sm:w-auto"
                    >
                        {{ saving ? 'Menyimpan...' : 'Simpan Profil' }}
                    </button>
                </div>
            </form>
        </section>

        <!-- Rekening pencairan: menggunakan field StanController yang sudah tersedia -->
        <section v-if="activeTab === 'rekening'" class="space-y-4 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#edf1f6] pb-4">
                <div>
                    <h3 class="text-base font-bold text-[#111827] sm:text-lg">Rekening Pencairan</h3>
                    <p class="mt-1 text-xs text-[#64748b]">Rekening ini digunakan untuk pengajuan pencairan pendapatan.</p>
                </div>
                <span
                    class="rounded-full px-3 py-1 text-[11px] font-semibold"
                    :class="{
                        'bg-slate-100 text-slate-700': !stan?.bank_account_status || stan.bank_account_status === 'belum_diisi',
                        'bg-amber-50 text-amber-700': stan?.bank_account_status === 'menunggu',
                        'bg-emerald-50 text-emerald-700': stan?.bank_account_status === 'terverifikasi',
                        'bg-rose-50 text-rose-700': stan?.bank_account_status === 'revisi',
                    }"
                >
                    {{ stan?.bank_account_status === 'terverifikasi' ? 'Terverifikasi' : stan?.bank_account_status === 'menunggu' ? 'Menunggu verifikasi' : stan?.bank_account_status === 'revisi' ? 'Perlu diperbaiki' : 'Belum diisi' }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block text-xs font-semibold text-[#334155] sm:text-sm">
                    Nama Bank / E-Wallet
                    <input v-model="form.bank_name" type="text" maxlength="100" placeholder="Contoh: BRI, BCA, Mandiri" class="mt-1.5 h-11 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none transition focus:border-[#0b3c6f]">
                </label>
                <label class="block text-xs font-semibold text-[#334155] sm:text-sm">
                    Nama Pemilik Rekening
                    <input v-model="form.bank_account_name" type="text" maxlength="255" placeholder="Sesuai nama pemilik rekening" class="mt-1.5 h-11 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none transition focus:border-[#0b3c6f]">
                </label>
                <label class="block text-xs font-semibold text-[#334155] sm:col-span-2 sm:text-sm">
                    Nomor Rekening
                    <input v-model="form.bank_account_number" type="text" inputmode="numeric" maxlength="50" placeholder="Masukkan nomor rekening" class="mt-1.5 h-11 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none transition focus:border-[#0b3c6f]">
                </label>
            </div>

            <div v-if="stan?.bank_account_note" class="rounded-lg border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs leading-5 text-rose-700">
                <span class="font-semibold">Catatan admin:</span> {{ stan.bank_account_note }}
            </div>
            <div class="rounded-lg bg-[#f5f7fa] px-3.5 py-3 text-xs leading-5 text-[#64748b]">
                Perubahan data rekening akan dikirim untuk diverifikasi oleh administrator. Pastikan nama pemilik dan nomor rekening sudah benar.
            </div>

            <div class="flex justify-end border-t border-[#edf1f6] pt-4">
                <button type="button" @click="saveProfile" :disabled="saving || !stan" class="h-10 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50 sm:w-auto">
                    {{ saving ? 'Menyimpan...' : 'Simpan Rekening' }}
                </button>
            </div>
        </section>

        <!-- Operasional -->
        <section v-if="activeTab === 'operasional'" class="space-y-4 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div>
                <h3 class="text-base font-bold text-[#111827] sm:text-lg">Jadwal & Layanan Stan</h3>
                <p class="mt-0.5 text-xs text-[#64748b] sm:text-sm">Atur jam buka, estimasi masak, dan tipe pesanan yang diterima.</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Jam Buka</label>
                    <input v-model="ops.jam_buka" type="time" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Jam Tutup</label>
                    <input v-model="ops.jam_tutup" type="time" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]">
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Hari Operasional</label>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="day in daysList"
                        :key="day"
                        type="button"
                        @click="toggleDay(day)"
                        class="h-9 min-w-[48px] rounded-lg border px-3 text-xs font-semibold transition sm:text-sm"
                        :class="ops.hari_buka.includes(day) ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#64748b]'"
                    >
                        {{ day }}
                    </button>
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Estimasi Waktu Persiapan</label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <button
                        v-for="prep in prepOptions"
                        :key="prep"
                        type="button"
                        @click="ops.estimasi_siap = prep"
                        class="h-9 rounded-lg border text-xs font-semibold sm:text-sm"
                        :class="ops.estimasi_siap === prep ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#475569]'"
                    >
                        {{ prep }}
                    </button>
                </div>
            </div>

            <div class="space-y-2.5 border-t border-[#edf1f6] pt-4">
                <label class="flex items-center justify-between rounded-xl border border-[#dce4ee] px-4 py-3">
                    <div>
                        <p class="text-xs font-semibold text-[#111827] sm:text-sm">Layanan Take-Away (Ambil Sendiri)</p>
                        <p class="text-xs text-[#64748b]">Pembeli mengambil pesanan langsung di konter stan.</p>
                    </div>
                    <input v-model="ops.layanan_takeaway" type="checkbox" class="h-4 w-4 accent-[#0b3c6f]">
                </label>
                <label class="flex items-center justify-between rounded-xl border border-[#dce4ee] px-4 py-3">
                    <div>
                        <p class="text-xs font-semibold text-[#111827] sm:text-sm">Layanan Dine-In (Makan di Tempat)</p>
                        <p class="text-xs text-[#64748b]">Mendukung pemesanan dengan nomor meja foodcourt.</p>
                    </div>
                    <input v-model="ops.layanan_dinein" type="checkbox" class="h-4 w-4 accent-[#0b3c6f]">
                </label>
            </div>

            <div class="flex justify-end border-t border-[#edf1f6] pt-4">
                <button type="button" @click="saveOpsSettings" :disabled="savingOps" class="h-10 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white transition hover:bg-[#164d80] sm:w-auto">
                    Simpan Operasional
                </button>
            </div>
        </section>

        <!-- Pesanan & Suara -->
        <section v-if="activeTab === 'notifikasi'" class="space-y-4 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div>
                <h3 class="text-base font-bold text-[#111827] sm:text-lg">Notifikasi & Preferensi Pesanan</h3>
                <p class="mt-0.5 text-xs text-[#64748b] sm:text-sm">Atur suara peringatan saat ada pesanan baru masuk.</p>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl border border-[#dce4ee] p-4">
                <div>
                    <p class="text-xs font-semibold text-[#111827] sm:text-sm">Suara Peringatan Pesanan Masuk</p>
                    <p class="text-xs text-[#64748b]">Bunyikan nada pengingat ketika antrean baru masuk.</p>
                </div>
                <div class="flex items-center gap-3">
                    <button type="button" @click="testNotificationSound" class="h-8 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f8fafc]">Tes Suara</button>
                    <input v-model="ops.suara_notif" type="checkbox" class="h-4 w-4 accent-[#0b3c6f]">
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Catatan Standar untuk Pembeli</label>
                <textarea
                    v-model="ops.catatan_pembeli"
                    rows="2"
                    placeholder="Contoh: Mohon tulis level pedas atau tanpa sayur pada kolom catatan."
                    class="w-full rounded-lg border border-[#dce4ee] p-3.5 text-sm outline-none focus:border-[#0b3c6f]"
                ></textarea>
            </div>

            <div class="flex justify-end border-t border-[#edf1f6] pt-4">
                <button type="button" @click="saveOpsSettings" class="h-10 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white transition hover:bg-[#164d80] sm:w-auto">
                    Simpan Preferensi
                </button>
            </div>
        </section>

        <!--  Akun Pengelola -->
        <section v-if="activeTab === 'akun'" class="space-y-4 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <h3 class="text-base font-bold text-[#111827] sm:text-lg">Akun Pengelola</h3>
            <div class="divide-y divide-[#edf1f6] text-xs sm:text-sm">
                <div class="flex items-center justify-between py-3">
                    <span class="text-[#64748b]">Nama</span>
                    <span class="font-semibold text-[#111827]">{{ user.name || '-' }}</span>
                </div>
                <div class="flex items-center justify-between py-3">
                    <span class="text-[#64748b]">Email</span>
                    <span class="font-semibold text-[#111827]">{{ user.email || '-' }}</span>
                </div>
                <div class="flex items-center justify-between py-3">
                    <span class="text-[#64748b]">Status Stan</span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="stan?.status === 'aktif' ? 'bg-[#ecfdf5] text-[#15803d]' : 'bg-[#fffbeb] text-[#b45309]'">
                        {{ stan?.status === 'aktif' ? 'Aktif' : 'Menunggu Aktivasi' }}
                    </span>
                </div>
            </div>
        </section>
    </div>
</template>