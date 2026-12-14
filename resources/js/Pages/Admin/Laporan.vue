<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const activeTab = ref('laporan')

const summary = ref({
    total_pendapatan_lunas: 0,
    total_belum_dicairkan: 0,
    total_sudah_dicairkan: 0,
    total_pesanan_lunas: 0,
})
const stans = ref([])
const payoutStans = ref([])
const payoutSummary = ref({ total_belum_dicairkan: 0 })
const withdrawalRequests = ref([])
const withdrawalFilter = ref('menunggu')
const processingWithdrawalId = ref(null)
const showApproveModal = ref(false)
const approvingRequest = ref(null)
const approveNote = ref('')
const showRejectModal = ref(false)
const rejectingRequest = ref(null)
const rejectReason = ref('')
const rejectError = ref('')

const selectedPeriod = ref('hari')
const tanggalMulai = ref('')
const tanggalSelesai = ref('')
const search = ref('')
const payoutSearch = ref('')

const loading = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
let requestSequence = 0

const showDetailModal = ref(false)
const showConfirmModal = ref(false)
const detailLoading = ref(false)
const processingPayout = ref(false)
const detailError = ref('')
const actionError = ref('')
const selectedStan = ref(null)
const detailData = ref({
    stan: null,
    ringkasan: {},
    pesanans: [],
})
const detailStatus = ref('belum_dicairkan')
const selectedOrderIds = ref([])

async function apiRequest(url, options = {}) {
    const method = String(options.method || 'GET').toUpperCase()
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(options.headers || {}),
    }

    if (!['GET', 'HEAD'].includes(method)) {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        if (token) headers['X-CSRF-TOKEN'] = token
    }

    const requestOptions = {
        method,
        credentials: 'same-origin',
        headers,
    }

    if (options.body !== undefined) {
        headers['Content-Type'] = 'application/json'
        requestOptions.body = JSON.stringify(options.body)
    }

    const response = await fetch(url, requestOptions)
    const payload = await response.json().catch(() => ({}))

    if (!response.ok) {
        const validationMessage = payload.errors
            ? Object.values(payload.errors).flat()[0]
            : null
        throw new Error(validationMessage || payload.message || 'Permintaan gagal diproses.')
    }

    return payload
}

function localDate(date) {
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
}

function setPeriod(period) {
    selectedPeriod.value = period

    const today = new Date()
    const start = new Date(today)

    if (period === '7hari') {
        start.setDate(today.getDate() - 6)
    } else if (period === 'bulan') {
        start.setDate(1)
    }

    if (period !== 'custom') {
        tanggalMulai.value = localDate(start)
        tanggalSelesai.value = localDate(today)
    }
}

async function changePeriod(period) {
    setPeriod(period)
    await loadReport()
}

async function loadReport() {
    if (!tanggalMulai.value || !tanggalSelesai.value) {
        errorMessage.value = 'Tanggal mulai dan selesai harus diisi.'
        return
    }

    if (tanggalMulai.value > tanggalSelesai.value) {
        errorMessage.value = 'Tanggal mulai tidak boleh melewati tanggal selesai.'
        return
    }

    const currentRequest = ++requestSequence
    loading.value = true
    errorMessage.value = ''
    successMessage.value = ''

    try {
        const params = new URLSearchParams({
            tanggal_mulai: tanggalMulai.value,
            tanggal_selesai: tanggalSelesai.value,
        })

        // Laporan mengikuti periode yang dipilih.
        // Saldo pencairan diambil tanpa filter tanggal agar menunjukkan saldo tertunggak seluruh periode.
        const [reportPayload, payoutPayload, withdrawalPayload] = await Promise.all([
            apiRequest(`/api/admin/settlement?${params.toString()}`),
            apiRequest('/api/admin/settlement?hanya_belum_cair=1'),
            apiRequest('/api/admin/settlement/pengajuan'),
        ])

        if (currentRequest !== requestSequence) return

        const reportData = reportPayload.data ?? {}
        const payoutData = payoutPayload.data ?? {}

        summary.value = {
            ...summary.value,
            ...(reportData.ringkasan_foodcourt ?? {}),
        }
        stans.value = Array.isArray(reportData.stans) ? reportData.stans : []
        payoutStans.value = Array.isArray(payoutData.stans) ? payoutData.stans : []
        payoutSummary.value = payoutData.ringkasan_foodcourt ?? { total_belum_dicairkan: 0 }
        withdrawalRequests.value = Array.isArray(withdrawalPayload.data) ? withdrawalPayload.data : []
    } catch (error) {
        if (currentRequest === requestSequence) {
            errorMessage.value = error.message || 'Terjadi kesalahan saat memuat laporan.'
        }
    } finally {
        if (currentRequest === requestSequence) loading.value = false
    }
}

const totalTenantBertransaksi = computed(() => {
    return stans.value.filter(stan => Number(stan.jumlah_pesanan_lunas || 0) > 0).length
})

const averageOrder = computed(() => {
    const total = Number(summary.value.total_pendapatan_lunas || 0)
    const orders = Number(summary.value.total_pesanan_lunas || 0)
    return orders > 0 ? total / orders : 0
})

const filteredStans = computed(() => {
    const keyword = search.value.trim().toLowerCase()

    return [...stans.value]
        .filter(stan => {
            const values = [stan.nama_stan, stan.pemilik?.name, stan.pemilik?.email]
            return values.some(value => String(value ?? '').toLowerCase().includes(keyword))
        })
        .sort((a, b) => Number(b.total_pendapatan || 0) - Number(a.total_pendapatan || 0))
})

