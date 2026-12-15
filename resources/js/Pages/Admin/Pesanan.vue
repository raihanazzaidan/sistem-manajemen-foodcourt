
<script setup>
import { ref, computed, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    transactions: { type: Array, default: () => [] },
})

const transactions = ref(props.transactions)

watch(() => props.transactions, value => {
    transactions.value = value
})

// STATE FILTER DAN MODAL
const search = ref('')
const tenantFilter = ref('Semua')
const statusFilter = ref('Semua')
const paymentFilter = ref('Semua')
const dateFrom = ref('')
const dateTo = ref('')

const showDetail = ref(false)
const selectedTransaction = ref(null)

// DAFTAR STATUS
const orderStatuses = [
    'menunggu pembayaran',
    'dibayar',
    'sedang diproses',
    'siap diambil',
    'selesai',
    'tidak diambil',
    'kedaluwarsa',
    'dibatalkan',
    'ditolak',
    'menunggu refund',
    'direfund',
]

const paymentStatuses = ['pending', 'paid', 'expired', 'cancelled', 'refunded']

// STATISTIK TRANSAKSI
const totalTransactions = computed(() => transactions.value.length)

const waitingPayments = computed(() => transactions.value.filter(item => item.status_pembayaran === 'pending').length)

const processingOrders = computed(() => transactions.value.reduce((total, item) => total + item.pesanans.filter(order => ['dibayar', 'sedang diproses', 'siap diambil'].includes(order.status)).length, 0))

const completedOrders = computed(() => transactions.value.reduce((total, item) => total + item.pesanans.filter(order => order.status === 'selesai').length, 0))

// DAFTAR TENANT
const tenants = computed(() => [
    ...new Set(transactions.value.flatMap(item => item.pesanans.map(order => order.stan?.nama_stan).filter(Boolean))),
].sort())

function toJakartaDateKey(value) {
    if (!value) return ''
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return String(value).slice(0, 10)
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(date)
}

// PENCARIAN DAN FILTER
const filteredTransactions = computed(() => {
    const keyword = search.value.trim().toLowerCase()

    return transactions.value.filter(transaction => {
        const searchableText = [
            transaction.kode_transaksi,
            transaction.pembeli?.name,
            transaction.pembeli?.email,
            transaction.pembeli?.nim,
        ].join(' ').toLowerCase()

        const matchesSearch = searchableText.includes(keyword)
        const matchesTenant = tenantFilter.value === 'Semua' || transaction.pesanans.some(order => order.stan?.nama_stan === tenantFilter.value)
        const matchesStatus = statusFilter.value === 'Semua' || transaction.pesanans.some(order => order.status === statusFilter.value)
        const matchesPayment = paymentFilter.value === 'Semua' || transaction.status_pembayaran === paymentFilter.value

        const transactionDate = toJakartaDateKey(transaction.created_at)
        const matchesDateFrom = !dateFrom.value || transactionDate >= dateFrom.value
        const matchesDateTo = !dateTo.value || transactionDate <= dateTo.value

        return matchesSearch && matchesTenant && matchesStatus && matchesPayment && matchesDateFrom && matchesDateTo
    })
})

// FORMAT RUPIAH DAN TANGGAL
const formatCurrency = value => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(value || 0)

function formatDateTime(value) {
    if (!value) return '-'

    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return '-'

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(date) + ' WIB'
}

// LABEL STATUS PEMBAYARAN
const paymentStatusLabel = status => ({
    pending: 'Menunggu Pembayaran',
    paid: 'Berhasil',
    expired: 'Kedaluwarsa',
    cancelled: 'Dibatalkan',
    refunded: 'Direfund',
}[status] || status || '-')

// LABEL STATUS PESANAN
const orderStatusLabel = status => ({
    'menunggu pembayaran': 'Menunggu Pembayaran',
    dibayar: 'Dibayar',
    'sedang diproses': 'Sedang Diproses',
    'siap diambil': 'Siap Diambil',
    selesai: 'Selesai',
    'tidak diambil': 'Tidak Diambil',
    kedaluwarsa: 'Kedaluwarsa',
    dibatalkan: 'Dibatalkan',
    ditolak: 'Ditolak',
    'menunggu refund': 'Menunggu Refund',
    direfund: 'Direfund',
}[status] || status || '-')

