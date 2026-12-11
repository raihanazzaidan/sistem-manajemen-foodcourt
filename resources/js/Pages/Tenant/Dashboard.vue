<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import AdminIcon from '../../Components/AdminIcon.vue'
import {
    formatCurrency,
    formatDate,
    formatDateTime,
    formatNumber,
    localDate,
    orderStatusClass,
    orderStatusLabel,
    tenantRequest,
} from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
    pengumumans: { type: Array, default: () => [] },
})

const loading = ref(false)
const errorMessage = ref('')
const announcements = ref(Array.isArray(props.pengumumans) ? [...props.pengumumans] : [])
const todayOrders = ref(Array.isArray(props.pesanans) ? [...props.pesanans] : [])
const incomeSummary = ref({
    jumlah_pesanan_lunas: 0,
    jumlah_belum_dicairkan: 0,
    jumlah_sudah_dicairkan: 0,
    total_pendapatan: 0,
    saldo_belum_dicairkan: 0,
    saldo_sudah_dicairkan: 0,
})

const processingOrders = computed(() => todayOrders.value.filter(order => order.status === 'sedang diproses'))
const readyOrders = computed(() => todayOrders.value.filter(order => order.status === 'siap diambil'))
const completedOrders = computed(() => todayOrders.value.filter(order => order.status === 'selesai'))
const recentOrders = computed(() => [...todayOrders.value].sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0)).slice(0, 5))
const todayLabel = computed(() => new Date().toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' }))

const statistics = computed(() => [
    { label: 'Pesanan hari ini', value: todayOrders.value.length, description: 'Pesanan tercatat hari ini.' },
    { label: 'Sedang diproses', value: processingOrders.value.length, description: 'Pesanan sedang disiapkan.' },
    { label: 'Siap diambil', value: readyOrders.value.length, description: 'Menunggu diserahkan ke pembeli.' },
    { label: 'Pendapatan online', value: incomeSummary.value.total_pendapatan, description: 'Transaksi online berstatus lunas.', currency: true },
])

const orderStatusSummary = computed(() => [
    { label: 'Sedang diproses', count: processingOrders.value.length, description: 'Pesanan sedang disiapkan.', dotClass: 'bg-blue-500', badgeClass: 'bg-blue-50 text-blue-700' },
    { label: 'Siap diambil', count: readyOrders.value.length, description: 'Pesanan siap diserahkan.', dotClass: 'bg-violet-500', badgeClass: 'bg-violet-50 text-violet-700' },
    { label: 'Selesai', count: completedOrders.value.length, description: 'Pesanan telah diselesaikan.', dotClass: 'bg-emerald-500', badgeClass: 'bg-emerald-50 text-emerald-700' },
])

async function loadDashboard() {
    if (!props.stan?.id || loading.value) return

    loading.value = true
    errorMessage.value = ''
    const date = localDate()

    const [ordersResult, incomeResult, announcementResult] = await Promise.allSettled([
        tenantRequest(`/api/penjual/pesanan?tanggal=${date}`),
        tenantRequest(`/api/penjual/pendapatan?tanggal_mulai=${date}&tanggal_selesai=${date}`),
        tenantRequest('/api/pengumuman'),
    ])

    if (announcementResult.status === 'fulfilled' && Array.isArray(announcementResult.value?.data)) {
        announcements.value = announcementResult.value.data
    }

    if (ordersResult.status === 'fulfilled') {
        const orders = ordersResult.value?.data?.pesanans ?? []
        todayOrders.value = Array.isArray(orders) ? orders : []
    } else {
        errorMessage.value = ordersResult.reason?.message || 'Data pesanan hari ini gagal dimuat.'
    }

    if (incomeResult.status === 'fulfilled') {
        const summary = incomeResult.value?.data?.ringkasan
        if (summary && typeof summary === 'object') incomeSummary.value = { ...incomeSummary.value, ...summary }
    } else if (!errorMessage.value) {
        errorMessage.value = incomeResult.reason?.message || 'Ringkasan pendapatan gagal dimuat.'
    }

    loading.value = false
}

function orderType(order) {
    return order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online'
}

function orderLocation(order) {
    if (order.tipe_order === 'dine-in') return `Makan di tempat${order.meja?.nomor ? ` · Meja ${order.meja.nomor}` : ''}`
    return 'Bungkus / Takeaway'
}

function announcementPeriod(item) {
    if (item.mulai && item.selesai) return `${formatDate(item.mulai)} – ${formatDate(item.selesai)}`
    if (item.mulai) return `Mulai ${formatDate(item.mulai)}`
    if (item.selesai) return `Sampai ${formatDate(item.selesai)}`
    return 'Pengumuman aktif'
}

onMounted(loadDashboard)
</script>

<template>
    <Head title="Dashboard Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">DASHBOARD</h2>
                <p class="mt-1 text-sm text-[#111827]">Ringkasan aktivitas operasional stan.</p>
                <p class="mt-1 text-xs capitalize text-[#66758a]">{{ todayLabel }}</p>
            </div>
            <button type="button" class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-[#dce4ee] bg-white px-4 py-2.5 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#f5f7fa] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto" :disabled="loading || !stan?.id" @click="loadDashboard">
                <svg class="h-4 w-4" :class="loading ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 7v5h-5M4 17v-5h5" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.6 9A7 7 0 0 1 18 6l2 1M4 17l2 1a7 7 0 0 0 12.4-3" stroke-linecap="round"/></svg>
                {{ loading ? 'Memuat data...' : 'Perbarui data' }}
            </button>
        </section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-5 text-amber-800">
            Akun ini belum terhubung dengan data stan. Hubungi administrator untuk memeriksa status pendaftaran tenant.
        </div>
        <div v-if="errorMessage" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p>{{ errorMessage }}</p><button type="button" class="font-semibold underline" @click="loadDashboard">Coba lagi</button>
        </div>

        <section v-if="announcements.length > 0" class="overflow-hidden rounded-xl border border-[#c9d9ec] bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] bg-[#edf3fa]/70 px-4 py-3.5 sm:px-6">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-[#0b3c6f] text-white">
                        <AdminIcon name="announcement" :size="17" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-[#0b3c6f] sm:text-base">Pengumuman Foodcourt</h3>
                        <p class="text-[11px] text-[#475569]">Informasi resmi dari pengelola Foodcourt UNESA.</p>
                    </div>
                </div>
                <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-[11px] font-bold text-[#0b3c6f] ring-1 ring-[#dce4ee]">
                    {{ announcements.length }} aktif
                </span>
            </div>
            <div class="divide-y divide-[#edf1f6]">
                <article v-for="item in announcements" :key="item.id" class="px-4 py-3.5 sm:px-6 sm:py-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-sm font-bold text-[#111827]">{{ item.judul }}</h4>
                        <span class="text-[11px] font-medium text-[#66758a]">{{ announcementPeriod(item) }}</span>
                    </div>
                    <p class="mt-1.5 whitespace-pre-line text-xs leading-5 text-[#334155] sm:text-sm">{{ item.isi }}</p>
                </article>
            </div>
        </section>

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-2 sm:gap-4 2xl:grid-cols-4">
            <article v-for="item in statistics" :key="item.label" class="flex min-h-[118px] min-w-0 flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:min-h-[140px] sm:p-5">
                <p class="text-xs font-medium leading-4 text-[#111827] sm:text-sm">{{ item.label }}</p>
                <p class="break-words text-xl font-bold tracking-tight text-[#111827] sm:text-[28px]">
                    <span v-if="loading">—</span>
                    <span v-else>{{ item.currency ? formatCurrency(item.value) : formatNumber(item.value) }}</span>
                </p>
                <p class="text-[10px] leading-4 text-[#66758a] sm:text-xs">{{ item.description }}</p>
            </article>
        </section>

        <section class="grid grid-cols-1 gap-4 xl:grid-cols-2 xl:gap-5">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Status Pesanan Hari Ini</h3><p class="mt-1 text-xs text-[#66758a]">Ringkasan antrean stan.</p></div>
                    <span class="shrink-0 rounded-full bg-[#edf3fa] px-3 py-1 text-xs font-semibold text-[#0b3c6f]">Hari ini</span>
                </div>
                <div class="space-y-2.5">
                    <div v-for="item in orderStatusSummary" :key="item.label" class="flex items-center justify-between gap-3 rounded-lg bg-[#f5f7fa] p-3 sm:p-4">
                        <div class="flex min-w-0 items-center gap-3"><span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="item.dotClass"></span><div class="min-w-0"><p class="text-sm font-semibold text-[#111827]">{{ item.label }}</p><p class="mt-0.5 text-[11px] text-[#66758a]">{{ item.description }}</p></div></div>
                        <span class="shrink-0 rounded-md px-3 py-1.5 text-sm font-bold" :class="item.badgeClass">{{ loading ? '—' : item.count }}</span>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-4"><p class="text-sm font-semibold text-[#111827]">Total pesanan</p><p class="text-lg font-bold text-[#111827]">{{ loading ? '—' : formatNumber(todayOrders.length) }}</p></div>
                <Link href="/tenant/pesanan" class="mt-4 flex min-h-11 w-full items-center justify-center rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80]">Buka daftar pesanan</Link>
            </article>

            <article class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3"><div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Ringkasan Pendapatan</h3><p class="mt-1 text-xs text-[#66758a]">Transaksi online yang berstatus lunas.</p></div><span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]"><AdminIcon name="wallet" :size="19" /></span></div>
                <div class="rounded-lg bg-[#f5f7fa] p-4"><p class="text-xs font-medium text-[#66758a]">Total pendapatan hari ini</p><p class="mt-1 break-words text-2xl font-bold tracking-tight text-[#111827]">{{ loading ? '—' : formatCurrency(incomeSummary.total_pendapatan) }}</p></div>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-[#dce4ee] p-3"><p class="text-[11px] leading-4 text-[#66758a]">Belum dicairkan</p><p class="mt-1 break-words text-sm font-bold text-[#111827]">{{ loading ? '—' : formatCurrency(incomeSummary.saldo_belum_dicairkan) }}</p><p class="mt-1 text-[10px] text-[#66758a]">{{ formatNumber(incomeSummary.jumlah_belum_dicairkan) }} pesanan</p></div>
                    <div class="rounded-lg border border-[#dce4ee] p-3"><p class="text-[11px] leading-4 text-[#66758a]">Sudah dicairkan</p><p class="mt-1 break-words text-sm font-bold text-emerald-700">{{ loading ? '—' : formatCurrency(incomeSummary.saldo_sudah_dicairkan) }}</p><p class="mt-1 text-[10px] text-[#66758a]">{{ formatNumber(incomeSummary.jumlah_sudah_dicairkan) }} pesanan</p></div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-3"><p class="text-xs text-[#66758a]">Jumlah pesanan lunas</p><p class="text-sm font-bold text-[#111827]">{{ loading ? '—' : formatNumber(incomeSummary.jumlah_pesanan_lunas) }}</p></div>
                <Link href="/tenant/pendapatan" class="mt-4 flex min-h-11 w-full items-center justify-center rounded-lg border border-[#dce4ee] px-4 py-3 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#f5f7fa]">Lihat detail pendapatan</Link>
            </article>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-6"><div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Pesanan Terbaru</h3><p class="mt-1 text-xs text-[#66758a]">Daftar pesanan terbaru dari stan.</p></div><Link href="/tenant/pesanan" class="shrink-0 text-xs font-semibold text-[#0b3c6f] hover:underline sm:text-sm">Lihat semua</Link></div>
            <div v-if="loading" class="px-4 py-10 text-center text-sm text-[#66758a]">Memuat data pesanan...</div>
            <div v-else-if="recentOrders.length === 0" class="px-4 py-10 text-center sm:py-12"><div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[#edf3fa] text-[#0b3c6f]"><AdminIcon name="orders" :size="21" /></div><p class="mt-3 text-sm font-semibold text-[#111827]">Belum ada pesanan hari ini</p><p class="mt-1 text-xs text-[#66758a]">Pesanan baru akan muncul di bagian ini.</p></div>
            <div v-else class="divide-y divide-[#edf1f6] px-4 sm:px-6">
                <article v-for="order in recentOrders" :key="order.id" class="flex items-start gap-3 py-4 first:pt-4 last:pb-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]"><AdminIcon name="orders" :size="18" /></span>
                    <div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><p class="text-sm font-semibold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p><span class="inline-flex rounded-full px-2 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></div><p class="mt-1 truncate text-xs text-[#66758a]">{{ order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Pelanggan Walk-In' : 'Pembeli') }} · {{ orderLocation(order) }}</p><p class="mt-1 text-[10px] text-[#8b99aa]">{{ formatDateTime(order.created_at) }} · {{ orderType(order) }}</p></div>
                    <p class="shrink-0 pt-0.5 text-xs font-bold text-[#111827] sm:text-sm">{{ formatCurrency(order.total_harga) }}</p>
                </article>
            </div>
        </section>
    </div>
</template>
