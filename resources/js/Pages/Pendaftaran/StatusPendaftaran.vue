
<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'

const props = defineProps({
    application: { type: Object, default: null },
    searchKode: { type: String, default: '' },
    notFound: { type: Boolean, default: false },
})

const page = usePage()
const searchValue = ref(props.searchKode || '')
const searching = ref(false)

const categories = ['Makanan Berat', 'Makanan Ringan', 'Minuman']
const banks = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BTN', 'BSI', 'Bank lainnya']

const statusLabels = {
    terkirim: 'Pengajuan terkirim',
    menunggu: 'Sedang diperiksa',
    revisi: 'Perlu perbaikan',
    ditolak: 'Pengajuan ditolak',
    disetujui: 'Pengajuan disetujui',
}

const statusDescriptions = {
    terkirim: 'Pengajuan kamu sudah diterima sistem dan menunggu pemeriksaan administrator.',
    menunggu: 'Administrator sedang memeriksa informasi usaha dan dokumen yang kamu kirimkan.',
    revisi: 'Administrator meminta perbaikan pada beberapa informasi atau dokumen.',
    ditolak: 'Pengajuan belum dapat diterima. Periksa alasan penolakan dari administrator.',
    disetujui: 'Selamat! Pengajuan kamu telah disetujui. Akun tenant sudah dapat digunakan.',
}

const statusClass = computed(() => ({
    terkirim: 'border-blue-200 bg-blue-50 text-blue-700',
    menunggu: 'border-amber-200 bg-amber-50 text-amber-700',
    revisi: 'border-orange-200 bg-orange-50 text-orange-700',
    ditolak: 'border-rose-200 bg-rose-50 text-rose-700',
    disetujui: 'border-emerald-200 bg-emerald-50 text-emerald-700',
}[props.application?.status] || 'border-slate-200 bg-slate-100 text-slate-600'))

const bankStatusLabels = {
    belum_diisi: 'Belum diisi',
    menunggu: 'Menunggu verifikasi',
    terverifikasi: 'Terverifikasi',
    revisi: 'Perlu perbaikan',
}

const bankStatusClass = {
    belum_diisi: 'bg-slate-100 text-slate-600',
    menunggu: 'bg-amber-50 text-amber-700',
    terverifikasi: 'bg-emerald-50 text-emerald-700',
    revisi: 'bg-orange-50 text-orange-700',
}

const canRevise = computed(() =>
    props.application?.status === 'revisi' ||
    props.application?.bankStatus === 'revisi'
)

const flashSuccess = computed(() => page.props.flash?.success || '')
const documents = computed(() => props.application?.documents || [])

const revisionForm = useForm({
    stand_name: props.application?.businessName || '',
    category: props.application?.category || 'Makanan Berat',
    description: props.application?.description || '',
    logo: null,
    ktp_file: null,
    nib_file: null,
    bank_name: props.application?.bankName || '',
    bank_account_name: props.application?.bankAccountName || '',
    bank_account_number: props.application?.bankAccountNumber || '',
})

const logoInput = ref(null)
const ktpInput = ref(null)
const nibInput = ref(null)

function searchStatus() {
    const keyword = searchValue.value.trim()
    if (!keyword || searching.value) return

    searching.value = true

    const params = keyword.includes('@')
        ? { email: keyword }
        : { kode: keyword.toUpperCase() }

    router.get('/status-pendaftaran', params, {
        preserveState: false,
        preserveScroll: false,
        replace: true,
        onFinish: () => {
            searching.value = false
        },
    })
}

function fileSize(file) {
    if (!file) return ''
    return file.size >= 1024 * 1024
        ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
        : `${Math.max(1, Math.round(file.size / 1024))} KB`
}