// WARNA STATUS
const paymentStatusClass = status => ({
    pending: 'bg-amber-50 text-amber-700',
    paid: 'bg-emerald-50 text-emerald-700',
    expired: 'bg-gray-100 text-gray-600',
    cancelled: 'bg-red-50 text-red-700',
    refunded: 'bg-purple-50 text-purple-700',
}[status] || 'bg-gray-100 text-gray-600')

const orderStatusClass = status => ({
    'menunggu pembayaran': 'bg-amber-50 text-amber-700',
    dibayar: 'bg-emerald-50 text-emerald-700',
    'sedang diproses': 'bg-blue-50 text-blue-700',
    'siap diambil': 'bg-indigo-50 text-indigo-700',
    selesai: 'bg-emerald-50 text-emerald-700',
    'tidak diambil': 'bg-red-50 text-red-700',
    kedaluwarsa: 'bg-gray-100 text-gray-600',
    dibatalkan: 'bg-red-50 text-red-700',
    ditolak: 'bg-red-50 text-red-700',
    'menunggu refund': 'bg-orange-50 text-orange-700',
    direfund: 'bg-purple-50 text-purple-700',
}[status] || 'bg-gray-100 text-gray-600')

// RINGKASAN STATUS TRANSAKSI
function transactionStatus(transaction) {
    const orders = Array.isArray(transaction.pesanans) ? transaction.pesanans : []
    if (!orders.length) return transaction.status || 'menunggu pembayaran'
    const statuses = [...new Set(orders.map(order => order.status).filter(Boolean))]
    if (!statuses.length) return transaction.status || 'menunggu pembayaran'

    return statuses.length === 1 ? statuses[0] : 'beragam'
}

function transactionStatusLabel(transaction) {
    const status = transactionStatus(transaction)
    return status === 'beragam' ? 'Status Beragam' : orderStatusLabel(status)
}

function transactionStatusClass(transaction) {
    const status = transactionStatus(transaction)
    return status === 'beragam' ? 'bg-purple-50 text-purple-700' : orderStatusClass(status)
}

// RINGKASAN TENANT
function tenantSummary(transaction) {
    const names = [...new Set(transaction.pesanans.map(order => order.stan?.nama_stan).filter(Boolean))]
    return names.length > 1 ? `${names.length} Tenant` : names[0] || '-'
}

// RINCIAN MENU
function itemSubtotal(item) {
    return (Number(item.harga) || 0) * (Number(item.jumlah) || 0)
}

// DETAIL TRANSAKSI
function openDetail(transaction) {
    selectedTransaction.value = transaction
    showDetail.value = true
}

function closeDetail() {
    showDetail.value = false
    selectedTransaction.value = null
}

// RESET FILTER
function resetFilter() {
    search.value = ''
    tenantFilter.value = 'Semua'
    statusFilter.value = 'Semua'
    paymentFilter.value = 'Semua'
    dateFrom.value = ''
    dateTo.value = ''
}
</script>

