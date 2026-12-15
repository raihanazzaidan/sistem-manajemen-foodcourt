<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import StanLayout from '../../Layouts/StanLayout.vue'
import SelectMenu from '../../Components/Stan/SelectMenu.vue'
import { formatCurrency, formatDateTime, formatNumber, localDate, stanRequest } from '../../Utils/stan'

defineOptions({ layout: StanLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const stan = ref(props.stan)
const pageRoot = ref(null)
const activeTab = ref('pesanan')
const summary = ref({
    jumlah_pesanan_lunas: 0,
    jumlah_belum_dicairkan: 0,
    jumlah_sudah_dicairkan: 0,
    total_pendapatan: 0,
    total_belum_dicairkan: 0,
    total_sudah_dicairkan: 0,
    jumlah_walk_in: 0,
    total_walk_in: 0,
    total_omzet_gabungan: 0,
})
const allOrders = ref([])
const filteredOrders = ref([])
const withdrawals = ref([])
const saldoBisaDitarik = ref(0)
const jumlahPesananDapatDitarik = ref(0)
const loading = ref(false)
const loadingWithdraw = ref(false)
const submittingWithdraw = ref(false)
const errorMessage = ref('')
const withdrawError = ref('')
const withdrawSuccess = ref('')
const statusFilter = ref('semua')
const periodPreset = ref('semua')
const showCustomRange = ref(false)
const dateRangeError = ref('')
const tanggalMulai = ref('')
const tanggalSelesai = ref('')
const selectedOrder = ref(null)
const showWithdrawModal = ref(false)
const withdrawForm = ref({ catatan_tenant: '' })

let revealObserver = null

const hasPendingWithdrawal = computed(() => withdrawals.value.some(item => item.status === 'menunggu'))
const hasBankAccount = computed(() => Boolean(stan.value?.bank_name && stan.value?.bank_account_name && stan.value?.bank_account_number))
const isBankVerified = computed(() => stan.value?.bank_account_status === 'terverifikasi')
const isStanActive = computed(() => stan.value?.status === 'aktif')
const bankStatusLabel = computed(() => {
    const status = stan.value?.bank_account_status
    if (status === 'terverifikasi') return 'Terverifikasi'
    if (status === 'menunggu') return 'Menunggu verifikasi'
    if (status === 'revisi') return 'Perlu revisi'
    return 'Belum diisi'
})
const filteredTotal = computed(() => filteredOrders.value.reduce((total, order) => total + Number(order.total_harga || 0), 0))
const latestWithdrawal = computed(() => withdrawals.value[0] || null)

const todayStats = computed(() => {
    const today = localDate()
    const orders = allOrders.value.filter(order => {
        const rawDate = order.transaksi?.paid_at || order.transaksi?.waktu_pembayaran || order.created_at
        if (!rawDate) return false
        const date = new Date(rawDate)
        const dateKey = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
        return dateKey === today
    })

    return {
        count: orders.length,
        total: orders.reduce((total, order) => total + Number(order.total_harga || 0), 0),
    }
})

function formatDateInput(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

function maskBankAccount(value) {
    const account = String(value || '')
    if (account.length <= 4) return account
    return `${'•'.repeat(account.length - 4)}${account.slice(-4)}`
}

async function applyPeriodPreset(preset) {
    periodPreset.value = preset
    dateRangeError.value = ''

    if (preset === 'custom') {
        showCustomRange.value = true
        return
    }

    showCustomRange.value = false
    const now = new Date()

    if (preset === 'semua') {
        tanggalMulai.value = ''
        tanggalSelesai.value = ''
    } else if (preset === 'hari_ini') {
        tanggalMulai.value = formatDateInput(now)
        tanggalSelesai.value = formatDateInput(now)
    } else if (preset === '7_hari') {
        const start = new Date(now)
        start.setDate(now.getDate() - 6)
        tanggalMulai.value = formatDateInput(start)
        tanggalSelesai.value = formatDateInput(now)
    } else if (preset === 'bulan_ini') {
        tanggalMulai.value = formatDateInput(new Date(now.getFullYear(), now.getMonth(), 1))
        tanggalSelesai.value = formatDateInput(now)
    }

    await loadPendapatan()
}

async function applyCustomRange() {
    dateRangeError.value = ''

    if (!tanggalMulai.value || !tanggalSelesai.value) {
        dateRangeError.value = 'Pilih tanggal mulai dan tanggal selesai terlebih dahulu.'
        return
    }

    if (tanggalMulai.value > tanggalSelesai.value) {
        dateRangeError.value = 'Tanggal mulai tidak boleh melewati tanggal selesai.'
        return
    }

    periodPreset.value = 'custom'
    await loadPendapatan()
}

async function selectSettlement(value) {
    statusFilter.value = value
    await loadPendapatan()
}

async function resetFilters() {
    statusFilter.value = 'semua'
    await applyPeriodPreset('semua')
}

async function loadPendapatan() {
    loading.value = true
    errorMessage.value = ''
    const params = new URLSearchParams()

    if (statusFilter.value !== 'semua') params.set('status_settlement', statusFilter.value)
    if (tanggalMulai.value) params.set('tanggal_mulai', tanggalMulai.value)
    if (tanggalSelesai.value) params.set('tanggal_selesai', tanggalSelesai.value)

    try {
        const query = params.toString()
        const payload = await stanRequest(`/api/stan/pendapatan${query ? `?${query}` : ''}`)
        const data = payload.data || {}
        stan.value = data.stan || stan.value
        summary.value = {
            jumlah_pesanan_lunas: Number(data.ringkasan?.jumlah_pesanan_lunas || 0),
            jumlah_belum_dicairkan: Number(data.ringkasan?.jumlah_belum_dicairkan || 0),
            jumlah_sudah_dicairkan: Number(data.ringkasan?.jumlah_sudah_dicairkan || 0),
            total_pendapatan: Number(data.ringkasan?.total_pendapatan || 0),
            total_belum_dicairkan: Number(data.ringkasan?.saldo_belum_dicairkan || 0),
            total_sudah_dicairkan: Number(data.ringkasan?.saldo_sudah_dicairkan || 0),
            jumlah_walk_in: Number(data.ringkasan?.jumlah_walk_in || 0),
            total_walk_in: Number(data.ringkasan?.total_walk_in || 0),
            total_omzet_gabungan: Number(data.ringkasan?.total_omzet_gabungan || 0),
        }
        filteredOrders.value = Array.isArray(data.pesanans) ? data.pesanans : []

        if (statusFilter.value === 'semua' && !tanggalMulai.value && !tanggalSelesai.value) {
            allOrders.value = filteredOrders.value
            withdrawals.value = Array.isArray(data.pengajuan_pencairans) ? data.pengajuan_pencairans : []
            saldoBisaDitarik.value = Number(data.ringkasan?.saldo_belum_dicairkan || 0)
            jumlahPesananDapatDitarik.value = Number(data.ringkasan?.jumlah_belum_dicairkan || 0)
        }
    } catch (error) {
        const message = error.message || 'Data pendapatan gagal dimuat.'
        errorMessage.value = !stan.value && message.toLowerCase().includes('stan') ? '' : message
    } finally {
        loading.value = false
    }
}

async function refreshPendapatan() {
    const isUnfiltered = statusFilter.value === 'semua' && !tanggalMulai.value && !tanggalSelesai.value
    await loadPendapatan()
    if (!isUnfiltered) {
        await loadWithdrawals()
    }
}

async function loadWithdrawals() {
    if (!stan.value) return

    loadingWithdraw.value = true
    withdrawError.value = ''

    try {
        const payload = await stanRequest('/api/stan/pendapatan')
        const data = payload.data || {}
        allOrders.value = Array.isArray(data.pesanans) ? data.pesanans : allOrders.value
        withdrawals.value = Array.isArray(data.pengajuan_pencairans) ? data.pengajuan_pencairans : []
        saldoBisaDitarik.value = Number(data.ringkasan?.saldo_belum_dicairkan || 0)
        jumlahPesananDapatDitarik.value = Number(data.ringkasan?.jumlah_belum_dicairkan || 0)
        stan.value = data.stan || stan.value
    } catch (error) {
        withdrawError.value = error.message || 'Riwayat pengajuan belum dapat dimuat.'
    } finally {
        loadingWithdraw.value = false
    }
}

function openWithdrawModal() {
    withdrawError.value = ''
    withdrawForm.value.catatan_tenant = ''
    showWithdrawModal.value = true
}

function closeWithdrawModal() {
    if (submittingWithdraw.value) return
    showWithdrawModal.value = false
    withdrawError.value = ''
}

async function submitWithdraw() {
    if (!isStanActive.value) {
        withdrawError.value = 'Stan Anda belum aktif. Hanya stan aktif yang dapat mengajukan pencairan dana.'
        return
    }

    if (!hasBankAccount.value) {
        withdrawError.value = 'Lengkapi rekening pencairan melalui menu Pengaturan Toko terlebih dahulu.'
        return
    }

    if (!isBankVerified.value) {
        withdrawError.value = 'Rekening pencairan harus terverifikasi oleh administrator sebelum mengajukan pencairan.'
        return
    }

    if (hasPendingWithdrawal.value) {
        withdrawError.value = 'Masih ada pengajuan pencairan yang menunggu persetujuan administrator.'
        return
    }

    if (saldoBisaDitarik.value <= 0) {
        withdrawError.value = 'Belum ada saldo yang dapat diajukan pencairannya.'
        return
    }

    submittingWithdraw.value = true
    withdrawError.value = ''
    withdrawSuccess.value = ''

    try {
        const payload = await stanRequest('/api/stan/pendapatan/ajukan-pencairan', {
            method: 'POST',
            body: { catatan_tenant: withdrawForm.value.catatan_tenant.trim() || null },
        })

        withdrawSuccess.value = payload.message || 'Pengajuan pencairan berhasil dikirim.'
        showWithdrawModal.value = false
        withdrawForm.value.catatan_tenant = ''
        await refreshPendapatan()
    } catch (error) {
        withdrawError.value = error.message || 'Pengajuan pencairan gagal.'
    } finally {
        submittingWithdraw.value = false
    }
}

function withdrawalBadge(status) {
    if (status === 'disetujui') return 'bg-emerald-50 text-emerald-700'
    if (status === 'ditolak') return 'bg-red-50 text-red-700'
    return 'bg-amber-50 text-amber-700'
}

function withdrawalLabel(status) {
    if (status === 'disetujui') return 'Disetujui'
    if (status === 'ditolak') return 'Ditolak'
    return 'Menunggu Admin'
}

async function observeRevealElements() {
    await nextTick()
    if (!pageRoot.value) return

    const elements = pageRoot.value.querySelectorAll('[data-reveal]')
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches

    if (reduceMotion || !('IntersectionObserver' in window)) {
        elements.forEach(element => element.classList.add('is-visible'))
        return
    }

    if (!revealObserver) {
        const scrollContainer = pageRoot.value.closest('main')
        revealObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return
                entry.target.classList.add('is-visible')
                revealObserver?.unobserve(entry.target)
            })
        }, {
            root: scrollContainer || null,
            threshold: 0,
            rootMargin: '0px',
        })
    }

    elements.forEach((element, index) => {
        if (element.classList.contains('is-visible') || element.classList.contains('reveal-ready')) return
        element.classList.add('reveal-ready')
        element.style.setProperty('--reveal-delay', `${Math.min(index % 4, 3) * 55}ms`)
        revealObserver.observe(element)
    })
}