function selectFile(field, event) {
    const file = event.target.files?.[0]
    if (!file) return

    const allowed = ['pdf', 'png', 'jpg', 'jpeg']
    const extension = file.name.split('.').pop()?.toLowerCase()

    revisionForm.clearErrors(field)

    if (!allowed.includes(extension)) {
        revisionForm.setError(field, 'Format file harus PDF, PNG, JPG, atau JPEG.')
        event.target.value = ''
        return
    }

    if (file.size > 2 * 1024 * 1024) {
        revisionForm.setError(field, 'Ukuran file maksimal 2 MB.')
        event.target.value = ''
        return
    }

    revisionForm[field] = file
}

function removeFile(field) {
    revisionForm[field] = null

    const inputs = {
        logo: logoInput,
        ktp_file: ktpInput,
        nib_file: nibInput,
    }

    if (inputs[field]?.value) inputs[field].value.value = ''
    revisionForm.clearErrors(field)
}

function submitRevision() {
    revisionForm.clearErrors()

    const application = props.application

    const hasBusinessChange =
        revisionForm.stand_name.trim() !== (application.businessName || '') ||
        revisionForm.category !== application.category ||
        revisionForm.description !== (application.description || '')

    const hasBankChange =
        revisionForm.bank_name !== (application.bankName || '') ||
        revisionForm.bank_account_name.trim() !== (application.bankAccountName || '') ||
        revisionForm.bank_account_number.trim() !== (application.bankAccountNumber || '')

    const hasFile = !!(
        revisionForm.logo ||
        revisionForm.ktp_file ||
        revisionForm.nib_file
    )

    if (!hasBusinessChange && !hasBankChange && !hasFile) {
        revisionForm.setError('revision', 'Lakukan perubahan data atau unggah dokumen pengganti sebelum mengirim revisi.')
        return
    }

    if (hasBankChange) {
        if (!revisionForm.bank_name || !revisionForm.bank_account_name.trim() || !revisionForm.bank_account_number.trim()) {
            revisionForm.setError('bank_name', 'Lengkapi seluruh informasi rekening jika ingin mengubah data rekening.')
            return
        }
    }

    revisionForm.post(`/daftar-stand/${encodeURIComponent(application.kodePendaftaran)}/perbarui`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            revisionForm.reset()
        },
    })
}

function maskAccount(number) {
    const value = String(number || '')
    if (!value) return '-'
    return `${'•'.repeat(Math.max(value.length - 4, 0))}${value.slice(-4)}`
}
</script>

