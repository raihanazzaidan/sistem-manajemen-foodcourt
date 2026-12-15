
<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import AdminIcon from '../Components/AdminIcon.vue'
import DashboardFooter from '../Components/DashboardFooter.vue'
import { imageUrl, localDate, setStanContext, stanRequest } from '../Utils/stan'
import { usePwaInstall } from '../Composables/usePwaInstall'

const page = usePage()
const { canInstallPwa, promptInstallPwa } = usePwaInstall()
const sidebarOpen = ref(false)
const notificationOpen = ref(false)
const notificationWrapper = ref(null)

const user = computed(() => page.props.auth?.user || {})
const stan = computed(() => page.props.stan || user.value.stan || null)

watch([user, stan], ([nextUser, nextStan]) => {
    setStanContext({
        role: nextUser?.role || null,
        stanId: nextStan?.id ?? null,
    })
}, { immediate: true })
const storeName = computed(() => stan.value?.nama_stan || user.value.name || 'Tenant Foodcourt')

const storeInitials = computed(() =>
    String(storeName.value)
        .trim()
        .split(/\s+/)
        .map(word => word[0])
        .slice(0, 2)
        .join('')
        .toUpperCase() || 'TN'
)

const storeLogo = computed(() => {
    const logo = stan.value?.logo_url || stan.value?.logo
    return logo ? imageUrl(logo) : ''
})