const filteredPayoutStans = computed(() => {
    const keyword = payoutSearch.value.trim().toLowerCase()

    return [...payoutStans.value]
        .filter(stan => {
            const values = [stan.nama_stan, stan.pemilik?.name, stan.pemilik?.email]
            return values.some(value => String(value ?? '').toLowerCase().includes(keyword))
        })
        .sort((a, b) => Number(b.saldo_belum_dicairkan || 0) - Number(a.saldo_belum_dicairkan || 0))
})

const pendingWithdrawalsCount = computed(() => {
    return withdrawalRequests.value.filter(item => item.status === 'menunggu').length
})

const filteredWithdrawals = computed(() => {
    if (withdrawalFilter.value === 'semua') return withdrawalRequests.value
    return withdrawalRequests.value.filter(item => item.status === withdrawalFilter.value)
})

function withdrawalStatusClass(status) {
    return {
        menunggu: 'bg-amber-50 text-amber-700 ring-amber-200',
        disetujui: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        ditolak: 'bg-rose-50 text-rose-700 ring-rose-200',
    }[status] || 'bg-gray-100 text-gray-600 ring-gray-200'
}

function withdrawalStatusLabel(status) {
    return {
        menunggu: 'Menunggu',
        disetujui: 'Disetujui',
        ditolak: 'Ditolak',
    }[status] || status
}

function approveWithdrawal(req) {
    approvingRequest.value = req
    approveNote.value = ''
    showApproveModal.value = true
}

function closeApproveModal() {
    if (processingWithdrawalId.value !== null) return
    showApproveModal.value = false
    approvingRequest.value = null
    approveNote.value = ''
}

async function submitApproveWithdrawal() {
    const req = approvingRequest.value
    if (!req) return

    processingWithdrawalId.value = req.id
    errorMessage.value = ''
    successMessage.value = ''

    try {
        const payload = await apiRequest(`/api/admin/settlement/pengajuan/${req.id}/setujui`, {
            method: 'POST',
            body: {
                catatan_admin: approveNote.value.trim() || null,
            },
        })
        showApproveModal.value = false
        approvingRequest.value = null
        approveNote.value = ''
        await loadReport()
        successMessage.value = payload.message || `Pengajuan ${req.kode_pengajuan} berhasil disetujui.`
    } catch (error) {
        errorMessage.value = error.message || 'Gagal menyetujui pengajuan pencairan.'
    } finally {
        processingWithdrawalId.value = null
    }
}

function openRejectWithdrawal(req) {
    rejectingRequest.value = req
    rejectReason.value = ''
    rejectError.value = ''
    showRejectModal.value = true
}

function closeRejectModal() {
    if (processingWithdrawalId.value !== null) return
    showRejectModal.value = false
    rejectingRequest.value = null
}

async function submitRejectWithdrawal() {
    if (!rejectingRequest.value) return
    if (!rejectReason.value.trim()) {
        rejectError.value = 'Alasan penolakan wajib diisi.'
        return
    }

    processingWithdrawalId.value = rejectingRequest.value.id
    rejectError.value = ''

    try {
        const payload = await apiRequest(`/api/admin/settlement/pengajuan/${rejectingRequest.value.id}/tolak`, {
            method: 'POST',
            body: { catatan_admin: rejectReason.value.trim() },
        })
        showRejectModal.value = false
        rejectingRequest.value = null
        await loadReport()
        successMessage.value = payload.message || 'Pengajuan pencairan telah ditolak.'
    } catch (error) {
        rejectError.value = error.message || 'Gagal menolak pengajuan pencairan.'
    } finally {
        processingWithdrawalId.value = null
    }
}

const detailOrders = computed(() => {
    return Array.isArray(detailData.value.pesanans) ? detailData.value.pesanans : []
})

const selectedOrders = computed(() => {
    const selectedIds = selectedOrderIds.value.map(Number)
    return detailOrders.value.filter(order => selectedIds.includes(Number(order.id)))
})

const selectedPayoutAmount = computed(() => {
    return selectedOrders.value.reduce((total, order) => total + Number(order.total_harga || 0), 0)
})

const allPendingOrdersSelected = computed(() => {
    return detailStatus.value === 'belum_dicairkan'
        && detailOrders.value.length > 0
        && detailOrders.value.every(order => selectedOrderIds.value.includes(Number(order.id)))
})

function getStanNumber(stan) {
    const name = String(stan?.nama_stan ?? '')
    const match = name.match(/^Stan\s*(\d+)\s*[-–—]\s*/i)
    if (match) return `STAN ${match[1]}`
    if (stan?.id_stan) return `STAN #${stan.id_stan}`
    return '-'
}

function getStanName(stan) {
    return String(stan?.nama_stan ?? '').replace(/^Stan\s*\d+\s*[-–—]\s*/i, '').trim() || '-'
}

function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0)
}

function formatNumber(value) {
    return Number(value || 0).toLocaleString('id-ID')
}

function formatDate(value) {
    if (!value) return '-'
    const [year, month, day] = String(value).slice(0, 10).split('-')
    if (!year || !month || !day) return '-'

    return new Date(Number(year), Number(month) - 1, Number(day)).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    })
}