<template>
    <Head title="Pemantauan Transaksi & Pesanan" />

    <div class="w-full space-y-7">

        <!-- JUDUL -->
        <section>
            <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PEMANTAUAN TRANSAKSI & PESANAN</h2>
        </section>

        <!-- STATISTIK -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            <article class="flex min-h-[135px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#111827]">Total Transaksi</p>
                <p class="text-3xl font-bold text-[#111827]">{{ totalTransactions }}</p>
                <p class="text-xs text-[#111827]">Seluruh transaksi terdaftar</p>
            </article>

            <article class="flex min-h-[135px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#111827]">Menunggu Pembayaran</p>
                <p class="text-3xl font-bold text-[#111827]">{{ waitingPayments }}</p>
                <p class="text-xs text-[#111827]">Pembayaran pending</p>
            </article>

            <article class="flex min-h-[135px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#111827]">Pesanan Diproses</p>
                <p class="text-3xl font-bold text-[#111827]">{{ processingOrders }}</p>
                <p class="text-xs text-[#111827]">Pesanan yang sedang ditangani tenant</p>
            </article>

            <article class="flex min-h-[135px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#111827]">Pesanan Selesai</p>
                <p class="text-3xl font-bold text-[#111827]">{{ completedOrders }}</p>
                <p class="text-xs text-[#111827]">Pesanan yang telah diselesaikan</p>
            </article>
        </section>

        <!-- DAFTAR TRANSAKSI -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">

            <!-- HEADER -->
            <div class="mb-6">
                <h3 class="text-xl font-bold text-[#111827]">Daftar Transaksi</h3>
            </div>

            <!-- PENCARIAN -->
            <div class="mb-4">
                <label for="search-transaction" class="mb-2 block text-xs font-semibold text-[#111827]">Pencarian Transaksi</label>
                <input id="search-transaction" v-model="search" type="text" placeholder="Cari kode transaksi, nama mahasiswa" class="w-full rounded-lg border border-[#dce4ee] px-4 py-3 text-sm outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10" />
            </div>

            <!-- FILTER -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label class="mb-2 block text-xs font-semibold text-[#111827]">Tenant</label>
                    <select v-model="tenantFilter" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        <option value="Semua">Semua Tenant</option>
                        <option v-for="tenant in tenants" :key="tenant" :value="tenant">{{ tenant }}</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold text-[#111827]">Status Pesanan</label>
                    <select v-model="statusFilter" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        <option value="Semua">Semua Status</option>
                        <option v-for="status in orderStatuses" :key="status" :value="status">{{ orderStatusLabel(status) }}</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold text-[#111827]">Pembayaran</label>
                    <select v-model="paymentFilter" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        <option value="Semua">Semua Pembayaran</option>
                        <option v-for="status in paymentStatuses" :key="status" :value="status">{{ paymentStatusLabel(status) }}</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold text-[#111827]">Dari Tanggal</label>
                    <input v-model="dateFrom" type="date" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]" />
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold text-[#111827]">Sampai Tanggal</label>
                    <input v-model="dateTo" type="date" :min="dateFrom || undefined" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]" />
                </div>
            </div>

            <div class="mt-4 flex justify-end">
                <button type="button" @click="resetFilter" class="rounded-lg px-4 py-2 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]">Reset Filter</button>
            </div>

            <!-- TABEL DESKTOP -->
            <div class="mt-5 hidden overflow-x-auto md:block">
                <table class="w-full min-w-[1100px] text-left text-sm">
                    <thead class="border-y border-[#edf1f6] bg-[#f5f7fa]">
                        <tr>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Kode Transaksi</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Mahasiswa</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Tenant</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Jumlah Pesanan</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Total Bayar</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Pembayaran</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Status Pesanan</th>
                            <th class="px-4 py-4 text-center font-semibold text-[#111827]">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="transaction in filteredTransactions" :key="transaction.id" class="border-b border-[#edf1f6] transition hover:bg-[#f8fafc]">
                            <td class="px-4 py-4">
                                <p class="font-semibold text-[#0b3c6f]">{{ transaction.kode_transaksi }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ formatDateTime(transaction.created_at) }}</p>
                            </td>

                            <td class="px-4 py-4">
                                <p class="font-semibold text-[#111827]">{{ transaction.pembeli?.name || '-' }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ transaction.pembeli?.nim || '-' }}</p>
                            </td>

                            <td class="px-4 py-4">
                                <p class="font-medium text-[#111827]">{{ tenantSummary(transaction) }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ transaction.pesanans.length }} Pesanan Tenant</p>
                            </td>

                            <td class="px-4 py-4 text-[#111827]">{{ transaction.pesanans.length }} Pesanan</td>
                            <td class="px-4 py-4 font-bold text-[#111827]">{{ formatCurrency(transaction.total_bayar) }}</td>

                            <td class="px-4 py-4">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="paymentStatusClass(transaction.status_pembayaran)">{{ paymentStatusLabel(transaction.status_pembayaran) }}</span>
                            </td>

                            <td class="px-4 py-4">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="transactionStatusClass(transaction)">{{ transactionStatusLabel(transaction) }}</span>
                            </td>

                            <td class="px-4 py-4 text-center">
                                <button type="button" @click="openDetail(transaction)" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100">Detail</button>
                            </td>
                        </tr>

                        <tr v-if="filteredTransactions.length === 0">
                            <td colspan="8" class="px-4 py-14 text-center">
                                <p class="text-sm font-semibold text-gray-600">Transaksi tidak ditemukan.</p>
                                <p class="mt-1 text-xs text-gray-400">Ubah kata kunci atau filter pencarian.</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- KARTU MOBILE -->
            <div class="mt-5 space-y-3 md:hidden">
                <article v-for="transaction in filteredTransactions" :key="transaction.id" class="rounded-xl border border-[#dce4ee] p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="break-all text-sm font-bold text-[#0b3c6f]">{{ transaction.kode_transaksi }}</p>
                            <p class="mt-2 text-sm font-semibold text-[#111827]">{{ transaction.pembeli?.name }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ tenantSummary(transaction) }} · {{ transaction.pesanans.length }} Pesanan</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold" :class="paymentStatusClass(transaction.status_pembayaran)">{{ paymentStatusLabel(transaction.status_pembayaran) }}</span>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-[#edf1f6] pt-3">
                        <div>
                            <p class="text-xs text-gray-500">Total Transaksi</p>
                            <p class="mt-1 text-sm font-bold text-[#111827]">{{ formatCurrency(transaction.total_bayar) }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="transactionStatusClass(transaction)">{{ transactionStatusLabel(transaction) }}</span>
                    </div>

                    <button type="button" @click="openDetail(transaction)" class="mt-4 w-full rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80]">Lihat Detail Transaksi</button>
                </article>

                <div v-if="filteredTransactions.length === 0" class="py-12 text-center text-sm text-gray-500">Transaksi tidak ditemukan.</div>
            </div>
        </section>
    </div>

    <!-- MODAL DETAIL TRANSAKSI -->
    <div v-if="showDetail && selectedTransaction" class="fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-black/50 p-4" @click.self="closeDetail">
        <section class="my-5 max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-6">

            <!-- HEADER MODAL -->
            <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] pb-5">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">Detail Transaksi</h3>
                    <p class="mt-1 break-all text-xs text-gray-500">{{ selectedTransaction.kode_transaksi }}</p>
                </div>
                <button type="button" @click="closeDetail" class="rounded-lg px-3 py-2 text-gray-500 hover:bg-gray-100">✕</button>
            </div>

            <!-- STATUS DAN TOTAL -->
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-[#f5f7fa] p-4">
                <div>
                    <p class="text-xs text-gray-500">Status Pembayaran</p>
                    <span class="mt-2 inline-block rounded-full px-3 py-1 text-xs font-semibold" :class="paymentStatusClass(selectedTransaction.status_pembayaran)">{{ paymentStatusLabel(selectedTransaction.status_pembayaran) }}</span>
                </div>

                <div class="text-right">
                    <p class="text-xs text-gray-500">Total Pembayaran</p>
                    <p class="mt-1 text-xl font-bold text-[#0b3c6f]">{{ formatCurrency(selectedTransaction.total_bayar) }}</p>
                </div>
            </div>

            <!-- INFORMASI MAHASISWA DAN TRANSAKSI -->
            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <article class="rounded-xl border border-[#dce4ee] p-4">
                    <h4 class="mb-4 text-sm font-bold text-[#111827]">Informasi Mahasiswa</h4>
                    <p class="text-sm font-semibold text-[#111827]">{{ selectedTransaction.pembeli?.name || '-' }}</p>
                    <p class="mt-2 text-xs text-gray-500">NIM: {{ selectedTransaction.pembeli?.nim || '-' }}</p>
                    <p class="mt-2 break-all text-xs text-gray-500">{{ selectedTransaction.pembeli?.email || '-' }}</p>
                </article>

                <article class="rounded-xl border border-[#dce4ee] p-4">
                    <h4 class="mb-4 text-sm font-bold text-[#111827]">Informasi Transaksi</h4>
                    <p class="text-sm text-gray-600">Kode Transaksi: <strong class="break-all text-[#111827]">{{ selectedTransaction.kode_transaksi }}</strong></p>
                    <p class="mt-2 text-sm text-gray-600">Jumlah Pesanan: <strong class="text-[#111827]">{{ selectedTransaction.pesanans.length }}</strong></p>
                    <p class="mt-2 text-sm text-gray-600">Waktu Transaksi: <strong class="text-[#111827]">{{ formatDateTime(selectedTransaction.created_at) }}</strong></p>
                </article>
            </div>

            <!-- INFORMASI PEMBAYARAN QRIS DINAMIS -->
            <section class="mt-6">
                <h4 class="mb-3 text-sm font-bold text-[#111827]">Informasi Pembayaran</h4>

                <div class="rounded-xl border border-[#dce4ee] p-4">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-[#0b3c6f]">QRIS Dinamis</p>
                        </div>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold uppercase text-blue-700">{{ selectedTransaction.payment_gateway || 'midtrans' }}</span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 border-t border-[#edf1f6] pt-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-gray-500">Status Pembayaran</p>
                            <span class="mt-1 inline-block rounded-full px-3 py-1 text-xs font-semibold" :class="paymentStatusClass(selectedTransaction.status_pembayaran)">{{ paymentStatusLabel(selectedTransaction.status_pembayaran) }}</span>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Total Pembayaran</p>
                            <p class="mt-1 text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(selectedTransaction.total_bayar) }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Order ID</p>
                            <p class="mt-1 break-all text-sm font-semibold text-[#111827]">{{ selectedTransaction.kode_transaksi }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Referensi Gateway</p>
                            <p class="mt-1 break-all text-sm font-semibold text-[#111827]">{{ selectedTransaction.payment_reference || selectedTransaction.midtrans_transaction_id || '-' }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Batas Pembayaran</p>
                            <p class="mt-1 text-sm font-semibold text-[#111827]">{{ formatDateTime(selectedTransaction.expires_at) }}</p>
                        </div>

                        <div>
                            <p class="text-xs text-gray-500">Waktu Pembayaran</p>
                            <p class="mt-1 text-sm font-semibold text-[#111827]">{{ formatDateTime(selectedTransaction.paid_at) }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- RINCIAN PESANAN PER TENANT -->
            <section class="mt-6">
                <div class="mb-4">
                    <h4 class="text-sm font-bold text-[#111827]">Rincian Pesanan per Tenant</h4>
                </div>

                <div class="space-y-4">
                    <article v-for="pesanan in selectedTransaction.pesanans" :key="pesanan.id" class="overflow-hidden rounded-xl border border-[#dce4ee]">

                        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#f5f7fa] p-4">
                            <div>
                                <h5 class="text-sm font-bold text-[#111827]">{{ pesanan.stan?.nama_stan || 'Tenant' }}</h5>
                                <p class="mt-1 text-xs text-gray-500">Nomor Antrean: {{ pesanan.nomor_antrean || '-' }}</p>
                            </div>

                            <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="orderStatusClass(pesanan.status)">{{ orderStatusLabel(pesanan.status) }}</span>
                        </div>

                        <div class="grid grid-cols-1 gap-3 border-b border-[#edf1f6] p-4 sm:grid-cols-3">
                            <div>
                                <p class="text-xs text-gray-500">Jenis Pesanan</p>
                                <p class="mt-1 text-sm font-semibold text-[#111827]">{{ pesanan.tipe_order === 'dine-in' ? 'Makan di Tempat' : 'Bungkus / Takeaway' }}</p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Lokasi Pengantaran</p>
                                <p class="mt-1 text-sm font-semibold text-[#111827]">{{ pesanan.lokasi_pengantaran || '-' }}</p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">Total Pesanan Tenant</p>
                                <p class="mt-1 text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(pesanan.total_harga) }}</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[450px] text-sm">
                                <thead class="bg-white text-gray-600">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-semibold">Nama Menu</th>
                                        <th class="px-4 py-3 text-center font-semibold">Jumlah</th>
                                        <th class="px-4 py-3 text-right font-semibold">Harga</th>
                                        <th class="px-4 py-3 text-right font-semibold">Subtotal</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-for="(item, index) in pesanan.menu_pesanans" :key="item.id || index" class="border-t border-[#edf1f6]">
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-[#111827]">{{ item.nama_menu }}</p>
                                            <p v-if="item.catatan && item.catatan !== '-'" class="mt-1 text-xs text-gray-500">Catatan: {{ item.catatan }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-center text-[#111827]">{{ item.jumlah }}</td>
                                        <td class="px-4 py-3 text-right text-[#111827]">{{ formatCurrency(item.harga) }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-[#111827]">{{ formatCurrency(itemSubtotal(item)) }}</td>
                                    </tr>

                                    <tr v-if="!pesanan.menu_pesanans?.length">
                                        <td colspan="4" class="px-4 py-5 text-center text-xs text-gray-500">Tidak ada rincian menu.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                </div>
            </section>

            <!-- FOOTER -->
            <div class="mt-6 flex justify-end border-t border-[#edf1f6] pt-5">
                <button type="button" @click="closeDetail" class="rounded-lg bg-[#0b3c6f] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80]">Tutup</button>
            </div>
        </section>
    </div>
</template>
