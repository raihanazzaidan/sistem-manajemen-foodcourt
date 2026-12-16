
<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

// NAVIGASI HALAMAN
const tabs = [
    { id: 'pengaturan', label: 'Pengaturan Pembayaran' },
    { id: 'transaksi', label: 'Monitoring Transaksi' },
    { id: 'refund', label: 'Pengembalian Dana' },
    { id: 'integrasi', label: 'Status Integrasi' },
    { id: 'aktivitas', label: 'Log Aktivitas' },
]
const activeTab = ref('pengaturan')

// KONFIGURASI API
const API = { settings: '/api/admin/pengaturan-pembayaran', transactions: '/api/admin/pembayaran/transaksi', refunds: '/api/admin/pembayaran/refund', integration: '/api/admin/pembayaran/integrasi', activities: '/api/admin/pembayaran/log-aktivitas' }

// PENGATURAN PEMBAYARAN
const defaultSettings = { qris_enabled: true, qris_expiry_minutes: 15, payment_timeout_minutes: 15, auto_cancel_expired: true, allow_repayment: true, max_payment_attempts: 2, payment_instructions: 'Silakan pindai kode QRIS untuk menyelesaikan pembayaran.' }
const settings = ref({ ...defaultSettings })
const originalSettings = ref(null)
const expiryOptions = [{ label: '15 Menit', value: 15 }, { label: '30 Menit', value: 30 }, { label: '1 Jam', value: 60 }, { label: '2 Jam', value: 120 }, { label: '3 Jam', value: 180 }]
const timeoutOptions = [{ label: '15 Menit', value: 15 }, { label: '30 Menit', value: 30 }, { label: '1 Jam', value: 60 }, { label: '2 Jam', value: 120 }, { label: '3 Jam', value: 180 }]
const attemptOptions = [{ label: '1 Kali', value: 1 }, { label: '2 Kali', value: 2 }, { label: '3 Kali', value: 3 }]

// DATA INTEGRASI
const integration = ref({ provider: '-', mode: '-', merchant_id: '', configured: false, server_key_configured: false, client_key_configured: false, webhook_url: '', webhook_status: 'Belum diketahui', last_webhook_at: null, last_sync_at: null })
const webhookLogs = ref([])

// DATA TRANSAKSI
const transactions = ref([])
const transactionFilters = ref({ search: '', status: 'Semua', tanggal_mulai: '', tanggal_selesai: '' })

// DATA REFUND
const refunds = ref([])
const refundFilters = ref({ search: '', status: 'Semua', tanggal_mulai: '', tanggal_selesai: '' })

// DATA AKTIVITAS
const activities = ref([])
const activityFilters = ref({ search: '', jenis: 'Semua', tanggal_mulai: '', tanggal_selesai: '' })

// STATUS REQUEST
const loading = ref({ settings: false, transactions: false, refunds: false, integration: false, activities: false })
const savingSettings = ref(false)
const syncingId = ref(null)
const refundActionId = ref(null)
const errors = ref({ settings: '', transactions: '', refunds: '', integration: '', activities: '' })
const toastMessage = ref('')
const toastType = ref('success')

// STATUS PERUBAHAN
const hasChanges = computed(() => originalSettings.value ? JSON.stringify(settings.value) !== JSON.stringify(originalSettings.value) : false)
const integrationReady = computed(() => Boolean(integration.value.server_key_configured && integration.value.client_key_configured))

// FORMAT DATA
const formatCurrency = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value) || 0)