watch(() => [activeTab.value, filteredOrders.value.length, withdrawals.value.length, showCustomRange.value], observeRevealElements)

onMounted(async () => {
    await loadPendapatan()
    await observeRevealElements()
})

onBeforeUnmount(() => revealObserver?.disconnect())
</script>

<template>
    <Head title="Pendapatan" />

    <div ref="pageRoot" class="w-full min-w-0 space-y-4 sm:space-y-6">
        <header data-reveal class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PENDAPATAN</h1>
            </div>
            <button
                type="button"
                @click="refreshPendapatan"
                :disabled="!stan || loading || loadingWithdraw"
                class="inline-flex h-10 w-full shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold text-[#111827] transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 sm:h-11 sm:w-auto"
            >
                <svg v-if="loading || loadingWithdraw" class="h-4 w-4 animate-spin" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2a8 8 0 1 0 8 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                {{ loading || loadingWithdraw ? 'Memuat...' : 'Muat ulang' }}
            </button>
        </header>

        <div v-if="errorMessage" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 sm:px-5 sm:py-4" role="alert">
            {{ errorMessage }}
        </div>
        <div v-if="withdrawSuccess" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 sm:px-5 sm:py-4" role="status">
            <span class="font-bold">✓</span>
            <p>{{ withdrawSuccess }}</p>
        </div>

        <section data-reveal class="grid min-w-0 gap-3 sm:gap-4 xl:grid-cols-12">
            <article class="flex min-h-[180px] min-w-0 flex-col justify-between rounded-xl bg-[#0b3c6f] p-4 text-white shadow-sm sm:min-h-[200px] sm:p-6 xl:col-span-8 xl:min-h-[224px] xl:p-8">
                <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center sm:gap-6">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-[#d7e2ef]">Saldo tersedia</p>
                        <p class="mt-2 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ formatCurrency(saldoBisaDitarik) }}</p>
                    </div>
                    <button
                        type="button"
                        @click="openWithdrawModal"
                        :disabled="!stan || !isStanActive || !hasBankAccount || !isBankVerified || loadingWithdraw || saldoBisaDitarik <= 0 || hasPendingWithdrawal"
                        class="inline-flex h-10 w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-[#0b3c6f] shadow-sm transition hover:bg-[#edf3fa] disabled:cursor-not-allowed disabled:opacity-60 sm:h-11 sm:w-auto sm:px-5"
                    >
                        Tarik dana
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M3.5 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </button>
                </div>

                <div class="mt-4 flex flex-wrap items-end justify-between gap-3 border-t border-white/15 pt-3 sm:mt-6 sm:pt-5">
                    <div>
                        <p class="text-sm font-medium text-[#d7e2ef]">Pendapatan hari ini</p>
                        <p v-if="!stan" class="mt-1.5 text-xs leading-relaxed text-white/80">Akun belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan pencairan.</p>
                        <p v-else-if="!isStanActive" class="mt-1.5 text-xs text-white/80">Stan berstatus nonaktif. Hubungi administrator untuk mengaktifkan stan.</p>
                        <p v-else-if="!hasBankAccount" class="mt-1.5 text-xs text-white/80">Lengkapi rekening pencairan di Pengaturan Toko untuk menarik dana.</p>
                        <p v-else-if="!isBankVerified && stan?.bank_account_status === 'revisi'" class="mt-1.5 text-xs text-white/80">Rekening pencairan perlu revisi. Perbarui data rekening di Pengaturan Toko.</p>
                        <p v-else-if="!isBankVerified" class="mt-1.5 text-xs text-white/80">Rekening pencairan sedang menunggu verifikasi administrator.</p>
                        <p v-else-if="hasPendingWithdrawal" class="mt-1.5 text-xs text-white/80">Pengajuan pencairan sedang menunggu persetujuan administrator.</p>
                    </div>
                    <p class="shrink-0 text-sm font-bold">{{ formatCurrency(todayStats.total) }} <span class="font-normal text-[#d7e2ef]">· {{ formatNumber(todayStats.count) }} pesanan</span></p>
                </div>
            </article>

            <div class="grid min-w-0 grid-cols-1 gap-2 sm:grid-cols-3 xl:col-span-4 xl:grid-cols-1">
                <article class="flex min-h-[84px] min-w-0 flex-col justify-center gap-1.5 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:min-h-[100px] sm:p-5">
                    <p class="text-sm font-medium text-[#111827]">Total Online &amp; Walk-In</p>
                    <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatCurrency(summary.total_omzet_gabungan || summary.total_pendapatan) }}</p>
                    <p class="text-xs text-[#64748b]">Online {{ formatCurrency(summary.total_pendapatan) }} · Walk-In {{ formatCurrency(summary.total_walk_in) }} ({{ formatNumber(summary.jumlah_walk_in) }})</p>
                </article>
                <article class="flex min-h-[84px] min-w-0 flex-col justify-center gap-2 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:min-h-[100px] sm:p-5">
                    <p class="text-sm font-medium text-[#111827]">Belum Cair</p>
                    <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatCurrency(summary.total_belum_dicairkan) }}</p>
                </article>
                <article class="flex min-h-[84px] min-w-0 flex-col justify-center gap-2 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:min-h-[100px] sm:p-5">
                    <p class="text-sm font-medium text-[#111827]">Sudah Cair</p>
                    <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatCurrency(summary.total_sudah_dicairkan) }}</p>
                </article>
            </div>
        </section>

        <section class="grid min-w-0 gap-4 sm:gap-6 xl:grid-cols-12 xl:items-start">
            <div class="min-w-0 space-y-4 sm:space-y-5 xl:col-span-8">
                <div data-reveal class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Aktivitas Pendapatan</h2>
                        <p class="mt-1.5 text-xs text-[#66758a]">Pantau pesanan lunas dan proses pencairan.</p>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5 rounded-lg bg-gray-100 p-1.5 sm:min-w-[360px]">
                        <button type="button" role="tab" :aria-selected="activeTab === 'pesanan'" @click="activeTab = 'pesanan'" class="min-h-12 rounded-lg px-4 text-sm font-semibold transition" :class="activeTab === 'pesanan' ? 'bg-white text-[#0b3c6f] shadow-sm' : 'text-[#64748b] hover:text-[#0b3c6f]'">
                            Pesanan ({{ filteredOrders.length }})
                        </button>
                        <button type="button" role="tab" :aria-selected="activeTab === 'penarikan'" @click="activeTab = 'penarikan'" class="min-h-12 rounded-lg px-4 text-sm font-semibold transition" :class="activeTab === 'penarikan' ? 'bg-white text-[#0b3c6f] shadow-sm' : 'text-[#64748b] hover:text-[#0b3c6f]'">
                            Penarikan ({{ withdrawals.length }})
                        </button>
                    </div>
                </div>

                <div v-if="activeTab === 'pesanan'" class="space-y-5">
                    <section data-reveal class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-sm sm:p-5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="block min-w-0">
                                <span class="mb-1.5 block text-sm font-medium text-[#66758a]">Periode</span>
                                <SelectMenu v-model="periodPreset" :options="[{ label: 'Semua periode', value: 'semua' }, { label: 'Hari ini', value: 'hari_ini' }, { label: '7 hari terakhir', value: '7_hari' }, { label: 'Bulan ini', value: 'bulan_ini' }, { label: 'Atur tanggal', value: 'custom' }]" @change="applyPeriodPreset" />
                            </div>
                            <div class="block min-w-0">
                                <span class="mb-1.5 block text-sm font-medium text-[#66758a]">Status pencairan</span>
                                <SelectMenu v-model="statusFilter" :options="[{ label: 'Semua status', value: 'semua' }, { label: 'Belum cair', value: 'belum_dicairkan' }, { label: 'Sudah cair', value: 'sudah_dicairkan' }]" @change="selectSettlement" />
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-[#66758a]">{{ loading ? 'Memuat transaksi...' : `${formatNumber(filteredOrders.length)} transaksi ditemukan` }}</p>
                            <button v-if="periodPreset !== 'semua' || statusFilter !== 'semua'" type="button" @click="resetFilters" class="rounded-md px-3 py-2 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]">Reset filter</button>
                        </div>

                        <div v-if="showCustomRange" class="mt-5 rounded-lg bg-[#f5f7fa] p-5">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                <label class="block min-w-0">
                                    <span class="mb-2 block text-sm font-medium text-[#66758a]">Tanggal mulai</span>
                                    <input v-model="tanggalMulai" type="date" class="h-12 w-full min-w-0 rounded-lg border border-gray-300 bg-white px-4 text-sm text-[#111827] outline-none focus:border-[#0b3c6f] focus:ring-1 focus:ring-[#0b3c6f]">
                                </label>
                                <label class="block min-w-0">
                                    <span class="mb-2 block text-sm font-medium text-[#66758a]">Tanggal selesai</span>
                                    <input v-model="tanggalSelesai" type="date" :min="tanggalMulai || undefined" class="h-12 w-full min-w-0 rounded-lg border border-gray-300 bg-white px-4 text-sm text-[#111827] outline-none focus:border-[#0b3c6f] focus:ring-1 focus:ring-[#0b3c6f]">
                                </label>
                                <button type="button" @click="applyCustomRange" class="h-12 rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white transition hover:bg-[#092f56]">Terapkan</button>
                            </div>
                            <p v-if="dateRangeError" class="mt-2 text-xs text-red-700">{{ dateRangeError }}</p>
                        </div>
                    </section>

                    <section data-reveal class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-5 sm:px-6">
                            <div>
                                <h3 class="text-lg font-bold text-[#111827]">Daftar Transaksi</h3>
                                <p class="mt-1 text-xs text-[#66758a]">Pesanan online yang sudah lunas</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-semibold text-[#66758a]">{{ formatNumber(filteredOrders.length) }} hasil</span>
                        </div>

                        <div class="divide-y divide-[#edf1f6] lg:hidden">
                            <button v-for="order in filteredOrders" :key="order.id" type="button" @click="selectedOrder = order" class="flex w-full items-center justify-between gap-4 px-5 py-5 text-left transition hover:bg-gray-50 sm:px-6">
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</span>
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="order.status_settlement === 'sudah_dicairkan' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ order.status_settlement === 'sudah_dicairkan' ? 'Sudah cair' : 'Belum cair' }}</span>
                                    </span>
                                    <span class="mt-1.5 block truncate text-sm text-[#66758a]">{{ order.pembeli?.name || 'Pembeli' }}</span>
                                    <span class="mt-1.5 block text-xs text-[#8795a7]">{{ formatDateTime(order.transaksi?.paid_at || order.transaksi?.waktu_pembayaran || order.created_at) }}</span>
                                </span>
                                <span class="shrink-0 text-right">
                                    <span class="block text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(order.total_harga) }}</span>
                                    <span class="mt-1.5 block text-xs text-[#8795a7]">Lihat detail →</span>
                                </span>
                            </button>
                        </div>

                        <div class="hidden overflow-x-auto lg:block">
                            <table class="w-full min-w-[820px] text-left text-sm">
                                <thead class="bg-gray-50 text-sm font-semibold text-[#111827]">
                                    <tr>
                                        <th class="px-5 py-5 font-semibold">Tanggal</th>
                                        <th class="px-5 py-5 font-semibold">Pesanan</th>
                                        <th class="px-5 py-5 font-semibold">Pembeli</th>
                                        <th class="px-5 py-5 font-semibold">Status pencairan</th>
                                        <th class="px-5 py-5 text-right font-semibold">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="order in filteredOrders" :key="order.id" class="transition hover:bg-gray-50">
                                        <td class="whitespace-nowrap px-5 py-5 text-xs text-[#66758a]">{{ formatDateTime(order.transaksi?.paid_at || order.transaksi?.waktu_pembayaran || order.created_at) }}</td>
                                        <td class="px-5 py-5"><button type="button" @click="selectedOrder = order" class="text-sm font-semibold text-[#0b3c6f] hover:underline">{{ order.nomor_antrean || `#${order.id}` }}</button></td>
                                        <td class="px-5 py-5 text-sm text-[#111827]">{{ order.pembeli?.name || 'Pembeli' }}</td>
                                        <td class="px-5 py-5"><span class="rounded-full px-3 py-1 text-xs font-semibold" :class="order.status_settlement === 'sudah_dicairkan' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ order.status_settlement === 'sudah_dicairkan' ? 'Sudah cair' : 'Belum cair' }}</span></td>
                                        <td class="whitespace-nowrap px-5 py-5 text-right text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(order.total_harga) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-if="loading && !filteredOrders.length" class="px-5 py-16 text-center">
                            <p class="text-sm font-semibold text-[#111827]">Memuat data pendapatan...</p>
                            <p class="mt-1.5 text-xs text-[#66758a]">Sedang mengambil daftar pesanan online lunas.</p>
                        </div>

                        <div v-else-if="!filteredOrders.length" class="px-5 py-16 text-center">
                            <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-[#f1f5f9] text-[#94a3b8]">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm7 0v5h5M9 13h6M9 17h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </div>
                            <p class="mt-4 text-sm font-semibold text-[#111827]">Belum ada data pendapatan</p>
                            <p class="mt-1.5 text-xs text-[#66758a]">Tidak ada pesanan online lunas pada filter ini.</p>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-gray-200 bg-gray-50 px-5 py-4 text-xs text-[#66758a] sm:px-6">
                            <span>{{ formatNumber(filteredOrders.length) }} pesanan</span>
                            <span>Total: <strong class="text-[#111827]">{{ formatCurrency(filteredTotal) }}</strong></span>
                        </div>
                    </section>
                </div>

                <div v-else class="space-y-5">
                    <div v-if="withdrawError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 sm:px-5 sm:py-4" role="alert">{{ withdrawError }}</div>
                    <div v-if="hasPendingWithdrawal" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Masih ada pengajuan yang menunggu pemeriksaan administrator. Pengajuan baru dapat dibuat setelah proses ini selesai.</div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <article v-for="withdrawal in withdrawals" :key="withdrawal.id" class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-sm sm:p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-[#66758a]">{{ withdrawal.kode_pengajuan }}</p>
                                    <p class="mt-3 break-words text-2xl font-bold tracking-tight text-[#111827]">{{ formatCurrency(withdrawal.total_nominal) }}</p>
                                    <p class="mt-1.5 text-sm text-[#66758a]">{{ withdrawal.bank_name }} · {{ maskBankAccount(withdrawal.bank_account_number) }}</p>
                                    <p class="mt-1.5 text-xs text-[#8795a7]">{{ formatDateTime(withdrawal.created_at) }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold" :class="withdrawalBadge(withdrawal.status)">{{ withdrawalLabel(withdrawal.status) }}</span>
                            </div>
                            <p v-if="withdrawal.catatan_admin" class="mt-4 rounded-lg bg-gray-50 px-4 py-4 text-xs leading-relaxed text-[#475569]">Catatan admin: {{ withdrawal.catatan_admin }}</p>
                            <p v-if="withdrawal.catatan_tenant" class="mt-2 text-xs text-[#66758a]">Catatan: {{ withdrawal.catatan_tenant }}</p>
                        </article>
                    </div>
                    <div v-if="(loading || loadingWithdraw) && !withdrawals.length" class="rounded-xl border border-gray-200 bg-white px-5 py-16 text-center">
                        <p class="text-sm font-semibold text-[#111827]">Memuat riwayat penarikan...</p>
                        <p class="mt-2 text-xs text-[#66758a]">Sedang mengambil daftar pengajuan penarikan dana.</p>
                    </div>
                    <div v-else-if="!withdrawals.length" class="rounded-xl border border-gray-200 bg-white px-5 py-16 text-center">
                        <p class="text-sm font-semibold text-[#111827]">Belum ada riwayat penarikan</p>
                        <p class="mt-2 text-xs text-[#66758a]">Pengajuan penarikan dana akan ditampilkan di sini.</p>
                    </div>
                </div>
            </div>

            <aside class="min-w-0 space-y-5 xl:col-span-4">
                <section data-reveal class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-bold text-[#111827]">Rekening Pencairan</h3>
                            <p class="mt-1.5 text-xs text-[#66758a]">Rekening terdaftar untuk menerima dana.</p>
                        </div>
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 9h18M5 9V19M9 9V19M15 9V19M19 9V19M3 19h18M12 3 3 7h18L12 3Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </span>
                    </div>
                    <div v-if="hasBankAccount" class="mt-5 rounded-lg bg-[#f5f7fa] p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-bold text-[#111827]">{{ stan.bank_name }}</p>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="isBankVerified ? 'bg-emerald-50 text-emerald-700' : stan.bank_account_status === 'revisi' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'">{{ bankStatusLabel }}</span>
                        </div>
                        <p class="mt-1.5 text-xs text-[#66758a]">{{ stan.bank_account_name }}</p>
                        <p class="mt-3 text-sm font-semibold tracking-wide text-[#111827]">{{ maskBankAccount(stan.bank_account_number) }}</p>
                    </div>
                    <div v-else class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-4 text-xs leading-relaxed text-amber-800">
                        Rekening belum lengkap. Lengkapi data rekening di Pengaturan Toko sebelum mengajukan pencairan.
                    </div>
                    <Link href="/stan/profil" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#0b3c6f] transition hover:text-[#092f56]">Kelola rekening <span aria-hidden="true">→</span></Link>
                </section>

                <section data-reveal class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-bold text-[#111827]">Status Penarikan</h3>
                            <p class="mt-1.5 text-xs text-[#66758a]">Pengajuan dana terbaru.</p>
                        </div>
                        <span v-if="latestWithdrawal" class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold" :class="withdrawalBadge(latestWithdrawal.status)">{{ withdrawalLabel(latestWithdrawal.status) }}</span>
                    </div>
                    <template v-if="latestWithdrawal">
                        <p class="mt-5 text-2xl font-bold tracking-tight text-[#111827]">{{ formatCurrency(latestWithdrawal.total_nominal) }}</p>
                        <p class="mt-1.5 text-sm text-[#66758a]">{{ latestWithdrawal.kode_pengajuan }}</p>
                        <p class="mt-1.5 text-xs text-[#8795a7]">{{ formatDateTime(latestWithdrawal.created_at) }}</p>
                        <p v-if="latestWithdrawal.catatan_admin" class="mt-4 rounded-lg bg-gray-50 px-4 py-4 text-xs leading-relaxed text-[#475569]">Catatan admin: {{ latestWithdrawal.catatan_admin }}</p>
                    </template>
                    <p v-else class="mt-5 rounded-lg bg-gray-50 px-4 py-5 text-xs text-[#66758a]">Belum ada pengajuan penarikan.</p>
                    <button type="button" @click="activeTab = 'penarikan'" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#0b3c6f] transition hover:text-[#092f56]">Lihat riwayat penarikan <span aria-hidden="true">→</span></button>
                </section>
            </aside>
        </section>

        <div v-if="showWithdrawModal" class="fixed inset-0 z-[70] flex items-end justify-center bg-[#0f172a]/50 md:items-center md:p-4" @click.self="closeWithdrawModal">
            <section role="dialog" aria-modal="true" aria-labelledby="withdraw-title" class="flex max-h-[94dvh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl md:max-h-[90vh] md:max-w-lg md:rounded-xl">
                <header class="shrink-0 border-b border-gray-200 px-5 pb-4 pt-4 sm:px-6 sm:pt-5">
                    <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-gray-200 md:hidden"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="withdraw-title" class="text-lg font-bold text-[#111827]">Tarik Dana</h2>
                            <p class="mt-1.5 text-xs text-[#66758a]">Periksa ringkasan dan rekening tujuan sebelum mengajukan.</p>
                        </div>
                        <button type="button" @click="closeWithdrawModal" :disabled="submittingWithdraw" class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-xl text-[#64748b] transition hover:bg-gray-100 disabled:opacity-50" aria-label="Tutup dialog">×</button>
                    </div>
                </header>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                    <section class="rounded-xl bg-[#0b3c6f] p-4 text-white sm:p-5">
                        <p class="text-xs font-medium text-white/75">Total penarikan yang diajukan</p>
                        <p class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-[28px]">{{ formatCurrency(saldoBisaDitarik) }}</p>
                        <div class="mt-3 flex items-center justify-between border-t border-white/15 pt-3 text-xs">
                            <span class="text-white/75">Pesanan online lunas</span>
                            <span class="font-semibold">{{ formatNumber(jumlahPesananDapatDitarik) }} pesanan</span>
                        </div>
                    </section>

                    <section class="rounded-xl border border-gray-200 p-4 sm:p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-[#111827]">Rekening Tujuan</h3>
                            <span class="rounded-full bg-[#edf3fa] px-2.5 py-1 text-xs font-semibold text-[#0b3c6f]">Rekening terdaftar</span>
                        </div>
                        <div v-if="hasBankAccount" class="mt-3 flex items-start gap-3">
                            <div class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 9h18M5 9V19M9 9V19M15 9V19M19 9V19M3 19h18M12 3 3 7h18L12 3Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-[#111827]">{{ stan.bank_name }}</p>
                                <p class="mt-1.5 text-xs text-[#66758a]">{{ stan.bank_account_name }}</p>
                                <p class="mt-1 text-sm font-semibold tracking-wide text-[#111827]">{{ stan.bank_account_number }}</p>
                            </div>
                        </div>
                        <div v-else class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-xs leading-relaxed text-amber-800">
                            Rekening belum lengkap. Lengkapi nama bank, nama pemilik, dan nomor rekening melalui menu Pengaturan Toko.
                            <Link href="/stan/profil" class="mt-2 inline-flex font-semibold text-[#0b3c6f] underline">Buka Pengaturan Toko</Link>
                        </div>
                        <p v-if="hasBankAccount" class="mt-3 text-xs leading-relaxed text-[#8795a7]">Pastikan rekening masih aktif dan data penerima sudah benar. Perubahan rekening dilakukan melalui menu Pengaturan Toko.</p>
                    </section>

                    <section>
                        <label for="withdraw-note" class="mb-1.5 block text-sm font-medium text-[#111827]">Catatan untuk administrator <span class="font-normal text-[#94a3b8]">(opsional)</span></label>
                        <textarea id="withdraw-note" v-model="withdrawForm.catatan_tenant" rows="3" maxlength="500" placeholder="Tambahkan catatan jika diperlukan..." class="w-full resize-none rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm text-[#111827] outline-none transition placeholder:text-gray-400 focus:border-[#0b3c6f] focus:ring-1 focus:ring-[#0b3c6f]"></textarea>
                        <p class="mt-1 text-right text-xs text-[#8795a7]">{{ withdrawForm.catatan_tenant.length }}/500</p>
                    </section>

                    <div class="rounded-lg bg-gray-50 px-4 py-3 text-xs leading-relaxed text-[#66758a]">Pengajuan mencakup seluruh saldo pesanan online lunas yang belum dicairkan. Nominal tidak dapat diubah dari halaman ini dan akan diperiksa oleh administrator.</div>
                    <div v-if="withdrawError" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700" role="alert">{{ withdrawError }}</div>
                </div>

                <footer class="shrink-0 border-t border-gray-200 bg-white px-5 pb-[max(1rem,env(safe-area-inset-bottom))] pt-4 sm:px-6 sm:pb-5">
                    <div class="flex gap-2">
                        <button type="button" @click="closeWithdrawModal" :disabled="submittingWithdraw" class="h-11 flex-1 rounded-lg border border-gray-300 px-4 text-sm font-semibold text-[#111827] transition hover:bg-gray-50 disabled:opacity-50">Batal</button>
                        <button type="button" @click="submitWithdraw" :disabled="submittingWithdraw || !hasBankAccount || hasPendingWithdrawal || saldoBisaDitarik <= 0" class="h-11 flex-[1.4] rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#092f56] disabled:cursor-not-allowed disabled:opacity-50">{{ submittingWithdraw ? 'Mengirim pengajuan...' : 'Konfirmasi penarikan' }}</button>
                    </div>
                </footer>
            </section>
        </div>

        <div v-if="selectedOrder" class="fixed inset-0 z-[75] flex items-end justify-center bg-[#0f172a]/50 md:items-center md:p-4" @click.self="selectedOrder = null">
            <section role="dialog" aria-modal="true" aria-labelledby="order-detail-title" class="max-h-[85vh] w-full overflow-y-auto rounded-t-2xl bg-white p-5 shadow-xl md:max-w-md md:rounded-xl">
                <div class="flex items-center justify-between gap-3 border-b border-gray-200 pb-3">
                    <h2 id="order-detail-title" class="text-lg font-bold text-[#111827]">Detail {{ selectedOrder.nomor_antrean || `#${selectedOrder.id}` }}</h2>
                    <button type="button" @click="selectedOrder = null" class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-xl text-[#64748b] transition hover:bg-gray-100" aria-label="Tutup detail">×</button>
                </div>
                <div class="mt-4 space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-3"><span class="text-[#66758a]">Pembeli</span><span class="text-right font-semibold text-[#111827]">{{ selectedOrder.pembeli?.name || 'Pembeli' }}</span></div>
                    <div class="flex items-start justify-between gap-3"><span class="text-[#66758a]">Waktu bayar</span><span class="text-right text-[#111827]">{{ formatDateTime(selectedOrder.transaksi?.paid_at || selectedOrder.transaksi?.waktu_pembayaran || selectedOrder.created_at) }}</span></div>
                    <div class="flex items-start justify-between gap-3"><span class="text-[#66758a]">Status pencairan</span><span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="selectedOrder.status_settlement === 'sudah_dicairkan' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ selectedOrder.status_settlement === 'sudah_dicairkan' ? 'Sudah cair' : 'Belum cair' }}</span></div>
                    <div class="flex items-start justify-between gap-3 border-t border-gray-200 pt-3"><span class="font-semibold text-[#66758a]">Total pesanan</span><span class="text-right text-base font-bold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</span></div>
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
[data-reveal] {
    opacity: 0;
    transform: translateY(14px);
    transition: opacity 420ms ease, transform 420ms cubic-bezier(0.2, 0.75, 0.25, 1);
    transition-delay: var(--reveal-delay, 0ms);
}

[data-reveal].is-visible {
    opacity: 1;
    transform: translateY(0);
}

@media (prefers-reduced-motion: reduce) {
    [data-reveal],
    [data-reveal].is-visible {
        opacity: 1;
        transform: none;
        transition: none;
    }
}
</style>
