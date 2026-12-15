<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import StanLayout from '../../Layouts/StanLayout.vue'
import SelectMenu from '../../Components/Stan/SelectMenu.vue'
import { formatCurrency, formatDateTime, formatNumber, imageUrl, orderStatusClass, orderStatusLabel } from '../../Utils/stan'

defineOptions({ layout: StanLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
    summary: { type: Object, default: null },
    filters: { type: Object, default: null },
    pagination: { type: Object, default: null },
})

const search = ref(props.filters?.search || '')
const statusFilter = ref(props.filters?.status || 'semua')
const typeFilter = ref(props.filters?.type || 'semua')
const periodFilter = ref(props.filters?.period || 'semua')
const startDate = ref(props.filters?.start_date || '')
const endDate = ref(props.filters?.end_date || '')
const selectedOrder = ref(null)
const showDateRange = ref(periodFilter.value === 'custom')
let searchTimer = null
let skipNextSearchWatch = false

const totalHistoryCount = computed(() => props.summary ? Number(props.summary.total || 0) : props.pesanans.length)
const completedCount = computed(() => props.summary ? Number(props.summary.selesai || 0) : props.pesanans.filter(order => order.status === 'selesai').length)
const totalRevenue = computed(() => props.summary ? Number(props.summary.total_omzet || 0) : props.pesanans.filter(order => order.status === 'selesai').reduce((total, order) => total + Number(order.total_harga || 0), 0))
const filteredOrders = computed(() => props.pesanans || [])