const currentPath = computed(() =>
    page.url.split(/[?#]/)[0].replace(/\/+$/, '') || '/'
)

const navigation = [
    {
        label: 'Dashboard',
        mobileLabel: 'Dashboard',
        icon: 'dashboard',
        href: '/stan/dashboard',
    },
    {
        label: 'Pesanan',
        mobileLabel: 'Pesanan',
        icon: 'orders',
        href: '/stan/pesanan',
    },
    {
        label: 'Kelola Menu',
        mobileLabel: 'Menu',
        icon: 'menu-items',
        href: '/stan/menu',
    },
    {
        label: 'Riwayat Pesanan',
        mobileLabel: 'Riwayat',
        icon: 'history',
        href: '/stan/riwayat',
    },
    {
        label: 'Pendapatan',
        mobileLabel: 'Dana',
        icon: 'wallet',
        href: '/stan/pendapatan',
    },
    {
        label: 'Pengaturan Toko',
        mobileLabel: 'Toko',
        icon: 'store-settings',
        href: '/stan/profil',
    },
]

const notifications = ref([])
const unreadCount = ref(0)
const toastOrder = ref(null)
const notificationSoundEnabled = ref(true)

const notificationPermission = ref(
    typeof Notification !== 'undefined'
        ? Notification.permission
        : 'denied'
)

let pollTimer = null
let toastTimer = null
let initializedOrders = false
let audioContext = null

const knownOrderIds = new Set()

function isActive(href) {
    return currentPath.value === href ||
        currentPath.value.startsWith(`${href}/`)
}

function closeSidebar() {
    sidebarOpen.value = false
}

function logout() {
    router.post('/keluar')
}

function toggleNotifications() {
    notificationOpen.value = !notificationOpen.value

    if (notificationOpen.value) {
        unreadCount.value = 0
    }
}

async function requestBrowserNotification() {
    if (typeof Notification === 'undefined') return

    try {
        notificationPermission.value =
            await Notification.requestPermission()
    } catch {
        notificationPermission.value = 'denied'
    }
}

function playOrderChime() {
    if (!notificationSoundEnabled.value) return

    try {
        const AudioContextClass =
            window.AudioContext || window.webkitAudioContext

        if (!AudioContextClass) return

        if (!audioContext || audioContext.state === 'closed') {
            audioContext = new AudioContextClass()
        }
        if (audioContext.state === 'suspended') {
            audioContext.resume().catch(() => {})
        }

        const context = audioContext
        const startAt = context.currentTime

        ;[880, 1174.66].forEach((frequency, index) => {
            const oscillator = context.createOscillator()
            const gain = context.createGain()
            const start = startAt + index * 0.12

            oscillator.type = 'sine'
            oscillator.frequency.setValueAtTime(frequency, start)

            gain.gain.setValueAtTime(0.08, start)
            gain.gain.exponentialRampToValueAtTime(
                0.001,
                start + 0.25
            )

            oscillator.connect(gain)
            gain.connect(context.destination)

            oscillator.start(start)
            oscillator.stop(start + 0.25)
        })
    } catch {
        // Audio browser dapat diblokir oleh pengaturan perangkat.
    }
}

function notifyIncomingOrder(order) {
    const code = order.nomor_antrean || `#${order.id}`

    const buyer = order.pembeli?.name ||
        (order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Pelanggan')

    const items = order.menu_pesanans ||
        order.menuPesanans ||
        []

    notifications.value.unshift({
        id: order.id,
        code,
        buyer,
        itemCount: items.length,
        time: new Date().toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
        }),
    })

    notifications.value = notifications.value.slice(0, 15)
    unreadCount.value += 1

    toastOrder.value = {
        code,
        buyer,
        itemCount: items.length,
    }

    window.clearTimeout(toastTimer)

    toastTimer = window.setTimeout(() => {
        toastOrder.value = null
    }, 6500)

    playOrderChime()

    if (
        typeof Notification !== 'undefined' &&
        Notification.permission === 'granted'
    ) {
        try {
            new Notification(`Pesanan baru ${code}`, {
                body: `${buyer}${items.length ? ` • ${items.length} item` : ''}`,
                icon: '/images/unesa.webp',
            })
        } catch {
            // Notifikasi sistem dapat dibatasi oleh browser.
        }
    }
}

async function pollIncomingOrders() {
    if (!stan.value?.id || document.visibilityState !== 'visible') return

    try {
        const payload = await stanRequest(
            `/api/stan/pesanan?tanggal=${encodeURIComponent(localDate())}`
        )

        const orders = Array.isArray(payload.data?.pesanans)
            ? payload.data.pesanans
            : []

        if (!initializedOrders) {
            orders.forEach(order => {
                knownOrderIds.add(Number(order.id))
            })

            initializedOrders = true
            return
        }

        const incoming = orders.filter(order =>
            !knownOrderIds.has(Number(order.id)) &&
            order.status === 'sedang diproses'
        )

        orders.forEach(order => {
            knownOrderIds.add(Number(order.id))
        })

        incoming.forEach(notifyIncomingOrder)

        if (incoming.length > 0) {
            window.dispatchEvent(new CustomEvent('stan:orders-updated', { detail: { orders: incoming } }))
        }
    } catch {
        // Polling tidak mengganggu aktivitas halaman jika API gagal.
    }
}

function handleDocumentClick(event) {
    if (!notificationOpen.value) return

    if (
        notificationWrapper.value &&
        !notificationWrapper.value.contains(event.target)
    ) {
        notificationOpen.value = false
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape') {
        notificationOpen.value = false
        sidebarOpen.value = false
    }
}

function handleOperationalUpdated(event) {
    const suaraNotif = event?.detail?.pengaturan?.suara_notif
    if (typeof suaraNotif === 'boolean') {
        notificationSoundEnabled.value = suaraNotif
    }
}

onMounted(async () => {
    document.addEventListener('mousedown', handleDocumentClick)
    document.addEventListener('keydown', handleKeydown)
    window.addEventListener('stan:operasional-updated', handleOperationalUpdated)

    if (stan.value?.id) {
        try {
            const settings = await stanRequest('/api/stan/operasional')
            notificationSoundEnabled.value = settings.data?.pengaturan?.suara_notif !== false
        } catch {
            notificationSoundEnabled.value = true
        }
    }

    pollIncomingOrders()
    pollTimer = window.setInterval(() => {
        if (document.visibilityState === 'visible') pollIncomingOrders()
    }, 15000)
})

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleDocumentClick)
    document.removeEventListener('keydown', handleKeydown)
    window.removeEventListener('stan:operasional-updated', handleOperationalUpdated)

    window.clearInterval(pollTimer)
    window.clearTimeout(toastTimer)
    if (audioContext && audioContext.state !== 'closed') {
        audioContext.close().catch(() => {})
        audioContext = null
    }
})
</script>

<template>
    <div
        class="h-[100dvh] min-h-[100dvh] w-full overflow-hidden bg-[#f5f7fa] text-[#111827]"
        style="font-family: Inter, Arial, sans-serif;">