function formatDate(value) {
    if (!value) return '-'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return value
    return date.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

function statusClass(status) {
    const value = String(status || '').toLowerCase()
    if (['settlement', 'paid', 'berhasil', 'approved', 'disetujui', 'selesai', 'normal'].includes(value)) return 'bg-emerald-50 text-emerald-700'
    if (['refund', 'refunded'].includes(value)) return 'bg-blue-50 text-blue-700'
    if (['pending', 'menunggu', 'diproses', 'sandbox'].includes(value)) return 'bg-amber-50 text-amber-700'
    if (['expire', 'expired', 'cancel', 'cancelled', 'deny', 'rejected', 'gagal', 'ditolak', 'bermasalah'].includes(value)) return 'bg-red-50 text-red-700'
    return 'bg-gray-100 text-gray-600'
}

function statusLabel(status) {
    const labels = {
        settlement: 'Berhasil',
        paid: 'Berhasil',
        pending: 'Menunggu',
        expire: 'Kedaluwarsa',
        expired: 'Kedaluwarsa',
        cancel: 'Dibatalkan',
        cancelled: 'Dibatalkan',
        deny: 'Ditolak',
        rejected: 'Ditolak',
        approved: 'Disetujui',
        refund: 'Dana Dikembalikan',
        refunded: 'Dana Dikembalikan',
    }
    const value = String(status || '-').toLowerCase()
    return labels[value] || status || '-'
}

// REQUEST API
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''

async function apiRequest(url, { method = 'GET', body = null } = {}) {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    if (method !== 'GET') headers['X-CSRF-TOKEN'] = csrfToken()
    if (body !== null) headers['Content-Type'] = 'application/json'

    const response = await fetch(url, { method, credentials: 'same-origin', headers, ...(body !== null ? { body: JSON.stringify(body) } : {}) })
    const payload = await response.json().catch(() => ({}))

    if (!response.ok) {
        const validationMessage = payload.errors ? Object.values(payload.errors).flat()[0] : null
        throw new Error(validationMessage || payload.message || 'Permintaan tidak dapat diproses.')
    }
    return payload
}

function buildQuery(filters) {
    const params = new URLSearchParams()
    Object.entries(filters).forEach(([key, value]) => {
        if (value && value !== 'Semua') params.set(key, value)
    })
    return params.toString()
}

// NOTIFIKASI
function showToast(message, type = 'success') {
    toastMessage.value = message
    toastType.value = type
    window.clearTimeout(showToast.timer)
    showToast.timer = window.setTimeout(() => { toastMessage.value = '' }, 3500)
}

// MEMUAT PENGATURAN
async function loadSettings() {
    loading.value.settings = true
    errors.value.settings = ''
    try {
        const payload = await apiRequest(API.settings)
        const data = payload.data || {}
        settings.value = { ...defaultSettings, ...(data.settings || {}) }
        integration.value = { ...integration.value, ...(data.integration || {}) }
        originalSettings.value = { ...settings.value }
    } catch (error) {
        errors.value.settings = error.message
    } finally {
        loading.value.settings = false
    }
}

// MENYIMPAN PENGATURAN
async function saveSettings() {
    if (!hasChanges.value || savingSettings.value) return
    if (settings.value.qris_expiry_minutes > settings.value.payment_timeout_minutes) {
        errors.value.settings = 'Masa berlaku QRIS tidak boleh lebih lama daripada batas waktu pembayaran.'
        return
    }
    if (settings.value.qris_enabled && !integration.value.server_key_configured) {
        errors.value.settings = `Konfigurasi ${integration.value.provider || 'Payment Gateway'} belum lengkap. QRIS belum dapat diaktifkan.`
        return
    }
    if (originalSettings.value?.qris_enabled && !settings.value.qris_enabled) {
        const confirmed = window.confirm('Nonaktifkan QRIS untuk transaksi baru? Transaksi yang sudah dibuat tetap mengikuti statusnya.')
        if (!confirmed) return
    }
    savingSettings.value = true
    errors.value.settings = ''
    try {
        const payload = await apiRequest(API.settings, { method: 'PUT', body: { ...settings.value } })
        settings.value = { ...settings.value, ...(payload.data?.settings || {}) }
        integration.value = { ...integration.value, ...(payload.data?.integration || {}) }
        originalSettings.value = { ...settings.value }
        showToast(payload.message || 'Pengaturan pembayaran berhasil disimpan.')
    } catch (error) {
        errors.value.settings = error.message
        showToast(error.message, 'error')
    } finally {
        savingSettings.value = false
    }
}

function resetSettings() {
    if (!originalSettings.value) return
    settings.value = { ...originalSettings.value }
    errors.value.settings = ''
}

// MONITORING TRANSAKSI
async function loadTransactions() {
    loading.value.transactions = true
    errors.value.transactions = ''
    try {
        const query = buildQuery(transactionFilters.value)
        const payload = await apiRequest(`${API.transactions}${query ? `?${query}` : ''}`)
        transactions.value = payload.data?.items ?? payload.data?.transaksi ?? []
    } catch (error) {
        errors.value.transactions = error.message
    } finally {
        loading.value.transactions = false
    }
}

// MEMERIKSA STATUS TRANSAKSI KE GATEWAY
async function syncTransaction(transaction) {
    if (!transaction?.id || syncingId.value !== null) return
    const confirmed = window.confirm(`Periksa ulang status transaksi ${transaction.kode_transaksi || transaction.id} ke ${integration.value.provider || 'gateway'}?`)
    if (!confirmed) return
    syncingId.value = transaction.id
    try {
        const payload = await apiRequest(`${API.transactions}/${transaction.id}/sinkronisasi`, { method: 'POST' })
        showToast(payload.message || 'Pemeriksaan status transaksi selesai.')
        await loadTransactions()
    } catch (error) {
        showToast(error.message, 'error')
    } finally {
        syncingId.value = null
    }
}

// PENGEMBALIAN DANA
async function loadRefunds() {
    loading.value.refunds = true
    errors.value.refunds = ''
    try {
        const query = buildQuery(refundFilters.value)
        const payload = await apiRequest(`${API.refunds}${query ? `?${query}` : ''}`)
        refunds.value = payload.data?.items ?? payload.data?.refunds ?? []
    } catch (error) {
        errors.value.refunds = error.message
    } finally {
        loading.value.refunds = false
    }
}

async function processRefund(refund, action) {
    if (!refund?.id || refundActionId.value !== null) return
    let reason = ''
    if (action === 'tolak') {
        reason = window.prompt('Masukkan alasan penolakan refund:')
        if (reason === null || !reason.trim()) return
    }
    const actionLabel = action === 'setujui' ? 'menyetujui' : 'menolak'
    const confirmed = window.confirm(`Apakah Anda yakin ingin ${actionLabel} permintaan refund ${refund.kode_transaksi || ''}?`)
    if (!confirmed) return
    refundActionId.value = refund.id
    try {
        const payload = await apiRequest(`${API.refunds}/${refund.id}/${action}`, { method: 'POST', body: action === 'tolak' ? { alasan: reason } : {} })
        showToast(payload.message || 'Permintaan refund berhasil diproses.')
        await loadRefunds()
    } catch (error) {
        showToast(error.message, 'error')
    } finally {
        refundActionId.value = null
    }
}

// STATUS INTEGRASI DAN WEBHOOK
async function loadIntegration() {
    loading.value.integration = true
    errors.value.integration = ''
    try {
        const payload = await apiRequest(API.integration)
        integration.value = { ...integration.value, ...(payload.data?.integration || {}) }
        webhookLogs.value = payload.data?.webhook_logs ?? []
    } catch (error) {
        errors.value.integration = error.message
    } finally {
        loading.value.integration = false
    }
}

// LOG AKTIVITAS PEMBAYARAN
async function loadActivities() {
    loading.value.activities = true
    errors.value.activities = ''
    try {
        const query = buildQuery(activityFilters.value)
        const payload = await apiRequest(`${API.activities}${query ? `?${query}` : ''}`)
        activities.value = payload.data?.items ?? payload.data?.logs ?? []
    } catch (error) {
        errors.value.activities = error.message
    } finally {
        loading.value.activities = false
    }
}

// NAVIGASI TAB DAN MUAT ULANG DATA
async function changeTab(tab) {
    activeTab.value = tab
    if (tab === 'pengaturan') await loadSettings()
    if (tab === 'transaksi') await loadTransactions()
    if (tab === 'refund') await loadRefunds()
    if (tab === 'integrasi') await loadIntegration()
    if (tab === 'aktivitas') await loadActivities()
}

async function refreshCurrentTab() {
    if (activeTab.value === 'pengaturan') await loadSettings()
    if (activeTab.value === 'transaksi') await loadTransactions()
    if (activeTab.value === 'refund') await loadRefunds()
    if (activeTab.value === 'integrasi') await loadIntegration()
    if (activeTab.value === 'aktivitas') await loadActivities()
}
onMounted(async () => {
    const requestedTab = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('tab') : null
    const validTabIds = tabs.map(t => t.id)
    if (requestedTab && validTabIds.includes(requestedTab) && requestedTab !== 'pengaturan') {
        await Promise.all([loadSettings(), changeTab(requestedTab)])
    } else {
        await loadSettings()
    }
})
</script>

<template>
    <Head title="Manajemen Pembayaran" />
    <div class="w-full space-y-6">
<!-- HEADER -->
        <section class="flex flex-wrap items-center justify-between gap-4">
            <div><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">MANAJEMEN PEMBAYARAN</h2></div>
            <button type="button" @click="refreshCurrentTab" :disabled="Object.values(loading).some(Boolean)" class="rounded-lg border border-[#dce4ee] bg-white px-4 py-2.5 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:opacity-50">{{ Object.values(loading).some(Boolean) ? 'Memuat...' : 'Muat Ulang' }}</button>
        </section>
<!-- NOTIFIKASI -->
        <section v-if="toastMessage" class="flex items-center justify-between gap-3 rounded-lg border px-4 py-3 text-sm" :class="toastType === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'">
            {{ toastMessage }}
            <button type="button" @click="toastMessage = ''" class="font-semibold">Tutup</button>
        </section>
<!-- IDENTITAS PAYMENT GATEWAY -->
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#edf3fa] text-[#0b3c6f]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <path d="M2 10h20M6 15h4"/>
                    </svg>
                </div>
                <div><h3 class="font-bold text-[#111827]">{{ integration.provider && integration.provider !== '-' ? `${integration.provider} Payment Gateway` : 'Payment Gateway' }}</h3></div>
            </div>
            <span class="rounded-full px-3 py-1.5 text-xs font-semibold" :class="integrationReady ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ integrationReady ? 'Konfigurasi tersedia' : 'Perlu pemeriksaan' }}</span>
        </section>
<!-- NAVIGASI -->
    <nav class="flex gap-2 overflow-x-auto border-b border-[#dce4ee]" aria-label="Navigasi manajemen pembayaran">
        <button v-for="tab in tabs" :key="tab.id" type="button" @click="changeTab(tab.id)" class="shrink-0 border-b-2 px-4 py-3 text-sm font-semibold transition" :class="activeTab === tab.id ? 'border-[#0b3c6f] text-[#0b3c6f]' : 'border-transparent text-gray-500 hover:text-[#0b3c6f]'">{{ tab.label }}</button>
    </nav>
<!-- PENGATURAN PEMBAYARAN -->
        <section v-if="activeTab === 'pengaturan'" class="space-y-5">
            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="border-b border-[#edf1f6] px-5 py-4 sm:px-6"><h3 class="font-bold text-[#111827]">Konfigurasi QRIS Dinamis</h3></div>
                <div v-if="errors.settings" class="mx-5 mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 sm:mx-6">{{ errors.settings }}</div>
                <div class="divide-y divide-[#edf1f6]">
                    <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-5 sm:px-6">
                        <div><p class="text-sm font-semibold text-[#111827]">Aktivasi pembayaran QRIS</p></div>
                        <label class="flex cursor-pointer items-center gap-3">
                            <span class="text-sm font-semibold" :class="settings.qris_enabled ? 'text-emerald-700' : 'text-gray-500'">{{ settings.qris_enabled ? 'Aktif' : 'Nonaktif' }}</span>
                            <input v-model="settings.qris_enabled" type="checkbox" class="peer sr-only" :disabled="loading.settings || savingSettings || !integration.server_key_configured">
                            <span class="relative h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-[#0b3c6f] peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100 peer-disabled:opacity-50 after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-5"></span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-5 px-5 py-5 sm:grid-cols-2 sm:px-6">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Masa berlaku QRIS</label>
                            <select v-model.number="settings.qris_expiry_minutes" :disabled="loading.settings || savingSettings" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f] disabled:bg-gray-50">
                                <option v-for="option in expiryOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Batas waktu pembayaran</label>
                            <select v-model.number="settings.payment_timeout_minutes" :disabled="loading.settings || savingSettings" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f] disabled:bg-gray-50">
                                <option v-for="option in timeoutOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-5 px-5 py-5 sm:grid-cols-2 sm:px-6">
                        <div>
                            <p class="text-sm font-semibold text-[#111827]">Pembatalan otomatis</p>
                            <p class="mt-1 text-xs text-gray-500">Pesanan yang kedaluwarsa dapat dibatalkan otomatis.</p>
                        </div>
                        <label class="flex cursor-pointer items-center gap-3 sm:justify-end">
                            <span class="text-sm font-medium text-gray-600">{{ settings.auto_cancel_expired ? 'Aktif' : 'Nonaktif' }}</span>
                            <input v-model="settings.auto_cancel_expired" type="checkbox" class="peer sr-only" :disabled="loading.settings || savingSettings">
                            <span class="relative h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-[#0b3c6f] peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100 after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-5"></span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-5 px-5 py-5 sm:grid-cols-2 sm:px-6">
                        <div>
                            <p class="text-sm font-semibold text-[#111827]">Izinkan pembayaran ulang</p>
                            <p class="mt-1 text-xs text-gray-500">Mengizinkan pembuatan QRIS baru ketika pembayaran sebelumnya kedaluwarsa.</p>
                        </div>
                        <label class="flex cursor-pointer items-center gap-3 sm:justify-end">
                            <span class="text-sm font-medium text-gray-600">{{ settings.allow_repayment ? 'Diizinkan' : 'Tidak diizinkan' }}</span>
                            <input v-model="settings.allow_repayment" type="checkbox" class="peer sr-only" :disabled="loading.settings || savingSettings">
                            <span class="relative h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-[#0b3c6f] peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100 after:absolute after:left-1 after:top-1 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-5"></span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-5 px-5 py-5 sm:grid-cols-2 sm:px-6">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Maksimal percobaan pembayaran</label>
                            <select v-model.number="settings.max_payment_attempts" :disabled="loading.settings || savingSettings" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f] disabled:bg-gray-50">
                                <option v-for="option in attemptOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Metode pembayaran</label>
                            <div class="flex min-h-[46px] items-center gap-2 rounded-lg border border-[#dce4ee] bg-gray-50 px-3">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span class="text-sm font-semibold text-gray-700">QRIS Dinamis</span>
                                <span class="ml-auto text-xs text-gray-500">Metode aktif</span>
                            </div>
                        </div>
                    </div>
                    <div class="px-5 py-5 sm:px-6">
                        <label class="mb-2 block text-sm font-semibold text-gray-700">Instruksi pembayaran</label>
                        <textarea v-model="settings.payment_instructions" rows="3" maxlength="500" :disabled="loading.settings || savingSettings" class="w-full resize-y rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f] disabled:bg-gray-50" placeholder="Tuliskan instruksi pembayaran untuk mahasiswa."></textarea>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-4 sm:px-6">
                    <p class="text-xs text-gray-500">{{ hasChanges ? 'Terdapat perubahan yang belum disimpan.' : 'Pengaturan sudah sesuai dengan data tersimpan.' }}</p>
                    <div class="flex gap-2">
                        <button type="button" @click="resetSettings" :disabled="!hasChanges || savingSettings" class="rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 disabled:opacity-40">Batal</button>
                        <button type="button" @click="saveSettings" :disabled="!hasChanges || savingSettings || loading.settings" class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50">{{ savingSettings ? 'Menyimpan...' : 'Simpan Pengaturan' }}</button>
                    </div>
                </div>
            </section>
            <section class="rounded-xl border border-[#dce4ee] bg-[#f8fafc] p-4">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#0b3c6f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 11v5M12 8h.01"/>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-[#111827]">Informasi pengaturan</p>
                        <p class="mt-1 text-xs leading-5 text-gray-500">Masa berlaku QRIS dan batas waktu pembayaran harus diselaraskan. Pembatalan pesanan hanya boleh dilakukan setelah sistem memastikan transaksi belum berhasil dibayar.</p>
                    </div>
                </div>
            </section>
        </section>
