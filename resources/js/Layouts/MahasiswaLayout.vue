<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import MahasiswaIcon from '../Components/Mahasiswa/MahasiswaIcon.vue'
import DashboardFooter from '../Components/DashboardFooter.vue'
import { mahasiswaStore, formatRupiah } from '../Utils/mahasiswa'
import { usePwaInstall } from '../Composables/usePwaInstall'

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
const scannedMeja = computed(() => page.props.scannedMeja || null)
const flashWarning = computed(() => page.props.flash?.warning || '')
const clearingScannedMeja = ref(false)
const dismissedWarning = ref(false)
const { canInstallPwa, promptInstallPwa } = usePwaInstall()
const cartCount = computed(() => mahasiswaStore.itemCount)

function clearScannedMeja() {
    if (clearingScannedMeja.value) return
    clearingScannedMeja.value = true
    router.delete('/mahasiswa/meja-scan', {
        preserveScroll: true,
        onFinish: () => {
            clearingScannedMeja.value = false
        },
    })
}
const cartSubtotal = computed(() => mahasiswaStore.subtotal)

const showFloatingCart = computed(() => {
    if (cartCount.value <= 0) return false
    const hiddenPrefixes = ['/mahasiswa/cart', '/mahasiswa/checkout', '/mahasiswa/pembayaran']
    return !hiddenPrefixes.some(prefix => currentPath.value.startsWith(prefix))
})

const showCartShortcut = computed(() => {
    if (showFloatingCart.value) return false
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
const readyAlert = ref(null)
let notificationPollTimer = null
let readyAlertTimer = null
const READY_NOTIFIED_KEY = 'foodcourt_notified_ready_orders'

function readNotifiedReadyKeys() {
    try {
        const raw = window.sessionStorage.getItem(READY_NOTIFIED_KEY)
        const parsed = raw ? JSON.parse(raw) : []
        return new Set(Array.isArray(parsed) ? parsed.map(String) : [])
    } catch {
        return new Set()
    }
}

function saveNotifiedReadyKeys(set) {
    try {
        window.sessionStorage.setItem(READY_NOTIFIED_KEY, JSON.stringify([...set].slice(-50)))
    } catch {
        // Abaikan jika sessionStorage tidak tersedia.
    }
}

function playReadyChime() {
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext
        if (!AudioCtx) return
        const ctx = new AudioCtx()
        const notes = [659.25, 880]
        notes.forEach((freq, idx) => {
            const osc = ctx.createOscillator()
            const gain = ctx.createGain()
            osc.type = 'sine'
            osc.frequency.value = freq
            const start = ctx.currentTime + idx * 0.14
            gain.gain.setValueAtTime(0.001, start)
            gain.gain.exponentialRampToValueAtTime(0.12, start + 0.02)
            gain.gain.exponentialRampToValueAtTime(0.001, start + 0.28)
            osc.connect(gain)
            gain.connect(ctx.destination)
            osc.start(start)
            osc.stop(start + 0.3)
        })
        window.setTimeout(() => ctx.close().catch(() => {}), 800)
    } catch {
        // Abaikan jika browser memblokir audio otomatis.
    }
}

function triggerReadyAlert(trx, readyPesanans) {
    const stanLabel = readyPesanans.map(p => `${p.stan?.nama_stan || 'Tenant'} (${p.nomor_antrean})`).join(', ')
    readyAlert.value = {
        kode: trx.kode_transaksi,
        stanLabel,
        href: `/mahasiswa/status-pesanan/${encodeURIComponent(trx.kode_transaksi)}`,
    }
    playReadyChime()
    window.clearTimeout(readyAlertTimer)
    readyAlertTimer = window.setTimeout(() => {
        readyAlert.value = null
    }, 10000)
}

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
            const notifiedSet = readNotifiedReadyKeys()
            let newlyReady = null

            ordersRes.value
                .filter(trx => trx.status_pembayaran === 'pending' || (trx.pesanans || []).some(p => ['sedang diproses', 'siap diambil'].includes(p.status)))
                .slice(0, 6)
                .forEach(trx => {
                    const readyPesanans = (trx.pesanans || []).filter(p => p.status === 'siap diambil')
                    const ready = readyPesanans.length > 0

                    if (ready) {
                        const unseenReady = readyPesanans.filter(p => !notifiedSet.has(String(p.id)))
                        if (unseenReady.length > 0) {
                            unseenReady.forEach(p => notifiedSet.add(String(p.id)))
                            newlyReady = { trx, readyPesanans: unseenReady }
                        }
                    }

                    if (items.length < 4) {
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
                    }
                })

            if (newlyReady) {
                saveNotifiedReadyKeys(notifiedSet)
                triggerReadyAlert(newlyReady.trx, newlyReady.readyPesanans)
            }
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
    mahasiswaStore.reset()
    router.post('/keluar')
}