function applyServerFilters() {
    const query = {}
    if (search.value.trim()) query.search = search.value.trim()
    if (statusFilter.value !== 'semua') query.status = statusFilter.value
    if (typeFilter.value !== 'semua') query.type = typeFilter.value
    if (periodFilter.value !== 'semua') query.period = periodFilter.value
    if (periodFilter.value === 'custom' && startDate.value) query.start_date = startDate.value
    if (periodFilter.value === 'custom' && endDate.value) query.end_date = endDate.value

    router.get('/stan/riwayat', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

watch(() => props.filters, nextFilters => {
    if (!nextFilters) return
    const nextSearch = nextFilters.search || ''
    if (search.value !== nextSearch) {
        skipNextSearchWatch = true
        search.value = nextSearch
    }
    statusFilter.value = nextFilters.status || 'semua'
    typeFilter.value = nextFilters.type || 'semua'
    periodFilter.value = nextFilters.period || 'semua'
    startDate.value = nextFilters.start_date || ''
    endDate.value = nextFilters.end_date || ''
    showDateRange.value = periodFilter.value === 'custom'
}, { deep: true })

watch(search, () => {
    if (skipNextSearchWatch) {
        skipNextSearchWatch = false
        return
    }
    window.clearTimeout(searchTimer)
    searchTimer = window.setTimeout(() => {
        applyServerFilters()
    }, 350)
})

onBeforeUnmount(() => window.clearTimeout(searchTimer))

const statusOptions = [
    { label: 'Semua status', value: 'semua' },
    { label: 'Selesai', value: 'selesai' },
    { label: 'Dibatalkan', value: 'dibatalkan' },
]
const typeOptions = [
    { label: 'Semua tipe', value: 'semua' },
    { label: 'Online', value: 'online' },
    { label: 'Walk-In', value: 'walk-in' },
]
const periodOptions = [
    { label: 'Semua periode', value: 'semua' },
    { label: 'Hari ini', value: 'hari_ini' },
    { label: '7 hari terakhir', value: '7_hari' },
    { label: 'Bulan ini', value: 'bulan_ini' },
    { label: 'Tanggal tertentu', value: 'custom' },
]

function orderItems(order) {
    return order.menu_pesanans || order.menuPesanans || []
}
function itemSubtotal(item) {
    return Number(item.harga || 0) * Number(item.jumlah || 0)
}
function itemPhoto(item) {
    return item.menu?.foto || item.foto ? imageUrl(item.menu?.foto || item.foto) : ''
}
function buyerName(order) {
    return order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Pelanggan Walk-In' : 'Pembeli')
}
function clearFilters() {
    window.clearTimeout(searchTimer)
    if (search.value !== '') {
        skipNextSearchWatch = true
        search.value = ''
    }
    statusFilter.value = 'semua'
    typeFilter.value = 'semua'
    periodFilter.value = 'semua'
    startDate.value = ''
    endDate.value = ''
    showDateRange.value = false
    router.get('/stan/riwayat', {}, { preserveState: true, preserveScroll: true, replace: true })
}
</script>

<template>
    <Head title="Riwayat Pesanan" />

    <div class="w-full min-w-0 space-y-4 sm:space-y-6">
        <header class="flex flex-col gap-1"><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">RIWAYAT PESANAN</h2></header>

        <section class="grid min-w-0 grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4">
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5"><p class="text-sm font-medium text-[#111827]">Total Riwayat</p><p class="mt-1 text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatNumber(totalHistoryCount) }}</p><p class="mt-1 text-xs text-[#64748b]">Semua status akhir</p></article>
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5"><p class="text-sm font-medium text-[#111827]">Selesai</p><p class="mt-1 text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatNumber(completedCount) }}</p><p class="mt-1 text-xs text-[#64748b]">Pesanan tuntas</p></article>
            <article class="col-span-2 min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:col-span-1 sm:p-5"><p class="text-sm font-medium text-[#111827]">Omzet Selesai</p><p class="mt-1 text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatCurrency(totalRevenue) }}</p></article>
        </section>

        <section class="w-full min-w-0 space-y-3 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-4">
            <label class="block"><span class="mb-1.5 block text-sm font-medium text-[#64748b]">Cari riwayat</span><input v-model="search" type="search" placeholder="Nomor antrean, nama pembeli, kode transaksi..." class="h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 text-sm outline-none placeholder:text-[#94a3b8] focus:border-[#0b3c6f] focus:bg-white"></label>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div><label class="mb-1.5 block text-sm font-medium text-[#64748b]">Status</label><SelectMenu v-model="statusFilter" :options="statusOptions" placeholder="Pilih status" @change="applyServerFilters" /></div>
                <div><label class="mb-1.5 block text-sm font-medium text-[#64748b]">Tipe pesanan</label><SelectMenu v-model="typeFilter" :options="typeOptions" placeholder="Pilih tipe" @change="applyServerFilters" /></div>
                <div><label class="mb-1.5 block text-sm font-medium text-[#64748b]">Periode</label><SelectMenu v-model="periodFilter" :options="periodOptions" placeholder="Pilih periode" @change="showDateRange = $event === 'custom'; if ($event !== 'custom') applyServerFilters()" /></div>
            </div>
            <div v-if="periodFilter === 'custom' || showDateRange" class="grid grid-cols-1 gap-2 border-t border-[#eef2f6] pt-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <label class="block text-sm font-medium text-[#64748b]">Dari tanggal<input v-model="startDate" type="date" class="mt-1.5 h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm font-normal text-[#334155] outline-none focus:border-[#0b3c6f]" @change="applyServerFilters"></label>
                <label class="block text-sm font-medium text-[#64748b]">Sampai tanggal<input v-model="endDate" type="date" :min="startDate || undefined" class="mt-1.5 h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm font-normal text-[#334155] outline-none focus:border-[#0b3c6f]" @change="applyServerFilters"></label>
                <button type="button" class="h-10 rounded-lg border border-[#dce4ee] px-4 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f8fafc]" @click="clearFilters">Reset</button>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-[#eef2f6] pt-3"><p class="text-xs text-[#64748b]">{{ pagination ? pagination.total : filteredOrders.length }} pesanan ditemukan</p><button type="button" class="text-xs font-semibold text-[#0b3c6f] hover:underline" @click="clearFilters">Bersihkan filter</button></div>
        </section>

        <!-- MOBILE: CARD -->
        <section class="grid min-w-0 grid-cols-1 gap-2.5 md:grid-cols-2 xl:hidden">
            <article v-for="order in filteredOrders" :key="order.id" class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm" role="button" tabindex="0" @click="selectedOrder = order" @keydown.enter="selectedOrder = order">
                <div class="flex min-w-0 items-start justify-between gap-3"><div class="min-w-0"><div class="flex flex-wrap items-center gap-1.5"><span class="text-sm font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</span><span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></div><p class="mt-1 truncate text-xs text-[#64748b]">{{ buyerName(order) }} · {{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</p><p class="mt-0.5 text-xs text-[#94a3b8]">{{ formatDateTime(order.created_at) }}</p></div><span class="shrink-0 text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(order.total_harga) }}</span></div>
                <div class="mt-3 flex items-center justify-between border-t border-[#eef2f6] pt-2.5"><span class="text-xs text-[#64748b]">{{ orderItems(order).length }} item</span><span class="text-xs font-semibold text-[#0b3c6f]">Lihat detail →</span></div>
            </article>
            <div v-if="!filteredOrders.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-10 text-center md:col-span-2"><p class="text-sm font-semibold text-[#111827]">Tidak ada riwayat</p><p class="mt-1 text-xs text-[#64748b]">Ubah filter untuk melihat pesanan lainnya.</p></div>
        </section>

        <!-- DESKTOP: TABLE -->
        <section class="hidden overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm xl:block">
            <div class="flex items-center justify-between border-b border-[#eef2f6] px-5 py-4"><div><h3 class="text-lg font-bold text-[#111827]">Daftar Riwayat</h3><p class="mt-0.5 text-xs text-[#64748b]">Pilih baris untuk melihat rincian pesanan.</p></div><span class="rounded-full bg-[#f1f5f9] px-3 py-1.5 text-xs font-semibold text-[#475569]">{{ pagination ? pagination.total : filteredOrders.length }} hasil</span></div>
            <div class="w-full overflow-x-auto"><table class="w-full min-w-[820px] text-left text-sm"><thead class="bg-[#f8fafc] text-sm font-semibold text-[#111827]"><tr><th class="px-5 py-3.5 font-semibold">Nomor Pesanan</th><th class="px-5 py-3.5 font-semibold">Pelanggan</th><th class="px-5 py-3.5 font-semibold">Tanggal</th><th class="px-5 py-3.5 font-semibold">Tipe</th><th class="px-5 py-3.5 font-semibold">Status</th><th class="px-5 py-3.5 text-right font-semibold">Total</th><th class="px-5 py-3.5 text-right font-semibold">Aksi</th></tr></thead><tbody class="divide-y divide-[#eef2f6]"><tr v-for="order in filteredOrders" :key="order.id" class="transition hover:bg-[#f8fafc]"><td class="px-5 py-4 font-semibold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</td><td class="px-5 py-4 text-[#475569]">{{ buyerName(order) }}</td><td class="px-5 py-4 text-xs text-[#64748b]">{{ formatDateTime(order.created_at) }}</td><td class="px-5 py-4 text-[#475569]">{{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></td><td class="px-5 py-4 text-right font-bold text-[#0b3c6f]">{{ formatCurrency(order.total_harga) }}</td><td class="px-5 py-4 text-right"><button type="button" class="rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#edf3fa]" @click="selectedOrder = order">Detail</button></td></tr></tbody></table></div>
            <div v-if="!filteredOrders.length" class="px-5 py-14 text-center text-sm text-[#64748b]">Tidak ada riwayat yang sesuai filter.</div>
        </section>

        <!-- PAGINATION -->
        <div v-if="pagination && pagination.last_page > 1" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#dce4ee] bg-white px-4 py-3 text-xs shadow-sm">
            <span class="text-[#64748b]">
                Halaman {{ pagination.current_page }} dari {{ pagination.last_page }} · {{ formatNumber(pagination.total) }} pesanan
            </span>
            <div class="flex items-center gap-2">
                <Link v-if="pagination.prev_page_url" :href="pagination.prev_page_url" class="inline-flex h-8 items-center rounded-lg border border-[#dce4ee] px-3 font-semibold text-[#0b3c6f] hover:bg-[#f8fafc]">
                    Sebelumnya
                </Link>
                <span v-else class="inline-flex h-8 items-center rounded-lg border border-[#eef2f6] px-3 font-semibold text-[#94a3b8]">
                    Sebelumnya
                </span>
                <Link v-if="pagination.next_page_url" :href="pagination.next_page_url" class="inline-flex h-8 items-center rounded-lg border border-[#dce4ee] px-3 font-semibold text-[#0b3c6f] hover:bg-[#f8fafc]">
                    Berikutnya
                </Link>
                <span v-else class="inline-flex h-8 items-center rounded-lg border border-[#eef2f6] px-3 font-semibold text-[#94a3b8]">
                    Berikutnya
                </span>
            </div>
        </div>

        <!-- DETAIL MODAL -->
        <div v-if="selectedOrder" class="fixed inset-0 z-[90] flex items-end justify-center bg-[#0f172a]/55 sm:items-center sm:p-5" @click.self="selectedOrder = null">
            <section class="flex max-h-[94dvh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:max-h-[90dvh] sm:max-w-xl sm:rounded-2xl"><header class="flex shrink-0 items-center justify-between border-b border-[#eef2f6] px-4 py-4 sm:px-6"><div><p class="text-xs font-semibold uppercase tracking-wider text-[#64748b]">Rincian riwayat</p><h3 class="mt-1 text-lg font-bold text-[#111827]">{{ selectedOrder.nomor_antrean || `#${selectedOrder.id}` }}</h3></div><button type="button" class="h-9 w-9 rounded-full bg-[#f1f5f9] text-lg text-[#475569]" @click="selectedOrder = null">×</button></header>
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-6"><div class="flex flex-wrap items-center justify-between gap-2"><span class="rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset" :class="orderStatusClass(selectedOrder.status)">{{ orderStatusLabel(selectedOrder.status) }}</span><span class="text-xs text-[#64748b]">{{ formatDateTime(selectedOrder.created_at) }}</span></div><div class="grid grid-cols-2 gap-3 rounded-xl bg-[#f8fafc] p-4"><div><p class="text-xs text-[#64748b]">Pelanggan</p><p class="mt-1 break-words text-sm font-semibold text-[#111827]">{{ buyerName(selectedOrder) }}</p></div><div><p class="text-xs text-[#64748b]">Tipe pesanan</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedOrder.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</p></div></div><div><h4 class="mb-2 text-sm font-bold text-[#111827]">Menu dipesan</h4><div class="space-y-2.5"><article v-for="item in orderItems(selectedOrder)" :key="item.id" class="flex gap-3 rounded-xl border border-[#e5eaf1] p-3"><div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg bg-[#edf3fa]"><img v-if="itemPhoto(item)" :src="itemPhoto(item)" :alt="item.nama_menu" class="h-full w-full object-cover"><div v-else class="flex h-full items-center justify-center text-xl text-[#94a3b8]">🍽</div></div><div class="min-w-0 flex-1"><p class="break-words text-sm font-semibold text-[#111827]">{{ item.nama_menu || item.menu?.nama_menu || 'Menu' }}</p><p class="mt-0.5 text-xs text-[#64748b]">{{ formatCurrency(item.harga) }} × {{ formatNumber(item.jumlah) }}</p><p v-if="item.catatan" class="mt-1 text-xs text-amber-700">Catatan: {{ item.catatan }}</p></div><span class="shrink-0 text-xs font-bold text-[#0b3c6f]">{{ formatCurrency(itemSubtotal(item)) }}</span></article></div></div><div class="rounded-xl bg-[#edf3fa] p-4"><div class="flex justify-between text-sm font-semibold text-[#1e3a5f]"><span>Total pesanan</span><span class="text-base font-bold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</span></div></div></div><footer class="shrink-0 border-t border-[#eef2f6] p-4"><button type="button" class="h-11 w-full rounded-lg bg-[#0b3c6f] text-sm font-semibold text-white" @click="selectedOrder = null">Tutup detail</button></footer></section>
        </div>
    </div>
</template>