<!-- MONITORING TRANSAKSI -->
        <section v-else-if="activeTab === 'transaksi'" class="space-y-5">
            <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <div class="mb-4"><h3 class="font-bold text-[#111827]">Monitoring Transaksi</h3></div>
                <form @submit.prevent="loadTransactions" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-6">
                    <div class="xl:col-span-2"><label class="mb-1.5 block text-xs font-medium text-gray-500">Pencarian</label><input v-model="transactionFilters.search" type="text" placeholder="Cari kode / mahasiswa / tenant" class="h-11 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Status</label><select v-model="transactionFilters.status" class="h-11 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"><option>Semua</option><option value="pending">Menunggu Pembayaran</option><option value="settlement">Berhasil</option><option value="expire">Kedaluwarsa</option><option value="cancel">Dibatalkan</option><option value="refund">Dana Dikembalikan</option></select></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Dari Tanggal</label><input v-model="transactionFilters.tanggal_mulai" type="date" class="h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Sampai Tanggal</label><input v-model="transactionFilters.tanggal_selesai" type="date" class="h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <button type="submit" :disabled="loading.transactions" class="h-11 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">{{ loading.transactions ? 'Memuat...' : 'Terapkan Filter' }}</button>
                </form>
                <div class="mt-3 flex justify-end"><button type="button" @click="transactionFilters = { search: '', status: 'Semua', tanggal_mulai: '', tanggal_selesai: '' }; loadTransactions()" class="text-xs font-semibold text-[#0b3c6f] hover:underline">Reset Filter</button></div>
            </section>
            <section v-if="errors.transactions" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errors.transactions }}</section>
            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="border-b border-[#edf1f6] px-5 py-4"><h3 class="font-bold text-[#111827]">Daftar Transaksi Pembayaran</h3></div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-[#f8fafc] text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Kode Transaksi</th>
                                <th class="px-5 py-4 font-semibold">Mahasiswa</th>
                                <th class="px-5 py-4 font-semibold">Tenant</th>
                                <th class="px-5 py-4 font-semibold">Nominal</th>
                                <th class="px-5 py-4 font-semibold">Waktu</th>
                                <th class="px-5 py-4 font-semibold">Status</th>
                                <th class="px-5 py-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-for="item in transactions" :key="item.id" class="hover:bg-[#fafbfd]">
                                <td class="px-5 py-4 font-semibold text-[#0b3c6f]">{{ item.kode_transaksi || '-' }}</td>
                                <td class="px-5 py-4"><p class="font-medium text-gray-800">{{ item.nama_pembeli || item.pembeli?.name || '-' }}</p><p class="mt-0.5 text-xs text-gray-500">{{ item.email_pembeli || item.pembeli?.email || '-' }}</p></td>
                                <td class="px-5 py-4 text-gray-600">{{ item.nama_tenant || item.tenant?.nama_stan || '-' }}</td>
                                <td class="px-5 py-4 font-semibold text-gray-800">{{ formatCurrency(item.total_bayar) }}</td>
                                <td class="px-5 py-4 text-gray-500">{{ formatDate(item.created_at) }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass(item.status_pembayaran)">{{ statusLabel(item.status_pembayaran) }}</span></td>
                                <td class="px-5 py-4 text-right"><button type="button" @click="syncTransaction(item)" :disabled="syncingId === item.id" class="rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#edf3fa] disabled:opacity-50">{{ syncingId === item.id ? 'Memeriksa...' : 'Periksa Status' }}</button></td>
                            </tr>
                            <tr v-if="!transactions.length && !loading.transactions"><td colspan="7" class="px-5 py-12 text-center"><p class="font-semibold text-gray-600">Belum ada data transaksi</p><p class="mt-1 text-xs text-gray-400">Belum ada transaksi pembayaran yang sesuai dengan filter.</p></td></tr>
                            <tr v-if="loading.transactions"><td colspan="7" class="px-5 py-12 text-center text-sm text-gray-500">Memuat data transaksi...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
<!-- PENGEMBALIAN DANA -->
        <section v-else-if="activeTab === 'refund'" class="space-y-5">
            <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <div class="mb-4"><h3 class="font-bold text-[#111827]">Pengelolaan Pengembalian Dana</h3></div>
                <form @submit.prevent="loadRefunds" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Pencarian</label><input v-model="refundFilters.search" type="text" placeholder="Cari kode transaksi / mahasiswa" class="h-11 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Status Refund</label><select v-model="refundFilters.status" class="h-11 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"><option>Semua</option><option value="pending">Menunggu Persetujuan</option><option value="approved">Disetujui</option><option value="rejected">Ditolak</option></select></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Dari Tanggal</label><input v-model="refundFilters.tanggal_mulai" type="date" class="h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Sampai Tanggal</label><input v-model="refundFilters.tanggal_selesai" type="date" class="h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <button type="submit" :disabled="loading.refunds" class="h-11 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">{{ loading.refunds ? 'Memuat...' : 'Terapkan Filter' }}</button>
                </form>
            </section>
            <section v-if="errors.refunds" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errors.refunds }}</section>
            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="border-b border-[#edf1f6] px-5 py-4"><h3 class="font-bold text-[#111827]">Daftar Permintaan Refund</h3></div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[950px] text-left text-sm">
                        <thead class="bg-[#f8fafc] text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Kode Transaksi</th>
                                <th class="px-5 py-4 font-semibold">Mahasiswa</th>
                                <th class="px-5 py-4 font-semibold">Alasan</th>
                                <th class="px-5 py-4 font-semibold">Nominal</th>
                                <th class="px-5 py-4 font-semibold">Tanggal</th>
                                <th class="px-5 py-4 font-semibold">Status</th>
                                <th class="px-5 py-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-for="item in refunds" :key="item.id" class="hover:bg-[#fafbfd]">
                                <td class="px-5 py-4 font-semibold text-[#0b3c6f]">{{ item.kode_transaksi || '-' }}</td>
                                <td class="px-5 py-4"><p class="font-medium text-gray-800">{{ item.nama_pembeli || '-' }}</p><p class="mt-0.5 text-xs text-gray-500">{{ item.nama_tenant || '-' }}</p></td>
                                <td class="max-w-[230px] px-5 py-4 text-gray-600">{{ item.alasan || '-' }}</td>
                                <td class="px-5 py-4 font-semibold text-gray-800">{{ formatCurrency(item.nominal) }}</td>
                                <td class="px-5 py-4 text-gray-500">{{ formatDate(item.created_at) }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass(item.status)">{{ statusLabel(item.status) }}</span></td>
                                <td class="px-5 py-4 text-right">
                                    <div v-if="item.status === 'pending'" class="flex flex-wrap items-center justify-end gap-2">
                                        <button type="button" @click="processRefund(item, 'tolak')" :disabled="refundActionId === item.id" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50">Tolak</button>
                                        <button v-if="item.can_approve !== false" type="button" @click="processRefund(item, 'setujui')" :disabled="refundActionId === item.id" class="rounded-lg bg-[#0b3c6f] px-3 py-2 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ refundActionId === item.id ? 'Memproses...' : 'Setujui' }}</button>
                                        <span v-else class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-medium text-slate-500">Pesanan sudah siap/selesai</span>
                                    </div>
                                    <span v-else class="text-xs text-gray-400">Tidak ada tindakan</span>
                                </td>
                            </tr>
                            <tr v-if="!refunds.length && !loading.refunds"><td colspan="7" class="px-5 py-12 text-center"><p class="font-semibold text-gray-600">Belum ada permintaan refund</p><p class="mt-1 text-xs text-gray-400">Permintaan pengembalian dana akan muncul di bagian ini.</p></td></tr>
                            <tr v-if="loading.refunds"><td colspan="7" class="px-5 py-12 text-center text-sm text-gray-500">Memuat data refund...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
<!-- STATUS INTEGRASI -->
        <section v-else-if="activeTab === 'integrasi'" class="space-y-5">
            <section v-if="errors.integration" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errors.integration }}</section>
            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="border-b border-[#edf1f6] px-5 py-4 sm:px-6"><h3 class="font-bold text-[#111827]">Informasi Integrasi {{ integration.provider && integration.provider !== '-' ? integration.provider : 'Payment Gateway' }}</h3></div>
                <div class="grid grid-cols-1 gap-6 p-5 sm:grid-cols-2 sm:p-6">
                    <div><p class="text-xs text-gray-500">Payment Gateway</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ integration.provider || '-' }}</p></div>
                    <div><p class="text-xs text-gray-500">Mode Integrasi</p><p class="mt-1 text-sm font-semibold" :class="integration.mode === 'Production' ? 'text-emerald-700' : 'text-amber-600'">{{ integration.mode || '-' }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ integration.provider === 'iPaymu' ? 'Virtual Account (VA)' : 'Merchant ID' }}</p><p class="mt-1 break-all text-sm font-semibold text-[#111827]">{{ integration.merchant_id || 'Belum dikonfigurasi' }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ integration.provider === 'iPaymu' ? 'API Key' : 'Server Key' }}</p><p class="mt-1 text-sm font-semibold" :class="integration.server_key_configured ? 'text-emerald-700' : 'text-red-600'">{{ integration.server_key_configured ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</p></div>
                    <div v-if="integration.provider !== 'iPaymu'"><p class="text-xs text-gray-500">Client Key</p><p class="mt-1 text-sm font-semibold" :class="integration.client_key_configured ? 'text-emerald-700' : 'text-red-600'">{{ integration.client_key_configured ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</p></div>
                    <div><p class="text-xs text-gray-500">Status Konfigurasi</p><p class="mt-1 text-sm font-semibold" :class="integrationReady ? 'text-emerald-700' : 'text-amber-600'">{{ integrationReady ? 'Siap digunakan' : 'Perlu pemeriksaan' }}</p></div>
                    <div v-if="false"><p class="text-xs text-gray-500">Status Webhook</p><span class="mt-1 inline-block rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass(integration.webhook_status)">{{ integration.webhook_status || 'Belum diketahui' }}</span></div>
                    <div><p class="text-xs text-gray-500">Notifikasi Terakhir</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ formatDate(integration.last_webhook_at) }}</p></div>
                    <div class="sm:col-span-2"><p class="text-xs text-gray-500">Webhook Notification URL</p><p class="mt-1 break-all text-sm font-medium text-[#0b3c6f]">{{ integration.webhook_url || '-' }}</p></div>
                    <div><p class="text-xs text-gray-500">Sinkronisasi Terakhir</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ formatDate(integration.last_sync_at) }}</p></div>
                </div>
            </section>
            <section v-if="false" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="border-b border-[#edf1f6] px-5 py-4">
                    <h3 class="font-bold text-[#111827]">Riwayat Notifikasi Webhook</h3>
                    <p class="mt-1 text-xs text-gray-500">Riwayat notifikasi transaksi yang diterima dan diproses sistem.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[750px] text-left text-sm">
                        <thead class="bg-[#f8fafc] text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Waktu</th>
                                <th class="px-5 py-4 font-semibold">Event</th>
                                <th class="px-5 py-4 font-semibold">Kode Transaksi</th>
                                <th class="px-5 py-4 font-semibold">Hasil Pemrosesan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-for="item in webhookLogs" :key="item.id" class="hover:bg-[#fafbfd]">
                                <td class="px-5 py-4 text-gray-500">{{ formatDate(item.received_at) }}</td>
                                <td class="px-5 py-4 font-medium text-gray-800">{{ item.event || '-' }}</td>
                                <td class="px-5 py-4 text-[#0b3c6f]">{{ item.kode_transaksi || item.transaction_id || '-' }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass(item.processing_status)">{{ item.processing_status || '-' }}</span></td>
                            </tr>
                            <tr v-if="!webhookLogs.length && !loading.integration"><td colspan="4" class="px-5 py-10 text-center text-sm text-gray-400">Belum ada riwayat webhook.</td></tr>
                            <tr v-if="loading.integration"><td colspan="4" class="px-5 py-10 text-center text-sm text-gray-500">Memuat riwayat webhook...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
<!-- LOG AKTIVITAS -->
        <section v-else-if="activeTab === 'aktivitas'" class="space-y-5">
            <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <div class="mb-4"><h3 class="font-bold text-[#111827]">Log Aktivitas Pembayaran</h3></div>
                <form @submit.prevent="loadActivities" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Pencarian</label><input v-model="activityFilters.search" type="text" placeholder="Cari pengguna / aktivitas" class="h-11 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Jenis Aktivitas</label><select v-model="activityFilters.jenis" class="h-11 w-full rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"><option>Semua</option><option value="pengaturan">Pengaturan</option><option value="transaksi">Transaksi</option><option value="refund">Refund</option><option value="integrasi">Integrasi</option></select></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Dari Tanggal</label><input v-model="activityFilters.tanggal_mulai" type="date" class="h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div><label class="mb-1.5 block text-xs font-medium text-gray-500">Sampai Tanggal</label><input v-model="activityFilters.tanggal_selesai" type="date" class="h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <button type="submit" :disabled="loading.activities" class="h-11 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">{{ loading.activities ? 'Memuat...' : 'Terapkan Filter' }}</button>
                </form>
            </section>
            <section v-if="errors.activities" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errors.activities }}</section>
            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="border-b border-[#edf1f6] px-5 py-4"><h3 class="font-bold text-[#111827]">Riwayat Aktivitas</h3></div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[750px] text-left text-sm">
                        <thead class="bg-[#f8fafc] text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Pengguna</th>
                                <th class="px-5 py-4 font-semibold">Aktivitas</th>
                                <th class="px-5 py-4 font-semibold">Objek</th>
                                <th class="px-5 py-4 font-semibold">Jenis</th>
                                <th class="px-5 py-4 font-semibold">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#edf1f6]">
                            <tr v-for="item in activities" :key="item.id" class="hover:bg-[#fafbfd]">
                                <td class="px-5 py-4 font-medium text-gray-800">{{ item.pengguna || item.user?.name || '-' }}</td>
                                <td class="px-5 py-4 text-gray-600">{{ item.aktivitas || item.description || '-' }}</td>
                                <td class="px-5 py-4 text-gray-600">{{ item.objek || item.subject || '-' }}</td>
                                <td class="px-5 py-4"><span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ item.jenis || item.type || '-' }}</span></td>
                                <td class="px-5 py-4 text-gray-500">{{ formatDate(item.waktu || item.created_at) }}</td>
                            </tr>
                            <tr v-if="!activities.length && !loading.activities"><td colspan="5" class="px-5 py-10 text-center text-sm text-gray-400">Belum ada aktivitas pembayaran.</td></tr>
                            <tr v-if="loading.activities"><td colspan="5" class="px-5 py-10 text-center text-sm text-gray-500">Memuat log aktivitas...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
    </div>
</template>