<!-- HEADER -->
        <header
            class="fixed left-0 top-0 z-50 flex h-[76px] min-h-[76px] w-full items-center justify-between gap-2 bg-[#0b3c6f] px-3 py-2 text-white shadow-sm sm:h-[88px] sm:min-h-[88px] sm:px-5 lg:px-7">
            <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-4">
                <button
                    type="button"
                    class="shrink-0 rounded-md p-1.5 text-white transition hover:bg-white/10 lg:hidden"
                    @click="sidebarOpen = true"
                    aria-label="Buka navigasi">
                    <AdminIcon name="menu" :size="24" />
                </button>

                <div class="flex h-11 w-11 shrink-0 items-center justify-center sm:h-16 sm:w-16">
                    <img
                        src="/images/unesa.webp"
                        alt="Logo Universitas Negeri Surabaya"
                        class="h-full w-full object-contain"
                    >
                </div>

                <div class="min-w-0 leading-tight">
                    <h1 class="whitespace-nowrap text-[13px] font-extrabold leading-tight tracking-wide text-white sm:text-[20px]">
                        STAN FOODCOURT
                    </h1>

                    <p class="mt-1 hidden whitespace-nowrap text-[12px] font-semibold tracking-[0.12em] text-[#d7e2ef] sm:block">
                        UNIVERSITAS NEGERI SURABAYA
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden max-w-[250px] text-right sm:block">
                    <p class="truncate text-sm font-semibold text-white">
                        {{ storeName }}
                    </p>
                    <p class="mt-0.5 text-xs text-[#d7e2ef]">Penjual / Stan</p>
                </div>

