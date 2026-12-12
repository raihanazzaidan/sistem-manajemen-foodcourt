<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import FoodCard from '../../Components/Mahasiswa/FoodCard.vue'
import { mahasiswaStore, formatRupiah, imageUrl, menuCategories, normalizeCategory } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    recentOrders: { type: Array, default: () => [] },
    stans: { type: Array, default: () => [] },
    allMenus: { type: Array, default: () => [] },
    announcements: { type: Array, default: () => [] },
})

const search = ref('')
const activeCategory = ref('Semua')
const activeQuickFilter = ref('all')
const toast = ref('')
let toastTimer = null

const quickFilters = [
    { id: 'all', label: 'Semua menu' },
    { id: 'cheap', label: 'Termurah' },
    { id: 'budget', label: 'Di bawah Rp15 ribu' },
    { id: 'available', label: 'Stok tersedia' },
]

const normalizeMenu = menu => ({
    ...menu,
    foto: imageUrl(menu.foto, 'menu'),
    kategori: normalizeCategory(menu.kategori),
    deskripsi: menu.deskripsi || 'Menu pilihan dari tenant.',
    harga: Number(menu.harga || 0),
    stok: Number(menu.stok || 0),
})

const normalizedAllMenus = computed(() => {
    if (Array.isArray(props.allMenus) && props.allMenus.length) {
        return props.allMenus.map(normalizeMenu)
    }
    return (props.stans || []).flatMap(stan => (stan.menus || []).map(normalizeMenu))
})

const normalizedTenants = computed(() =>
    (props.stans || []).map(stan => {
        const fullMenus = normalizedAllMenus.value.filter(menu => Number(menu.id_stan) === Number(stan.id))
        const previewMenus = (stan.menus || []).map(normalizeMenu)

        return {
            ...stan,
            logo: imageUrl(stan.logo, 'stan'),
            eta: stan.estimasi_siap || '10-15 mnt',
            is_open: stan.is_open !== false,
            menus: previewMenus,
            allMenus: fullMenus.length ? fullMenus : previewMenus,
        }
    })
)

const isFiltering = computed(() =>
    search.value.trim() !== '' || activeCategory.value !== 'Semua' || activeQuickFilter.value !== 'all'
)

const totalAvailableMenus = computed(() =>
    normalizedAllMenus.value.filter(menu => menu.stok > 0).length
)
const lowestPrice = computed(() => {
    const prices = normalizedAllMenus.value.map(menu => Number(menu.harga)).filter(Boolean)
    return prices.length ? Math.min(...prices) : 0
})

function matchesMenu(menu, tenant) {
    const keyword = search.value.trim().toLowerCase()

    const categoryMatch = activeCategory.value === 'Semua' || menu.kategori === activeCategory.value

    const filterMatch = activeQuickFilter.value === 'all'
        || (activeQuickFilter.value === 'cheap' ? true
            : activeQuickFilter.value === 'budget' ? Number(menu.harga) < 15000
                : activeQuickFilter.value === 'available' ? Number(menu.stok) > 0 : true)

    const searchMatch = !keyword || `${menu.nama_menu} ${menu.deskripsi} ${tenant.nama_stan} ${tenant.kategori}`.toLowerCase().includes(keyword)

    return categoryMatch && filterMatch && searchMatch
}

function sortMenus(menus) {
    const sorted = [...menus]

    if (activeQuickFilter.value === 'cheap') return sorted.sort((a, b) => a.harga - b.harga)

    return sorted.sort((a, b) => b.stok - a.stok)
}

const visibleTenants = computed(() => normalizedTenants.value.map(tenant => {
    const sourceMenus = isFiltering.value ? tenant.allMenus : tenant.menus
    return {
        ...tenant,
        menus: sortMenus(sourceMenus.filter(menu => matchesMenu(menu, tenant))),
    }
}).filter(tenant => tenant.menus.length))

const visibleMenus = computed(() => visibleTenants.value.flatMap(tenant => tenant.menus.map(menu => ({ ...menu, tenant }))))

