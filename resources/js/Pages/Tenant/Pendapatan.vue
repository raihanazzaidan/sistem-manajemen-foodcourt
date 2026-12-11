<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatCurrency, formatDateTime, formatNumber, localDate, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const stan = ref(props.stan ? { ...props.stan } : null)
const summary = ref({
    jumlah_pesanan_lunas: 0,
    jumlah_belum_dicairkan: 0,
    jumlah_sudah_dicairkan: 0,
    total_pendapatan: 0,
    saldo_belum_dicairkan: 0,
    saldo_sudah_dicairkan: 0,
})
const orders = ref([])
const withdrawalRequests = ref([])
const activeWithdrawal = ref(null)
const loading = ref(false)
const submittingWithdrawal = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const statusFilter = ref('semua')
const tanggalMulai = ref('')
const tanggalSelesai = ref('')
const selectedOrder = ref(null)
const showDetailModal = ref(false)
const showWithdrawModal = ref(false)
const withdrawNote = ref('')
const withdrawError = ref('')

const totalShown = computed(() => orders.value.reduce((total, order) => total + Number(order.total_harga || 0), 0))

const hasBankAccount = computed(() => {
    return Boolean(
        stan.value?.bank_name
        && stan.value?.bank_account_name
        && stan.value?.bank_account_number
    )
})

const canRequestWithdrawal = computed(() => {
    return Boolean(
        stan.value?.id
        && hasBankAccount.value
        && !activeWithdrawal.value
        && Number(summary.value.saldo_belum_dicairkan || 0) > 0
    )
})

async function loadIncome() {
    if (!stan.value?.id) return
    if (tanggalMulai.value && tanggalSelesai.value && tanggalMulai.value > tanggalSelesai.value) {
        errorMessage.value = 'Tanggal mulai tidak boleh melewati tanggal selesai.'
        return
    }

    loading.value = true
    errorMessage.value = ''
    const params = new URLSearchParams()
    if (statusFilter.value !== 'semua') params.set('status_settlement', statusFilter.value)
    if (tanggalMulai.value) params.set('tanggal_mulai', tanggalMulai.value)
    if (tanggalSelesai.value) params.set('tanggal_selesai', tanggalSelesai.value)

    try {
        const payload = await tenantRequest(`/api/penjual/pendapatan${params.toString() ? `?${params.toString()}` : ''}`)
        const data = payload.data || {}
        stan.value = data.stan || stan.value
        summary.value = { ...summary.value, ...(data.ringkasan || {}) }
        orders.value = Array.isArray(data.pesanans) ? data.pesanans : []
        withdrawalRequests.value = Array.isArray(data.pengajuan_pencairans) ? data.pengajuan_pencairans : []
        activeWithdrawal.value = data.pengajuan_aktif || null
    } catch (error) {
        errorMessage.value = error.message || 'Data pendapatan gagal dimuat.'
    } finally {
        loading.value = false
    }
}

function setCurrentMonth() {
    const now = new Date()
    tanggalMulai.value = localDate(new Date(now.getFullYear(), now.getMonth(), 1))
    tanggalSelesai.value = localDate(now)
    loadIncome()
}

function resetFilters() {
    statusFilter.value = 'semua'
    tanggalMulai.value = ''
    tanggalSelesai.value = ''
    loadIncome()
}

function openWithdrawModal() {
    withdrawError.value = ''
    withdrawNote.value = ''
    showWithdrawModal.value = true
}

function closeWithdrawModal() {
    if (submittingWithdrawal.value) return
    showWithdrawModal.value = false
}

async function submitWithdrawal() {
    if (!canRequestWithdrawal.value) return

    submittingWithdrawal.value = true
    withdrawError.value = ''
    successMessage.value = ''

    try {
        const payload = await tenantRequest('/api/penjual/pendapatan/ajukan-pencairan', {
            method: 'POST',
            body: {
                catatan_tenant: withdrawNote.value.trim() || null,
            },
        })
        showWithdrawModal.value = false
        withdrawNote.value = ''
        successMessage.value = payload.message || 'Pengajuan pencairan dana berhasil dikirim.'
        await loadIncome()
    } catch (error) {
        withdrawError.value = error.message || 'Pengajuan pencairan gagal dikirim.'
    } finally {
        submittingWithdrawal.value = false
    }
}

