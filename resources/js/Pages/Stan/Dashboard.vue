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
const orders = ref([...props.pesanans])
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

const todayOrders = computed(() => orders.value.filter(order => localDate(order.created_at) === localDate()))
const processingOrders = computed(() => todayOrders.value.filter(order => order.status === 'sedang diproses'))
const readyOrders = computed(() => todayOrders.value.filter(order => order.status === 'siap diambil'))
const completedOrders = computed(() => todayOrders.value.filter(order => order.status === 'selesai'))
const recentOrders = computed(() => [...orders.value].sort((a, b) => new Date(b.created_at) - new Date(a.created_at)).slice(0, 6))
const isOpen = computed(() => operational.value ? (operational.value.is_currently_open ?? operational.value.is_open !== false) : true)
const storeInitial = computed(() => (stan.value?.nama_stan || 'S').trim().slice(0, 1).toUpperCase())

async function loadDashboard({ silent = false } = {}) {
    if (!silent) {
        loading.value = true
        errorMessage.value = ''
    }
    const today = localDate()
    const results = await Promise.allSettled([
        stanRequest(`/api/penjual/pesanan?tanggal=${today}`),
        stanRequest(`/api/penjual/pendapatan?tanggal_mulai=${today}&tanggal_selesai=${today}`),
        stanRequest('/api/penjual/operasional'),
    ])

    if (results[0].status === 'fulfilled') {
        orders.value = Array.isArray(results[0].value.data?.pesanans) ? results[0].value.data.pesanans : []
    } else if (!silent) {
        errorMessage.value = results[0].reason?.message || 'Ringkasan pesanan gagal dimuat.'
    }

    if (results[1].status === 'fulfilled') {
        const summary = results[1].value.data?.ringkasan || {}
        income.value = {
            total_pendapatan: Number(summary.total_pendapatan || 0),
            saldo_belum_dicairkan: Number(summary.saldo_belum_dicairkan || 0),
            saldo_sudah_dicairkan: Number(summary.saldo_sudah_dicairkan || 0),
            jumlah_pesanan_lunas: Number(summary.jumlah_pesanan_lunas || 0),
            jumlah_belum_dicairkan: Number(summary.jumlah_belum_dicairkan || 0),
            jumlah_sudah_dicairkan: Number(summary.jumlah_sudah_dicairkan || 0),
            jumlah_walk_in: Number(summary.jumlah_walk_in || 0),
            total_walk_in: Number(summary.total_walk_in || 0),
        }
    }

    if (results[2].status === 'fulfilled') operational.value = results[2].value.data?.pengaturan || results[2].value.data || null
    if (!silent) loading.value = false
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
    <Head title="Dashboard Tenant" />

    <div class="w-full min-w-0 space-y-4 sm:space-y-6">
        <section class="flex flex-col gap-3 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex min-w-0 items-center gap-3">
                <div class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-[#edf3fa] text-lg font-bold text-[#0b3c6f] sm:h-14 sm:w-14">
                    <img v-if="stan?.logo" :src="imageUrl(stan.logo)" :alt="stan.nama_stan" class="h-full w-full object-cover">
                    <span v-else>{{ storeInitial }}</span>
                </div>
                <div class="min-w-0">
                    <h2 class="truncate text-base font-bold text-[#111827] sm:text-lg">{{ stan?.nama_stan || 'Dashboard Tenant' }}</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-semibold" :class="isOpen ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="isOpen ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                            {{ isOpen ? 'Buka' : 'Tutup sementara' }}
                        </span>
                        <span class="text-[11px] text-[#64748b]">{{ new Date().toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }) }}</span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 sm:shrink-0">
                <button type="button" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-[#dce4ee] px-4 text-xs font-semibold text-[#1e3a5f] hover:bg-[#f8fafc] sm:w-auto sm:text-sm" :disabled="loading" @click="loadDashboard">
                    <AdminIcon name="refresh-cw" :size="15" /> {{ loading ? 'Memuat...' : 'Muat ulang' }}
                </button>
                <Link href="/stan/profil" class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white hover:bg-[#164d80] sm:w-auto sm:text-sm">
                    Pengaturan toko <span aria-hidden="true">→</span>
                </Link>
            </div>
        </section>

        <div v-if="!stan" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 sm:text-sm">
            Akun ini belum terhubung dengan data stan. Hubungi administrator untuk memeriksa status pendaftaran tenant.
        </div>
        <div v-if="errorMessage" class="flex items-start justify-between gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 sm:text-sm">
            <p class="min-w-0">{{ errorMessage }}</p>
            <button type="button" class="shrink-0 font-semibold underline" @click="loadDashboard">Coba lagi</button>
        </div>

        <section class="grid min-w-0 grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-4">
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <p class="text-[11px] font-medium text-[#66758a] sm:text-sm">Pesanan Hari Ini</p>
                <p class="mt-1 text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">{{ loading ? '—' : formatNumber(todayOrders.length) }}</p>
                <p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(processingOrders.length) }} perlu disiapkan</p>
            </article>
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <p class="text-[11px] font-medium text-[#66758a] sm:text-sm">Omzet Hari Ini</p>
                <p class="mt-1 break-words text-lg font-bold tracking-tight text-[#0b3c6f] sm:text-2xl">{{ loading ? '—' : formatCurrency(income.total_pendapatan + income.total_walk_in) }}</p>
                <p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Online {{ formatCurrency(income.total_pendapatan) }} · Walk-In {{ formatCurrency(income.total_walk_in) }}</p>
            </article>
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <p class="text-[11px] font-medium text-[#66758a] sm:text-sm">Belum Dicairkan</p>
                <p class="mt-1 break-words text-lg font-bold tracking-tight text-amber-700 sm:text-2xl">{{ loading ? '—' : formatCurrency(income.saldo_belum_dicairkan) }}</p>
                <p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(income.jumlah_belum_dicairkan) }} pesanan</p>
            </article>
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <p class="text-[11px] font-medium text-[#66758a] sm:text-sm">Sudah Dicairkan</p>
                <p class="mt-1 break-words text-lg font-bold tracking-tight text-emerald-700 sm:text-2xl">{{ loading ? '—' : formatCurrency(income.saldo_sudah_dicairkan) }}</p>
                <p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(income.jumlah_sudah_dicairkan) }} pesanan</p>
            </article>
        </section>

        <section class="grid min-w-0 grid-cols-1 gap-3 xl:grid-cols-2 sm:gap-4">
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <div><h3 class="text-sm font-bold text-[#111827] sm:text-base">Antrean Pesanan</h3><p class="mt-0.5 text-[11px] text-[#66758a]">Status pesanan hari ini</p></div>
                    <Link href="/stan/pesanan" class="shrink-0 text-xs font-semibold text-[#0b3c6f] hover:underline">Kelola →</Link>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <Link href="/stan/pesanan" class="min-w-0 rounded-lg bg-[#f5f7fa] px-2 py-3 text-center transition hover:bg-[#edf3fa]"><p class="text-xl font-bold text-blue-700">{{ loading ? '—' : processingOrders.length }}</p><p class="mt-1 text-[10px] font-semibold text-[#475569] sm:text-xs">Diproses</p></Link>
                    <Link href="/stan/pesanan" class="min-w-0 rounded-lg bg-[#f5f7fa] px-2 py-3 text-center transition hover:bg-[#edf3fa]"><p class="text-xl font-bold text-violet-700">{{ loading ? '—' : readyOrders.length }}</p><p class="mt-1 text-[10px] font-semibold text-[#475569] sm:text-xs">Siap Ambil</p></Link>
                    <Link href="/stan/riwayat" class="min-w-0 rounded-lg bg-[#f5f7fa] px-2 py-3 text-center transition hover:bg-[#edf3fa]"><p class="text-xl font-bold text-emerald-700">{{ loading ? '—' : completedOrders.length }}</p><p class="mt-1 text-[10px] font-semibold text-[#475569] sm:text-xs">Selesai</p></Link>
                </div>
            </article>

            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-2"><div><h3 class="text-sm font-bold text-[#111827] sm:text-base">Pengelolaan Toko</h3><p class="mt-0.5 text-[11px] text-[#66758a]">Pengaturan penting outlet</p></div><Link href="/stan/profil" class="shrink-0 text-xs font-semibold text-[#0b3c6f] hover:underline">Buka pengaturan →</Link></div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a] sm:text-xs">Status toko</p><p class="mt-1 text-sm font-bold" :class="isOpen ? 'text-emerald-700' : 'text-slate-600'">{{ isOpen ? 'Beroperasi' : 'Tutup' }}</p></div>
                    <div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a] sm:text-xs">Rekening pencairan</p><p class="mt-1 truncate text-sm font-bold text-[#0b3c6f]">{{ stan?.bank_account_status === 'terverifikasi' ? 'Terverifikasi' : 'Perlu dicek' }}</p></div>
                </div>
            </article>
        </section>

        <section class="min-w-0 overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between gap-2 border-b border-[#edf1f6] px-3.5 py-3 sm:px-5 sm:py-4">
                <div><h3 class="text-sm font-bold text-[#111827] sm:text-base">Pesanan Terbaru</h3><p class="mt-0.5 text-[11px] text-[#66758a]">Aktivitas terbaru pada stan</p></div>
                <Link href="/stan/pesanan" class="shrink-0 text-xs font-semibold text-[#0b3c6f] hover:underline">Lihat semua</Link>
            </div>
            <div v-if="loading && !recentOrders.length" class="px-4 py-10 text-center text-xs text-[#66758a]">Memuat data pesanan...</div>
            <div v-else-if="!recentOrders.length" class="px-4 py-10 text-center"><p class="text-sm font-semibold text-[#111827]">Belum ada pesanan</p><p class="mt-1 text-xs text-[#66758a]">Pesanan baru akan muncul di sini.</p></div>
            <div v-else class="divide-y divide-[#edf1f6]">
                <Link v-for="order in recentOrders" :key="order.id" href="/stan/pesanan" class="flex min-w-0 items-center justify-between gap-3 px-3.5 py-3 transition hover:bg-[#fafbfd] sm:px-5 sm:py-3.5">
                    <div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-1.5"><span class="text-xs font-bold text-[#111827] sm:text-sm">{{ order.nomor_antrean || `#${order.id}` }}</span><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></div><p class="mt-1 truncate text-[11px] text-[#66758a]">{{ order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Pembeli') }} · {{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</p></div>
                    <div class="shrink-0 text-right"><p class="text-xs font-bold text-[#111827] sm:text-sm">{{ formatCurrency(order.total_harga) }}</p><p class="mt-0.5 text-[10px] text-[#8b99aa]">{{ formatDateTime(order.created_at) }}</p></div>
                </Link>
            </div>
        </section>

        <section v-if="pengumumans.length" class="space-y-2"><h3 class="text-sm font-bold text-[#111827]">Informasi Foodcourt</h3><article v-for="item in pengumumans" :key="item.id" class="rounded-xl border border-[#dce4ee] bg-white p-4"><h4 class="text-sm font-semibold text-[#111827]">{{ item.judul }}</h4><p class="mt-1 whitespace-pre-line text-xs leading-5 text-[#64748b]">{{ item.isi }}</p></article></section>
    </div>
</template>