function formatDateTime(value) {
    if (!value) return '-'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return '-'

    return date.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

function toggleOrderSelection(orderId, checked) {
    const id = Number(orderId)
    if (checked && !selectedOrderIds.value.includes(id)) {
        selectedOrderIds.value = [...selectedOrderIds.value, id]
    } else if (!checked) {
        selectedOrderIds.value = selectedOrderIds.value.filter(item => item !== id)
    }
}

function toggleSelectAll(checked) {
    selectedOrderIds.value = checked ? detailOrders.value.map(order => Number(order.id)) : []
}

async function openStanDetail(stan, status = 'belum_dicairkan') {
    selectedStan.value = stan
    detailStatus.value = status
    selectedOrderIds.value = []
    detailData.value = { stan: null, ringkasan: {}, pesanans: [] }
    detailError.value = ''
    showDetailModal.value = true
    await loadStanDetail()
}

async function loadStanDetail() {
    if (!selectedStan.value?.id_stan) return

    detailLoading.value = true
    detailError.value = ''

    try {
        const params = new URLSearchParams({ status_settlement: detailStatus.value })
        const payload = await apiRequest(
            `/api/admin/settlement/stan/${selectedStan.value.id_stan}?${params.toString()}`
        )

        detailData.value = payload.data ?? { stan: null, ringkasan: {}, pesanans: [] }
    } catch (error) {
        detailError.value = error.message || 'Rincian tenant gagal dimuat.'
    } finally {
        detailLoading.value = false
    }
}

async function changeDetailStatus(status) {
    detailStatus.value = status
    selectedOrderIds.value = []
    await loadStanDetail()
}

function openPayoutConfirmation() {
    actionError.value = ''
    if (selectedOrderIds.value.length === 0) {
        actionError.value = 'Pilih minimal satu pesanan yang akan dicatat pencairannya.'
        return
    }
    showConfirmModal.value = true
}

async function confirmPayout() {
    if (!selectedStan.value?.id_stan || selectedOrderIds.value.length === 0) return

    processingPayout.value = true
    actionError.value = ''

    try {
        const payload = await apiRequest(
            `/api/admin/settlement/stan/${selectedStan.value.id_stan}/cairkan`,
            {
                method: 'POST',
                body: { pesanan_ids: selectedOrderIds.value.map(Number) },
            }
        )

        const amount = Number(payload.data?.total_dana_dicairkan || selectedPayoutAmount.value)
        const count = Number(payload.data?.jumlah_pesanan_dicairkan || selectedOrderIds.value.length)

        showConfirmModal.value = false
        selectedOrderIds.value = []
        successMessage.value = `${formatNumber(count)} pesanan berhasil dicatat sebagai sudah dicairkan (${formatCurrency(amount)}).`

        await loadReport()
        detailStatus.value = 'sudah_dicairkan'
        await loadStanDetail()
    } catch (error) {
        actionError.value = error.message || 'Pencatatan pencairan gagal dilakukan.'
    } finally {
        processingPayout.value = false
    }
}

function closeDetailModal() {
    if (processingPayout.value) return
    showDetailModal.value = false
    showConfirmModal.value = false
    selectedOrderIds.value = []
}

function escapeExcel(value) {
    return String(value ?? '-').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&apos;',
    })[character])
}