const featuredMenus = computed(() => [...visibleMenus.value]
    .sort((a, b) => activeQuickFilter.value === 'cheap' ? a.harga - b.harga : b.stok - a.stok)
    .slice(0, 4))

function categoryImage(categoryId) {
    const allMenus = normalizedTenants.value.flatMap(tenant => tenant.menus)
    if (categoryId === 'Semua') return allMenus[0]?.foto || imageUrl('', 'menu')
    const match = allMenus.find(menu => menu.kategori === categoryId)
    return match?.foto || allMenus[0]?.foto || imageUrl('', 'menu')
}

function showToast(message) {
    toast.value = message
    window.clearTimeout(toastTimer)
    toastTimer = window.setTimeout(() => { toast.value = '' }, 2400)
}

async function addMenu(menu, tenant) {
    if (menu.stok <= 0) return
    if (tenant && !tenant.is_open) {
        showToast(`${tenant.nama_stan} sedang tutup saat ini.`)
        return
    }

    try {
        await mahasiswaStore.addToCart(menu, tenant)
        showToast(`${menu.nama_menu} ditambahkan ke keranjang`)
    } catch (error) {
        showToast(error.message || 'Gagal menambahkan menu ke keranjang.')
    }
}

function selectTenant(tenant) {
    router.visit(`/mahasiswa/tenant/${tenant.id}`)
}

function selectMenu(menu) {
    router.visit(`/mahasiswa/menu/${menu.id}`)
}

function selectCategory(categoryId) {
    activeCategory.value = categoryId
    activeQuickFilter.value = 'all'
}

function selectQuickFilter(filterId) {
    activeQuickFilter.value = filterId
    activeCategory.value = 'Semua'
}

function resetFilters() {
    search.value = ''
    activeCategory.value = 'Semua'
    activeQuickFilter.value = 'all'
}

onBeforeUnmount(() => window.clearTimeout(toastTimer))
</script>

