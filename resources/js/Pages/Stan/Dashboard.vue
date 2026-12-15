
<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import StanLayout from '../../Layouts/StanLayout.vue'
import AdminIcon from '../../Components/AdminIcon.vue'
import { formatCurrency, formatDateTime, formatNumber, imageUrl, localDate, orderStatusClass, orderStatusLabel, stanRequest } from '../../Utils/stan'

defineOptions({ layout: StanLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
    pengumumans: { type: Array, default: () => [] },
})

const stan = ref(props.stan)
const recentOrderList = ref([...props.pesanans])
const todayOrderList = ref(props.pesanans.filter(order => localDate(order.created_at) === localDate()))
const income = ref({
    total_pendapatan: 0,
    saldo_belum_dicairkan: 0,
    saldo_sudah_dicairkan: 0,
    jumlah_pesanan_lunas: 0,
    jumlah_belum_dicairkan: 0,
    jumlah_sudah_dicairkan: 0,
    jumlah_walk_in: 0,
    total_walk_in: 0,
})
const operational = ref(null)
const loading = ref(false)
const errorMessage = ref('')

const todayOrders = computed(() => todayOrderList.value.filter(order => localDate(order.created_at) === localDate()))
const processingOrders = computed(() => todayOrders.value.filter(order => order.status === 'sedang diproses'))
const readyOrders = computed(() => todayOrders.value.filter(order => order.status === 'siap diambil'))
const completedOrders = computed(() => todayOrders.value.filter(order => order.status === 'selesai'))
const recentOrders = computed(() => [...recentOrderList.value].sort((a, b) => new Date(b.created_at) - new Date(a.created_at)).slice(0, 6))
const isOpen = computed(() => stan.value?.status === 'aktif' && operational.value !== null && (operational.value.is_currently_open ?? operational.value.is_open !== false))
const statusBadgeText = computed(() => {
    if (stan.value?.status !== 'aktif') return 'Nonaktif'
    if (operational.value === null) return 'Memuat...'
    return isOpen.value ? 'Buka' : 'Tutup sementara'
})
const storeStatusText = computed(() => {
    if (stan.value?.status !== 'aktif') return 'Nonaktif'
    if (operational.value === null) return 'Memuat...'
    return isOpen.value ? 'Beroperasi' : 'Tutup sementara'
})
const storeInitial = computed(() => (stan.value?.nama_stan || 'S').trim().slice(0, 1).toUpperCase())

let isFetching = false

async function loadDashboard({ silent = false } = {}) {
    if (!stan.value?.id || isFetching) return
    isFetching = true

    if (!silent) {
        loading.value = true
        errorMessage.value = ''
    }

    try {
        const today = localDate()
        const requests = [
            stanRequest(`/api/stan/pesanan?tanggal=${today}`),
            stanRequest(`/api/stan/pendapatan?tanggal_mulai=${today}&tanggal_selesai=${today}`),
            stanRequest('/api/stan/pendapatan'),
        ]

        if (!silent || operational.value === null) {
            requests.push(stanRequest('/api/stan/operasional'))
        }

        const results = await Promise.allSettled(requests)

        if (results[0].status === 'fulfilled') {
            const fetchedToday = Array.isArray(results[0].value.data?.pesanans) ? results[0].value.data.pesanans : []
            todayOrderList.value = fetchedToday
            if (fetchedToday.length > 0) {
                const merged = new Map(recentOrderList.value.map(order => [Number(order.id), order]))
                fetchedToday.forEach(order => merged.set(Number(order.id), order))
                recentOrderList.value = [...merged.values()]
                    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
                    .slice(0, 10)
            }
        } else if (!silent) {
            errorMessage.value = results[0].reason?.message || 'Ringkasan pesanan gagal dimuat.'
        }

        const todaySummary = results[1].status === 'fulfilled' ? (results[1].value.data?.ringkasan || {}) : null
        const allTimeSummary = results[2].status === 'fulfilled' ? (results[2].value.data?.ringkasan || {}) : null

        if (todaySummary || allTimeSummary) {
            income.value = {
                total_pendapatan: Number(todaySummary?.total_pendapatan ?? income.value.total_pendapatan),
                saldo_belum_dicairkan: Number(allTimeSummary?.saldo_belum_dicairkan ?? todaySummary?.saldo_belum_dicairkan ?? income.value.saldo_belum_dicairkan),
                saldo_sudah_dicairkan: Number(allTimeSummary?.saldo_sudah_dicairkan ?? todaySummary?.saldo_sudah_dicairkan ?? income.value.saldo_sudah_dicairkan),
                jumlah_pesanan_lunas: Number(todaySummary?.jumlah_pesanan_lunas ?? income.value.jumlah_pesanan_lunas),
                jumlah_belum_dicairkan: Number(allTimeSummary?.jumlah_belum_dicairkan ?? todaySummary?.jumlah_belum_dicairkan ?? income.value.jumlah_belum_dicairkan),
                jumlah_sudah_dicairkan: Number(allTimeSummary?.jumlah_sudah_dicairkan ?? todaySummary?.jumlah_sudah_dicairkan ?? income.value.jumlah_sudah_dicairkan),
                jumlah_walk_in: Number(todaySummary?.jumlah_walk_in ?? income.value.jumlah_walk_in),
                total_walk_in: Number(todaySummary?.total_walk_in ?? income.value.total_walk_in),
            }
        }

        if (results[3]?.status === 'fulfilled') {
            operational.value = results[3].value.data?.pengaturan || results[3].value.data || null
        }
    } finally {
        isFetching = false
        if (!silent) loading.value = false
    }
}