<template>
    <Head title="Status Pendaftaran Tenant · Foodcourt UNESA"/>

    <main class="min-h-screen w-full bg-[#f3f6fa] text-[#172033]" style="font-family: Inter, Arial, sans-serif;">

        <!-- HEADER FULL WIDTH -->
        <header class="relative z-30 flex h-[76px] w-full shrink-0 items-center border-b border-[#e5eaf1] bg-white">
            <div class="flex w-full items-center justify-between gap-3 px-4 sm:px-7 lg:px-10">
        <Link href="/masuk" class="flex min-w-0 items-center gap-3">
                <img src="/images/unesa.webp" alt="Logo UNESA" class="h-12 w-12 shrink-0 object-contain sm:h-14 sm:w-14">
            <div class="min-w-0">
                <p class="truncate text-base font-extrabold tracking-wide text-[#0b3c6f] sm:text-lg">FOODCOURT UNESA</p>
                <p class="mt-1 text-xs font-semibold tracking-[0.16em] text-[#8a640e]">PORTAL TENANT</p>
            </div>
        </Link>

                <Link href="/masuk" class="shrink-0 rounded-lg border border-[#dce4ee] px-4 py-2 text-xs font-bold text-[#0b3c6f] transition hover:bg-[#edf3fa]">
                    Masuk
                </Link>
            </div>
        </header>

        <!-- CONTENT FULL WIDTH -->
        <div class="w-full px-4 py-6 sm:px-7 sm:py-7 lg:px-10 lg:py-8 xl:px-12">

            <!-- PAGE INTRO -->
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#8a640e]">Portal Pendaftaran</p>
                    <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#172033] sm:text-3xl">
                        Status Pendaftaran
                    </h1>
                </div>

                <Link href="/daftar-stand" class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] bg-white px-4 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]">
                    Daftar Tenant Baru
                    <span aria-hidden="true">→</span>
                </Link>
            </div>

            <!-- SUCCESS MESSAGE -->
            <div v-if="flashSuccess" role="status" class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs leading-5 text-emerald-800">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-bold">✓</span>
                <p>{{ flashSuccess }}</p>
            </div>

            <!-- SEARCH SECTION -->
            <section class="mb-6 rounded-xl border border-[#e1e7ef] bg-white p-4 shadow-sm sm:p-5">
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-[0.8fr_1.2fr] lg:items-center">
                    <div>
                        <h2 class="text-sm font-bold text-[#172033]">Cari status pendaftaran</h2>
                        <p class="mt-1 text-xs leading-5 text-[#66758a]">
                            Masukkan nomor pendaftaran atau email yang digunakan saat mendaftar.
                        </p>
                    </div>

                    <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="searchStatus">
                        <input
                            v-model="searchValue"
                            type="text"
                            autocomplete="off"
                            placeholder="Contoh: REG-2026-ABC123 atau email"
                            class="h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] bg-[#fafbfd] px-3.5 text-xs outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10 sm:flex-1 sm:text-sm"
                        >

                        <button
                            type="submit"
                            :disabled="!searchValue.trim() || searching"
                            class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 text-xs font-bold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span v-if="searching" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                            {{ searching ? 'Mencari...' : 'Periksa Status' }}
                        </button>
                    </form>
                </div>

                <div v-if="notFound" role="alert" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs leading-5 text-rose-700">
                    Data pendaftaran tidak ditemukan. Periksa kembali nomor pendaftaran atau email yang kamu masukkan.
                </div>
            </section>

            <!-- EMPTY STATE -->
            <section v-if="!application" class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-5 py-16 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#edf3fa] text-[#0b3c6f]">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-7 w-7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                    </svg>
                </div>

                <h2 class="mt-4 text-base font-bold text-[#172033]">Belum ada data pendaftaran</h2>
                <p class="mx-auto mt-2 max-w-md text-xs leading-6 text-[#66758a]">
                    Masukkan nomor pendaftaran atau email pada kolom pencarian untuk melihat perkembangan pengajuan tenant.
                </p>

                <Link href="/daftar-stand" class="mt-5 inline-flex h-10 items-center justify-center rounded-lg bg-[#0b3c6f] px-5 text-xs font-bold text-white transition hover:bg-[#164d80]">
                    Daftar sebagai Tenant
                </Link>
            </section>

            <!-- APPLICATION DETAIL -->
            <div v-else class="space-y-5">

                <!-- STATUS OVERVIEW -->
                <section class="overflow-hidden rounded-xl border border-[#e1e7ef] bg-white shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4 p-4 sm:p-6">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-[0.13em] text-[#8a640e]">
                                Nomor Pendaftaran
                            </p>

                            <h2 class="mt-1.5 break-all text-xl font-extrabold tracking-wide text-[#0b3c6f] sm:text-2xl">
                                {{ application.kodePendaftaran }}
                            </h2>

                            <p class="mt-2 text-xs text-[#66758a]">
                                {{ application.businessName }} · {{ application.owner }}
                            </p>
                        </div>

                        <span class="inline-flex shrink-0 items-center gap-2 rounded-full border px-3.5 py-2 text-[11px] font-bold" :class="statusClass">
                            <span class="h-2 w-2 rounded-full bg-current"></span>
                            {{ statusLabels[application.status] || application.status }}
                        </span>
                    </div>

                    <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-4 sm:px-6">
                        <p class="text-xs leading-6 text-[#475569]">
                            {{ statusDescriptions[application.status] || 'Status pendaftaran sedang diperbarui.' }}
                        </p>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="rounded-lg border border-[#e7edf4] bg-white p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">Tanggal Pengajuan</p>
                                <p class="mt-1.5 text-xs font-bold text-[#172033]">{{ application.createdAt }}</p>
                            </div>

                            <div class="rounded-lg border border-[#e7edf4] bg-white p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">Terakhir Diperbarui</p>
                                <p class="mt-1.5 text-xs font-bold text-[#172033]">{{ application.updatedAt }}</p>
                            </div>

                            <div class="rounded-lg border border-[#e7edf4] bg-white p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-[#94a3b8]">Status Rekening</p>
                                <span class="mt-1.5 inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold" :class="bankStatusClass[application.bankStatus] || bankStatusClass.belum_diisi">
                                    {{ bankStatusLabels[application.bankStatus] || application.bankStatus }}
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ADMIN NOTES -->
                <div v-if="application.note || application.bankNote" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <section v-if="application.note" class="rounded-xl border border-orange-200 bg-orange-50 p-4 sm:p-5">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-orange-700">!</span>
                            <h3 class="text-xs font-bold text-orange-900">Catatan Administrator</h3>
                        </div>
                        <p class="mt-3 text-xs leading-6 text-orange-800">{{ application.note }}</p>
                    </section>

                    <section v-if="application.bankNote" class="rounded-xl border border-amber-200 bg-amber-50 p-4 sm:p-5">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">!</span>
                            <h3 class="text-xs font-bold text-amber-900">Catatan Pemeriksaan Rekening</h3>
                        </div>
                        <p class="mt-3 text-xs leading-6 text-amber-800">{{ application.bankNote }}</p>
                    </section>
                </div>

                <!-- INFORMATION GRID -->
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">

                    <!-- BUSINESS INFORMATION -->
                    <section class="rounded-xl border border-[#e1e7ef] bg-white p-4 shadow-sm sm:p-5 lg:col-span-7">
                        <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] pb-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.13em] text-[#8a640e]">Informasi Pendaftaran</p>
                                <h3 class="mt-1 text-sm font-bold text-[#172033]">Data Pemilik dan Usaha</h3>
                            </div>
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21a8 8 0 0 0-16 0m8-10a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z"/>
                                </svg>
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Nama Pemilik</p>
                                <p class="mt-1.5 text-xs font-semibold text-[#172033]">{{ application.owner }}</p>
                            </div>

                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Nama Usaha</p>
                                <p class="mt-1.5 text-xs font-semibold text-[#172033]">{{ application.businessName }}</p>
                            </div>

                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Email</p>
                                <p class="mt-1.5 break-all text-xs font-semibold text-[#172033]">{{ application.email }}</p>
                            </div>

                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Nomor Telepon</p>
                                <p class="mt-1.5 text-xs font-semibold text-[#172033]">{{ application.phone }}</p>
                            </div>

                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Kategori Usaha</p>
                                <p class="mt-1.5 text-xs font-semibold text-[#172033]">{{ application.category }}</p>
                            </div>

                            <div class="sm:col-span-2">
                                <p class="text-[10px] font-medium text-[#94a3b8]">Deskripsi Usaha</p>
                                <p class="mt-1.5 text-xs leading-6 text-[#172033]">{{ application.description || '-' }}</p>
                            </div>
                        </div>
                    </section>

                    <!-- BANK INFORMATION -->
                    <section class="rounded-xl border border-[#e1e7ef] bg-white p-4 shadow-sm sm:p-5 lg:col-span-5">
                        <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] pb-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.13em] text-[#8a640e]">Informasi Keuangan</p>
                                <h3 class="mt-1 text-sm font-bold text-[#172033]">Rekening Pencairan</h3>
                            </div>

                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path stroke-linecap="round" d="M3 10h18m-14 5h4"/>
                                </svg>
                            </span>
                        </div>

                        <div class="mt-4 space-y-5">
                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Nama Bank</p>
                                <p class="mt-1.5 text-xs font-semibold text-[#172033]">{{ application.bankName || '-' }}</p>
                            </div>

                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Nama Pemilik Rekening</p>
                                <p class="mt-1.5 text-xs font-semibold text-[#172033]">{{ application.bankAccountName || '-' }}</p>
                            </div>

                            <div>
                                <p class="text-[10px] font-medium text-[#94a3b8]">Nomor Rekening</p>
                                <p class="mt-1.5 text-xs font-semibold tracking-wide text-[#172033]">{{ maskAccount(application.bankAccountNumber) }}</p>
                            </div>

                            <div class="border-t border-[#edf1f6] pt-3">
                                <p class="text-[10px] font-medium text-[#94a3b8]">Status Verifikasi Rekening</p>
                                <span class="mt-2 inline-flex rounded-full px-3 py-1.5 text-[10px] font-bold" :class="bankStatusClass[application.bankStatus] || bankStatusClass.belum_diisi">
                                    {{ bankStatusLabels[application.bankStatus] || application.bankStatus }}
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- DOCUMENTS -->
                    <section class="rounded-xl border border-[#e1e7ef] bg-white p-4 shadow-sm sm:p-5 lg:col-span-12">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f6] pb-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.13em] text-[#8a640e]">Kelengkapan Berkas</p>
                                <h3 class="mt-1 text-sm font-bold text-[#172033]">Dokumen Pendaftaran</h3>
                            </div>

                            <span class="rounded-full bg-[#edf3fa] px-3 py-1.5 text-[10px] font-semibold text-[#0b3c6f]">
                                {{ documents.length }} dokumen tercatat
                            </span>
                        </div>

                        <div v-if="documents.length" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <div v-for="document in documents" :key="document.key" class="flex min-w-0 items-center gap-3 rounded-lg border border-[#edf1f6] bg-[#fafbfd] p-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/>
                                        <path stroke-linecap="round" d="M14 3v5h5M9 13h6m-6 4h6"/>
                                    </svg>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-semibold text-[#172033]">{{ document.name }}</p>
                                    <p class="mt-1 text-[10px] text-emerald-700">Dokumen diterima sistem</p>
                                </div>

                                <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                            </div>
                        </div>

                        <p v-else class="mt-4 rounded-lg bg-[#fafbfd] px-4 py-6 text-center text-xs text-[#94a3b8]">
                            Belum ada dokumen yang tercatat.
                        </p>
                    </section>

                    <!-- REVISION FORM -->
                    <section v-if="canRevise" class="overflow-hidden rounded-xl border border-orange-200 bg-white shadow-sm lg:col-span-12">
                        <div class="border-b border-orange-100 bg-orange-50 px-4 py-4 sm:px-5">
                            <p class="text-[10px] font-bold uppercase tracking-[0.13em] text-orange-700">Tindakan Diperlukan</p>
                            <h3 class="mt-1 text-base font-extrabold text-orange-900">Perbaiki Data Pendaftaran</h3>
                            <p class="mt-1 text-xs leading-5 text-orange-800">
                                Periksa catatan administrator, perbaiki informasi yang diminta, lalu kirim ulang pengajuan.
                            </p>
                        </div>

                        <form class="space-y-5 p-4 sm:p-5" @submit.prevent="submitRevision">
                            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                                <!-- BUSINESS REVISION -->
                                <div class="space-y-4">
                                    <div class="border-b border-[#edf1f6] pb-3">
                                        <h4 class="text-xs font-bold text-[#172033]">Informasi Usaha</h4>
                                        <p class="mt-1 text-[10px] text-[#94a3b8]">Perbarui informasi usaha yang perlu diperbaiki.</p>
                                    </div>

                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nama Tenant</span>
                                        <input v-model="revisionForm.stand_name" type="text" maxlength="255" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-xs outline-none transition focus:border-[#0b3c6f]">
                                        <span v-if="revisionForm.errors.stand_name" class="mt-1 block text-[11px] text-rose-600">{{ revisionForm.errors.stand_name }}</span>
                                    </label>

                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Kategori</span>
                                        <select v-model="revisionForm.category" class="h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-xs outline-none transition focus:border-[#0b3c6f]">
                                            <option v-for="item in categories" :key="item" :value="item">{{ item }}</option>
                                        </select>
                                        <span v-if="revisionForm.errors.category" class="mt-1 block text-[11px] text-rose-600">{{ revisionForm.errors.category }}</span>
                                    </label>

                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Deskripsi Usaha</span>
                                        <textarea v-model="revisionForm.description" rows="3" maxlength="1000" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs leading-5 outline-none transition focus:border-[#0b3c6f]"></textarea>
                                        <span v-if="revisionForm.errors.description" class="mt-1 block text-[11px] text-rose-600">{{ revisionForm.errors.description }}</span>
                                    </label>

                                    <div>
                                        <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Logo Tenant</span>
                                        <input ref="logoInput" type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg" class="block w-full text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-[#edf3fa] file:px-3 file:py-2 file:text-[11px] file:font-semibold file:text-[#0b3c6f]" @change="selectFile('logo', $event)">
                                        <p class="mt-1 text-[10px] text-[#94a3b8]">PNG atau JPG, maksimal 2 MB.</p>
                                        <p v-if="revisionForm.logo" class="mt-1 text-[11px] text-emerald-700">{{ revisionForm.logo.name }} · {{ fileSize(revisionForm.logo) }}</p>
                                        <p v-if="revisionForm.errors.logo" class="mt-1 text-[11px] text-rose-600">{{ revisionForm.errors.logo }}</p>
                                        <button v-if="revisionForm.logo" type="button" class="mt-1 text-[11px] font-semibold text-rose-600" @click="removeFile('logo')">Hapus file</button>
                                    </div>
                                </div>

                                <!-- BANK AND DOCUMENT REVISION -->
                                <div class="space-y-5">
                                    <div class="border-b border-[#edf1f6] pb-3">
                                        <h4 class="text-xs font-bold text-[#172033]">Rekening Pencairan</h4>
                                        <p class="mt-1 text-[10px] text-[#94a3b8]">Jika mengubah rekening, lengkapi ketiga kolom berikut.</p>
                                    </div>

                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nama Bank</span>
                                        <select v-model="revisionForm.bank_name" class="h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-xs outline-none transition focus:border-[#0b3c6f]">
                                            <option value="">Pilih bank</option>
                                            <option v-for="bank in banks" :key="bank" :value="bank">{{ bank }}</option>
                                            <option v-if="revisionForm.bank_name && !banks.includes(revisionForm.bank_name)" :value="revisionForm.bank_name">{{ revisionForm.bank_name }}</option>
                                        </select>
                                        <span v-if="revisionForm.errors.bank_name" class="mt-1 block text-[11px] text-rose-600">{{ revisionForm.errors.bank_name }}</span>
                                    </label>

                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nama Pemilik Rekening</span>
                                        <input v-model="revisionForm.bank_account_name" type="text" maxlength="255" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-xs outline-none transition focus:border-[#0b3c6f]">
                                        <span v-if="revisionForm.errors.bank_account_name" class="mt-1 block text-[11px] text-rose-600">{{ revisionForm.errors.bank_account_name }}</span>
                                    </label>

                                    <label class="block">
                                        <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nomor Rekening</span>
                                        <input v-model="revisionForm.bank_account_number" type="text" maxlength="50" autocomplete="off" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-xs outline-none transition focus:border-[#0b3c6f]">
                                        <span v-if="revisionForm.errors.bank_account_number" class="mt-1 block text-[11px] text-rose-600">{{ revisionForm.errors.bank_account_number }}</span>
                                    </label>

                                    <div class="border-t border-[#edf1f6] pt-4">
                                        <h4 class="text-xs font-bold text-[#172033]">Dokumen Pengganti</h4>
                                        <p class="mt-1 text-[10px] text-[#94a3b8]">Unggah dokumen yang perlu diperbaiki. Maksimal 2 MB per file.</p>

                                        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-[#334155]">KTP Pemilik</label>
                                                <input ref="ktpInput" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" class="block w-full text-[10px] file:mr-2 file:rounded-lg file:border-0 file:bg-[#edf3fa] file:px-2 file:py-2 file:text-[10px] file:font-semibold file:text-[#0b3c6f]" @change="selectFile('ktp_file', $event)">
                                                <p v-if="revisionForm.ktp_file" class="mt-1 break-all text-[10px] text-emerald-700">{{ revisionForm.ktp_file.name }}</p>
                                                <p v-if="revisionForm.errors.ktp_file" class="mt-1 text-[10px] text-rose-600">{{ revisionForm.errors.ktp_file }}</p>
                                                <button v-if="revisionForm.ktp_file" type="button" class="mt-1 text-[10px] font-semibold text-rose-600" @click="removeFile('ktp_file')">Hapus file</button>
                                            </div>

                                            <div>
                                                <label class="mb-1.5 block text-xs font-semibold text-[#334155]">NIB / Izin Usaha</label>
                                                <input ref="nibInput" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" class="block w-full text-[10px] file:mr-2 file:rounded-lg file:border-0 file:bg-[#edf3fa] file:px-2 file:py-2 file:text-[10px] file:font-semibold file:text-[#0b3c6f]" @change="selectFile('nib_file', $event)">
                                                <p v-if="revisionForm.nib_file" class="mt-1 break-all text-[10px] text-emerald-700">{{ revisionForm.nib_file.name }}</p>
                                                <p v-if="revisionForm.errors.nib_file" class="mt-1 text-[10px] text-rose-600">{{ revisionForm.errors.nib_file }}</p>
                                                <button v-if="revisionForm.nib_file" type="button" class="mt-1 text-[10px] font-semibold text-rose-600" @click="removeFile('nib_file')">Hapus file</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <p v-if="revisionForm.errors.revision" role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                                {{ revisionForm.errors.revision }}
                            </p>

                            <div v-if="revisionForm.hasErrors && !revisionForm.errors.revision" role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                                Beberapa data belum sesuai. Periksa kembali kolom yang ditandai.
                            </div>

                            <div class="flex flex-col-reverse gap-2 border-t border-[#edf1f6] pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-[10px] leading-5 text-[#94a3b8]">
                                    Pastikan semua perubahan sudah benar sebelum dikirim.
                                </p>

                                <button type="submit" :disabled="revisionForm.processing" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 text-xs font-bold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50">
                                    {{ revisionForm.processing ? 'Mengirim perbaikan...' : 'Kirim Perbaikan Data' }}
                                    <span v-if="!revisionForm.processing" aria-hidden="true">→</span>
                                </button>
                            </div>
                        </form>
                    </section>

                    <!-- APPROVED -->
                    <section v-if="application.status === 'disetujui'" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5 lg:col-span-12">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-emerald-800">Pendaftaran Berhasil Disetujui</h3>
                                <p class="mt-1 text-xs leading-5 text-emerald-800">
                                    Kamu dapat masuk menggunakan email dan password yang dibuat pada saat pendaftaran.
                                </p>
                            </div>

                            <Link href="/masuk" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg bg-emerald-700 px-5 text-xs font-bold text-white transition hover:bg-emerald-800">
                                Masuk ke Akun Tenant
                            </Link>
                        </div>
                    </section>
                </div>
            </div>

            <!-- FOOTER -->
            <footer class="mt-8 flex flex-col gap-3 border-t border-[#e1e7ef] pt-5 text-xs text-[#64748b] sm:flex-row sm:items-center sm:justify-between">
                <p>© Foodcourt UNESA · Universitas Negeri Surabaya</p>
                <div class="flex items-center gap-4">
                    <Link href="/daftar-stand" class="font-semibold text-[#0b3c6f] hover:underline">Daftar Tenant</Link>
                    <Link href="/masuk" class="font-semibold text-[#66758a] hover:text-[#0b3c6f]">Kembali ke Login</Link>
                </div>
            </footer>
        </div>
    </main>
</template>
