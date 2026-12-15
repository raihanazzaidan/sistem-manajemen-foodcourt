<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import AdminIcon from '../Components/AdminIcon.vue'
import DashboardFooter from '../Components/DashboardFooter.vue'

const sidebarOpen = ref(false)
const notificationOpen = ref(false)
const notificationWrapper = ref(null)
const loggingOut = ref(false)
const page = usePage()
const currentPath = computed(() => page.url.split(/[?#]/)[0].replace(/\/+$/, '') || '/')

const adminName = computed(() => page.props.auth?.user?.name || 'Admin Foodcourt')
const adminInitials = computed(() => adminName.value.trim().split(/\s+/).filter(Boolean).map(word => word[0]).slice(0, 2).join('').toUpperCase() || 'AD')

const notifications = computed(() => page.props.adminNotifications || {
    pendingCount: 0,
    items: [],
    recentActivities: [],
})

const pendingCount = computed(() => Number(notifications.value?.pendingCount || 0))
const pendingItems = computed(() => Array.isArray(notifications.value?.items) ? notifications.value.items : [])
const recentActivities = computed(() => Array.isArray(notifications.value?.recentActivities) ? notifications.value.recentActivities : [])

const navigation = [
    { label: 'Dashboard', icon: 'dashboard', href: '/admin/dashboard' },
    { label: 'Manajemen Tenant', icon: 'tenant', href: '/admin/tenant' },
    { label: 'Manajemen Mahasiswa', icon: 'students', href: '/admin/mahasiswa' },
    { label: 'Domain Email', icon: 'domain', href: '/admin/domain-email' },
    { label: 'Manajemen Meja & QR', icon: 'table', href: '/admin/meja' },
    { label: 'Pemantauan Pesanan', icon: 'orders', href: '/admin/pesanan' },
    { label: 'Manajemen Pembayaran', icon: 'payment', href: '/admin/pembayaran' },
    { label: 'Pengumuman', icon: 'announcement', href: '/admin/pengumuman' },
    { label: 'Log Aktivitas', icon: 'activity', href: '/admin/log-aktivitas' },
    { label: 'Pemulihan Data', icon: 'trash', href: '/admin/pemulihan' },
    { label: 'Laporan Foodcourt', icon: 'report', href: '/admin/laporan' },
]

const mobileNavigation = [
    { label: 'Dashboard', icon: 'dashboard', href: '/admin/dashboard' },
    { label: 'Tenant', icon: 'tenant', href: '/admin/tenant' },
    { label: 'Mahasiswa', icon: 'students', href: '/admin/mahasiswa' },
]

function isActive(href) {
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`)
}

function toneBadgeClass(tone) {
    return {
        amber: 'bg-amber-50 text-amber-700 ring-amber-200',
        blue: 'bg-blue-50 text-blue-700 ring-blue-200',
        emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        rose: 'bg-rose-50 text-rose-700 ring-rose-200',
    }[tone] || 'bg-[#edf3fa] text-[#0b3c6f] ring-[#dce4ee]'
}

function toggleSidebar() {
    sidebarOpen.value = !sidebarOpen.value
    if (sidebarOpen.value) {
        notificationOpen.value = false
    }
}

function openSidebar() {
    notificationOpen.value = false
    sidebarOpen.value = true
}

function toggleNotifications() {
    notificationOpen.value = !notificationOpen.value
    if (notificationOpen.value) {
        sidebarOpen.value = false
    }
}

function closeNotifications() {
    notificationOpen.value = false
}

function refreshNotifications() {
    router.reload({ only: ['adminNotifications'] })
}

function logout() {
    if (loggingOut.value) return
    loggingOut.value = true
    router.post('/keluar', {}, {
        onFinish: () => {
            loggingOut.value = false
        },
    })
}

function handleDocumentClick(event) {
    if (!notificationOpen.value) return
    if (notificationWrapper.value && !notificationWrapper.value.contains(event.target)) {
        notificationOpen.value = false
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape') {
        notificationOpen.value = false
        sidebarOpen.value = false
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleDocumentClick)
    document.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleDocumentClick)
    document.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
    <div class="h-screen w-full overflow-hidden bg-[#f5f7fa] text-[#111827] print:h-auto print:min-h-0 print:overflow-visible print:bg-white" style="font-family: Inter, Arial, sans-serif;">

        <!-- TOPBAR -->
        <header class="fixed left-0 top-0 z-50 flex h-[76px] min-h-[76px] w-full items-center justify-between gap-2 bg-[#0b3c6f] px-3 py-2 text-white shadow-sm sm:h-[88px] sm:min-h-[88px] sm:px-5 lg:px-7 print:hidden">
            <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-4">
                <button type="button" class="shrink-0 rounded-md p-1.5 text-white transition hover:bg-white/10 lg:hidden" @click="toggleSidebar" aria-label="Buka navigasi">
                    <AdminIcon name="menu" :size="24" />
                </button>

                <!-- LOGO UNESA -->
                <div class="flex h-11 w-11 shrink-0 items-center justify-center sm:h-16 sm:w-16">
                    <img
                        src="/images/unesa.webp"
                        alt="Logo Universitas Negeri Surabaya"
                        class="h-full w-full object-contain"
                    />
                </div>

                <div class="min-w-0 leading-tight">
                    <h1 class="whitespace-nowrap text-[13px] font-extrabold leading-tight tracking-wide text-white sm:text-[20px]">ADMIN FOODCOURT</h1>
                    <p class="mt-1 hidden whitespace-nowrap text-[12px] font-semibold tracking-[0.12em] text-[#d7e2ef] sm:block">UNIVERSITAS NEGERI SURABAYA</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden max-w-[250px] text-right sm:block">
                    <p class="truncate text-sm font-semibold text-white">{{ adminName }}</p>
                    <p class="mt-0.5 text-xs text-[#d7e2ef]">Administrator</p>
                </div>

                <!-- NOTIFIKASI DROPDOWN -->
                <div ref="notificationWrapper" class="relative">
                    <button
                        type="button"
                        class="relative flex rounded-full p-2 transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white/40"
                        :aria-expanded="notificationOpen"
                        aria-label="Notifikasi"
                        @click="toggleNotifications"
                    >
                        <AdminIcon name="bell" :size="21" />
                        <span
                            v-if="pendingCount > 0"
                            class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-[#0b3c6f]"
                        >
                            {{ pendingCount > 99 ? '99+' : pendingCount }}
                        </span>
                    </button>

                    <div
                        v-if="notificationOpen"
                        class="fixed inset-x-3 top-[78px] z-[70] max-h-[80vh] overflow-y-auto rounded-xl border border-[#dce4ee] bg-white text-[#111827] shadow-2xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2.5 sm:w-96"
                    >
                        <div class="flex items-center justify-between gap-2 border-b border-[#edf1f6] px-4 py-3.5">
                            <div>
                                <h3 class="text-sm font-bold text-[#111827]">Notifikasi Sistem</h3>
                                <p class="mt-0.5 text-[11px] text-[#66758a]">
                                    {{ pendingCount > 0 ? `${pendingCount} antrean memerlukan tindakan` : 'Semua antrean sudah tertangani' }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                                @click="refreshNotifications"
                            >
                                Segarkan
                            </button>
                        </div>

                        <div class="divide-y divide-[#edf1f6]">
                            <div class="p-3">
                                <p class="mb-2 px-1 text-[10px] font-bold uppercase tracking-wider text-[#66758a]">Perlu Tindakan</p>
                                <div v-if="pendingItems.length > 0" class="space-y-2">
                                    <Link
                                        v-for="item in pendingItems"
                                        :key="item.id"
                                        :href="item.href"
                                        class="flex items-start justify-between gap-3 rounded-lg border border-[#edf1f6] bg-[#fafbfd] p-3 transition hover:border-[#c9d7e8] hover:bg-[#f1f6fc]"
                                        @click="closeNotifications"
                                    >
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-[#111827]">{{ item.title }}</p>
                                            <p class="mt-0.5 text-[11px] leading-4 text-[#66758a]">{{ item.description }}</p>
                                        </div>
                                        <span
                                            class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 ring-inset"
                                            :class="toneBadgeClass(item.tone)"
                                        >
                                            {{ item.count }}
                                        </span>
                                    </Link>
                                </div>
                                <div v-else class="rounded-lg bg-emerald-50/70 px-3 py-3 text-center text-xs font-medium text-emerald-700">
                                    Tidak ada pengajuan atau verifikasi yang tertunda.
                                </div>
                            </div>

                            <div class="p-3">
                                <div class="mb-2 flex items-center justify-between px-1">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#66758a]">Aktivitas Terbaru</p>
                                    <Link
                                        href="/admin/log-aktivitas"
                                        class="text-[11px] font-semibold text-[#0b3c6f] hover:underline"
                                        @click="closeNotifications"
                                    >
                                        Lihat semua
                                    </Link>
                                </div>

                                <ul v-if="recentActivities.length > 0" class="space-y-1.5">
                                    <li
                                        v-for="activity in recentActivities"
                                        :key="activity.id"
                                        class="rounded-lg px-2.5 py-2 text-xs transition hover:bg-[#f5f7fa]"
                                    >
                                        <p class="line-clamp-2 font-medium text-[#111827]">{{ activity.aktivitas }}</p>
                                        <p class="mt-0.5 text-[10px] text-[#66758a]">
                                            {{ activity.pengguna }} ({{ activity.peran }}) · {{ activity.waktu }}
                                        </p>
                                    </li>
                                </ul>
                                <p v-else class="px-2 py-3 text-center text-xs text-[#66758a]">Belum ada aktivitas tercatat.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-[#0b3c6f] shadow-sm ring-2 ring-white/25 sm:h-10 sm:w-10 sm:text-sm">
                    {{ adminInitials }}
                </div>
            </div>
        </header>

        <!-- AREA UTAMA -->
        <div class="flex h-full w-full pt-[76px] sm:pt-[88px] print:block print:h-auto print:pt-0">

            <!-- SIDEBAR DESKTOP -->
            <aside
                class="group peer fixed left-0 top-[76px] z-40 hidden h-[calc(100vh-76px)] w-[76px] flex-col overflow-x-hidden overflow-y-auto border-r border-[#164d80] bg-[#0b3c6f] px-2 py-6 transition-[width,padding] duration-200 ease-in-out hover:w-[270px] hover:px-4 sm:top-[88px] sm:h-[calc(100vh-88px)] lg:flex print:hidden"
            >
                <nav class="space-y-2" aria-label="Navigasi admin">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="grid min-h-12 grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-medium transition-all duration-200 group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3"
                        :class="isActive(item.href) ? 'bg-[#e5e7eb] text-[#0b3c6f] shadow-sm' : 'bg-transparent text-white hover:bg-[#164d80]'"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <AdminIcon :name="item.icon" :size="22" />
                        </span>

                        <span
                            class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 ease-in-out group-hover:max-w-[190px] group-hover:opacity-100"
                        >{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="mt-auto pt-6">
                    <button
                        type="button"
                        :disabled="loggingOut"
                        class="grid min-h-12 w-full grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-medium text-white transition-all duration-200 hover:bg-[#164d80] disabled:opacity-50 group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3"
                        @click="logout"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center">
                            <AdminIcon name="logout" :size="22" />
                        </span>
                        <span
                            class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 ease-in-out group-hover:max-w-[190px] group-hover:opacity-100"
                        >Keluar dari akun</span>
                    </button>
                </div>
            </aside>

            <!-- KONTEN HALAMAN -->
            <main class="flex min-w-0 h-full w-full flex-1 flex-col overflow-x-hidden overflow-y-auto transition-[margin] duration-200 ease-in-out lg:ml-[76px] lg:peer-hover:ml-[270px] print:ml-0 print:h-auto print:overflow-visible">
                <div class="min-w-0 w-full max-w-full grow shrink-0 px-4 py-5 sm:px-6 sm:py-7 lg:px-9 lg:py-8 print:p-0">
                    <slot />
                </div>
                <DashboardFooter class="pb-20 lg:pb-0 print:hidden" />
            </main>
        </div>

        <!-- SIDEBAR MOBILE DAN TABLET -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-[60] lg:hidden">
            <div class="absolute inset-0 bg-[#10233f]/50" @click="sidebarOpen = false"></div>

            <aside class="relative flex h-full w-[85vw] max-w-[300px] flex-col overflow-y-auto bg-[#0b3c6f] px-4 py-5 shadow-xl">
                <div class="mb-6 flex items-center justify-between border-b border-white/15 pb-4">
                    <div class="flex items-center gap-3">
                        <img src="/images/unesa.webp" alt="Logo UNESA" class="h-10 w-10 object-contain" />
                        <div>
                            <p class="text-sm font-bold text-white">ADMIN FOODCOURT</p>
                            <p class="text-[10px] text-[#d7e2ef]">UNIVERSITAS NEGERI SURABAYA</p>
                        </div>
                    </div>

                    <button type="button" class="shrink-0 rounded-md p-2 text-white hover:bg-[#164d80]" @click="sidebarOpen = false" aria-label="Tutup navigasi">
                        <AdminIcon name="close" :size="23" />
                    </button>
                </div>

                <div class="mb-5 border-b border-white/15 px-3 pb-4">
                    <p class="truncate text-sm font-semibold text-white">{{ adminName }}</p>
                    <p class="mt-0.5 text-xs text-[#d7e2ef]">Administrator</p>
                </div>

                <p class="mb-3 px-3 text-[11px] font-semibold uppercase tracking-wider text-[#a9c2dc]">Menu Navigasi</p>

                <nav class="space-y-2">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors"
                        :class="isActive(item.href) ? 'bg-[#e5e7eb] text-[#0b3c6f] shadow-sm' : 'bg-transparent text-white hover:bg-[#164d80]'"
                        @click="sidebarOpen = false"
                    >
                        <AdminIcon :name="item.icon" :size="22" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="mt-auto border-t border-white/15 pt-4">
                    <button
                        type="button"
                        :disabled="loggingOut"
                        class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50"
                        @click="logout"
                    >
                        <AdminIcon name="logout" :size="21" />
                        <span>Keluar dari akun</span>
                    </button>
                </div>
            </aside>
        </div>

        <!-- NAVIGASI BAWAH MOBILE DAN TABLET -->
        <nav class="fixed bottom-0 left-0 z-40 grid min-h-[68px] w-full grid-cols-4 border-t border-[#dce4ee] bg-white px-2 pb-[env(safe-area-inset-bottom)] shadow-[0_-3px_12px_rgba(16,35,63,0.05)] lg:hidden">
            <Link v-for="item in mobileNavigation" :key="item.href" :href="item.href" class="flex min-w-0 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium transition-colors" :class="isActive(item.href) ? 'text-[#0b3c6f]' : 'text-[#8795a7]'">
                <span class="flex h-8 w-10 items-center justify-center rounded-lg transition-colors" :class="isActive(item.href) ? 'bg-[#e5e7eb]' : ''">
                    <AdminIcon :name="item.icon" :size="21" />
                </span>
                <span class="max-w-full truncate">{{ item.label }}</span>
            </Link>

            <button type="button" class="flex min-w-0 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium text-[#8795a7] transition-colors" :class="sidebarOpen ? 'text-[#0b3c6f]' : ''" @click="openSidebar">
                <span class="flex h-8 w-10 items-center justify-center rounded-lg" :class="sidebarOpen ? 'bg-[#e5e7eb]' : ''">
                    <AdminIcon name="more" :size="21" />
                </span>
                <span>Lainnya</span>
            </button>
        </nav>
    </div>
</template>