<!-- NOTIFIKASI -->
                <div ref="notificationWrapper" class="relative">
                    <button
                        type="button"
                        class="relative flex rounded-full p-2 text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/40"
                        :aria-expanded="notificationOpen"
                        aria-label="Notifikasi pesanan"
                        @click="toggleNotifications"
                    >
                        <AdminIcon name="bell" :size="21" />

                        <span
                            v-if="unreadCount > 0"
                            class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-[#0b3c6f]"
                        >
                            {{ unreadCount > 99 ? '99+' : unreadCount }}
                        </span>
                    </button>

                    <div
                        v-if="notificationOpen"
                        class="fixed inset-x-3 top-[78px] z-[70] max-h-[80vh] overflow-y-auto rounded-xl border border-[#dce4ee] bg-white text-[#111827] shadow-2xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2.5 sm:w-96"
                    >
                        <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] px-4 py-3.5">
                            <div>
                                <h2 class="text-sm font-bold text-[#111827]">
                                    Pesanan baru
                                </h2>

                                <p class="mt-0.5 text-[11px] text-[#66758a]">
                                    {{ notifications.length }} notifikasi sesi ini
                                </p>
                            </div>

                            <button
                                v-if="notificationPermission !== 'granted'"
                                type="button"
                                class="rounded-lg bg-[#edf3fa] px-2.5 py-1.5 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#dce8f6]"
                                @click="requestBrowserNotification"
                            >
                                Aktifkan
                            </button>

                            <span
                                v-else
                                class="text-xs font-semibold text-emerald-700"
                            >
                                Aktif
                            </span>
                        </div>

                        <div class="max-h-72 divide-y divide-[#edf1f6] overflow-y-auto">
                            <Link
                                v-for="item in notifications"
                                :key="`${item.id}-${item.time}`"
                                href="/stan/pesanan"
                                class="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-[#f8fafc]"
                                @click="notificationOpen = false"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-[#111827]">
                                        Pesanan {{ item.code }}
                                    </p>

                                    <p class="mt-0.5 truncate text-[11px] text-[#66758a]">
                                        {{ item.buyer }} · {{ item.itemCount }} item
                                    </p>
                                </div>

                                <span class="shrink-0 text-[10px] text-[#8795a7]">
                                    {{ item.time }}
                                </span>
                            </Link>

                            <div
                                v-if="!notifications.length"
                                class="px-4 py-8 text-center"
                            >
                                <p class="text-xs font-semibold text-[#334155]">
                                    Belum ada pesanan baru
                                </p>

                                <p class="mt-1 text-[11px] text-[#8795a7]">
                                    Pesanan masuk akan muncul di sini.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

<!-- PROFIL TOKO -->
                <Link
                    href="/stan/profil"
                    aria-label="Pengaturan toko"
                    title="Pengaturan Toko"
                    class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white text-xs font-bold text-[#0b3c6f] shadow-sm ring-2 ring-white/25 transition hover:ring-white sm:h-10 sm:w-10 sm:text-sm"
                >
                    <img
                        v-if="storeLogo"
                        :src="storeLogo"
                        :alt="storeName"
                        class="h-full w-full object-cover"
                    >

                    <span v-else>{{ storeInitials }}</span>
                </Link>
            </div>
        </header>

<!-- TOAST PESANAN BARU -->
        <Link
            v-if="toastOrder"
            href="/stan/pesanan"
            class="fixed right-3 top-[84px] z-50 flex max-w-[calc(100vw-24px)] items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs shadow-lg sm:right-6 sm:top-[96px]"
            @click="toastOrder = null"
        >
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-white">
                <AdminIcon name="bell" :size="16" />
            </span>

            <span class="min-w-0">
                <span class="block truncate text-sm font-bold text-emerald-900">
                    Pesanan {{ toastOrder.code }}
                </span>

                <span class="mt-0.5 block truncate text-xs text-emerald-800">
                    {{ toastOrder.buyer }} · Ketuk untuk membuka
                </span>
            </span>
        </Link>
<!-- AREA KONTEN -->
        <div class="flex h-full w-full pt-[76px] sm:pt-[88px]">
<!-- SIDEBAR DESKTOP -->
            <aside
                class="group peer fixed left-0 top-[76px] z-40 hidden h-[calc(100dvh-76px)] w-[76px] flex-col overflow-x-hidden overflow-y-auto border-r border-[#164d80] bg-[#0b3c6f] px-2 py-6 transition-[width,padding] duration-200 ease-in-out hover:w-[270px] hover:px-4 sm:top-[88px] sm:h-[calc(100dvh-88px)] lg:flex"
            >
                <nav class="space-y-2" aria-label="Navigasi tenant">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="grid min-h-12 grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-medium transition-all duration-200 group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3"
                        :class="isActive(item.href)
                            ? 'bg-[#e5e7eb] text-[#0b3c6f] shadow-sm'
                            : 'bg-transparent text-white hover:bg-[#164d80]'"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <AdminIcon :name="item.icon" :size="22" />
                        </span>

                        <span class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 ease-in-out group-hover:max-w-[190px] group-hover:opacity-100">
                            {{ item.label }}
                        </span>
                    </Link>
                </nav>

                <div class="mt-auto space-y-1.5 pt-6">
                    <button
                        v-if="canInstallPwa"
                        type="button"
                        class="grid min-h-12 w-full grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-medium text-white transition-all duration-200 hover:bg-[#164d80] group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3"
                        @click="promptInstallPwa"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <AdminIcon name="store" :size="22" />
                        </span>

                        <span class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 ease-in-out group-hover:max-w-[190px] group-hover:opacity-100">
                            Install Aplikasi
                        </span>
                    </button>

                    <button
                        type="button"
                        class="grid min-h-12 w-full grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-medium text-white transition-all duration-200 hover:bg-[#164d80] group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3"
                        @click="logout"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <AdminIcon name="logout" :size="22" />
                        </span>

                        <span class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 ease-in-out group-hover:max-w-[190px] group-hover:opacity-100">
                            Keluar dari akun
                        </span>
                    </button>
                </div>
            </aside>

<!-- KONTEN HALAMAN -->
            <main
                class="flex min-w-0 h-full w-full flex-1 flex-col overflow-x-clip overflow-y-auto transition-[margin] duration-200 ease-in-out lg:ml-[76px] lg:peer-hover:ml-[270px]"
            >
                <div class="stan-content min-w-0 w-full max-w-full grow shrink-0 px-3 py-4 sm:px-6 sm:py-7 lg:px-8 xl:px-9 lg:py-8">
                    <slot />
                </div>
                <DashboardFooter class="pb-[calc(76px+env(safe-area-inset-bottom))] lg:pb-0" />
            </main>
        </div>

<!-- DRAWER MOBILE DAN TABLET -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-[60] lg:hidden"
        >
            <button
                type="button"
                class="absolute inset-0 h-full w-full bg-[#10233f]/55"
                aria-label="Tutup navigasi"
                @click="closeSidebar"
            ></button>

            <aside
                role="dialog"
                aria-modal="true"
                aria-label="Menu navigasi tenant"
                class="relative flex h-full w-[86vw] max-w-[320px] flex-col overflow-y-auto bg-[#0b3c6f] px-4 py-5 shadow-2xl"
            >
                <div class="mb-5 flex items-center justify-between gap-3 border-b border-white/15 pb-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <img
                            src="/images/unesa.webp"
                            alt="Logo UNESA"
                            class="h-10 w-10 shrink-0 object-contain"
                        >

                        <div class="min-w-0">
                            <p class="text-sm font-bold text-white">
                                STAN FOODCOURT
                            </p>

                            <p class="text-[10px] text-[#d7e2ef]">
                                UNIVERSITAS NEGERI SURABAYA
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="shrink-0 rounded-lg p-2 text-white transition hover:bg-white/10"
                        aria-label="Tutup navigasi"
                        @click="closeSidebar"
                    >
                        <AdminIcon name="close" :size="22" />
                    </button>
                </div>

                <div class="mb-5 border-b border-white/15 px-2 pb-4">
                    <p class="truncate text-sm font-semibold text-white">
                        {{ storeName }}
                    </p>
                </div>

                <p class="mb-2 px-2 text-[11px] font-semibold uppercase tracking-wider text-[#a9c2dc]">
                    Navigasi
                </p>

                <nav class="space-y-1.5">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors"
                        :class="isActive(item.href)
                            ? 'bg-[#e5e7eb] text-[#0b3c6f]'
                            : 'text-white hover:bg-[#164d80]'"
                        @click="closeSidebar"
                    >
                        <AdminIcon :name="item.icon" :size="21" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="mt-auto space-y-1.5 border-t border-white/15 pt-4">
                    <button
                        v-if="canInstallPwa"
                        type="button"
                        class="flex min-h-11 w-full items-center gap-3 rounded-lg bg-white/10 px-3 text-sm font-semibold text-white transition hover:bg-white/20"
                        @click="promptInstallPwa"
                    >
                        <AdminIcon name="store" :size="21" />
                        <span>Install Aplikasi</span>
                    </button>

                    <button
                        type="button"
                        class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-semibold text-white transition hover:bg-[#164d80]"
                        @click="logout"
                    >
                        <AdminIcon name="logout" :size="21" />
                        <span>Keluar dari akun</span>
                    </button>
                </div>
            </aside>
        </div>

<!-- BOTTOM NAVIGATION -->
        <nav
            aria-label="Navigasi utama tenant"
            class="fixed bottom-0 left-0 z-40 grid h-[68px] w-full grid-cols-6 border-t border-[#dce4ee] bg-white px-1 shadow-[0_-3px_12px_rgba(16,35,63,0.06)] lg:hidden"
            style="padding-bottom: env(safe-area-inset-bottom); height: calc(68px + env(safe-area-inset-bottom));"
        >
            <Link
                v-for="item in navigation"
                :key="item.href"
                :href="item.href"
                class="flex min-w-0 flex-col items-center justify-center gap-0.5 px-0.5 text-[10px] font-medium transition-colors"
                :class="isActive(item.href)
                    ? 'text-[#0b3c6f]'
                    : 'text-[#8795a7]'"
            >
                <span
                    class="flex h-7 w-9 shrink-0 items-center justify-center rounded-lg"
                    :class="isActive(item.href) ? 'bg-[#e5e7eb]' : ''"
                >
                    <AdminIcon :name="item.icon" :size="19" />
                </span>

                <span class="w-full truncate text-center leading-tight">
                    {{ item.mobileLabel }}
                </span>
            </Link>
        </nav>
    </div>
</template>

<style>
.stan-content {
    min-width: 0;
    width: 100%;
    max-width: 100%;
    color: #111827;
    font-family: Inter, Arial, sans-serif;
}

.stan-content input,
.stan-content select,
.stan-content textarea {
    min-width: 0;
    max-width: 100%;
    font-family: inherit;
}

.stan-content button,
.stan-content a {
    -webkit-tap-highlight-color: transparent;
}

.stan-content button:focus-visible,
.stan-content a:focus-visible,
.stan-content input:focus-visible,
.stan-content select:focus-visible,
.stan-content textarea:focus-visible {
    outline: 2px solid rgba(11, 60, 111, 0.28);
    outline-offset: 2px;
}

.stan-content table {
    width: 100%;
    border-collapse: collapse;
}

.stan-content table thead th {
    font-weight: 600;
}

.stan-content table tbody tr {
    transition: background-color 0.15s ease;
}

.stan-content .overflow-x-auto {
    overscroll-behavior-x: contain;
}

.stan-content img {
    max-width: 100%;
}

.stan-content * {
    min-width: 0;
}

.stan-content input,
.stan-content textarea,
.stan-content button {
    max-width: 100%;
}

@media (max-width: 639px) {
    .stan-content {
        overflow-wrap: anywhere;
    }

    .stan-content pre,
    .stan-content table {
        max-width: 100%;
    }
}
</style>
