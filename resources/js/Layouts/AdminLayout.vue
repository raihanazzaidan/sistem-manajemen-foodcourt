
<script setup>
import { ref, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import AdminIcon from '../Components/AdminIcon.vue'

const sidebarOpen = ref(false)
const page = usePage()
const currentPath = computed(() => page.url.split(/[?#]/)[0].replace(/\/+$/, '') || '/')

const adminName = computed(() => page.props.auth?.user?.name || 'Admin Foodcourt')
const adminInitials = computed(() => adminName.value.split(/\s+/).map(word => word[0]).slice(0, 2).join('').toUpperCase())

const navigation = [
    { label: 'Dashboard', icon: 'dashboard', href: '/admin/dashboard' },
    { label: 'Manajemen Tenant', icon: 'tenant', href: '/admin/tenant' },
    { label: 'Manajemen Mahasiswa', icon: 'students', href: '/admin/mahasiswa' },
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
</script>

<template>
    <div class="h-screen w-full overflow-hidden bg-[#f5f7fa] text-[#111827]" style="font-family: Inter, Arial, sans-serif;">

<!-- TOPBAR -->
        <header class="fixed left-0 top-0 z-50 flex h-[76px] min-h-[76px] w-full items-center justify-between gap-2 bg-[#0b3c6f] px-3 py-2 text-white sm:h-[88px] sm:min-h-[88px] sm:px-5 lg:px-7">
            <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-4">
                <button type="button" class="shrink-0 rounded-md p-1 hover:bg-white/10 lg:hidden" @click="sidebarOpen = !sidebarOpen" aria-label="Buka navigasi">
                    <AdminIcon name="menu" :size="24" />
                </button>

<!-- LOGO UNESA -->
                <div class="flex h-11 w-11 shrink-0 items-center justify-center sm:h-18 sm:w-18">
                    <img
                        src="/images/unesa.png"
                        alt="Logo Universitas Negeri Surabaya"
                        class="h-full w-full object-contain"/>
                </div>

                <div class="min-w-0 leading-tight">
                    <h1 class="whitespace-nowrap text-[13px] font-extrabold leading-tight tracking-wide text-white sm:text-[20px]">ADMIN FOODCOURT</h1>
                    <p class="mt-1 hidden whitespace-nowrap text-[12px] font-semibold tracking-[0.12em] text-[#d7e2ef] sm:block">UNIVERSITAS NEGERI SURABAYA</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-4">
                <div class="hidden text-right sm:block">
                    <p class="text-sm font-semibold text-white">{{ adminName }}</p>
                    <p class="text-xs text-[#d7e2ef]">Administrator</p>
                </div>

                <button type="button" class="hidden rounded-full p-2 transition hover:bg-white/10 sm:flex" aria-label="Notifikasi">
                    <AdminIcon name="bell" :size="21" />
                </button>

                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-xs font-bold text-[#0b3c6f] sm:h-10 sm:w-10 sm:text-sm">
                    {{ adminInitials }}
                </div>
            </div>
        </header>

<!-- AREA UTAMA -->
        <div class="flex h-full w-full pt-[76px] sm:pt-[88px]">

<!-- SIDEBAR DESKTOP -->
            <aside
                class="group peer fixed left-0 top-[76px] z-40 hidden h-[calc(100vh-76px)] w-[76px] flex-col overflow-x-hidden overflow-y-auto border-r border-[#164d80] bg-[#0b3c6f] px-2 py-6 transition-[width,padding] duration-200 ease-in-out hover:w-[270px] hover:px-4 sm:top-[88px] sm:h-[calc(100vh-88px)] lg:flex"
            >
                <nav class="space-y-2">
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
            </aside>

<!-- KONTEN HALAMAN -->
            <main class="min-w-0 h-full w-full flex-1 overflow-x-hidden overflow-y-auto px-4 py-5 pb-24 transition-[margin] duration-200 ease-in-out sm:px-6 sm:py-7 lg:ml-[76px] lg:px-9 lg:py-8 lg:pb-8 lg:peer-hover:ml-[270px]">
                <div class="min-w-0 w-full max-w-full">
                    <slot />
                </div>
            </main>
        </div>

<!-- SIDEBAR MOBILE DAN TABLET -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-[60] lg:hidden">
            <div class="absolute inset-0 bg-[#10233f]/50" @click="sidebarOpen = false"></div>

            <aside class="relative flex h-full w-[85vw] max-w-[300px] flex-col overflow-y-auto bg-[#0b3c6f] px-4 py-5 shadow-xl">
                <div class="mb-6 flex items-center justify-between border-b border-white/15 pb-4">
                    <div class="flex items-center gap-3">
                        <img src="/images/unesa.png" alt="Logo UNESA" class="h-10 w-10 object-contain"/>
                        <div>
                            <p class="text-sm font-bold text-white">ADMIN FOODCOURT</p>
                            <p class="text-[10px] text-[#d7e2ef]">UNIVERSITAS NEGERI SURABAYA</p>
                        </div>
                    </div>

                    <button type="button" class="shrink-0 rounded-md p-2 text-white hover:bg-[#164d80]" @click="sidebarOpen = false" aria-label="Tutup navigasi">
                        <AdminIcon name="close" :size="23" />
                    </button>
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
                    <p class="truncate text-sm font-semibold text-white">{{ adminName }}</p>
                    <p class="text-xs text-[#d7e2ef]">Administrator</p>
                </div>
            </aside>
        </div>

<!-- NAVIGASI BAWAH MOBILE DAN TABLET -->
        <nav class="fixed bottom-0 left-0 z-40 grid h-[68px] w-full grid-cols-4 border-t border-[#dce4ee] bg-white px-2 pb-[env(safe-area-inset-bottom)] shadow-[0_-3px_12px_rgba(16,35,63,0.05)] lg:hidden">
            <Link v-for="item in mobileNavigation" :key="item.href" :href="item.href" class="flex min-w-0 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium transition-colors" :class="isActive(item.href) ? 'text-[#0b3c6f]' : 'text-[#8795a7]'">
                <span class="flex h-8 w-10 items-center justify-center rounded-lg transition-colors" :class="isActive(item.href) ? 'bg-[#e5e7eb]' : ''">
                    <AdminIcon :name="item.icon" :size="21" />
                </span>
                <span class="max-w-full truncate">{{ item.label }}</span>
            </Link>

            <button type="button" class="flex min-w-0 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium text-[#8795a7] transition-colors" :class="sidebarOpen ? 'text-[#0b3c6f]' : ''" @click="sidebarOpen = true">
                <span class="flex h-8 w-10 items-center justify-center rounded-lg" :class="sidebarOpen ? 'bg-[#e5e7eb]' : ''">
                    <AdminIcon name="more" :size="21" />
                </span>
                <span>Lainnya</span>
            </button>
        </nav>
    </div>
</template>
