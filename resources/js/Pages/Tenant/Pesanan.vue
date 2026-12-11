<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatCurrency, formatDateTime, formatNumber, orderStatusClass, orderStatusLabel, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
    mejas: { type: Array, default: () => [] },
})

const orders = ref([...props.pesanans])
const menus = ref([])
const loading = ref(false)
const savingWalkIn = ref(false)
const updatingId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')
const search = ref('')
const statusFilter = ref('semua')
const typeFilter = ref('semua')
const dateFilter = ref('')
const showWalkInModal = ref(false)
const showDetailModal = ref(false)
const selectedOrder = ref(null)
const autoRefresh = ref(true)
const pollingSyncing = ref(false)
const lastSyncedAt = ref('')
const POLL_INTERVAL_MS = 15000
let pollTimer = null

const walkInForm = ref({
    tipe_order: 'take-away',
    id_meja: '',
    items: [{ id_menu: '', jumlah: 1, catatan: '' }],
})

const statusOptions = [
    { label: 'Semua pesanan aktif', value: 'semua' },
    { label: 'Sedang diproses', value: 'sedang diproses' },
    { label: 'Siap diambil', value: 'siap diambil' },
    { label: 'Selesai', value: 'selesai' },
]

const filteredOrders = computed(() => {
    const keyword = search.value.trim().toLowerCase()
    return [...orders.value]
        .filter(order => {
            const matchSearch = !keyword || [order.nomor_antrean, order.pembeli?.name, order.transaksi?.kode_transaksi, order.id]
                .some(value => String(value ?? '').toLowerCase().includes(keyword))
            const matchType = typeFilter.value === 'semua' || order.tipe_pesanan === typeFilter.value
            return matchSearch && matchType
        })
        .sort((a, b) => new Date(a.created_at) - new Date(b.created_at))
})

const processingCount = computed(() => orders.value.filter(order => order.status === 'sedang diproses').length)
const readyCount = computed(() => orders.value.filter(order => order.status === 'siap diambil').length)
const availableMenus = computed(() => menus.value.filter(menu => Number(menu.stok) > 0))
const walkInTotal = computed(() => walkInForm.value.items.reduce((total, item) => {
    const menu = menus.value.find(record => Number(record.id) === Number(item.id_menu))
    return total + (menu ? Number(menu.harga) * Number(item.jumlah || 0) : 0)
}, 0))
const detailItems = computed(() => selectedOrder.value?.menu_pesanans || selectedOrder.value?.menuPesanans || [])

function updateLastSyncedTime() {
    lastSyncedAt.value = new Date().toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    })
}

async function loadOrders({ silent = false } = {}) {
    if (!props.stan?.id) return
    if (silent && (loading.value || pollingSyncing.value || updatingId.value !== null || savingWalkIn.value)) return

    if (silent) {
        pollingSyncing.value = true
    } else {
        loading.value = true
        errorMessage.value = ''
    }

    const params = new URLSearchParams()
    if (statusFilter.value !== 'semua') params.set('status', statusFilter.value)
    if (dateFilter.value) params.set('tanggal', dateFilter.value)
    try {
        const payload = await tenantRequest(`/api/penjual/pesanan${params.toString() ? `?${params.toString()}` : ''}`)
        const fetched = Array.isArray(payload.data?.pesanans) ? payload.data.pesanans : []
        orders.value = fetched
        if (selectedOrder.value) {
            const refreshed = fetched.find(item => Number(item.id) === Number(selectedOrder.value.id))
            if (refreshed) selectedOrder.value = refreshed
        }
        updateLastSyncedTime()
    } catch (error) {
        if (!silent) {
            errorMessage.value = error.message || 'Daftar pesanan gagal dimuat.'
        }
    } finally {
        if (silent) {
            pollingSyncing.value = false
        } else {
            loading.value = false
        }
    }
}

function startPolling() {
    stopPolling()
    if (!autoRefresh.value || !props.stan?.id) return
    pollTimer = window.setInterval(() => {
        if (!document.hidden && autoRefresh.value) {
            loadOrders({ silent: true })
        }
    }, POLL_INTERVAL_MS)
}