<template>
    <Head title="Beranda Mahasiswa · Foodcourt UNESA"/>

    <div class="space-y-5 sm:space-y-6 lg:space-y-7">

        <!-- LOKASI -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#eaf1f8] text-[#0b3c6f]">
                    <MahasiswaIcon name="map-pin" :size="19"/>
                </span>

                <div class="min-w-0">
                    <p class="text-xs leading-4 text-[#66758a]">Lokasi pemesanan</p>
                    <p class="truncate text-sm font-bold text-[#172033] sm:text-[15px]">Foodcourt UNESA</p>
                </div>
            </div>

            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-2 text-xs font-semibold text-[#475569] ring-1 ring-inset ring-[#e1e7ef] sm:text-[13px]">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                {{ normalizedTenants.length }} tenant · {{ totalAvailableMenus }} menu tersedia
            </span>
        </div>

        <!-- BANNER PROMOSI ALA GOFOOD -->
        <section class="relative pb-6 sm:pb-7">
            <div class="relative isolate flex min-h-[205px] overflow-hidden rounded-xl bg-[#0b3c6f] text-white shadow-sm sm:min-h-[245px] lg:min-h-[278px] xl:min-h-[292px]">

                <div class="absolute inset-0 -z-30 bg-[linear-gradient(110deg,#082f59_0%,#0b3c6f_52%,#174e7f_100%)]"></div>

                <div class="absolute inset-y-0 right-0 -z-20 w-[62%] sm:w-[56%] lg:w-[54%]">
                    <div class="h-full w-full bg-[radial-gradient(circle_at_70%_35%,rgba(246,196,83,0.28),transparent_60%),linear-gradient(135deg,#0b3c6f_0%,#15538f_55%,#0a2e55_100%)]"></div>
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b3c6f] via-[#0b3c6f]/65 to-transparent"></div>
                </div>

                <div class="relative z-10 flex w-full max-w-[660px] flex-col items-start justify-center px-4 py-6 sm:px-7 sm:py-8 lg:px-10">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[10px] font-bold tracking-[0.12em] text-[#f8d98e] sm:text-xs">
                        <MahasiswaIcon name="star" :size="13"/> FOODCOURT UNESA
                    </span>

                    <h1 class="mt-3 max-w-[390px] text-[25px] font-extrabold leading-[1.12] tracking-tight text-white sm:mt-4 sm:text-[32px] lg:text-[38px]">
                        Makan enak, dekat dari kelasmu.
                    </h1>

                    <p class="mt-2 max-w-[380px] text-[13px] leading-5 text-[#e4edf7] sm:text-sm sm:leading-6">
                        Temukan pilihan makanan dan minuman dari tenant Foodcourt UNESA. Pilih menu favorit, pesan, lalu nikmati.
                    </p>

                    <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center gap-2 rounded-lg bg-[#f6c453] px-4 text-[13px] font-bold text-[#172033] transition hover:bg-[#ffda80] sm:mt-5 sm:h-11 sm:px-5 sm:text-sm">
                        Jelajahi menu
                        <MahasiswaIcon name="chevron-right" :size="16"/>
                    </Link>
                </div>

                <div class="absolute right-4 top-4 hidden rounded-lg border border-white/20 bg-white/10 px-3 py-2 text-right backdrop-blur-sm sm:block">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#d7e2ef]">Harga pilihan mulai</p>
                    <p class="mt-0.5 text-xl font-extrabold text-white">{{ formatRupiah(lowestPrice) }}</p>
                </div>
            </div>

            <!-- SEARCH MENYATU DENGAN BANNER -->
            <label class="absolute bottom-0 left-1/2 flex h-12 w-[calc(100%-28px)] max-w-[650px] -translate-x-1/2 translate-y-1/2 items-center gap-3 rounded-full border border-[#d9e0e8] bg-white px-4 shadow-lg transition focus-within:border-[#0b3c6f] sm:h-[52px] sm:px-5">
                <MahasiswaIcon name="search" :size="20" class="text-[#64748b]"/>
                <input v-model="search" type="search" placeholder="Cari menu atau nama tenant..." class="min-w-0 flex-1 bg-transparent text-[13px] text-[#172033] outline-none placeholder:text-[#94a3b8] sm:text-sm">

                <button v-if="search" type="button" class="rounded-full p-1.5 text-[#64748b] transition hover:bg-[#f1f5f9]" aria-label="Hapus pencarian" @click="search = ''">
                    <MahasiswaIcon name="close" :size="16"/>
                </button>
            </label>
        </section>

        <!-- RINGKASAN STATISTIK & PENGUMUMAN -->
        <section v-if="!search.trim()" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-[#e1e7ef] bg-white p-3.5 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-[#66758a]">Pesanan Aktif</p>
                <p class="mt-1 text-xl font-extrabold text-[#0b3c6f]">{{ Number(stats.activeOrders || 0) }}</p>
            </div>
            <div class="rounded-xl border border-[#e1e7ef] bg-white p-3.5 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-[#66758a]">Pesanan Selesai</p>
                <p class="mt-1 text-xl font-extrabold text-emerald-700">{{ Number(stats.completedOrders || 0) }}</p>
            </div>
            <div class="rounded-xl border border-[#e1e7ef] bg-white p-3.5 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-[#66758a]">Total Belanja</p>
                <p class="mt-1 text-xl font-extrabold text-[#172033]">{{ formatRupiah(stats.totalSpent || 0) }}</p>
            </div>
        </section>

        <section v-if="!search.trim() && announcements.length" class="space-y-2.5">
            <h2 class="text-sm font-bold text-[#172033] sm:text-base">Pengumuman Foodcourt</h2>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <article v-for="item in announcements" :key="item.id" class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                    <p class="text-[11px] font-semibold text-amber-800">{{ item.periode }}</p>
                    <h3 class="mt-1 text-sm font-bold text-[#172033]">{{ item.judul }}</h3>
                    <p class="mt-1 line-clamp-2 text-xs leading-5 text-[#475569]">{{ item.isi }}</p>
                </article>
            </div>
        </section>

        <section v-if="!search.trim() && recentOrders.length" class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-[#172033] sm:text-base">Pesanan Terakhir</h2>
                <Link href="/mahasiswa/riwayat-pesanan" class="text-xs font-semibold text-[#0b3c6f] hover:underline">Lihat semua</Link>
            </div>
            <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2 xl:grid-cols-3">
                <button v-for="order in recentOrders.slice(0, 3)" :key="order.id" type="button" class="flex items-center justify-between gap-3 rounded-xl border border-[#e1e7ef] bg-white p-3.5 text-left transition hover:border-[#b8c9dc] hover:shadow-sm" @click="router.visit(order.status === 'menunggu pembayaran' ? `/mahasiswa/pembayaran?order=${encodeURIComponent(order.kode_transaksi)}` : `/mahasiswa/status-pesanan/${encodeURIComponent(order.kode_transaksi)}`)">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-[#172033]">{{ order.nama_stan }} · {{ order.nomor_antrean }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-[#66758a]">{{ order.kode_transaksi }} · {{ order.created_at }}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <span class="inline-block rounded-full bg-[#edf3fa] px-2.5 py-0.5 text-[10px] font-semibold capitalize text-[#0b3c6f]">{{ order.status }}</span>
                        <p class="mt-1 text-xs font-bold text-[#172033]">{{ formatRupiah(order.total_harga) }}</p>
                    </div>
                </button>
            </div>
        </section>

        <!-- FILTER HORIZONTAL -->
        <section class="space-y-3 pt-1 sm:pt-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#172033] sm:text-lg">Menu hemat dan pilihan favorit</h2>
                    <p class="mt-0.5 text-xs text-[#66758a] sm:text-[13px]">Atur pilihan berdasarkan jenis menu, harga, dan popularitas.</p>
                </div>

                <button type="button" class="inline-flex h-9 shrink-0 items-center gap-2 rounded-full border border-[#e1e7ef] bg-white px-3.5 text-xs font-semibold text-[#475569] transition hover:bg-[#f8fafc] sm:h-10 sm:text-[13px]" @click="resetFilters">
                    <MahasiswaIcon name="filter" :size="15"/> Reset filter
                </button>
            </div>

            <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <button v-for="filter in quickFilters" :key="filter.id" type="button" class="h-9 shrink-0 rounded-full border px-4 text-xs font-semibold transition sm:h-10 sm:px-5 sm:text-[13px]" :class="activeQuickFilter === filter.id ? 'border-[#0b3c6f] bg-[#0b3c6f] text-white' : 'border-[#e1e7ef] bg-white text-[#475569] hover:border-[#b8c9dc] hover:bg-[#f8fafc]'" @click="selectQuickFilter(filter.id)">
                    {{ filter.label }}
                </button>
            </div>
        </section>

        <!-- KATEGORI KULINER -->
        <section v-if="!search.trim()" class="space-y-4 rounded-xl border border-[#e1e7ef] bg-white px-4 py-5 shadow-sm sm:px-5 sm:py-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-[#172033] sm:text-xl">Kategori makanan</h2>
                    <p class="mt-1 text-sm text-[#66758a]">Pilih jenis kuliner yang ingin kamu nikmati.</p>
                </div>
                <Link href="/mahasiswa/menu" class="shrink-0 text-sm font-semibold text-[#0b3c6f] hover:underline">Lihat semua</Link>
            </div>

            <div class="flex gap-5 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:gap-8 lg:gap-10">
                <button v-for="category in menuCategories" :key="category.id" type="button" class="group flex w-[88px] shrink-0 flex-col items-center gap-2.5 text-center sm:w-[100px]" @click="selectCategory(category.id)">
                    <span class="relative flex h-[76px] w-[76px] items-center justify-center overflow-hidden rounded-full border-2 bg-white p-0.5 transition sm:h-[86px] sm:w-[86px]" :class="activeCategory === category.id ? 'border-[#0b3c6f] shadow-[0_0_0_4px_rgba(11,60,111,.10)]' : 'border-[#e5eaf1] group-hover:border-[#b8c9dc]'">
                        <img :src="categoryImage(category.id)" :alt="category.label" loading="lazy" class="h-full w-full rounded-full object-cover">
                    </span>

                    <span class="text-sm font-semibold leading-5 sm:text-[15px]" :class="activeCategory === category.id ? 'text-[#0b3c6f]' : 'text-[#66758a]'">
                        {{ category.label }}
                    </span>
                </button>
            </div>
        </section>

        <!-- MENU REKOMENDASI -->
        <section v-if="featuredMenus.length" class="space-y-3.5">
            <div class="flex items-end justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#172033] sm:text-lg">Rekomendasi untukmu</h2>
                    <p class="mt-0.5 text-xs text-[#66758a] sm:text-[13px]">Menu pilihan dari berbagai tenant Foodcourt UNESA.</p>
                </div>
                <Link href="/mahasiswa/menu" class="shrink-0 text-xs font-semibold text-[#0b3c6f] hover:underline sm:text-[13px]">Lihat semua</Link>
            </div>

            <div class="grid min-w-0 grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-4 2xl:grid-cols-5">
                <article v-for="item in featuredMenus" :key="item.id" class="group min-w-0 overflow-hidden rounded-xl border border-[#e5eaf1] bg-white transition hover:border-[#c8d7e8] hover:shadow-md">
                    <button type="button" class="relative block aspect-[1.18/1] w-full overflow-hidden bg-[#edf3fa] text-left" @click="selectMenu(item)">
                        <img :src="item.foto" :alt="item.nama_menu" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
                        <span class="absolute left-2 top-2 max-w-[calc(100%-16px)] truncate rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-bold text-[#0b3c6f] shadow-sm">{{ item.kategori }}</span>
                    </button>

                    <div class="space-y-1.5 p-2.5 sm:p-3">
                        <div class="flex items-center justify-between gap-1 text-[11px] text-[#66758a] sm:text-xs">
                            <span class="truncate">{{ item.tenant.eta }}</span>
                            <span class="inline-flex shrink-0 items-center gap-1 font-semibold" :class="item.tenant.is_open ? 'text-emerald-700' : 'text-rose-600'">
                                {{ item.tenant.is_open ? 'Buka' : 'Tutup' }}
                            </span>
                        </div>

                        <button type="button" class="block w-full truncate text-left text-[13px] font-bold text-[#172033] hover:text-[#0b3c6f] sm:text-sm" @click="selectMenu(item)">
                            {{ item.nama_menu }}
                        </button>

                        <p class="truncate text-xs text-[#66758a]">{{ item.tenant.nama_stan }}</p>

                        <div class="flex min-w-0 items-center justify-between gap-2 pt-1">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-extrabold text-[#172033] sm:text-[15px]">{{ formatRupiah(item.harga) }}</p>
                                <p v-if="item.harga_normal" class="text-[11px] text-[#9aa4b2] line-through">{{ formatRupiah(item.harga_normal) }}</p>
                            </div>

                            <button type="button" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#0b3c6f] text-white transition hover:bg-[#164d80] disabled:bg-slate-300" :disabled="item.stok <= 0 || !item.tenant.is_open" :aria-label="`Tambah ${item.nama_menu} ke keranjang`" @click="addMenu(item, item.tenant)">
                                <MahasiswaIcon name="plus" :size="16"/>
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <!-- KATALOG DIKELOMPOKKAN PER TENANT -->
        <section class="space-y-4 sm:space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#172033] sm:text-lg">Jelajahi menu berdasarkan tenant</h2>
                    <p class="mt-0.5 text-xs text-[#66758a] sm:text-[13px]">Pilih tenant untuk melihat seluruh menu yang tersedia di setiap stan.</p>
                </div>
                <Link href="/mahasiswa/menu" class="shrink-0 text-xs font-semibold text-[#0b3c6f] hover:underline sm:text-[13px]">Semua tenant <span aria-hidden="true">→</span></Link>
            </div>

            <div v-if="visibleTenants.length" class="space-y-5 sm:space-y-6">
                <section v-for="tenant in visibleTenants" :key="tenant.id" class="min-w-0 overflow-hidden rounded-xl border border-[#e1e7ef] bg-white">

                    <!-- HEADER TENANT -->
                    <div class="flex min-w-0 items-center gap-3 border-b border-[#edf1f6] px-3.5 py-3.5 sm:px-4 sm:py-4">
                        <img :src="tenant.logo" :alt="tenant.nama_stan" loading="lazy" class="h-12 w-12 shrink-0 rounded-lg border border-[#e5eaf1] object-cover sm:h-14 sm:w-14">

                        <div class="min-w-0 flex-1">
                            <button type="button" class="block max-w-full truncate text-left text-sm font-bold text-[#172033] hover:text-[#0b3c6f] sm:text-base" @click="selectTenant(tenant)">
                                {{ tenant.nama_stan }}
                            </button>

                            <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-[#66758a]">
                                <span>{{ tenant.kategori }}</span>
                                <span>·</span>
                                <span>{{ tenant.menus.length }} menu</span>
                                <span>·</span>
                                <span>{{ tenant.eta }}</span>
                            </div>
                        </div>

                        <span class="hidden shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold sm:inline-flex" :class="tenant.is_open ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="tenant.is_open ? 'bg-emerald-500' : 'bg-rose-500'"></span>{{ tenant.is_open ? 'Buka' : 'Tutup' }}
                        </span>

                        <button type="button" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] sm:h-10 sm:px-3.5 sm:text-[13px]" @click="selectTenant(tenant)">
                            Lihat tenant <MahasiswaIcon name="chevron-right" :size="14"/>
                        </button>
                    </div>

                    <!-- MENU TENANT -->
                    <div v-if="tenant.menus.length" class="space-y-2.5 p-3 sm:p-4">
                        <FoodCard v-for="menu in tenant.menus" :key="menu.id" :menu="menu" :tenant-open="tenant.is_open" :cart-quantity="mahasiswaStore.getCartQuantity(menu.id)" compact @select="selectMenu" @add="addMenu($event, tenant)"/>
                    </div>
                </section>
            </div>

            <div v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-12 text-center">
                <p class="text-base font-semibold text-[#172033]">Menu tidak ditemukan</p>
                <p class="mt-1 text-sm text-[#66758a]">Coba kata kunci, kategori, atau filter lainnya.</p>
                <button type="button" class="mt-3 text-sm font-semibold text-[#0b3c6f] underline" @click="resetFilters">Reset pencarian</button>
            </div>
        </section>

        <!-- CTA KERANJANG -->
        <section class="flex flex-col gap-3 rounded-xl border border-[#dce4ee] bg-white px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5 sm:py-5">
            <div>
                <p class="text-sm font-bold text-[#172033] sm:text-base">Sudah menemukan makanan favorit?</p>
                <p class="mt-1 text-xs text-[#66758a] sm:text-[13px]">Lanjutkan pilihanmu melalui keranjang dan tentukan metode pemesanan.</p>
            </div>
            <Link href="/mahasiswa/cart" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white transition hover:bg-[#164d80] sm:h-11 sm:text-[13px]">
                Lihat keranjang
                <span class="rounded-full bg-white/15 px-1.5 py-0.5 text-[11px]">{{ mahasiswaStore.itemCount }}</span>
            </Link>
        </section>
    </div>

    <Transition name="toast">
        <div v-if="toast" class="fixed bottom-5 left-1/2 z-[80] -translate-x-1/2 rounded-lg bg-[#172033] px-4 py-3 text-sm font-medium text-white shadow-xl">{{ toast }}</div>
    </Transition>
</template>

<style scoped>
.toast-enter-active, .toast-leave-active { transition: opacity .18s ease, transform .18s ease; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translate(-50%, 8px); }
</style>