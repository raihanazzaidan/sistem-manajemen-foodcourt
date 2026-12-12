<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import {
    formatCurrency,
    formatDateTime,
    formatNumber,
    imageUrl,
    localDate,
    orderStatusClass,
    orderStatusLabel,
    tenantRequest,
} from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
})

const loading = ref(false)
const errorMessage = ref('')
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
const recentOrders = computed(() => [...todayOrders.value].sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0)).slice(0, 6))
const todayLabel = computed(() => new Date().toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }))

const orderStatusSummary = computed(() => [
    { label: 'Diproses', count: processingOrders.value.length, dotClass: 'bg-blue-500', badgeClass: 'bg-blue-50 text-blue-700' },
    { label: 'Siap Diambil', count: readyOrders.value.length, dotClass: 'bg-violet-500', badgeClass: 'bg-violet-50 text-violet-700' },
    { label: 'Selesai', count: completedOrders.value.length, dotClass: 'bg-emerald-500', badgeClass: 'bg-emerald-50 text-emerald-700' },
])

async function loadDashboard() {
    if (!props.stan?.id || loading.value) return

    loading.value = true
    errorMessage.value = ''
    const date = localDate()

    const [ordersResult, incomeResult] = await Promise.allSettled([
        tenantRequest(`/api/penjual/pesanan?tanggal=${date}`),
        tenantRequest(`/api/penjual/pendapatan?tanggal_mulai=${date}&tanggal_selesai=${date}`),
    ])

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
    if (order.tipe_order === 'dine-in') return `Meja ${order.meja?.nomor || '-'}`
    return 'Takeaway'
}

onMounted(loadDashboard)
</script>