function handleOutsideClick(event) {
    if (notificationWrapper.value && !notificationWrapper.value.contains(event.target)) notificationOpen.value = false
    if (profileWrapper.value && !profileWrapper.value.contains(event.target)) profileOpen.value = false
}

function handleKeydown(event) {
    if (event.key === 'Escape') closeOverlays()
}

function handleVisibilityChange() {
    if (document.visibilityState === 'visible') {
        loadNotifications()
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleOutsideClick)
    document.addEventListener('keydown', handleKeydown)
    document.addEventListener('visibilitychange', handleVisibilityChange)
    mahasiswaStore.fetchCart()
    mahasiswaStore.fetchFavorites()
    loadNotifications()
    notificationPollTimer = window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            loadNotifications()
        }
    }, 15000)
})

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleOutsideClick)
    document.removeEventListener('keydown', handleKeydown)
    document.removeEventListener('visibilitychange', handleVisibilityChange)
    window.clearInterval(notificationPollTimer)
    window.clearTimeout(readyAlertTimer)
})
</script>

<template>
    <div class="h-[100dvh] min-h-[100dvh] w-full overflow-hidden bg-[#f5f7fa] text-[#111827] print:h-auto print:min-h-0 print:overflow-visible print:bg-white" style="font-family: Inter, Arial, sans-serif;">

        <!-- HEADER -->
        <header class="fixed left-0 top-0 z-50 flex h-[76px] min-h-[76px] w-full items-center justify-between gap-2 bg-[#0b3c6f] px-3 py-2 text-white shadow-sm sm:h-[88px] sm:min-h-[88px] sm:px-5 lg:px-7 print:hidden">
            <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-4">
                <button type="button" class="shrink-0 rounded-md p-1.5 text-white transition hover:bg-white/10 lg:hidden" aria-label="Buka navigasi" :aria-expanded="sidebarOpen" @click="sidebarOpen = true">
                    <MahasiswaIcon name="menu" :size="24"/>
                </button>

                <div class="flex h-11 w-11 shrink-0 items-center justify-center sm:h-16 sm:w-16">
                    <img src="/images/unesa.webp" alt="Logo Universitas Negeri Surabaya" class="h-full w-full object-contain">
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
                        <button v-if="canInstallPwa" type="button" class="block w-full px-4 py-2.5 text-left text-sm font-medium text-[#0b3c6f] transition hover:bg-[#edf3fa]" @click="promptInstallPwa">Install Aplikasi</button>
                        <button type="button" class="block w-full px-4 py-2.5 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50" @click="logout">Keluar dari akun</button>
                    </div>
                </div>
            </div>
        </header>

        <!-- NOTIFIKASI REAL-TIME PESANAN SIAP DIAMBIL -->
        <div
            v-if="readyAlert"
            role="status"
            aria-live="polite"
            class="fixed right-3 top-[84px] z-[75] w-[calc(100%-24px)] max-w-sm rounded-2xl border border-emerald-200 bg-white p-4 shadow-2xl ring-1 ring-emerald-500/15 sm:right-6 sm:top-[96px]"
        >
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <MahasiswaIcon name="bell" :size="20"/>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-[#111827]">Pesanan Siap Diambil!</p>
                    <p class="mt-0.5 text-xs leading-5 text-[#475569]">{{ readyAlert.stanLabel }}</p>
                    <div class="mt-2.5 flex items-center gap-3">
                        <Link
                            :href="readyAlert.href"
                            class="inline-flex h-8 items-center gap-1 rounded-lg bg-[#0b3c6f] px-3 text-xs font-semibold text-white transition hover:bg-[#164d80]"
                            @click="readyAlert = null"
                        >
                            Lihat Status <MahasiswaIcon name="chevron-right" :size="13"/>
                        </Link>
                        <button type="button" class="text-xs font-semibold text-[#66758a] hover:text-[#111827]" @click="readyAlert = null">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- AREA UTAMA -->
        <div class="flex h-full w-full pt-[76px] sm:pt-[88px] print:block print:h-auto print:pt-0">

            <!-- SIDEBAR DESKTOP -->
            <aside class="group peer fixed left-0 top-[76px] z-40 hidden h-[calc(100dvh-76px)] w-[76px] flex-col overflow-x-hidden overflow-y-auto border-r border-[#164d80] bg-[#0b3c6f] px-2 py-6 transition-[width,padding] duration-200 ease-in-out hover:w-[270px] hover:px-4 sm:top-[88px] sm:h-[calc(100dvh-88px)] lg:flex print:hidden">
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

                <!-- TOMBOL LOGOUT -->
                <div class="mt-auto pt-6">
                    <button type="button" class="grid min-h-[52px] w-full grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-semibold text-white transition-all duration-200 hover:bg-[#164d80] group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3" @click="logout">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <MahasiswaIcon name="logout" :size="22"/>
                        </span>

                        <span class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 group-hover:max-w-[190px] group-hover:opacity-100">
                            Keluar dari akun
                        </span>
                    </button>
                </div>
            </aside>

            <!-- KONTEN HALAMAN -->
            <main class="flex h-full min-w-0 w-full flex-1 flex-col overflow-x-clip overflow-y-auto transition-[margin] duration-200 ease-in-out lg:ml-[76px] lg:peer-hover:ml-[270px] print:ml-0 print:h-auto print:overflow-visible print:p-0">
                <div class="mahasiswa-content min-w-0 w-full max-w-full grow shrink-0 px-4 py-5 sm:px-6 sm:py-7 lg:px-8 xl:px-9 lg:py-8 print:p-0">
                    <div
                        v-if="flashWarning && !dismissedWarning"
                        class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 sm:text-sm print:hidden"
                    >
                        <p class="font-medium">{{ flashWarning }}</p>
                        <button type="button" class="shrink-0 font-semibold text-amber-900 hover:underline" @click="dismissedWarning = true">
                            Tutup
                        </button>
                    </div>

                    <div
                        v-if="scannedMeja"
                        class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#dce4ee] bg-[#edf3fa] px-4 py-3 text-sm print:hidden"
                    >
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#0b3c6f] text-xs font-bold text-white">
                                M{{ scannedMeja.nomor }}
                            </span>
                            <div class="leading-tight">
                                <p class="font-semibold text-[#111827]">
                                    Terhubung ke Meja {{ scannedMeja.nomor }}
                                    <span v-if="scannedMeja.keterangan" class="font-normal text-[#475569]">· {{ scannedMeja.keterangan }}</span>
                                </p>
                                <p class="mt-0.5 text-xs text-[#475569]">Nomor meja akan otomatis terpilih untuk pesanan Dine-in saat checkout.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="rounded-lg border border-[#cbd5e1] bg-white px-3 py-1.5 text-xs font-semibold text-[#334155] transition hover:bg-[#f8fafc] disabled:opacity-50"
                            :disabled="clearingScannedMeja"
                            @click="clearScannedMeja"
                        >
                            {{ clearingScannedMeja ? 'Menghapus...' : 'Lepas Meja' }}
                        </button>
                    </div>

                    <slot/>
                </div>
                <DashboardFooter :class="showFloatingCart ? 'pb-24 sm:pb-24 lg:pb-24' : ''" />
            </main>
        </div>
<!-- FLOATING CART BAR -->
<div v-if="showFloatingCart" class="fixed inset-x-3 bottom-4 z-40 sm:inset-x-auto sm:right-6 sm:bottom-6 sm:w-auto lg:right-8 lg:bottom-7 print:hidden">
    <Link href="/mahasiswa/cart" class="flex min-w-0 items-center justify-between gap-4 rounded-xl bg-[#0b3c6f] px-4 py-3 text-white shadow-xl ring-1 ring-white/15 transition hover:bg-[#164d80] sm:min-w-[260px] sm:gap-5 sm:px-5 sm:py-4 lg:min-w-[310px] lg:gap-6 lg:rounded-2xl lg:px-6 lg:py-5">
        <div class="flex items-center gap-3 lg:gap-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#f6c453] text-sm font-extrabold text-[#172033] sm:h-10 sm:w-10 lg:h-12 lg:w-12 lg:rounded-xl lg:text-base">
                {{ cartCount }}
            </span>

            <div class="leading-tight">
                <p class="text-xs text-[#d7e2ef] lg:text-sm">Keranjang belanja</p>
                <p class="mt-1 text-sm font-bold text-white sm:text-base lg:text-lg">{{ formatRupiah(cartSubtotal) }}</p>
            </div>
        </div>

        <span class="inline-flex shrink-0 items-center gap-1.5 text-sm font-bold text-[#f6c453] lg:text-base">
            Lihat <MahasiswaIcon name="chevron-right" :size="18"/>
        </span>
    </Link>
</div>

<!-- SHORTCUT KERANJANG POJOK KANAN BAWAH -->
<Link
    v-else-if="showCartShortcut"
    href="/mahasiswa/cart"
    aria-label="Buka keranjang"
    class="fixed right-4 bottom-4 z-40 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#0b3c6f] text-white shadow-lg ring-1 ring-white/15 transition hover:bg-[#164d80] sm:right-6 sm:bottom-6 sm:h-16 sm:w-16 lg:right-8 lg:bottom-7 print:hidden"
>
    <MahasiswaIcon name="cart" :size="26"/>
</Link>

        <!-- DRAWER TABLET DAN MOBILE -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-[60] lg:hidden">
            <button type="button" class="absolute inset-0 h-full w-full bg-[#10233f]/55" aria-label="Tutup navigasi" @click="closeOverlays"></button>

            <aside role="dialog" aria-modal="true" aria-label="Menu navigasi mahasiswa" class="relative flex h-full w-[86vw] max-w-[340px] flex-col overflow-y-auto bg-[#0b3c6f] px-4 py-5 text-white shadow-2xl">
                <div class="mb-5 flex items-center justify-between gap-3 border-b border-white/15 pb-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <img src="/images/unesa.webp" alt="Logo UNESA" class="h-10 w-10 shrink-0 object-contain">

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

                <div class="mt-auto space-y-1.5 pt-4">
                    <button v-if="canInstallPwa" type="button" class="flex h-11 w-full items-center gap-3 rounded-lg bg-white/10 px-3 text-[14px] font-semibold text-white transition hover:bg-white/20" @click="promptInstallPwa">
                        <MahasiswaIcon name="store" :size="20"/>Install Aplikasi
                    </button>
                    <button type="button" class="flex h-11 w-full items-center gap-3 rounded-lg px-3 text-[14px] font-semibold text-white transition hover:bg-[#164d80]" @click="logout">
                        <MahasiswaIcon name="logout" :size="20"/>Keluar dari akun
                    </button>
                </div>
            </aside>
        </div>
    </div>
</template>

<style>
.mahasiswa-content {
    min-width: 0;
    width: 100%;
    color: #111827;
    font-family: Inter, Arial, sans-serif;
}

.mahasiswa-content * {
    min-width: 0;
}
</style>