function exportExcel() {
    const rows = [
        ['LAPORAN FOODCOURT'],
        ['Periode', `${formatDate(tanggalMulai.value)} - ${formatDate(tanggalSelesai.value)}`],
        [],
        ['RINGKASAN LAPORAN'],
        ['Total Pendapatan Online', Number(summary.value.total_pendapatan_lunas || 0)],
        ['Saldo Belum Dicairkan (Periode)', Number(summary.value.total_belum_dicairkan || 0)],
        ['Saldo Sudah Dicairkan (Periode)', Number(summary.value.total_sudah_dicairkan || 0)],
        ['Pesanan Terbayar', Number(summary.value.total_pesanan_lunas || 0)],
        ['Rata-rata per Pesanan', Math.round(averageOrder.value)],
        ['Tenant Bertransaksi', totalTenantBertransaksi.value],
        [],
        ['REKAP TENANT'],
        ['Nomor Stan', 'Nama Tenant', 'Pemilik', 'Email', 'Pesanan Terbayar', 'Pendapatan', 'Belum Dicairkan', 'Sudah Dicairkan'],
        ...filteredStans.value.map(stan => [
            getStanNumber(stan),
            getStanName(stan),
            stan.pemilik?.name || '-',
            stan.pemilik?.email || '-',
            Number(stan.jumlah_pesanan_lunas || 0),
            Number(stan.total_pendapatan || 0),
            Number(stan.saldo_belum_dicairkan || 0),
            Number(stan.saldo_sudah_dicairkan || 0),
        ]),
    ]

    const excelRows = rows.map(row => {
        const cells = row.map(value => {
            const type = typeof value === 'number' ? 'Number' : 'String'
            return `<Cell><Data ss:Type="${type}">${escapeExcel(value)}</Data></Cell>`
        }).join('')
        return `<Row>${cells}</Row>`
    }).join('')

    const content = `<?xml version="1.0"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    <Worksheet ss:Name="Laporan Foodcourt">
        <Table>${excelRows}</Table>
    </Worksheet>
</Workbook>`

    const blob = new Blob(['\ufeff', content], { type: 'application/vnd.ms-excel;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `laporan-foodcourt-${tanggalMulai.value}-${tanggalSelesai.value}.xls`
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

onMounted(async () => {
    setPeriod('hari')
    await loadReport()
})
</script>

<template>
    <Head title="Laporan Foodcourt" />

    <div class="w-full space-y-5">
        <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#6b7b90]">Manajemen keuangan</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#0b3c6f] sm:text-3xl">Laporan Foodcourt</h1>
                <p class="mt-1 text-sm text-gray-500">Pantau pendapatan dan pencairan saldo seluruh tenant.</p>
            </div>
            <button type="button" @click="loadReport" :disabled="loading" class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#dce4ee] bg-white px-4 py-2.5 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#f3f7fb] disabled:cursor-not-allowed disabled:opacity-50">
                <svg class="h-4 w-4" :class="{ 'animate-spin': loading }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 11a8.1 8.1 0 0 0-14.9-4M4 4v4h4M4 13a8.1 8.1 0 0 0 14.9 4M20 20v-4h-4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                {{ loading ? 'Memuat...' : 'Muat Ulang' }}
            </button>
        </section>

        <section v-if="errorMessage" class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <span class="font-bold">!</span><p>{{ errorMessage }}</p>
        </section>
        <section v-if="successMessage" class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <p>{{ successMessage }}</p>
            <button type="button" @click="successMessage = ''" class="font-bold" aria-label="Tutup pemberitahuan">&times;</button>
        </section>

        <nav class="flex flex-wrap gap-2 rounded-xl border border-[#dce4ee] bg-white p-2 shadow-sm">
            <button type="button" @click="activeTab = 'laporan'" class="inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition" :class="activeTab === 'laporan' ? 'bg-[#0b3c6f] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50'">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Ringkasan Laporan
            </button>
            <button type="button" @click="activeTab = 'pencairan'" class="inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition" :class="activeTab === 'pencairan' ? 'bg-[#0b3c6f] text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50'">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h18M5 7l1 13h12l1-13M9 7V5a3 3 0 0 1 6 0v2M9 12h6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Pemrosesan Pencairan
                <span v-if="pendingWithdrawalsCount || payoutStans.length" class="rounded-full bg-white/20 px-2 py-0.5 text-[11px]">{{ pendingWithdrawalsCount || payoutStans.length }}</span>
            </button>
        </nav>

        <template v-if="activeTab === 'laporan'">
            <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-end">
                    <div class="space-y-2">
                        <p class="text-sm font-semibold text-gray-700">Periode Laporan</p>
                        <div class="flex flex-wrap gap-2">
                            <button v-for="period in [{ label: 'Hari Ini', value: 'hari' }, { label: '7 Hari Terakhir', value: '7hari' }, { label: 'Bulan Ini', value: 'bulan' }]" :key="period.value" type="button" @click="changePeriod(period.value)" class="rounded-lg px-4 py-2 text-xs font-semibold transition" :class="selectedPeriod === period.value ? 'bg-[#0b3c6f] text-white shadow-sm' : 'border border-[#dce4ee] bg-white text-gray-600 hover:bg-gray-50'">
                                {{ period.label }}
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:flex xl:items-end">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Tanggal Mulai</label>
                            <input v-model="tanggalMulai" type="date" @change="selectedPeriod = 'custom'" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-blue-100 xl:w-40">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Tanggal Selesai</label>
                            <input v-model="tanggalSelesai" type="date" :min="tanggalMulai || undefined" @change="selectedPeriod = 'custom'" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-blue-100 xl:w-40">
                        </div>
                        <button type="button" @click="loadReport" :disabled="loading" class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">Terapkan</button>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#edf1f6] pt-3">
                    <p class="text-xs text-gray-500">Periode: <span class="font-semibold text-gray-700">{{ formatDate(tanggalMulai) }} – {{ formatDate(tanggalSelesai) }}</span></p>
                    <button type="button" @click="exportExcel" :disabled="loading || !stans.length" class="inline-flex items-center gap-2 rounded-lg border border-emerald-600 px-4 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Unduh Excel
                    </button>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 2xl:grid-cols-5">
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between"><p class="text-sm font-medium text-gray-500">Total Pendapatan Online</p><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-[#0b3c6f]"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h18M5 7l1 13h12l1-13M9 7V5a3 3 0 0 1 6 0v2M9 12h6" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
                    <p class="mt-4 text-xl font-bold tracking-tight text-[#0b3c6f]">{{ formatCurrency(summary.total_pendapatan_lunas) }}</p><p class="mt-1 text-xs text-gray-400">Pembayaran berhasil pada periode</p>
                </article>
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between"><p class="text-sm font-medium text-gray-500">Belum Dicairkan</p><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
                    <p class="mt-4 text-xl font-bold tracking-tight text-amber-700">{{ formatCurrency(summary.total_belum_dicairkan) }}</p><p class="mt-1 text-xs text-gray-400">Dalam periode laporan</p>
                </article>
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between"><p class="text-sm font-medium text-gray-500">Sudah Dicairkan</p><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
                    <p class="mt-4 text-xl font-bold tracking-tight text-emerald-700">{{ formatCurrency(summary.total_sudah_dicairkan) }}</p><p class="mt-1 text-xs text-gray-400">Dalam periode laporan</p>
                </article>
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between"><p class="text-sm font-medium text-gray-500">Pesanan Terbayar</p><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5H5v15h14V5h-3M9 3h6v4H9zM8 12l2.5 2.5L16 9" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
                    <p class="mt-4 text-2xl font-bold tracking-tight text-gray-900">{{ formatNumber(summary.total_pesanan_lunas) }}</p><p class="mt-1 text-xs text-gray-400">Pembayaran berhasil</p>
                </article>
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between"><p class="text-sm font-medium text-gray-500">Rata-rata per Pesanan</p><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19h16M6 16V9m6 7V5m6 11v-4" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
                    <p class="mt-4 text-xl font-bold tracking-tight text-[#0b3c6f]">{{ formatCurrency(averageOrder) }}</p><p class="mt-1 text-xs text-gray-400">Pendapatan dibagi pesanan terbayar</p>
                </article>
            </section>

            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-4 border-b border-[#edf1f6] p-5 sm:flex-row sm:items-center">
                    <div><h2 class="text-lg font-bold text-gray-900">Rekap Performa Tenant</h2><p class="mt-1 text-xs text-gray-500">Perbandingan transaksi dan pendapatan tenant pada periode terpilih.</p></div>
                    <div class="relative w-full sm:w-72">
                        <svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4" stroke-linecap="round"/></svg>
                        <input v-model="search" type="search" placeholder="Cari nama tenant atau pemilik..." class="w-full rounded-lg border border-[#dce4ee] py-2.5 pl-9 pr-3 text-sm outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-blue-100">
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b border-[#edf1f6] bg-[#f7f9fc]"><tr>
                            <th class="px-5 py-4 font-semibold text-gray-600">No.</th>
                            <th class="px-5 py-4 font-semibold text-gray-600">Tenant</th>
                            <th class="px-5 py-4 text-right font-semibold text-gray-600">Pesanan</th>
                            <th class="px-5 py-4 text-right font-semibold text-gray-600">Total Pendapatan</th>
                            <th class="px-5 py-4 text-right font-semibold text-gray-600">Belum Dicairkan</th>
                            <th class="px-5 py-4 text-center font-semibold text-gray-600">Rincian</th>
                        </tr></thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-if="loading"><td colspan="6" class="px-5 py-12 text-center text-gray-500"><span class="inline-block h-6 w-6 animate-spin rounded-full border-2 border-[#dce4ee] border-t-[#0b3c6f]"></span><p class="mt-2">Memuat data laporan...</p></td></tr>
                            <tr v-else-if="filteredStans.length === 0"><td colspan="6" class="px-5 py-14 text-center"><p class="font-semibold text-gray-600">Tidak ada data tenant</p><p class="mt-1 text-xs text-gray-400">Tidak ditemukan transaksi pada periode atau pencarian ini.</p></td></tr>
                            <tr v-for="(stan, index) in filteredStans" :key="stan.id_stan ?? index" class="transition hover:bg-[#f8fafc]">
                                <td class="whitespace-nowrap px-5 py-4 text-gray-500">{{ String(index + 1).padStart(2, '0') }}</td>
                                <td class="px-5 py-4"><div class="flex items-center gap-3"><div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-xs font-bold text-[#0b3c6f]">{{ getStanNumber(stan).replace('STAN ', '') }}</div><div class="min-w-0"><p class="font-semibold text-gray-900">{{ getStanName(stan) }}</p><p class="mt-0.5 text-xs text-gray-500">{{ stan.pemilik?.name || 'Pemilik tidak tersedia' }}</p></div></div></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-gray-700">{{ formatNumber(stan.jumlah_pesanan_lunas) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-bold text-[#0b3c6f]">{{ formatCurrency(stan.total_pendapatan) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-amber-700">{{ formatCurrency(stan.saldo_belum_dicairkan) }}</td>
                                <td class="px-5 py-4 text-center"><button type="button" @click="openStanDetail(stan, 'belum_dicairkan')" class="rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#f3f7fb]">Lihat Rincian</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-col justify-between gap-2 border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-3 sm:flex-row sm:items-center"><p class="text-xs text-gray-500">Menampilkan <span class="font-semibold text-gray-700">{{ filteredStans.length }}</span> dari <span class="font-semibold text-gray-700">{{ stans.length }}</span> tenant.</p><p class="text-xs text-gray-500">Diurutkan berdasarkan pendapatan tertinggi.</p></div>
            </section>
        </template>

        <template v-else>
            <section class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm"><p class="text-sm font-medium text-gray-500">Total Saldo Belum Dicairkan</p><p class="mt-3 text-2xl font-bold tracking-tight text-amber-700">{{ formatCurrency(payoutSummary.total_belum_dicairkan) }}</p><p class="mt-1 text-xs text-gray-400">Akumulasi seluruh periode.</p></article>
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm"><p class="text-sm font-medium text-gray-500">Tenant Memiliki Saldo</p><p class="mt-3 text-2xl font-bold tracking-tight text-[#0b3c6f]">{{ formatNumber(payoutStans.length) }} Tenant</p><p class="mt-1 text-xs text-gray-400">Tenant dengan pesanan lunas belum cair.</p></article>
                <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm"><p class="text-sm font-medium text-gray-500">Pengajuan Pencairan Menunggu</p><p class="mt-3 text-2xl font-bold tracking-tight text-emerald-700">{{ formatNumber(pendingWithdrawalsCount) }} Pengajuan</p><p class="mt-1 text-xs text-gray-400">Permintaan penarikan langsung dari tenant.</p></article>
            </section>

            <!-- DAFTAR PENGAJUAN PENCAIRAN DARI TENANT -->
            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-4 border-b border-[#edf1f6] p-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Pengajuan Pencairan dari Tenant</h2>
                        <p class="mt-1 text-xs leading-5 text-gray-500">Tinjau permintaan penarikan saldo, transfer ke rekening tujuan, lalu setujui untuk mencatat settlement otomatis.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="tab in [{ label: 'Menunggu', value: 'menunggu' }, { label: 'Disetujui', value: 'disetujui' }, { label: 'Ditolak', value: 'ditolak' }, { label: 'Semua', value: 'semua' }]"
                            :key="tab.value"
                            type="button"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                            :class="withdrawalFilter === tab.value ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-gray-600 hover:bg-gray-50'"
                            @click="withdrawalFilter = tab.value"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b border-[#edf1f6] bg-[#f7f9fc]">
                            <tr>
                                <th class="px-5 py-3.5 font-semibold text-gray-600">Kode & Waktu</th>
                                <th class="px-5 py-3.5 font-semibold text-gray-600">Tenant</th>
                                <th class="px-5 py-3.5 font-semibold text-gray-600">Rekening Tujuan</th>
                                <th class="px-5 py-3.5 text-right font-semibold text-gray-600">Nominal</th>
                                <th class="px-5 py-3.5 font-semibold text-gray-600">Status</th>
                                <th class="px-5 py-3.5 text-center font-semibold text-gray-600">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-if="filteredWithdrawals.length === 0">
                                <td colspan="6" class="px-5 py-10 text-center text-xs text-gray-500">
                                    Tidak ada pengajuan pencairan pada filter ini.
                                </td>
                            </tr>
                            <tr v-for="req in filteredWithdrawals" :key="req.id" class="transition hover:bg-[#f8fafc]">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="font-bold text-gray-900">{{ req.kode_pengajuan }}</p>
                                    <p class="mt-0.5 text-xs text-gray-500">{{ formatDateTime(req.created_at) }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-gray-900">{{ req.stan?.nama_stan || '-' }}</p>
                                    <p class="mt-0.5 text-xs text-gray-500">{{ req.pemohon?.name || '-' }}</p>
                                    <p v-if="req.catatan_tenant" class="mt-1 text-xs italic text-gray-600">"{{ req.catatan_tenant }}"</p>
                                </td>
                                <td class="px-5 py-4 text-xs">
                                    <p class="font-semibold text-gray-900">{{ req.bank_name }} · {{ req.bank_account_number }}</p>
                                    <p class="mt-0.5 text-gray-500">a.n. {{ req.bank_account_name }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <p class="font-bold text-[#0b3c6f]">{{ formatCurrency(req.total_nominal) }}</p>
                                    <p class="mt-0.5 text-xs text-gray-500">{{ formatNumber(req.jumlah_pesanan) }} pesanan</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset" :class="withdrawalStatusClass(req.status)">
                                        {{ withdrawalStatusLabel(req.status) }}
                                    </span>
                                    <p v-if="req.catatan_admin" class="mt-1 max-w-[180px] truncate text-[11px] text-gray-500" :title="req.catatan_admin">
                                        {{ req.catatan_admin }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-center">
                                    <div v-if="req.status === 'menunggu'" class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            :disabled="processingWithdrawalId === req.id"
                                            class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-50"
                                            @click="approveWithdrawal(req)"
                                        >
                                            {{ processingWithdrawalId === req.id ? 'Memproses...' : 'Setujui & Cairkan' }}
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="processingWithdrawalId === req.id"
                                            class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50"
                                            @click="openRejectWithdrawal(req)"
                                        >
                                            Tolak
                                        </button>
                                    </div>
                                    <span v-else class="text-xs text-gray-400">Selesai diproses</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-4 border-b border-[#edf1f6] p-5 sm:flex-row sm:items-center">
                    <div><h2 class="text-lg font-bold text-gray-900">Saldo Tenant yang Belum Dicairkan</h2><p class="mt-1 text-xs leading-5 text-gray-500">Pilih tenant untuk memeriksa rincian pesanan dan mencatat pencairan saldo.</p></div>
                    <div class="relative w-full sm:w-72"><svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4" stroke-linecap="round"/></svg><input v-model="payoutSearch" type="search" placeholder="Cari tenant atau pemilik..." class="w-full rounded-lg border border-[#dce4ee] py-2.5 pl-9 pr-3 text-sm outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-blue-100"></div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-sm">
                        <thead class="border-b border-[#edf1f6] bg-[#f7f9fc]"><tr><th class="px-5 py-4 font-semibold text-gray-600">Tenant</th><th class="px-5 py-4 text-right font-semibold text-gray-600">Pesanan Belum Cair</th><th class="px-5 py-4 text-right font-semibold text-gray-600">Saldo Tersedia</th><th class="px-5 py-4 text-right font-semibold text-gray-600">Sudah Dicairkan</th><th class="px-5 py-4 text-center font-semibold text-gray-600">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-if="loading"><td colspan="5" class="px-5 py-12 text-center text-gray-500">Memuat data saldo tenant...</td></tr>
                            <tr v-else-if="filteredPayoutStans.length === 0"><td colspan="5" class="px-5 py-14 text-center"><p class="font-semibold text-gray-600">Tidak ada saldo yang menunggu pencairan</p><p class="mt-1 text-xs text-gray-400">Semua saldo tenant sudah dicairkan atau belum memiliki transaksi lunas.</p></td></tr>
                            <tr v-for="stan in filteredPayoutStans" :key="stan.id_stan" class="transition hover:bg-[#f8fafc]">
                                <td class="px-5 py-4"><div class="flex items-center gap-3"><div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-xs font-bold text-[#0b3c6f]">{{ getStanNumber(stan).replace('STAN ', '') }}</div><div><p class="font-semibold text-gray-900">{{ getStanName(stan) }}</p><p class="mt-0.5 text-xs text-gray-500">{{ stan.pemilik?.name || 'Pemilik tidak tersedia' }} · {{ stan.pemilik?.email || '-' }}</p></div></div></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-gray-700">{{ formatNumber(stan.jumlah_pesanan_belum_dicairkan) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-bold text-amber-700">{{ formatCurrency(stan.saldo_belum_dicairkan) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-emerald-700">{{ formatCurrency(stan.saldo_sudah_dicairkan) }}</td>
                                <td class="px-5 py-4 text-center"><button type="button" @click="openStanDetail(stan, 'belum_dicairkan')" class="rounded-lg bg-[#0b3c6f] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#164d80]">Proses Pencairan</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-3"><p class="text-xs text-gray-500">Daftar ini menampilkan saldo tertunggak dari seluruh periode.</p></div>
            </section>
        </template>
    </div>

    <div v-if="showDetailModal" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-3 sm:p-6" @click.self="closeDetailModal">
        <section class="my-auto flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <header class="flex items-start justify-between gap-4 border-b border-[#e8edf3] px-5 py-4 sm:px-6">
                <div><p class="text-xs font-semibold uppercase tracking-wider text-[#7b899b]">Detail saldo tenant</p><h2 class="mt-1 text-lg font-bold text-[#0b3c6f]">{{ getStanName(selectedStan) }}</h2><p class="mt-1 text-xs text-gray-500">{{ selectedStan?.pemilik?.name || 'Pemilik tidak tersedia' }} · {{ selectedStan?.pemilik?.email || '-' }}</p></div>
                <button type="button" @click="closeDetailModal" class="rounded-lg p-2 text-xl leading-none text-gray-400 transition hover:bg-gray-100 hover:text-gray-700" aria-label="Tutup">&times;</button>
            </header>

            <div class="overflow-y-auto px-5 py-5 sm:px-6">
                <div v-if="detailError" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ detailError }}</div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <article class="rounded-xl border border-[#e4eaf1] bg-[#f8fafc] p-4"><p class="text-xs font-medium text-gray-500">Total Pendapatan</p><p class="mt-2 text-lg font-bold text-[#0b3c6f]">{{ formatCurrency(detailData.ringkasan?.total_pendapatan) }}</p></article>
                    <article class="rounded-xl border border-amber-100 bg-amber-50/70 p-4"><p class="text-xs font-medium text-amber-800">Belum Dicairkan</p><p class="mt-2 text-lg font-bold text-amber-800">{{ formatCurrency(detailData.ringkasan?.saldo_belum_dicairkan) }}</p></article>
                    <article class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4"><p class="text-xs font-medium text-emerald-800">Sudah Dicairkan</p><p class="mt-2 text-lg font-bold text-emerald-800">{{ formatCurrency(detailData.ringkasan?.saldo_sudah_dicairkan) }}</p></article>
                </div>

                <div class="mt-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div><h3 class="font-bold text-gray-900">Rincian Pesanan</h3><p class="mt-1 text-xs text-gray-500">Periksa daftar pesanan sesuai status pencairan.</p></div>
                    <div class="inline-flex rounded-lg border border-[#dce4ee] bg-gray-50 p-1">
                        <button type="button" @click="changeDetailStatus('belum_dicairkan')" class="rounded-md px-3 py-2 text-xs font-semibold transition" :class="detailStatus === 'belum_dicairkan' ? 'bg-white text-[#0b3c6f] shadow-sm' : 'text-gray-500 hover:text-gray-800'">Belum Dicairkan</button>
                        <button type="button" @click="changeDetailStatus('sudah_dicairkan')" class="rounded-md px-3 py-2 text-xs font-semibold transition" :class="detailStatus === 'sudah_dicairkan' ? 'bg-white text-[#0b3c6f] shadow-sm' : 'text-gray-500 hover:text-gray-800'">Riwayat Dicairkan</button>
                    </div>
                </div>

                <div v-if="detailStatus === 'belum_dicairkan' && detailOrders.length" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-4 py-3">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-gray-700"><input type="checkbox" :checked="allPendingOrdersSelected" @change="toggleSelectAll($event.target.checked)" class="h-4 w-4 rounded border-gray-300 text-[#0b3c6f] focus:ring-[#0b3c6f]"> Pilih semua pesanan belum dicairkan</label>
                    <p class="text-xs text-gray-500">Terpilih: <span class="font-bold text-[#0b3c6f]">{{ formatNumber(selectedOrderIds.length) }} pesanan</span> · <span class="font-bold text-[#0b3c6f]">{{ formatCurrency(selectedPayoutAmount) }}</span></p>
                </div>

                <div class="mt-3 overflow-x-auto rounded-xl border border-[#e6ebf1]">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead class="bg-[#f7f9fc] text-xs text-gray-600"><tr><th v-if="detailStatus === 'belum_dicairkan'" class="w-12 px-4 py-3">Pilih</th><th class="px-4 py-3">Pesanan</th><th class="px-4 py-3">Pembeli</th><th class="px-4 py-3">Waktu Pembayaran</th><th class="px-4 py-3 text-right">Total</th></tr></thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-if="detailLoading"><td :colspan="detailStatus === 'belum_dicairkan' ? 5 : 4" class="px-4 py-10 text-center text-gray-500">Memuat rincian pesanan...</td></tr>
                            <tr v-else-if="detailOrders.length === 0"><td :colspan="detailStatus === 'belum_dicairkan' ? 5 : 4" class="px-4 py-10 text-center text-sm text-gray-500">{{ detailStatus === 'belum_dicairkan' ? 'Tidak ada pesanan yang menunggu pencairan.' : 'Belum ada riwayat pencairan untuk tenant ini.' }}</td></tr>
                            <tr v-for="order in detailOrders" :key="order.id" class="hover:bg-gray-50">
                                <td v-if="detailStatus === 'belum_dicairkan'" class="px-4 py-3"><input type="checkbox" :checked="selectedOrderIds.includes(Number(order.id))" @change="toggleOrderSelection(order.id, $event.target.checked)" class="h-4 w-4 rounded border-gray-300 text-[#0b3c6f] focus:ring-[#0b3c6f]"></td>
                                <td class="px-4 py-3"><p class="font-semibold text-gray-800">#{{ order.id }}</p><p class="mt-0.5 text-[11px] text-gray-400">{{ order.transaksi?.kode_transaksi || 'Transaksi online' }}</p></td>
                                <td class="px-4 py-3"><p class="font-medium text-gray-700">{{ order.pembeli?.name || 'Pembeli' }}</p><p class="mt-0.5 text-[11px] text-gray-400">{{ order.pembeli?.email || '-' }}</p></td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-600">{{ formatDateTime(order.transaksi?.paid_at || order.created_at) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-gray-800">{{ formatCurrency(order.total_harga) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-xs leading-5 text-blue-900">
                    Pencatatan pada halaman ini hanya mengubah status settlement pesanan. Transfer dana harus dilakukan admin melalui kanal bank di luar aplikasi dan diverifikasi sebelum pencairan dicatat.
                </div>
                <div v-if="actionError" class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ actionError }}</div>
            </div>

            <footer class="flex flex-col-reverse justify-between gap-3 border-t border-[#e8edf3] bg-[#fafbfd] px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <p class="text-xs text-gray-500">{{ detailStatus === 'belum_dicairkan' ? 'Pilih pesanan yang sudah ditransfer untuk mencatat pencairannya.' : 'Ini adalah daftar pesanan yang status settlement-nya sudah selesai.' }}</p>
                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <button type="button" @click="closeDetailModal" class="rounded-lg border border-[#dce4ee] bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50">Tutup</button>
                    <button v-if="detailStatus === 'belum_dicairkan'" type="button" @click="openPayoutConfirmation" :disabled="detailLoading || selectedOrderIds.length === 0" class="rounded-lg bg-[#0b3c6f] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50">Catat Pencairan ({{ formatNumber(selectedOrderIds.length) }})</button>
                </div>
            </footer>
        </section>
    </div>

    <div v-if="showConfirmModal" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4">
        <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 2.8 19h18.4L12 3Z" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 9v4m0 3h.01" stroke-linecap="round"/></svg></div>
            <h2 class="mt-4 text-lg font-bold text-gray-900">Konfirmasi Pencatatan Pencairan</h2>
            <p class="mt-2 text-sm leading-6 text-gray-600">Anda akan mengubah status <span class="font-semibold text-gray-900">{{ formatNumber(selectedOrderIds.length) }} pesanan</span> milik <span class="font-semibold text-gray-900">{{ getStanName(selectedStan) }}</span> menjadi sudah dicairkan.</p>
            <div class="mt-4 rounded-xl bg-[#f7f9fc] p-4"><p class="text-xs text-gray-500">Total yang akan dicatat</p><p class="mt-1 text-xl font-bold text-[#0b3c6f]">{{ formatCurrency(selectedPayoutAmount) }}</p></div>
            <p class="mt-3 text-xs leading-5 text-gray-500">Pastikan transfer ke tenant sudah berhasil dilakukan. Sistem tidak melakukan transfer dana secara otomatis.</p>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="showConfirmModal = false" :disabled="processingPayout" class="rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 disabled:opacity-50">Kembali</button>
                <button type="button" @click="confirmPayout" :disabled="processingPayout" class="rounded-lg bg-[#0b3c6f] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ processingPayout ? 'Memproses...' : 'Ya, Catat Pencairan' }}</button>
            </div>
        </section>
    </div>

    <div v-if="showApproveModal && approvingRequest" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" @click.self="closeApproveModal">
        <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h2 class="mt-4 text-lg font-bold text-gray-900">Setujui &amp; Catat Pencairan</h2>
            <p class="mt-1 text-xs leading-5 text-gray-500">
                Pastikan transfer ke rekening tujuan sudah dilakukan sebelum menyetujui pengajuan <span class="font-semibold text-gray-800">{{ approvingRequest.kode_pengajuan }}</span>.
            </p>
            <div class="mt-4 space-y-2 rounded-xl bg-[#f7f9fc] p-4 text-xs">
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500">Tenant</span>
                    <span class="text-right font-semibold text-gray-900">{{ approvingRequest.stan_name || getStanName(approvingRequest.stan) }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500">Rekening Tujuan</span>
                    <span class="text-right font-semibold text-gray-900">{{ approvingRequest.bank_name }} · {{ approvingRequest.bank_account_number }}</span>
                </div>
                <div v-if="approvingRequest.bank_account_name" class="flex justify-between gap-2">
                    <span class="text-gray-500">Atas Nama</span>
                    <span class="text-right font-semibold text-gray-900">{{ approvingRequest.bank_account_name }}</span>
                </div>
                <div class="flex justify-between gap-2 border-t border-[#e5eaf1] pt-2">
                    <span class="text-gray-500">Total Pencairan</span>
                    <span class="text-base font-bold text-emerald-700">{{ formatCurrency(approvingRequest.total_nominal) }}</span>
                </div>
            </div>
            <div class="mt-4">
                <label class="mb-1.5 block text-xs font-semibold text-gray-700">Catatan Admin (opsional)</label>
                <textarea v-model="approveNote" rows="2" maxlength="500" placeholder="Contoh: Ditransfer via BRI, ref #12345" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2 text-sm outline-none focus:border-[#0b3c6f]"></textarea>
            </div>
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" :disabled="processingWithdrawalId !== null" class="rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 disabled:opacity-50" @click="closeApproveModal">Batal</button>
                <button type="button" :disabled="processingWithdrawalId !== null" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50" @click="submitApproveWithdrawal">
                    {{ processingWithdrawalId !== null ? 'Memproses...' : 'Ya, Setujui & Cairkan' }}
                </button>
            </div>
        </section>
    </div>

    <div v-if="showRejectModal && rejectingRequest" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" @click.self="closeRejectModal">
        <section class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h2 class="text-lg font-bold text-gray-900">Tolak Pengajuan {{ rejectingRequest.kode_pengajuan }}</h2>
            <p class="mt-1 text-xs leading-5 text-gray-500">
                Saldo pesanan tetap berstatus belum dicairkan agar tenant dapat memperbaiki data dan mengajukan kembali.
            </p>
            <form class="mt-4 space-y-4" @submit.prevent="submitRejectWithdrawal">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700">Alasan Penolakan</label>
                    <textarea
                        v-model="rejectReason"
                        rows="3"
                        maxlength="500"
                        placeholder="Contoh: Nomor rekening tidak valid atau nama pemilik tidak sesuai..."
                        class="w-full resize-y rounded-lg border border-[#dce4ee] px-3.5 py-2.5 text-sm outline-none focus:border-[#0b3c6f]"
                    ></textarea>
                    <p v-if="rejectError" class="mt-1 text-xs text-rose-600">{{ rejectError }}</p>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" :disabled="processingWithdrawalId !== null" class="rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50" @click="closeRejectModal">Batal</button>
                    <button type="submit" :disabled="processingWithdrawalId !== null" class="rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-50">
                        {{ processingWithdrawalId !== null ? 'Menyimpan...' : 'Tolak Pengajuan' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</template>