<template>
    <div class="w-full space-y-3 sm:space-y-4">
        <Head title="Dashboard Tenant" />

        <section class="flex items-center justify-between gap-2.5 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-4">
            <div class="flex min-w-0 items-center gap-3">
                <div class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-xl border border-[#dce4ee] bg-[#edf3fa] text-base font-bold text-[#0b3c6f] sm:h-12 sm:w-12">
                    <img v-if="stan?.logo" :src="imageUrl(stan.logo)" :alt="stan.nama_stan" class="h-full w-full object-cover">
                    <span v-else>{{ (stan?.nama_stan || 'S').slice(0, 1).toUpperCase() }}</span>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <h2 class="truncate text-sm font-bold text-[#111827] sm:text-base">{{ stan?.nama_stan || 'Stan Belum Terhubung' }}</h2>
                        <span v-if="stan" class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="stan.status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="stan.status === 'aktif' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                            {{ stan.status === 'aktif' ? 'Buka' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p class="mt-0.5 truncate text-[11px] capitalize text-[#66758a] sm:text-xs">{{ todayLabel }}</p>
                </div>
            </div>

            <button
                type="button"
                class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[#dce4ee] bg-[#f5f7fa] px-2.5 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:cursor-not-allowed disabled:opacity-50 sm:px-3"
                :disabled="loading || !stan?.id"
                @click="loadDashboard"
            >
                <svg class="h-3.5 w-3.5" :class="loading ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7v5h-5M4 17v-5h5" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.6 9A7 7 0 0 1 18 6l2 1M4 17l2 1a7 7 0 0 0 12.4-3" stroke-linecap="round"/></svg>
                <span class="hidden sm:inline">{{ loading ? 'Memuat...' : 'Perbarui' }}</span>
            </button>
        </section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs leading-5 text-amber-800 sm:text-sm">
            Akun ini belum terhubung dengan data stan. Hubungi administrator untuk memeriksa status pendaftaran tenant.
        </div>
        <div v-if="errorMessage" class="flex items-center justify-between gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 sm:text-sm">
            <p class="min-w-0">{{ errorMessage }}</p>
            <button type="button" class="shrink-0 font-semibold underline" @click="loadDashboard">Coba lagi</button>
        </div>

        <section class="grid grid-cols-2 gap-2.5 sm:gap-4">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-4">
                <p class="text-[11px] font-medium text-[#66758a] sm:text-xs">Pesanan Hari Ini</p>
                <p class="mt-1 text-xl font-bold tracking-tight text-[#111827] sm:text-2xl">
                    {{ loading ? '—' : formatNumber(todayOrders.length) }}
                </p>
                <p class="mt-0.5 text-[10px] text-[#66758a] sm:text-[11px]">{{ formatNumber(processingOrders.length) }} perlu disiapkan</p>
            </article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-4">
                <p class="text-[11px] font-medium text-[#66758a] sm:text-xs">Omzet Online</p>
                <p class="mt-1 truncate text-lg font-bold tracking-tight text-[#0b3c6f] sm:text-2xl">
                    {{ loading ? '—' : formatCurrency(incomeSummary.total_pendapatan) }}
                </p>
                <p class="mt-0.5 text-[10px] text-[#66758a] sm:text-[11px]">{{ formatNumber(incomeSummary.jumlah_pesanan_lunas) }} transaksi lunas</p>
            </article>
        </section>

        <section class="grid grid-cols-1 gap-3 md:grid-cols-2 sm:gap-4">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <div class="mb-2.5 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-[#111827] sm:text-base">Antrean Pesanan</h3>
                    <Link href="/tenant/pesanan" class="text-xs font-semibold text-[#0b3c6f] hover:underline">Kelola →</Link>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <Link
                        v-for="item in orderStatusSummary"
                        :key="item.label"
                        href="/tenant/pesanan"
                        class="flex flex-col items-center justify-center rounded-lg bg-[#f5f7fa] px-2 py-2.5 text-center transition hover:bg-[#edf3fa]"
                    >
                        <span class="rounded-md px-2 py-0.5 text-base font-bold sm:text-lg" :class="item.badgeClass">{{ loading ? '—' : item.count }}</span>
                        <span class="mt-1.5 flex items-center gap-1 text-[10px] font-semibold text-[#334155] sm:text-[11px]">
                            <span class="h-1.5 w-1.5 rounded-full" :class="item.dotClass"></span>{{ item.label }}
                        </span>
                    </Link>
                </div>
            </article>

            <article class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <div class="mb-2.5 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-[#111827] sm:text-base">Settlement Online</h3>
                    <Link href="/tenant/pendapatan" class="text-xs font-semibold text-[#0b3c6f] hover:underline">Tarik dana →</Link>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-lg bg-[#f5f7fa] p-2.5 sm:p-3">
                        <p class="text-[10px] font-medium text-[#66758a] sm:text-[11px]">Belum dicairkan</p>
                        <p class="mt-1 truncate text-sm font-bold text-amber-700 sm:text-base">{{ loading ? '—' : formatCurrency(incomeSummary.saldo_belum_dicairkan) }}</p>
                        <p class="mt-0.5 text-[10px] text-[#66758a]">{{ formatNumber(incomeSummary.jumlah_belum_dicairkan) }} pesanan</p>
                    </div>
                    <div class="rounded-lg bg-[#f5f7fa] p-2.5 sm:p-3">
                        <p class="text-[10px] font-medium text-[#66758a] sm:text-[11px]">Sudah dicairkan</p>
                        <p class="mt-1 truncate text-sm font-bold text-emerald-700 sm:text-base">{{ loading ? '—' : formatCurrency(incomeSummary.saldo_sudah_dicairkan) }}</p>
                        <p class="mt-0.5 text-[10px] text-[#66758a]">{{ formatNumber(incomeSummary.jumlah_sudah_dicairkan) }} pesanan</p>
                    </div>
                </div>
            </article>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between gap-2 border-b border-[#edf1f6] px-3.5 py-3 sm:px-5 sm:py-3.5">
                <h3 class="text-sm font-bold text-[#111827] sm:text-base">Pesanan Terbaru</h3>
                <Link href="/tenant/pesanan" class="text-xs font-semibold text-[#0b3c6f] hover:underline">Lihat semua</Link>
            </div>
            <div v-if="loading" class="px-4 py-8 text-center text-xs text-[#66758a] sm:text-sm">Memuat data pesanan...</div>
            <div v-else-if="recentOrders.length === 0" class="px-4 py-8 text-center">
                <p class="text-xs font-semibold text-[#111827] sm:text-sm">Belum ada pesanan hari ini</p>
                <p class="mt-0.5 text-[11px] text-[#66758a]">Pesanan baru akan muncul otomatis di sini.</p>
            </div>
            <div v-else class="divide-y divide-[#edf1f6]">
                <Link
                    v-for="order in recentOrders"
                    :key="order.id"
                    href="/tenant/pesanan"
                    class="flex items-center justify-between gap-3 px-3.5 py-2.5 transition hover:bg-[#fafbfd] sm:px-5 sm:py-3"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-[#111827] sm:text-sm">{{ order.nomor_antrean || `#${order.id}` }}</span>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span>
                        </div>
                        <p class="mt-0.5 truncate text-[11px] text-[#66758a]">
                            {{ order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Pembeli') }} · {{ orderLocation(order) }} · {{ orderType(order) }}
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-xs font-bold text-[#111827] sm:text-sm">{{ formatCurrency(order.total_harga) }}</p>
                        <p class="mt-0.5 text-[10px] text-[#8b99aa]">{{ formatDateTime(order.created_at) }}</p>
                    </div>
                </Link>
            </div>
        </section>
    </div>
</template>