<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import AdminIcon from '../Components/AdminIcon.vue'

const page = usePage()
const sidebarOpen = ref(false)
const currentPath = computed(() => page.url.split(/[?#]/)[0].replace(/\/+$/, '') || '/')
const user = computed(() => page.props.auth?.user || {})
const stan = computed(() => page.props.stan || user.value.stan || null)
const displayName = computed(() => stan.value?.nama_stan || user.value.name || 'Pengelola Tenant')
const initials = computed(() => String(displayName.value).trim().split(/\s+/).map(part => part[0]).filter(Boolean).slice(0, 2).join('').toUpperCase() || 'TN')

const navigation = [
    { label: 'Dashboard', mobileLabel: 'Dashboard', icon: 'dashboard', href: '/tenant/dashboard' },
    { label: 'Pesanan', mobileLabel: 'Pesanan', icon: 'orders', href: '/tenant/pesanan' },
    { label: 'Kelola Menu', mobileLabel: 'Menu', icon: 'menu-items', href: '/tenant/menu' },
    { label: 'Riwayat Pesanan', mobileLabel: 'Riwayat', icon: 'history', href: '/tenant/riwayat' },
    { label: 'Pendapatan', mobileLabel: 'Pendapatan', icon: 'wallet', href: '/tenant/pendapatan' },
    { label: 'Pengaturan Toko', mobileLabel: 'Toko', icon: 'store-settings', href: '/tenant/profil' },
]

const mobileNavigation = navigation.slice(0, 3)

function isActive(href) {
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`)
}

function logout() {
    router.post('/keluar')
}
</script>

<template>
    <div class="h-screen w-full overflow-hidden bg-[#f5f7fa] text-[#111827]" style="font-family: Inter, Arial, sans-serif;">
<!-- mengikuti ukuran dan tipografi AdminLayout -->
        <header class="fixed left-0 top-0 z-50 flex h-[76px] min-h-[76px] w-full items-center justify-between gap-2 bg-[#0b3c6f] px-3 py-2 text-white sm:h-[88px] sm:min-h-[88px] sm:px-5 lg:px-7">
            <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-4">
                <button type="button" class="shrink-0 rounded-md p-1 text-white hover:bg-white/10 lg:hidden" @click="sidebarOpen = !sidebarOpen" aria-label="Buka navigasi">
                    <AdminIcon name="menu" :size="24" />
                </button>
                <div class="flex h-11 w-11 shrink-0 items-center justify-center sm:h-[72px] sm:w-[72px]">
                    <img src="/images/unesa.png" alt="Logo Universitas Negeri Surabaya" class="h-full w-full object-contain">
                </div>
                <div class="min-w-0 leading-tight">
                    <h1 class="whitespace-nowrap text-[13px] font-extrabold leading-tight tracking-wide text-white sm:text-[20px]">FOODCOURT UNESA</h1>
                    <p class="mt-1 hidden whitespace-nowrap text-[12px] font-semibold tracking-[0.12em] text-[#d7e2ef] sm:block">PORTAL TENANT</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden max-w-[220px] text-right sm:block">
                    <p class="truncate text-sm font-semibold text-white">{{ displayName }}</p>
                    <p class="text-xs text-[#d7e2ef]">Pengelola Stan</p>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-xs font-bold text-[#0b3c6f] sm:h-10 sm:w-10 sm:text-sm">
                    {{ initials }}
                </div>
            </div>
        </header>

        <div class="flex h-full w-full pt-[76px] sm:pt-[88px]">
<!-- struktur identik dengan AdminLayout -->
            <aside class="group peer fixed left-0 top-[76px] z-40 hidden h-[calc(100vh-76px)] w-[76px] flex-col overflow-x-hidden overflow-y-auto border-r border-[#164d80] bg-[#0b3c6f] px-2 py-6 transition-[width,padding] duration-200 ease-in-out hover:w-[270px] hover:px-4 sm:top-[88px] sm:h-[calc(100vh-88px)] lg:flex">
                <nav class="space-y-2" aria-label="Navigasi tenant">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="grid min-h-12 grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-medium transition-all duration-200 group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3"
                        :class="isActive(item.href) ? 'bg-[#e5e7eb] text-[#0b3c6f] shadow-sm' : 'bg-transparent text-white hover:bg-[#164d80]'"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center"><AdminIcon :name="item.icon" :size="22" /></span>
                        <span class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 ease-in-out group-hover:max-w-[190px] group-hover:opacity-100">{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="mt-auto pt-6">
                    <button type="button" class="grid min-h-12 w-full grid-cols-[24px_0fr] items-center justify-center gap-0 overflow-hidden rounded-lg px-2 text-[15px] font-medium text-white transition-all duration-200 hover:bg-[#164d80] group-hover:grid-cols-[24px_1fr] group-hover:justify-start group-hover:gap-3 group-hover:px-3" @click="logout">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center"><AdminIcon name="logout" :size="22" /></span>
                        <span class="min-w-0 max-w-0 overflow-hidden whitespace-nowrap opacity-0 transition-[max-width,opacity] duration-200 ease-in-out group-hover:max-w-[190px] group-hover:opacity-100">Keluar dari akun</span>
                    </button>
                </div>
            </aside>
<!-- Konten halaman padding mobile lebih rapat -->
            <main class="min-w-0 h-full w-full flex-1 overflow-x-hidden overflow-y-auto px-3 py-4 pb-28 transition-[margin] duration-200 ease-in-out sm:px-6 sm:py-7 sm:pb-28 lg:ml-[76px] lg:px-9 lg:py-8 lg:pb-8 lg:peer-hover:ml-[270px]">
                <div class="tenant-content min-w-0 w-full max-w-full"><slot /></div>
            </main>
        </div>

<!--  mobile dan tablet -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-[60] lg:hidden">
            <button type="button" class="absolute inset-0 bg-[#10233f]/55" @click="sidebarOpen = false" aria-label="Tutup menu"></button>
            <aside class="relative flex h-full w-[86vw] max-w-[320px] flex-col overflow-y-auto bg-[#0b3c6f] px-4 py-5 shadow-xl">
                <div class="mb-5 flex items-center justify-between border-b border-white/15 pb-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <img src="/images/unesa.png" alt="Logo UNESA" class="h-10 w-10 shrink-0 object-contain">
                        <div class="min-w-0"><p class="text-sm font-bold text-white">FOODCOURT UNESA</p><p class="text-[10px] tracking-wide text-[#d7e2ef]">PORTAL TENANT</p></div>
                    </div>
                    <button type="button" class="shrink-0 rounded-md p-2 text-white hover:bg-[#164d80]" @click="sidebarOpen = false" aria-label="Tutup navigasi"><AdminIcon name="close" :size="23" /></button>
                </div>

                <div class="mb-5 border-b border-white/15 px-3 pb-5">
                    <p class="truncate text-sm font-semibold text-white">{{ displayName }}</p>
                    <p class="mt-1 text-xs text-[#d7e2ef]">Pengelola Stan</p>
                </div>

                <p class="mb-3 px-3 text-[11px] font-semibold uppercase tracking-wider text-[#a9c2dc]">Menu Navigasi</p>
                <nav class="space-y-2">
                    <Link v-for="item in navigation" :key="item.href" :href="item.href" class="flex min-h-12 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors" :class="isActive(item.href) ? 'bg-[#e5e7eb] text-[#0b3c6f] shadow-sm' : 'bg-transparent text-white hover:bg-[#164d80]'" @click="sidebarOpen = false">
                        <AdminIcon :name="item.icon" :size="22" /><span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="mt-auto border-t border-white/15 pt-4">
                    <button type="button" class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-semibold text-white hover:bg-[#164d80]" @click="logout"><AdminIcon name="logout" :size="21" />Keluar dari akun</button>
                </div>
            </aside>
        </div>
<!-- Bottom Navigation Mobile -->
<nav
    aria-label="Navigasi utama tenant"
    class="fixed bottom-0 left-0 z-40 grid h-[68px] w-full grid-cols-6 border-t border-[#dce4ee] bg-white px-1 pb-[env(safe-area-inset-bottom)] shadow-[0_-3px_12px_rgba(16,35,63,0.05)] lg:hidden"
>
    <Link
        v-for="item in navigation"
        :key="item.href"
        :href="item.href"
        class="flex min-w-0 flex-col items-center justify-center gap-1 px-0.5 transition-colors"
        :class="isActive(item.href)
            ? 'font-bold text-[#0b3c6f]'
            : 'font-medium text-[#8795a7]'"
    >
        <span
            class="flex h-7 w-9 shrink-0 items-center justify-center rounded-lg"
            :class="isActive(item.href) ? 'bg-[#e5e7eb]' : ''"
        >
            <AdminIcon
                :name="item.icon"
                :size="19"
            />
        </span>

        <span class="w-full truncate text-center text-[8.5px] leading-tight">
            {{ item.mobileLabel }}
        </span>
    </Link>
</nav>
    </div>
</template>

<style>
.tenant-content { font-family: Inter, Arial, sans-serif; }
.tenant-content input,
.tenant-content select,
.tenant-content textarea { min-width: 0; max-width: 100%; font: inherit; font-size: 14px; }
.tenant-content button,
.tenant-content a { -webkit-tap-highlight-color: transparent; }
.tenant-content button:focus-visible,
.tenant-content a:focus-visible { outline: 3px solid rgba(11, 60, 111, .22); outline-offset: 2px; }
.tenant-content table thead th { font-weight: 700; letter-spacing: .035em; }
.tenant-content table tbody tr { transition: background-color .15s ease; }
@media (max-width: 639px) {
    .tenant-content { font-size: 14px; }
    .tenant-content input, .tenant-content select, .tenant-content textarea { min-height: 42px; }
}
</style>
