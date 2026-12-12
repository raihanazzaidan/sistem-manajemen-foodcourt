<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import MahasiswaIcon from '../Components/Mahasiswa/MahasiswaIcon.vue'
import { mahasiswaStore, formatRupiah } from '../Utils/mahasiswa'

const page = usePage()
const sidebarOpen = ref(false)
const notificationOpen = ref(false)
const profileOpen = ref(false)
const notificationWrapper = ref(null)
const profileWrapper = ref(null)

const currentPath = computed(() => page.url.split(/[?#]/)[0].replace(/\/+$/, '') || '/')
const user = computed(() => page.props.auth?.user || {})
const studentName = computed(() => user.value.name || 'Mahasiswa UNESA')
const studentInitials = computed(() => studentName.value.split(/\s+/).map(word => word[0]).slice(0, 2).join('').toUpperCase() || 'M')
const studentNumber = computed(() => user.value.mahasiswa?.nim || '')
const cartCount = computed(() => mahasiswaStore.itemCount)
const cartSubtotal = computed(() => mahasiswaStore.subtotal)
const showFloatingCart = computed(() => {
    if (cartCount.value <= 0) return false
    const hiddenPrefixes = ['/mahasiswa/cart', '/mahasiswa/checkout', '/mahasiswa/pembayaran']
    return !hiddenPrefixes.some(prefix => currentPath.value.startsWith(prefix))
})

const navigation = [
    { label: 'Beranda', description: 'Temukan menu pilihan', icon: 'home', href: '/mahasiswa/home' },
    { label: 'Jelajah Menu & Tenant', description: 'Lihat seluruh pilihan kuliner', icon: 'store', href: '/mahasiswa/menu' },
    { label: 'Keranjang', description: 'Menu yang akan dipesan', icon: 'cart', href: '/mahasiswa/cart', count: true },
    { label: 'Status Pesanan', description: 'Pantau pesanan aktif', icon: 'clock', href: '/mahasiswa/status-pesanan' },
    { label: 'Riwayat Pesanan', description: 'Pantau transaksi sebelumnya', icon: 'receipt', href: '/mahasiswa/riwayat-pesanan' },
    { label: 'Profil Mahasiswa', description: 'Informasi akun mahasiswa', icon: 'user', href: '/mahasiswa/profil' },
]

const notifications = ref([])

const notificationPrefs = computed(() => {
    const raw = user.value.mahasiswa?.preferensi_notifikasi || {}
    return {
        orderUpdates: raw.order_updates !== false,
        announcements: raw.announcements !== false,
    }
})

async function loadNotifications() {
    const prefs = notificationPrefs.value
    if (!prefs.orderUpdates && !prefs.announcements) {
        notifications.value = []
        return
    }

    try {
        const [announcementsRes, ordersRes] = await Promise.allSettled([
            prefs.announcements ? mahasiswaStore.fetchAnnouncements() : Promise.resolve([]),
            prefs.orderUpdates ? mahasiswaStore.fetchTransactions() : Promise.resolve([]),
        ])

        const items = []

        if (prefs.orderUpdates && ordersRes.status === 'fulfilled') {
            ordersRes.value
                .filter(trx => trx.status_pembayaran === 'pending' || (trx.pesanans || []).some(p => ['sedang diproses', 'siap diambil'].includes(p.status)))
                .slice(0, 4)
                .forEach(trx => {
                    const ready = (trx.pesanans || []).some(p => p.status === 'siap diambil')
                    items.push({
                        id: `trx-${trx.id}`,
                        title: trx.status_pembayaran === 'pending'
                            ? `Menunggu pembayaran · ${trx.kode_transaksi}`
                            : ready
                                ? `Pesanan siap diambil · ${trx.kode_transaksi}`
                                : `Pesanan sedang diproses · ${trx.kode_transaksi}`,
                        description: (trx.pesanans || []).map(p => `${p.stan?.nama_stan || 'Tenant'} (${p.nomor_antrean})`).join(', ') || 'Pantau status pesananmu.',
                        href: trx.status_pembayaran === 'pending'
                            ? `/mahasiswa/pembayaran?order=${encodeURIComponent(trx.kode_transaksi)}`
                            : `/mahasiswa/status-pesanan/${encodeURIComponent(trx.kode_transaksi)}`,
                    })
                })
        }

        if (prefs.announcements && announcementsRes.status === 'fulfilled') {
            announcementsRes.value.slice(0, 3).forEach(ann => {
                items.push({
                    id: `ann-${ann.id}`,
                    title: ann.judul,
                    description: ann.isi,
                    href: '/mahasiswa/home',
                })
            })
        }

        notifications.value = items
    } catch {
        notifications.value = []
    }
}

watch(notificationPrefs, () => {
    loadNotifications()
}, { deep: true })

watch(
    () => [
        mahasiswaStore.state.activeOrder?.kode_transaksi,
        mahasiswaStore.state.activeOrder?.status_pembayaran,
        mahasiswaStore.state.activeOrder?.status,
    ],
    ([kode], [prevKode]) => {
        if (kode || prevKode) {
            loadNotifications()
        }
    }
)

function isActive(href) {
    if (href === '/mahasiswa/menu' && currentPath.value.startsWith('/mahasiswa/tenant/')) return true
    if (href === '/mahasiswa/cart' && currentPath.value.startsWith('/mahasiswa/checkout')) return true
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`)
}

function closeOverlays() {
    sidebarOpen.value = false
    notificationOpen.value = false
    profileOpen.value = false
}

function logout() {
    router.post('/keluar')
}

function handleOutsideClick(event) {
    if (notificationWrapper.value && !notificationWrapper.value.contains(event.target)) notificationOpen.value = false
    if (profileWrapper.value && !profileWrapper.value.contains(event.target)) profileOpen.value = false
}

function handleKeydown(event) {
    if (event.key === 'Escape') closeOverlays()
}

onMounted(() => {
    document.addEventListener('mousedown', handleOutsideClick)
    document.addEventListener('keydown', handleKeydown)
    mahasiswaStore.fetchCart()
    loadNotifications()
})

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleOutsideClick)
    document.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
    <div class="h-[100dvh] min-h-[100dvh] w-full overflow-hidden bg-[#f5f7fa] text-[#111827]" style="font-family: Inter, Arial, sans-serif;">

        <!-- HEADER -->
        <header class="fixed left-0 top-0 z-50 flex h-[76px] min-h-[76px] w-full items-center justify-between gap-2 bg-[#0b3c6f] px-3 py-2 text-white shadow-sm sm:h-[88px] sm:min-h-[88px] sm:px-5 lg:px-7">
            <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-4">
                <button type="button" class="shrink-0 rounded-md p-1.5 text-white transition hover:bg-white/10 lg:hidden" aria-label="Buka navigasi" :aria-expanded="sidebarOpen" @click="sidebarOpen = true">
                    <MahasiswaIcon name="menu" :size="24"/>
                </button>

                <div class="flex h-11 w-11 shrink-0 items-center justify-center sm:h-16 sm:w-16">
                    <img src="/images/unesa.png" alt="Logo Universitas Negeri Surabaya" class="h-full w-full object-contain">
                </div>

                <div class="min-w-0 leading-tight">
                    <h1 class="whitespace-nowrap text-[13px] font-extrabold leading-tight tracking-wide text-white sm:text-[20px]">FOODCOURT UNESA</h1>
                    <p class="mt-1 hidden whitespace-nowrap text-[12px] font-semibold tracking-[0.12em] text-[#d7e2ef] sm:block">PORTAL MAHASISWA</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden max-w-[250px] text-right sm:block">
                    <p class="truncate text-sm font-semibold text-white">{{ studentName }}</p>
                    <p v-if="studentNumber" class="mt-0.5 text-xs text-[#d7e2ef]">NIM {{ studentNumber }}</p>
                    <p v-else class="mt-0.5 text-xs text-[#d7e2ef]">Mahasiswa</p>
                </div>

                <!-- NOTIFIKASI -->
                <div ref="notificationWrapper" class="relative">
                    <button type="button" class="relative flex rounded-full p-2 text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/40" aria-label="Notifikasi" :aria-expanded="notificationOpen" @click="notificationOpen = !notificationOpen; profileOpen = false">
                        <MahasiswaIcon name="bell" :size="21"/>
                        <span v-if="notifications.length" class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-rose-500 ring-2 ring-[#0b3c6f]"></span>
                    </button>

                    <div v-if="notificationOpen" class="fixed inset-x-3 top-[78px] z-[70] max-h-[80vh] overflow-y-auto rounded-xl border border-[#dce4ee] bg-white text-[#111827] shadow-2xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2.5 sm:w-96">
                        <div class="border-b border-[#edf1f6] px-4 py-3.5">
                            <h2 class="text-sm font-bold text-[#111827]">Notifikasi</h2>
                            <p class="mt-0.5 text-xs text-[#66758a]">Pesanan aktif &amp; pengumuman Foodcourt UNESA</p>
                        </div>

                        <div v-if="notifications.length" class="divide-y divide-[#edf1f6]">
                            <Link v-for="item in notifications" :key="item.id" :href="item.href" class="block px-4 py-3 transition hover:bg-[#f8fafc]" @click="closeOverlays">
                                <p class="text-sm font-semibold text-[#172033]">{{ item.title }}</p>
                                <p class="mt-1 line-clamp-2 text-xs leading-5 text-[#66758a]">{{ item.description }}</p>
                            </Link>
                        </div>
                        <p v-else class="px-4 py-6 text-center text-xs text-[#66758a]">Belum ada notifikasi baru.</p>
                    </div>
                </div>

                <!-- PROFIL -->
                <div ref="profileWrapper" class="relative">
                    <button type="button" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-[#0b3c6f] shadow-sm ring-2 ring-white/25 transition hover:ring-white sm:h-10 sm:w-10 sm:text-sm" aria-label="Menu akun" :aria-expanded="profileOpen" @click="profileOpen = !profileOpen; notificationOpen = false">
                        {{ studentInitials }}
                    </button>

                    <div v-if="profileOpen" class="absolute right-0 top-full z-[70] mt-2.5 w-56 overflow-hidden rounded-xl border border-[#dce4ee] bg-white py-1 text-[#172033] shadow-xl">
                        <div class="border-b border-[#edf1f6] px-4 py-3">
                            <p class="truncate text-sm font-bold">{{ studentName }}</p>
                            <p class="mt-0.5 truncate text-xs text-[#66758a]">{{ user.email || 'Akun Mahasiswa' }}</p>
                        </div>
                        <Link href="/mahasiswa/profil" class="block px-4 py-2.5 text-sm font-medium transition hover:bg-[#f5f7fa]" @click="closeOverlays">Profil Mahasiswa</Link>
                        <button type="button" class="block w-full px-4 py-2.5 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50" @click="logout">Keluar dari akun</button>
                    </div>
                </div>
            </div>
        </header>

        <!-- AREA UTAMA -->
        <div class="flex h-full w-full pt-[76px] sm:pt-[88px]">

            <!-- SIDEBAR DESKTOP -->
            <aside class="group peer fixed left-0 top-[76px] z-40 hidden h-[calc(100dvh-76px)] w-[76px] flex-col overflow-x-hidden overflow-y-auto border-r border-[#164d80] bg-[#0b3c6f] px-2 py-6 transition-[width,padding] duration-200 ease-in-out hover:w-[270px] hover:px-4 sm:top-[88px] sm:h-[calc(100dvh-88px)] lg:flex">
                <div class="mb-5 grid grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden border-b border-white/15 px-2 pb-4 transition-all duration-200 group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center text-white">
                        <MahasiswaIcon name="store" :size="22"/>
                    </span>
                    <span class="min-w-0 max-w-0 overflow-hidden opacity-0 transition-[max-width,opacity] duration-200 group-hover:max-w-[190px] group-hover:opacity-100">
                        <span class="block whitespace-nowrap text-[11px] font-bold uppercase tracking-[0.12em] text-[#b9cde2]">Menu Mahasiswa</span>
                        <span class="mt-1 block whitespace-nowrap text-[11px] leading-4 text-[#d7e2ef]">Foodcourt UNESA</span>
                    </span>
                </div>

                <nav class="space-y-2.5" aria-label="Navigasi mahasiswa">
                    <Link v-for="item in navigation" :key="item.href" :href="item.href" class="grid min-h-[52px] grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-semibold transition-all duration-200 group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3" :class="isActive(item.href) ? 'bg-[#e5e7eb] text-[#0b3c6f] shadow-sm' : 'bg-transparent text-white hover:bg-[#164d80]'">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <MahasiswaIcon :name="item.icon" :size="22"/>
                        </span>
                        <span class="flex min-w-0 max-w-0 items-center justify-between gap-2 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 group-hover:max-w-[190px] group-hover:opacity-100">
                            <span class="truncate">{{ item.label }}</span>
                            <span v-if="item.count && cartCount" class="shrink-0 rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-bold text-[#172033]">{{ cartCount }}</span>
                            <MahasiswaIcon v-else-if="isActive(item.href)" name="chevron-right" :size="16"/>
                        </span>
                    </Link>
                </nav>

                <div class="mt-auto pt-6">
                    <div class="mb-3 grid grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg bg-white/10 px-2 py-3 transition-all duration-200 group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center text-white">
                            <MahasiswaIcon name="store" :size="21"/>
                        </span>
                        <span class="min-w-0 max-w-0 overflow-hidden opacity-0 transition-[max-width,opacity] duration-200 group-hover:max-w-[190px] group-hover:opacity-100">
                            <span class="block whitespace-nowrap text-xs font-semibold text-white">Butuh bantuan?</span>
                            <span class="mt-1 block whitespace-nowrap text-[10px] leading-4 text-[#d7e2ef]">Hubungi pengelola Foodcourt UNESA.</span>
                        </span>
                    </div>

                    <button type="button" class="grid min-h-[52px] w-full grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-semibold text-white transition-all duration-200 hover:bg-[#164d80] group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3" @click="logout">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center"><MahasiswaIcon name="logout" :size="22"/></span>
                        <span class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 group-hover:max-w-[190px] group-hover:opacity-100">Keluar dari akun</span>
                    </button>
                </div>
            </aside>

            <!-- KONTEN HALAMAN -->
            <main class="h-full min-w-0 w-full flex-1 overflow-x-clip overflow-y-auto px-3 py-4 transition-[margin] duration-200 ease-in-out sm:px-6 sm:py-6 lg:ml-[76px] lg:px-8 lg:py-7 lg:peer-hover:ml-[270px]" :class="showFloatingCart ? 'pb-24 sm:pb-24' : ''">
                <div class="mahasiswa-content mx-auto min-w-0 w-full max-w-[1600px]">
                    <slot/>
                </div>
            </main>
        </div>

        <!-- FLOATING CART BAR -->
        <div v-if="showFloatingCart" class="fixed inset-x-3 bottom-4 z-40 sm:inset-x-auto sm:right-6 sm:w-auto">
            <Link href="/mahasiswa/cart" class="flex items-center justify-between gap-4 rounded-xl bg-[#0b3c6f] px-4 py-3 text-white shadow-xl ring-1 ring-white/15 transition hover:bg-[#164d80]">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#f6c453] text-xs font-extrabold text-[#172033]">
                        {{ cartCount }}
                    </span>
                    <div class="leading-tight">
                        <p class="text-[11px] text-[#d7e2ef]">Keranjang belanja</p>
                        <p class="text-sm font-bold text-white">{{ formatRupiah(cartSubtotal) }}</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1 text-xs font-bold text-[#f6c453]">
                    Lihat <MahasiswaIcon name="chevron-right" :size="15"/>
                </span>
            </Link>
        </div>

        <!-- DRAWER TABLET DAN MOBILE -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-[60] lg:hidden">
            <button type="button" class="absolute inset-0 h-full w-full bg-[#10233f]/55" aria-label="Tutup navigasi" @click="closeOverlays"></button>

            <aside role="dialog" aria-modal="true" aria-label="Menu navigasi mahasiswa" class="relative flex h-full w-[86vw] max-w-[340px] flex-col overflow-y-auto bg-[#0b3c6f] px-4 py-5 text-white shadow-2xl">
                <div class="mb-5 flex items-center justify-between gap-3 border-b border-white/15 pb-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <img src="/images/unesa.png" alt="Logo UNESA" class="h-10 w-10 shrink-0 object-contain">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-white">FOODCOURT UNESA</p>
                            <p class="mt-0.5 text-[10px] tracking-wide text-[#d7e2ef]">PORTAL MAHASISWA</p>
                        </div>
                    </div>
                    <button type="button" class="shrink-0 rounded-lg p-2 text-white transition hover:bg-white/10" aria-label="Tutup navigasi" @click="closeOverlays">
                        <MahasiswaIcon name="close" :size="22"/>
                    </button>
                </div>

                <div class="mb-5 border-b border-white/15 px-2 pb-4">
                    <p class="truncate text-sm font-semibold text-white">{{ studentName }}</p>
                    <p class="mt-0.5 truncate text-xs text-[#d7e2ef]">{{ studentNumber || user.email || 'Mahasiswa UNESA' }}</p>
                </div>

                <nav class="space-y-1.5" aria-label="Navigasi mahasiswa mobile">
                    <Link v-for="item in navigation" :key="item.href" :href="item.href" class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-[14px] font-semibold transition" :class="isActive(item.href) ? 'bg-white text-[#0b3c6f]' : 'text-white hover:bg-[#164d80]'" @click="closeOverlays">
                        <MahasiswaIcon :name="item.icon" :size="21"/>
                        <span class="flex-1">{{ item.label }}</span>
                        <span v-if="item.count && cartCount" class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-bold text-[#172033]">{{ cartCount }}</span>
                    </Link>
                </nav>

                <button type="button" class="mt-auto flex h-11 items-center gap-3 rounded-lg px-3 text-[14px] font-semibold text-white transition hover:bg-[#164d80]" @click="logout">
                    <MahasiswaIcon name="logout" :size="20"/>Keluar dari akun
                </button>
            </aside>
        </div>
    </div>
</template>

<style>
.mahasiswa-content {
    min-width: 0;
    width: 100%;
    max-width: 100%;
    color: #111827;
    font-family: Inter, Arial, sans-serif;
}

.mahasiswa-content * {
    min-width: 0;
}
</style>