function openDetails(order) {
    selectedOrder.value = order
    showDetailModal.value = true
}

function closeDetails() {
    showDetailModal.value = false
    selectedOrder.value = null
}

function settlementLabel(status) {
    return status === 'sudah_dicairkan' ? 'Sudah dicairkan' : 'Belum dicairkan'
}

function settlementClass(status) {
    return status === 'sudah_dicairkan' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200'
}

function withdrawalStatusLabel(status) {
    return {
        menunggu: 'Menunggu proses',
        disetujui: 'Disetujui & cair',
        ditolak: 'Ditolak',
    }[status] || status
}

function withdrawalStatusClass(status) {
    return {
        menunggu: 'bg-amber-50 text-amber-700 ring-amber-200',
        disetujui: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        ditolak: 'bg-rose-50 text-rose-700 ring-rose-200',
    }[status] || 'bg-gray-100 text-gray-600 ring-gray-200'
}

onMounted(loadIncome)
</script>

<template>
    <Head title="Pendapatan Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PENDAPATAN</h2>
                <p class="mt-1 text-sm text-[#111827]">Pantau pendapatan online, ajukan pencairan saldo, dan lacak status settlement stan.</p>
            </div>
            <button
                v-if="stan"
                type="button"
                :disabled="!canRequestWithdrawal || loading"
                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                @click="openWithdrawModal"
            >
                Ajukan Pencairan Dana
            </button>
        </section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Akun ini belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan ringkasan pendapatan.
        </div>

        <div v-if="successMessage" class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <p>{{ successMessage }}</p>
            <button type="button" class="font-bold" @click="successMessage = ''">×</button>
        </div>

        <div v-if="errorMessage" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p>{{ errorMessage }}</p>
            <button type="button" class="font-semibold underline" @click="loadIncome">Coba lagi</button>
        </div>

        <div class="rounded-lg border border-[#dce4ee] bg-white px-4 py-3 text-xs leading-5 text-[#334155]">
            <strong class="text-[#111827]">Informasi perhitungan:</strong> API menghitung pesanan online yang memiliki transaksi berstatus <code class="rounded bg-[#f5f7fa] px-1">paid</code>. Pesanan Walk-In dibayar tunai di stan sehingga tidak termasuk dalam saldo pencairan online.
        </div>

        <!-- KARTU STATUS REKENING & PENGAJUAN PENCAIRAN -->
        <section v-if="stan" class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm font-bold text-[#111827] sm:text-base">Rekening Tujuan Pencairan</h3>
                        <span
                            v-if="hasBankAccount"
                            class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold ring-1 ring-inset"
                            :class="stan?.bank_account_status === 'terverifikasi' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200'"
                        >
                            {{ stan?.bank_account_status === 'terverifikasi' ? 'Terverifikasi' : 'Menunggu Verifikasi Admin' }}
                        </span>
                    </div>
                    <p v-if="hasBankAccount" class="text-xs text-[#334155] sm:text-sm">
                        <span class="font-semibold text-[#0b3c6f]">{{ stan.bank_name }}</span> · {{ stan.bank_account_number }} a.n. <span class="font-semibold">{{ stan.bank_account_name }}</span>
                    </p>
                    <p v-else class="text-xs text-amber-800">
                        Data rekening bank belum dilengkapi. Anda perlu mengisi rekening sebelum dapat mengajukan pencairan saldo.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        href="/tenant/profil"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#dce4ee] px-3.5 py-2 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#f5f7fa]"
                    >
                        {{ hasBankAccount ? 'Ubah rekening' : 'Atur rekening sekarang' }}
                    </Link>
                </div>
            </div>

            <div
                v-if="activeWithdrawal"
                class="mt-4 flex flex-col justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-900 sm:flex-row sm:items-center"
            >
                <div>
                    <strong>Pengajuan aktif ({{ activeWithdrawal.kode_pengajuan }}):</strong>
                    Permintaan pencairan sebesar <strong>{{ formatCurrency(activeWithdrawal.total_nominal) }}</strong> ({{ formatNumber(activeWithdrawal.jumlah_pesanan) }} pesanan) sedang menunggu persetujuan administrator.
                </div>
                <span class="shrink-0 text-[11px] font-semibold">Diajukan {{ formatDateTime(activeWithdrawal.created_at) }}</span>
            </div>
        </section>

        <!-- RINGKASAN SALDO -->
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-3">
            <article class="col-span-2 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:col-span-1 sm:p-5">
                <p class="text-xs font-medium text-[#111827]">Total pendapatan online</p>
                <p class="mt-2 break-words text-xl font-bold text-[#0b3c6f] sm:text-2xl">{{ formatCurrency(summary.total_pendapatan) }}</p>
                <p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(summary.jumlah_pesanan_lunas) }} pesanan lunas</p>
            </article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5">
                <p class="text-xs font-medium text-[#111827]">Belum dicairkan</p>
                <p class="mt-2 break-words text-base font-bold text-amber-700 sm:text-xl">{{ formatCurrency(summary.saldo_belum_dicairkan) }}</p>
                <p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(summary.jumlah_belum_dicairkan) }} pesanan</p>
            </article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5">
                <p class="text-xs font-medium text-[#111827]">Sudah dicairkan</p>
                <p class="mt-2 break-words text-base font-bold text-emerald-700 sm:text-xl">{{ formatCurrency(summary.saldo_sudah_dicairkan) }}</p>
                <p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(summary.jumlah_sudah_dicairkan) }} pesanan</p>
            </article>
        </section>

        <!-- RIWAYAT PENGAJUAN PENCAIRAN -->
        <section v-if="stan" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-[#edf1f6] px-4 py-4 sm:px-6">
                <div>
                    <h3 class="text-base font-bold text-[#111827] sm:text-lg">Riwayat Pengajuan Pencairan</h3>
                    <p class="mt-1 text-xs text-[#66758a]">Daftar permintaan penarikan saldo yang diajukan stan ke administrator.</p>
                </div>
                <span class="rounded-full bg-[#edf3fa] px-3 py-1 text-xs font-semibold text-[#0b3c6f]">
                    {{ formatNumber(withdrawalRequests.length) }} pengajuan
                </span>
            </div>

            <!-- Mobile -->
            <div class="divide-y divide-[#edf1f6] md:hidden">
                <div v-if="withdrawalRequests.length === 0" class="px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-[#111827]">Belum ada pengajuan pencairan</p>
                    <p class="mt-1 text-xs text-[#66758a]">Gunakan tombol "Ajukan Pencairan Dana" ketika memiliki saldo belum cair.</p>
                </div>
                <article v-for="req in withdrawalRequests" :key="req.id" class="space-y-2.5 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-[#111827]">{{ req.kode_pengajuan }}</p>
                            <p class="mt-0.5 text-[11px] text-[#66758a]">{{ formatDateTime(req.created_at) }}</p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset"
                            :class="withdrawalStatusClass(req.status)"
                        >
                            {{ withdrawalStatusLabel(req.status) }}
                        </span>
                    </div>
                    <p class="text-xs text-[#334155]">{{ req.bank_name }} · {{ req.bank_account_number }} ({{ req.bank_account_name }})</p>
                    <div class="flex items-center justify-between border-t border-[#edf1f6] pt-2">
                        <span class="text-xs text-[#66758a]">{{ formatNumber(req.jumlah_pesanan) }} pesanan</span>
                        <strong class="text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(req.total_nominal) }}</strong>
                    </div>
                    <p v-if="req.catatan_admin" class="rounded-md bg-[#f5f7fa] px-2.5 py-1.5 text-[11px] text-[#334155]">
                        <strong>Catatan admin:</strong> {{ req.catatan_admin }}
                    </p>
                </article>
            </div>

            <!-- Desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#f5f7fa] text-[11px] uppercase tracking-wide text-[#111827]">
                        <tr>
                            <th class="px-5 py-3.5">Kode Pengajuan</th>
                            <th class="px-5 py-3.5">Waktu</th>
                            <th class="px-5 py-3.5">Rekening Tujuan</th>
                            <th class="px-5 py-3.5 text-right">Nominal</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf1f6]">
                        <tr v-if="withdrawalRequests.length === 0">
                            <td colspan="6" class="px-5 py-10 text-center text-xs text-[#66758a]">
                                Belum ada riwayat pengajuan pencairan dana.
                            </td>
                        </tr>
                        <tr v-for="req in withdrawalRequests" :key="req.id" class="transition hover:bg-[#fafbfd]">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#111827]">{{ req.kode_pengajuan }}</p>
                                <p class="mt-0.5 text-[11px] text-[#66758a]">{{ formatNumber(req.jumlah_pesanan) }} pesanan</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-[#66758a]">
                                <p>{{ formatDateTime(req.created_at) }}</p>
                                <p v-if="req.processed_at" class="mt-0.5 text-[11px] text-[#8b99aa]">Diproses {{ formatDateTime(req.processed_at) }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#111827]">
                                <p class="font-semibold">{{ req.bank_name }} · {{ req.bank_account_number }}</p>
                                <p class="mt-0.5 text-[11px] text-[#66758a]">a.n. {{ req.bank_account_name }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-bold text-[#0b3c6f]">
                                {{ formatCurrency(req.total_nominal) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset"
                                    :class="withdrawalStatusClass(req.status)"
                                >
                                    {{ withdrawalStatusLabel(req.status) }}
                                </span>
                            </td>
                            <td class="max-w-[240px] px-5 py-3.5 text-xs text-[#475569]">
                                <p v-if="req.catatan_admin"><strong class="text-[#111827]">Admin:</strong> {{ req.catatan_admin }}</p>
                                <p v-else-if="req.catatan_tenant"><strong class="text-[#111827]">Catatan:</strong> {{ req.catatan_tenant }}</p>
                                <span v-else class="text-[#8b99aa]">-</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- RINCIAN PENDAPATAN PER PESANAN -->
        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="border-b border-[#edf1f6] p-4 sm:p-6">
                <div class="mb-4">
                    <h3 class="text-base font-bold text-[#111827] sm:text-lg">Rincian Pendapatan Pesanan</h3>
                    <p class="mt-1 text-xs text-[#66758a]">Saring pesanan berdasarkan periode pembayaran dan status pencairan.</p>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Tanggal mulai</label>
                        <input v-model="tanggalMulai" type="date" class="w-full min-w-0 rounded-lg border border-[#dce4ee] px-2.5 py-2.5 text-xs outline-none focus:border-[#0b3c6f] sm:px-3 sm:text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Tanggal selesai</label>
                        <input v-model="tanggalSelesai" type="date" :min="tanggalMulai || undefined" class="w-full min-w-0 rounded-lg border border-[#dce4ee] px-2.5 py-2.5 text-xs outline-none focus:border-[#0b3c6f] sm:px-3 sm:text-sm">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Status pencairan</label>
                        <select v-model="statusFilter" class="w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs outline-none focus:border-[#0b3c6f] sm:text-sm">
                            <option value="semua">Semua status</option>
                            <option value="belum_dicairkan">Belum dicairkan</option>
                            <option value="sudah_dicairkan">Sudah dicairkan</option>
                        </select>
                    </div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:flex sm:justify-end">
                    <button type="button" class="min-h-10 rounded-lg bg-[#edf3fa] px-3 py-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#e1edf8]" @click="setCurrentMonth">Bulan ini</button>
                    <button type="button" class="min-h-10 rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#334155] hover:bg-[#f5f7fa]" @click="resetFilters">Semua periode</button>
                    <button type="button" :disabled="loading" class="col-span-2 min-h-10 rounded-lg bg-[#0b3c6f] px-4 py-2 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:col-span-1" @click="loadIncome">{{ loading ? 'Memuat...' : 'Terapkan filter' }}</button>
                </div>
            </div>

            <!-- Kartu transaksi untuk HP -->
            <div class="divide-y divide-[#edf1f6] md:hidden">
                <div v-if="loading" class="px-4 py-10 text-center text-sm text-[#66758a]">Memuat riwayat pendapatan...</div>
                <div v-else-if="orders.length === 0" class="px-4 py-12 text-center">
                    <p class="text-sm font-semibold text-[#111827]">Belum ada data pendapatan</p>
                    <p class="mt-1 text-xs text-[#66758a]">Tidak ada pesanan online lunas pada filter yang dipilih.</p>
                </div>
                <article v-for="order in orders" :key="order.id" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p>
                            <p class="mt-1 truncate text-[11px] text-[#66758a]">{{ order.transaksi?.kode_transaksi || 'Transaksi online' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="settlementClass(order.status_settlement)">{{ settlementLabel(order.status_settlement) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] text-[#66758a]">Pembeli</p>
                            <p class="mt-0.5 text-xs font-semibold text-[#111827]">{{ order.pembeli?.name || '-' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] text-[#66758a]">Total</p>
                            <p class="mt-0.5 text-sm font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-3">
                        <p class="text-[10px] text-[#66758a]">Dibayar {{ formatDateTime(order.transaksi?.paid_at) }}</p>
                        <button type="button" class="min-h-9 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f]" @click="openDetails(order)">Lihat detail</button>
                    </div>
                </article>
            </div>

            <!-- Tabel desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#f5f7fa] text-[11px] uppercase tracking-wide text-[#111827]">
                        <tr>
                            <th class="px-5 py-4">Pesanan</th>
                            <th class="px-5 py-4">Waktu pembayaran</th>
                            <th class="px-5 py-4">Pembeli</th>
                            <th class="px-5 py-4 text-right">Total</th>
                            <th class="px-5 py-4">Status settlement</th>
                            <th class="px-5 py-4 text-center">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf1f6]">
                        <tr v-if="loading"><td colspan="6" class="px-5 py-14 text-center text-sm text-[#66758a]">Memuat riwayat pendapatan...</td></tr>
                        <tr v-else-if="orders.length === 0">
                            <td colspan="6" class="px-5 py-14 text-center">
                                <p class="font-semibold text-[#111827]">Belum ada data pendapatan</p>
                                <p class="mt-1 text-xs text-[#66758a]">Tidak ada pesanan online lunas pada filter yang dipilih.</p>
                            </td>
                        </tr>
                        <tr v-for="order in orders" :key="order.id" class="transition hover:bg-[#fafbfd]">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p>
                                <p class="mt-1 text-[11px] text-[#66758a]">{{ order.transaksi?.kode_transaksi || 'Transaksi online' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-xs text-[#66758a]">{{ formatDateTime(order.transaksi?.paid_at) }}</td>
                            <td class="px-5 py-4 text-xs font-semibold text-[#111827]">{{ order.pembeli?.name || '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="settlementClass(order.status_settlement)">{{ settlementLabel(order.status_settlement) }}</span></td>
                            <td class="px-5 py-4 text-center"><button type="button" class="rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]" @click="openDetails(order)">Lihat</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-1 border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-3 text-[11px] text-[#66758a] sm:flex-row sm:justify-between sm:px-5 sm:text-xs">
                <span>Menampilkan {{ formatNumber(orders.length) }} pesanan.</span>
                <span>Total nilai pesanan: {{ formatCurrency(totalShown) }}</span>
            </div>
        </section>

        <!-- MODAL PENGAJUAN PENCAIRAN -->
        <div v-if="showWithdrawModal" class="fixed inset-0 z-[70] flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" @click.self="closeWithdrawModal">
            <section class="my-auto w-full max-w-lg overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-[#edf1f6] px-5 py-4">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">Ajukan Pencairan Dana</h3>
                        <p class="mt-1 text-xs text-[#66758a]">Permintaan akan dikirim ke administrator untuk proses transfer dan settlement.</p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-xl text-[#66758a] hover:bg-[#f5f7fa]" @click="closeWithdrawModal">×</button>
                </header>

                <form class="space-y-4 p-5" @submit.prevent="submitWithdrawal">
                    <div class="rounded-xl bg-[#f5f7fa] p-4">
                        <p class="text-xs text-[#66758a]">Estimasi saldo belum dicairkan</p>
                        <p class="mt-1 text-2xl font-bold text-[#0b3c6f]">{{ formatCurrency(summary.saldo_belum_dicairkan) }}</p>
                        <p class="mt-1 text-xs text-[#66758a]">{{ formatNumber(summary.jumlah_belum_dicairkan) }} pesanan online lunas</p>
                    </div>

                    <div class="rounded-xl border border-[#dce4ee] p-3.5 text-xs">
                        <p class="font-bold text-[#111827]">Rekening Tujuan</p>
                        <p class="mt-1 text-[#334155]">{{ stan?.bank_name }} · {{ stan?.bank_account_number }}</p>
                        <p class="mt-0.5 text-[#66758a]">a.n. {{ stan?.bank_account_name }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Catatan untuk Admin <span class="font-normal text-[#66758a]">(Opsional)</span></label>
                        <textarea
                            v-model="withdrawNote"
                            rows="3"
                            maxlength="500"
                            placeholder="Tambahkan keterangan pencairan jika diperlukan..."
                            class="w-full resize-y rounded-lg border border-[#dce4ee] px-3.5 py-2.5 text-sm outline-none focus:border-[#0b3c6f]"
                        ></textarea>
                    </div>

                    <p v-if="withdrawError" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                        {{ withdrawError }}
                    </p>

                    <div class="flex flex-col-reverse gap-2 border-t border-[#edf1f6] pt-4 sm:flex-row sm:justify-end">
                        <button type="button" :disabled="submittingWithdrawal" class="min-h-11 rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-[#334155]" @click="closeWithdrawModal">Batal</button>
                        <button type="submit" :disabled="submittingWithdrawal" class="min-h-11 rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">
                            {{ submittingWithdrawal ? 'Mengirim...' : 'Kirim Pengajuan' }}
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <!-- MODAL DETAIL PESANAN -->
        <div v-if="showDetailModal && selectedOrder" class="fixed inset-0 z-[70] flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" @click.self="closeDetails">
            <section class="my-auto max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-6">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">{{ selectedOrder.nomor_antrean || `Pesanan #${selectedOrder.id}` }}</h3>
                        <p class="mt-1 text-xs text-[#66758a]">{{ selectedOrder.transaksi?.kode_transaksi || '-' }}</p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-xl text-[#66758a] hover:bg-[#f5f7fa]" @click="closeDetails">×</button>
                </header>
                <div class="space-y-4 p-4 sm:p-6">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-[#f5f7fa] p-3">
                            <p class="text-[10px] text-[#66758a]">Pembeli</p>
                            <p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedOrder.pembeli?.name || '-' }}</p>
                        </div>
                        <div class="rounded-lg bg-[#f5f7fa] p-3">
                            <p class="text-[10px] text-[#66758a]">Dibayar pada</p>
                            <p class="mt-1 text-xs font-semibold text-[#111827]">{{ formatDateTime(selectedOrder.transaksi?.paid_at) }}</p>
                        </div>
                    </div>
                    <div class="overflow-hidden rounded-lg border border-[#dce4ee]">
                        <div class="bg-[#f5f7fa] px-4 py-3 text-xs font-bold text-[#111827]">Rincian item</div>
                        <div v-for="item in (selectedOrder.menu_pesanans || selectedOrder.menuPesanans || [])" :key="item.id" class="flex items-start justify-between gap-3 border-t border-[#edf1f6] px-4 py-3">
                            <div>
                                <p class="text-sm font-semibold text-[#111827]">{{ item.nama_menu }} × {{ item.jumlah }}</p>
                                <p v-if="item.catatan" class="mt-1 text-xs text-[#66758a]">Catatan: {{ item.catatan }}</p>
                            </div>
                            <p class="whitespace-nowrap text-sm font-semibold text-[#111827]">{{ formatCurrency(Number(item.harga) * Number(item.jumlah)) }}</p>
                        </div>
                        <div class="flex justify-between border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-4">
                            <span class="text-sm font-semibold text-[#111827]">Total</span>
                            <strong class="text-base font-bold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</strong>
                        </div>
                    </div>
                </div>
                <footer class="border-t border-[#edf1f6] p-4 sm:flex sm:justify-end sm:px-6">
                    <button type="button" class="min-h-11 w-full rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-[#334155] sm:w-auto" @click="closeDetails">Tutup</button>
                </footer>
            </section>
        </div>
    </div>
</template>