let autoRefreshTimer = null

function handleOrdersUpdated() {
    loadDashboard({ silent: true })
}

onMounted(() => {
    loadDashboard()
    window.addEventListener('stan:orders-updated', handleOrdersUpdated)

    autoRefreshTimer = window.setInterval(() => {
        if (document.visibilityState === 'visible') loadDashboard({ silent: true })
    }, 15000)
})

onBeforeUnmount(() => {
    window.removeEventListener('stan:orders-updated', handleOrdersUpdated)
    window.clearInterval(autoRefreshTimer)
})
</script>

<template>
    <Head title="Dashboard Tenant"/>

    <div class="w-full min-w-0 space-y-7">

        <!-- JUDUL HALAMAN -->
        <section>
            <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">
                DASHBOARD
            </h2>
        </section>

        <!-- INFORMASI TENANT -->
        <section class="flex flex-col gap-3 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex min-w-0 items-center gap-3">
                <div class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-[#edf3fa] text-lg font-bold text-[#0b3c6f] sm:h-14 sm:w-14">
                    <img v-if="stan?.logo" :src="imageUrl(stan.logo)" :alt="stan.nama_stan" class="h-full w-full object-cover">
                    <span v-else>{{ storeInitial }}</span>
                </div>

                <div class="min-w-0">
                    <h3 class="truncate text-base font-bold text-[#111827] sm:text-lg">
                        {{ stan?.nama_stan || 'Dashboard Tenant' }}
                    </h3>

                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold" :class="isOpen ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isOpen ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                            {{ statusBadgeText }}
                        </span>

                        <span class="text-xs text-[#64748b]">
                            {{ new Date().toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap sm:shrink-0">
                <button
                    type="button"
                    class="inline-flex h-10 flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-[#dce4ee] px-3 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#f5f7fa] disabled:cursor-not-allowed disabled:opacity-60 sm:flex-none sm:px-4"
                    :disabled="loading"
                    @click="loadDashboard()"
                >
                    <AdminIcon name="refresh-cw" :size="16"/>
                    {{ loading ? 'Memuat...' : 'Muat ulang' }}
                </button>

                <Link
                    href="/stan/profil"
                    class="inline-flex h-10 flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#0b3c6f] px-3 text-sm font-semibold text-white transition hover:bg-[#164d80] sm:flex-none sm:px-4"
                >
                    Pengaturan toko <span aria-hidden="true">→</span>
                </Link>
            </div>
        </section>

        <!-- PERINGATAN -->
        <div v-if="!stan" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Akun ini belum terhubung dengan data stan. Hubungi administrator untuk memeriksa status pendaftaran tenant.
        </div>

        <div v-if="errorMessage" class="flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p class="min-w-0">{{ errorMessage }}</p>
            <button type="button" class="shrink-0 font-semibold underline" @click="loadDashboard()">
                Coba lagi
            </button>
        </div>

        <!-- STATISTIK -->
        <section class="grid min-w-0 grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <article class="flex min-h-[140px] min-w-0 flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                <p class="text-sm font-medium text-[#111827]">
                    Pesanan Hari Ini
                </p>

                <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">
                    {{ loading ? '—' : formatNumber(todayOrders.length) }}
                </p>

                <p class="text-xs text-[#111827]">
                    {{ formatNumber(processingOrders.length) }} perlu disiapkan
                </p>
            </article>

            <article class="flex min-h-[140px] min-w-0 flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                <p class="text-sm font-medium text-[#111827]">
                    Omzet Hari Ini
                </p>

                <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">
                    {{ loading ? '—' : formatCurrency(income.total_pendapatan + income.total_walk_in) }}
                </p>

                <p class="text-xs text-[#111827]">
                    Online {{ formatCurrency(income.total_pendapatan) }} · Walk-In {{ formatCurrency(income.total_walk_in) }}
                </p>
            </article>

            <article class="flex min-h-[140px] min-w-0 flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                <p class="text-sm font-medium text-[#111827]">
                    Belum Dicairkan
                </p>

                <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">
                    {{ loading ? '—' : formatCurrency(income.saldo_belum_dicairkan) }}
                </p>

                <p class="text-xs text-[#111827]">
                    {{ formatNumber(income.jumlah_belum_dicairkan) }} pesanan
                </p>
            </article>

            <article class="flex min-h-[140px] min-w-0 flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                <p class="text-sm font-medium text-[#111827]">
                    Sudah Dicairkan
                </p>

                <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">
                    {{ loading ? '—' : formatCurrency(income.saldo_sudah_dicairkan) }}
                </p>

                <p class="text-xs text-[#111827]">
                    {{ formatNumber(income.jumlah_sudah_dicairkan) }} pesanan
                </p>
            </article>
        </section>

        <!-- RINGKASAN AKTIVITAS -->
        <section class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">

            <!-- ANTREAN PESANAN -->
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">
                            Antrean Pesanan
                        </h3>
                        <p class="mt-1 text-xs text-[#111827]">
                            Ringkasan status pesanan hari ini.
                        </p>
                    </div>

                    <span class="rounded-full bg-[#edf3fa] px-3 py-1 text-xs font-semibold text-[#0b3c6f]">
                        Hari Ini
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <Link href="/stan/pesanan" class="min-w-0 rounded-lg bg-[#f5f7fa] p-3 text-center transition hover:bg-[#edf3fa] sm:p-4">
                        <p class="text-2xl font-bold text-[#111827]">
                            {{ loading ? '—' : formatNumber(processingOrders.length) }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-[#111827]">
                            Diproses
                        </p>
                    </Link>

                    <Link href="/stan/pesanan" class="min-w-0 rounded-lg bg-[#f5f7fa] p-3 text-center transition hover:bg-[#edf3fa] sm:p-4">
                        <p class="text-2xl font-bold text-[#111827]">
                            {{ loading ? '—' : formatNumber(readyOrders.length) }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-[#111827]">
                            Siap Ambil
                        </p>
                    </Link>

                    <Link href="/stan/riwayat" class="min-w-0 rounded-lg bg-[#f5f7fa] p-3 text-center transition hover:bg-[#edf3fa] sm:p-4">
                        <p class="text-2xl font-bold text-[#111827]">
                            {{ loading ? '—' : formatNumber(completedOrders.length) }}
                        </p>
                        <p class="mt-1 text-xs font-semibold text-[#111827]">
                            Selesai
                        </p>
                    </Link>
                </div>

                <div class="mt-5 flex items-center justify-between border-t border-[#edf1f6] pt-4">
                    <p class="text-sm font-semibold text-[#111827]">
                        Total Pesanan Hari Ini
                    </p>
                    <p class="text-lg font-bold text-[#111827]">
                        {{ formatNumber(todayOrders.length) }} Pesanan
                    </p>
                </div>

                <Link
                    href="/stan/pesanan"
                    class="mt-5 flex w-full items-center justify-center rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80]"
                >
                    Lihat Semua Pesanan
                </Link>
            </article>

            <!-- PENGELOLAAN TOKO -->
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">
                            Pengelolaan Toko
                        </h3>
                        <p class="mt-1 text-xs text-[#111827]">
                            Informasi operasional dan rekening tenant.
                        </p>
                    </div>

                    <Link href="/stan/profil" class="text-sm font-semibold text-[#0b3c6f] hover:underline">
                        Pengaturan toko →
                    </Link>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-lg border border-[#edf1f6] bg-[#f5f7fa] p-4">
                        <p class="text-xs font-medium text-[#111827]">
                            Status Toko
                        </p>
                        <p class="mt-2 text-base font-bold text-[#111827]">
                            {{ storeStatusText }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-[#edf1f6] bg-[#f5f7fa] p-4">
                        <p class="text-xs font-medium text-[#111827]">
                            Rekening Pencairan
                        </p>
                        <p class="mt-2 truncate text-base font-bold text-[#111827]">
                            {{ stan?.bank_account_status === 'terverifikasi' ? 'Terverifikasi' : 'Perlu dicek' }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 border-t border-[#edf1f6] pt-4">
                    <p class="text-sm font-semibold text-[#111827]">
                        Informasi Tenant
                    </p>
                    <p class="mt-1 text-xs leading-5 text-[#111827]">
                        Kelola informasi toko, rekening pencairan, dan pengaturan operasional melalui halaman pengaturan toko.
                    </p>

                    <Link
                        href="/stan/profil"
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0b3c6f] hover:underline"
                    >
                        Buka Pengaturan Toko <span aria-hidden="true">→</span>
                    </Link>
                </div>
            </article>
        </section>

        <!-- PESANAN TERBARU -->
        <section class="min-w-0 overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-5">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">
                        Pesanan Terbaru
                    </h3>
                    <p class="mt-1 text-xs text-[#111827]">
                        Aktivitas pesanan terbaru pada stan.
                    </p>
                </div>

                <Link href="/stan/pesanan" class="shrink-0 text-sm font-semibold text-[#0b3c6f] hover:underline">
                    Lihat semua
                </Link>
            </div>

            <div v-if="loading && !recentOrders.length" class="px-4 py-10 text-center text-sm text-[#111827]">
                Memuat data pesanan
            </div>

            <div v-else-if="!recentOrders.length" class="px-4 py-10 text-center">
                <p class="text-sm font-semibold text-[#111827]">
                    Belum ada pesanan
                </p>
                <p class="mt-1 text-xs text-[#111827]">
                    Pesanan baru akan muncul di sini.
                </p>
            </div>

            <div v-else class="divide-y divide-[#edf1f6]">
                <Link
                    v-for="order in recentOrders"
                    :key="order.id"
                    href="/stan/pesanan"
                    class="flex min-w-0 items-center justify-between gap-3 px-4 py-4 transition hover:bg-[#f5f7fa] sm:px-5"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-[#111827]">
                                {{ order.nomor_antrean || `#${order.id}` }}
                            </span>

                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">
                                {{ orderStatusLabel(order.status) }}
                            </span>
                        </div>

                        <p class="mt-1 text-xs text-[#111827]">
                            {{ order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Pembeli') }}
                            · {{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}
                        </p>
                    </div>

                    <div class="shrink-0 text-right">
                        <p class="text-sm font-bold text-[#111827]">
                            {{ formatCurrency(order.total_harga) }}
                        </p>
                        <p class="mt-1 text-xs text-[#64748b]">
                            {{ formatDateTime(order.created_at) }}
                        </p>
                    </div>
                </Link>
            </div>
        </section>

        <!-- INFORMASI FOODCOURT -->
        <section v-if="pengumumans.length" class="space-y-4">
            <div>
                <h3 class="text-lg font-bold text-[#111827]">
                    Informasi Foodcourt
                </h3>
                <p class="mt-1 text-xs text-[#111827]">
                    Pengumuman terbaru dari administrator Foodcourt UNESA.
                </p>
            </div>

            <article v-for="item in pengumumans" :key="item.id" class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <h4 class="text-base font-bold text-[#111827]">
                    {{ item.judul }}
                </h4>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-[#111827]">
                    {{ item.isi }}
                </p>
            </article>
        </section>
    </div>
</template>