function stopPolling() {
    if (pollTimer !== null) {
        window.clearInterval(pollTimer)
        pollTimer = null
    }
}

function toggleAutoRefresh() {
    autoRefresh.value = !autoRefresh.value
    if (autoRefresh.value) {
        loadOrders({ silent: true })
        startPolling()
    } else {
        stopPolling()
    }
}

function handleVisibilityChange() {
    if (!document.hidden && autoRefresh.value && props.stan?.id) {
        loadOrders({ silent: true })
    }
}

async function loadMenus() {
    if (!props.stan?.id) return
    try {
        const payload = await tenantRequest(`/api/menu?id_stan=${encodeURIComponent(props.stan.id)}`)
        menus.value = Array.isArray(payload.data) ? payload.data : []
    } catch (error) {
        errorMessage.value = error.message || 'Daftar menu untuk pesanan Walk-In gagal dimuat.'
    }
}

async function applyFilters() {
    await loadOrders()
}

async function resetFilters() {
    search.value = ''
    statusFilter.value = 'semua'
    typeFilter.value = 'semua'
    dateFilter.value = ''
    await loadOrders()
}

async function updateOrderStatus(order, newStatus) {
    const actionText = newStatus === 'siap diambil' ? 'menandai pesanan siap diambil' : 'menyelesaikan pesanan'
    if (!window.confirm(`Yakin ingin ${actionText} ${order.nomor_antrean || `#${order.id}`}?`)) return

    updatingId.value = order.id
    errorMessage.value = ''
    successMessage.value = ''
    try {
        const payload = await tenantRequest(`/api/penjual/pesanan/${order.id}/status`, {
            method: 'PATCH',
            body: { status: newStatus },
        })
        const updated = payload.data
        orders.value = orders.value.map(item => Number(item.id) === Number(updated.id) ? updated : item)
        successMessage.value = payload.message || 'Status pesanan berhasil diperbarui.'
        if (selectedOrder.value?.id === updated.id) selectedOrder.value = updated
    } catch (error) {
        errorMessage.value = error.message || 'Status pesanan gagal diperbarui.'
    } finally {
        updatingId.value = null
    }
}

function openWalkIn() {
    errorMessage.value = ''
    walkInForm.value = { tipe_order: 'take-away', id_meja: '', items: [{ id_menu: '', jumlah: 1, catatan: '' }] }
    showWalkInModal.value = true
    if (!menus.value.length) loadMenus()
}

function addWalkInItem() {
    walkInForm.value.items.push({ id_menu: '', jumlah: 1, catatan: '' })
}

function removeWalkInItem(index) {
    if (walkInForm.value.items.length === 1) {
        walkInForm.value.items[0] = { id_menu: '', jumlah: 1, catatan: '' }
        return
    }
    walkInForm.value.items.splice(index, 1)
}

function closeWalkIn() {
    if (savingWalkIn.value) return
    showWalkInModal.value = false
}

function validateWalkIn() {
    if (!props.stan?.id) return 'Akun ini belum terhubung dengan stan.'
    if (walkInForm.value.tipe_order === 'dine-in' && !walkInForm.value.id_meja) return 'Pilih meja untuk pesanan dine-in.'
    if (!walkInForm.value.items.length) return 'Tambahkan minimal satu menu.'
    for (const item of walkInForm.value.items) {
        if (!item.id_menu) return 'Pilih menu untuk setiap baris pesanan.'
        if (!Number.isInteger(Number(item.jumlah)) || Number(item.jumlah) < 1) return 'Jumlah menu minimal 1.'
        const menu = menus.value.find(record => Number(record.id) === Number(item.id_menu))
        if (!menu) return 'Menu yang dipilih tidak ditemukan.'
        if (Number(item.jumlah) > Number(menu.stok)) return `Stok ${menu.nama_menu} tidak mencukupi.`
    }
    return ''
}

async function createWalkIn() {
    errorMessage.value = validateWalkIn()
    successMessage.value = ''
    if (errorMessage.value) return

    savingWalkIn.value = true
    try {
        const body = {
            tipe_order: walkInForm.value.tipe_order,
            ...(walkInForm.value.tipe_order === 'dine-in' ? { id_meja: Number(walkInForm.value.id_meja) } : {}),
            items: walkInForm.value.items.map(item => ({
                id_menu: Number(item.id_menu),
                jumlah: Number(item.jumlah),
                catatan: item.catatan?.trim() || null,
            })),
        }
        const payload = await tenantRequest('/api/penjual/pesanan/walk-in', { method: 'POST', body })
        successMessage.value = payload.message || 'Pesanan Walk-In berhasil dicatat.'
        showWalkInModal.value = false
        await Promise.all([loadOrders(), loadMenus()])
    } catch (error) {
        errorMessage.value = error.message || 'Pesanan Walk-In gagal dibuat.'
    } finally {
        savingWalkIn.value = false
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

onMounted(async () => {
    document.addEventListener('visibilitychange', handleVisibilityChange)
    await Promise.all([loadOrders(), loadMenus()])
    startPolling()
})

onBeforeUnmount(() => {
    stopPolling()
    document.removeEventListener('visibilitychange', handleVisibilityChange)
})
</script>

<template>
    <Head title="Pesanan Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PESANAN MASUK</h2><p class="mt-1 text-sm text-[#111827]">Kelola antrean online dan catat transaksi langsung di stan.</p></div>
            <button type="button" @click="openWalkIn" :disabled="!stan" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14" stroke-linecap="round" /></svg>Catat Walk-In
            </button>
        </section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Akun ini belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan pengelolaan pesanan.</div>
        <div v-if="errorMessage && !showWalkInModal" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"><p>{{ errorMessage }}</p><button type="button" @click="loadOrders()" class="font-semibold underline">Coba lagi</button></div>
        <div v-if="successMessage" class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><p>{{ successMessage }}</p><button type="button" @click="successMessage = ''" class="font-bold">×</button></div>

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Pesanan ditampilkan</p><p class="mt-2 text-2xl font-bold text-[#111827]">{{ formatNumber(orders.length) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Sesuai filter</p></article>
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Sedang diproses</p><p class="mt-2 text-2xl font-bold text-[#1d4ed8]">{{ formatNumber(processingCount) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Perlu disiapkan</p></article>
            <article class="col-span-2 min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:col-span-1 sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Siap diambil</p><p class="mt-2 text-2xl font-bold text-violet-700">{{ formatNumber(readyCount) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Menunggu penyerahan</p></article>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="border-b border-[#edf1f6] p-4 sm:p-6">
                <div class="mb-4 flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#111827] sm:text-lg">Daftar Antrean Pesanan</h3>
                        <p class="mt-1 text-xs text-[#66758a]">
                            Pesanan menunggu pembayaran tidak ditampilkan oleh endpoint antrean ini.
                            <span v-if="lastSyncedAt" class="font-medium text-[#0b3c6f]">· Diperbarui {{ lastSyncedAt }}</span>
                        </p>
                    </div>
                    <button
                        v-if="stan"
                        type="button"
                        class="inline-flex w-fit items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold transition"
                        :class="autoRefresh ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-[#dce4ee] bg-[#f5f7fa] text-[#66758a]'"
                        @click="toggleAutoRefresh"
                    >
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="autoRefresh ? (pollingSyncing ? 'animate-ping bg-emerald-600' : 'bg-emerald-600') : 'bg-gray-400'"
                        ></span>
                        {{ autoRefresh ? 'Auto-refresh aktif (15 dtk)' : 'Auto-refresh dijeda' }}
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-2 sm:gap-3 xl:grid-cols-4">
                    <input v-model="search" type="search" placeholder="Cari antrean / pembeli..." class="col-span-2 min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none focus:border-[#0b3c6f] sm:col-span-1">
                    <select v-model="statusFilter" @change="applyFilters" class="min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:text-sm"><option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option></select>
                    <select v-model="typeFilter" class="min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:text-sm"><option value="semua">Semua jenis</option><option value="online">Online / QRIS</option><option value="walk-in">Walk-In</option></select>
                    <input v-model="dateFilter" type="date" @change="applyFilters" class="col-span-2 min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:col-span-1 sm:text-sm">
                </div>
                <div class="mt-3 flex gap-2">
                    <button type="button" @click="resetFilters" class="min-h-10 flex-1 rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#334155] hover:bg-[#f5f7fa]">Reset filter</button>
                    <button type="button" @click="loadOrders()" :disabled="loading" class="min-h-10 flex-1 rounded-lg bg-[#0b3c6f] px-3 py-2 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ loading ? 'Memuat...' : 'Muat ulang' }}</button>
                </div>
            </div>

            <!-- Tampilan kartu untuk HP -->
            <div class="divide-y divide-[#edf1f6] md:hidden">
                <div v-if="loading" class="px-4 py-10 text-center text-sm text-[#66758a]">Memuat daftar pesanan...</div>
                <div v-else-if="filteredOrders.length === 0" class="px-4 py-12 text-center"><p class="text-sm font-semibold text-[#111827]">Belum ada pesanan</p><p class="mt-1 text-xs text-[#66758a]">Ubah filter atau tunggu pesanan baru masuk.</p></div>
                <article v-for="order in filteredOrders" :key="order.id" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><p class="text-sm font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p><p class="mt-1 truncate text-xs text-[#66758a]">{{ order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Pelanggan Walk-In' : 'Pembeli') }}</p></div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-[#66758a]"><span class="rounded-full bg-[#edf3fa] px-2.5 py-1 font-semibold text-[#0b3c6f]">{{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online / QRIS' }}</span><span>{{ order.tipe_order === 'dine-in' ? `Dine-In · Meja ${order.meja?.nomor || '-'}` : 'Takeaway' }}</span><span>· {{ formatDateTime(order.created_at) }}</span></div>
                    <p class="line-clamp-2 text-xs leading-5 text-[#475569]">{{ (order.menu_pesanans || order.menuPesanans || []).map(item => `${item.nama_menu} ×${item.jumlah}`).join(', ') || 'Detail menu belum tersedia' }}</p>
                    <div class="flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-3"><div><p class="text-[10px] text-[#66758a]">Total pesanan</p><p class="mt-0.5 text-sm font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</p></div><div class="flex gap-2"><button type="button" @click="openDetails(order)" class="min-h-9 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f]">Detail</button><button v-if="order.status === 'sedang diproses'" type="button" @click="updateOrderStatus(order, 'siap diambil')" :disabled="updatingId === order.id" class="min-h-9 rounded-lg bg-[#0b3c6f] px-3 text-xs font-semibold text-white disabled:opacity-50">{{ updatingId === order.id ? '...' : 'Siap diambil' }}</button><button v-else-if="order.status === 'siap diambil'" type="button" @click="updateOrderStatus(order, 'selesai')" :disabled="updatingId === order.id" class="min-h-9 rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white disabled:opacity-50">{{ updatingId === order.id ? '...' : 'Selesaikan' }}</button></div></div>
                </article>
            </div>

            <!-- Tabel desktop mengikuti pola tabel Admin -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-[#f5f7fa] text-[11px] uppercase tracking-wide text-[#111827]"><tr><th class="px-5 py-4">Antrean</th><th class="px-5 py-4">Pelanggan</th><th class="px-5 py-4">Jenis</th><th class="px-5 py-4">Pesanan</th><th class="px-5 py-4 text-right">Total</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-center">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-[#edf1f6]"><tr v-if="loading"><td colspan="7" class="px-5 py-14 text-center text-sm text-[#66758a]">Memuat daftar pesanan...</td></tr><tr v-else-if="filteredOrders.length === 0"><td colspan="7" class="px-5 py-14 text-center"><p class="font-semibold text-[#111827]">Belum ada pesanan sesuai filter</p><p class="mt-1 text-xs text-[#66758a]">Pesanan baru akan muncul setelah pembayaran atau pencatatan Walk-In.</p></td></tr>
                        <tr v-for="order in filteredOrders" :key="order.id" class="transition hover:bg-[#fafbfd]"><td class="px-5 py-4"><p class="font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p><p class="mt-1 text-[11px] text-[#66758a]">{{ formatDateTime(order.created_at) }}</p></td><td class="px-5 py-4"><p class="font-semibold text-[#111827]">{{ order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Pelanggan Walk-In' : 'Pembeli') }}</p><p class="mt-1 text-[11px] text-[#66758a]">{{ order.lokasi_pengantaran || (order.tipe_order === 'dine-in' ? `Meja ${order.meja?.nomor || '-'}` : 'Takeaway') }}</p></td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-[10px] font-semibold" :class="order.tipe_pesanan === 'walk-in' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700'">{{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online / QRIS' }}</span></td><td class="max-w-[220px] px-5 py-4"><p class="truncate text-xs text-[#475569]">{{ (order.menu_pesanans || order.menuPesanans || []).map(item => `${item.nama_menu} ×${item.jumlah}`).join(', ') || 'Detail menu' }}</p><button type="button" @click="openDetails(order)" class="mt-1 text-[11px] font-semibold text-[#0b3c6f] hover:underline">Lihat detail</button></td><td class="whitespace-nowrap px-5 py-4 text-right font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</td><td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></td><td class="px-5 py-4 text-center"><button v-if="order.status === 'sedang diproses'" type="button" @click="updateOrderStatus(order, 'siap diambil')" :disabled="updatingId === order.id" class="whitespace-nowrap rounded-lg bg-[#0b3c6f] px-3 py-2 text-[11px] font-semibold text-white disabled:opacity-50">{{ updatingId === order.id ? 'Memproses...' : 'Siap diambil' }}</button><button v-else-if="order.status === 'siap diambil'" type="button" @click="updateOrderStatus(order, 'selesai')" :disabled="updatingId === order.id" class="whitespace-nowrap rounded-lg bg-emerald-600 px-3 py-2 text-[11px] font-semibold text-white disabled:opacity-50">{{ updatingId === order.id ? 'Memproses...' : 'Selesaikan' }}</button><span v-else class="text-[11px] text-[#66758a]">Tidak ada aksi</span></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-3 text-xs text-[#66758a] sm:px-5">Menampilkan {{ filteredOrders.length }} pesanan berdasarkan filter aktif.</div>
        </section>

        <!-- Modal Walk-In: menjadi bottom sheet di HP -->
        <div v-if="showWalkInModal" class="fixed inset-0 z-[70] flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" @click.self="closeWalkIn">
            <section class="my-auto max-h-[94dvh] w-full max-w-3xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-[#edf1f6] bg-white px-4 py-4 sm:px-6"><div><h3 class="text-lg font-bold text-[#111827]">Catat Pesanan Walk-In</h3><p class="mt-1 text-xs text-[#66758a]">Pembayaran dicatat langsung di stan.</p></div><button type="button" @click="closeWalkIn" class="rounded-lg p-2 text-xl leading-none text-[#66758a] hover:bg-[#f5f7fa]">×</button></header>
                <form class="space-y-5 p-4 sm:p-6" @submit.prevent="createWalkIn">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2"><div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Tipe order</label><select v-model="walkInForm.tipe_order" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm"><option value="take-away">Takeaway</option><option value="dine-in">Dine-In</option></select></div><div v-if="walkInForm.tipe_order === 'dine-in'"><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Meja</label><select v-model="walkInForm.id_meja" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm"><option value="">Pilih meja aktif</option><option v-for="meja in mejas" :key="meja.id" :value="String(meja.id)">{{ meja.nomor }}{{ meja.keterangan ? ` · ${meja.keterangan}` : '' }}</option></select></div></div>
                    <div class="space-y-3"><div class="flex items-center justify-between gap-2"><h4 class="text-sm font-bold text-[#111827]">Item pesanan</h4><button type="button" @click="addWalkInItem" class="text-xs font-semibold text-[#0b3c6f]">+ Tambah item</button></div>
                        <div v-for="(item, index) in walkInForm.items" :key="index" class="grid grid-cols-2 gap-3 rounded-lg border border-[#dce4ee] p-3 sm:grid-cols-[minmax(0,1.6fr)_100px_minmax(0,1fr)_36px] sm:items-end"><div class="col-span-2 sm:col-span-1"><label class="mb-1 block text-[11px] font-semibold text-[#475569]">Menu</label><select v-model="item.id_menu" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm"><option value="">Pilih menu</option><option v-for="menu in availableMenus" :key="menu.id" :value="String(menu.id)">{{ menu.nama_menu }} · {{ formatCurrency(menu.harga) }} · stok {{ menu.stok }}</option></select></div><div><label class="mb-1 block text-[11px] font-semibold text-[#475569]">Jumlah</label><input v-model.number="item.jumlah" type="number" min="1" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm"></div><div><label class="mb-1 block text-[11px] font-semibold text-[#475569]">Catatan</label><input v-model="item.catatan" type="text" maxlength="500" placeholder="Opsional" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm"></div><button type="button" @click="removeWalkInItem(index)" class="col-span-2 min-h-9 rounded-lg border border-rose-200 text-sm font-semibold text-rose-600 hover:bg-rose-50 sm:col-span-1" aria-label="Hapus item">Hapus item</button></div>
                        <p v-if="availableMenus.length === 0" class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800">Belum ada menu dengan stok tersedia.</p>
                    </div>
                    <div class="rounded-lg bg-[#f5f7fa] p-4"><p class="text-xs text-[#66758a]">Estimasi total</p><p class="mt-1 text-xl font-bold text-[#111827]">{{ formatCurrency(walkInTotal) }}</p></div>
                    <p v-if="errorMessage && showWalkInModal" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-700">{{ errorMessage }}</p>
                    <div class="sticky bottom-0 -mx-4 flex flex-col-reverse gap-2 border-t border-[#edf1f6] bg-white p-4 sm:static sm:mx-0 sm:flex-row sm:justify-end sm:border-0 sm:bg-transparent sm:p-0"><button type="button" @click="closeWalkIn" class="min-h-11 rounded-lg border border-[#dce4ee] px-5 py-3 text-sm font-semibold text-[#334155]">Batal</button><button type="submit" :disabled="savingWalkIn || availableMenus.length === 0" class="min-h-11 rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">{{ savingWalkIn ? 'Menyimpan...' : 'Simpan pesanan' }}</button></div>
                </form>
            </section>
        </div>

        <div v-if="showDetailModal && selectedOrder" class="fixed inset-0 z-[70] flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" @click.self="closeDetails">
            <section class="my-auto max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-6"><div><h3 class="text-lg font-bold text-[#111827]">{{ selectedOrder.nomor_antrean || `Pesanan #${selectedOrder.id}` }}</h3><p class="mt-1 text-xs text-[#66758a]">{{ formatDateTime(selectedOrder.created_at) }}</p></div><button type="button" @click="closeDetails" class="rounded-lg p-2 text-xl text-[#66758a] hover:bg-[#f5f7fa]">×</button></header>
                <div class="space-y-4 p-4 sm:p-6"><div class="grid grid-cols-2 gap-3"><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a]">Pelanggan</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedOrder.pembeli?.name || 'Pelanggan Walk-In' }}</p></div><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a]">Lokasi</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedOrder.lokasi_pengantaran || (selectedOrder.tipe_order === 'dine-in' ? `Meja ${selectedOrder.meja?.nomor || '-'}` : 'Takeaway') }}</p></div></div>
                    <div class="overflow-hidden rounded-lg border border-[#dce4ee]"><div class="bg-[#f5f7fa] px-4 py-3 text-xs font-bold text-[#111827]">Item pesanan</div><div v-for="item in detailItems" :key="item.id" class="flex items-start justify-between gap-3 border-t border-[#edf1f6] px-4 py-3"><div><p class="text-sm font-semibold text-[#111827]">{{ item.nama_menu }} × {{ item.jumlah }}</p><p v-if="item.catatan" class="mt-1 text-xs text-[#66758a]">Catatan: {{ item.catatan }}</p></div><p class="whitespace-nowrap text-sm font-semibold text-[#111827]">{{ formatCurrency(Number(item.harga) * Number(item.jumlah)) }}</p></div><div class="flex justify-between border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-4"><span class="text-sm font-semibold text-[#111827]">Total</span><strong class="text-base font-bold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</strong></div></div>
                </div><footer class="border-t border-[#edf1f6] p-4 sm:flex sm:justify-end sm:px-6"><button type="button" @click="closeDetails" class="min-h-11 w-full rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-[#334155] sm:w-auto">Tutup</button></footer>
            </section>
        </div>
    </div>
</template>