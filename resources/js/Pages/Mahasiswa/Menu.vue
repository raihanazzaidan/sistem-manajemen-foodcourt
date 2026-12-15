
<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import Lenis from 'lenis'
import 'lenis/dist/lenis.css'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import FoodCard from '../../Components/Mahasiswa/FoodCard.vue'
import { mahasiswaStore, imageUrl, menuCategories, normalizeCategory } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    stans: { type: Array, default: () => [] },
    menus: { type: Array, default: () => [] },
})

const search = ref('')
const category = ref('Semua')
const tenantFilter = ref('Semua Tenant')
const sort = ref('rekomendasi')
const onlyOpen = ref(false)
const onlyAvailable = ref(false)
const onlyFavorites = ref(false)
const toast = ref('')
let toastTimer = null
let lenis = null
let revealObserver = null

const normalizedTenants = computed(() =>
    (props.stans || []).map(stan => {
        const stanMenus = Array.isArray(stan.menus) && stan.menus.length
            ? stan.menus
            : (props.menus || []).filter(item => Number(item.id_stan) === Number(stan.id))

        return {
            ...stan,
            logo: imageUrl(stan.logo, 'stan'),
            kategori: stan.kategori ? stan.kategori.charAt(0).toUpperCase() + stan.kategori.slice(1) : 'Makanan',
            eta: stan.estimasi_siap || '10-15 mnt',
            is_open: stan.is_open !== false,
            menus: stanMenus.map(menu => ({
                ...menu,
                foto: imageUrl(menu.foto, 'menu'),
                kategori: normalizeCategory(menu.kategori),
                deskripsi: menu.deskripsi || 'Menu pilihan dari tenant.',
                harga: Number(menu.harga || 0),
                stok: Number(menu.stok || 0),
            })),
        }
    })
)

const tenantOptions = computed(() => ['Semua Tenant', ...normalizedTenants.value.map(tenant => tenant.nama_stan)])

const groupedTenants = computed(() => normalizedTenants.value
    .filter(tenant => (tenantFilter.value === 'Semua Tenant' || tenant.nama_stan === tenantFilter.value) && (!onlyOpen.value || tenant.is_open))
    .map(tenant => {
        const tenantFavorited = mahasiswaStore.isStanFavorite(tenant.id)
        return {
            ...tenant,
            menus: tenant.menus.filter(menu => {
                const matchesCategory = category.value === 'Semua' || menu.kategori === category.value
                const matchesAvailability = !onlyAvailable.value || Number(menu.stok) > 0
                const matchesFavorite = !onlyFavorites.value || tenantFavorited || mahasiswaStore.isMenuFavorite(menu.id)
                const matchesSearch = `${menu.nama_menu} ${menu.deskripsi} ${tenant.nama_stan}`.toLowerCase().includes(search.value.toLowerCase())

                return matchesCategory && matchesAvailability && matchesFavorite && matchesSearch
            }).sort((a, b) => sort.value === 'harga-rendah'
                ? a.harga - b.harga
                : sort.value === 'harga-tinggi'
                    ? b.harga - a.harga
                    : sort.value === 'nama'
                        ? a.nama_menu.localeCompare(b.nama_menu)
                        : b.stok - a.stok),
        }
    })
    .filter(tenant => tenant.menus.length))

function resetAllFilters() {
    search.value = ''
    category.value = 'Semua'
    tenantFilter.value = 'Semua Tenant'
    sort.value = 'rekomendasi'
    onlyOpen.value = false
    onlyAvailable.value = false
    onlyFavorites.value = false
}

function getRevealObserver() {
    if (revealObserver) return revealObserver
    if (!('IntersectionObserver' in window)) return null

    const content = document.querySelector('.mahasiswa-content')
    const wrapper = content?.parentElement || null

    revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return
            entry.target.classList.add('is-visible')
            observer.unobserve(entry.target)
        })
    }, {
        root: wrapper,
        rootMargin: '0px 0px -40px 0px',
        threshold: 0.06,
    })

    return revealObserver
}

const vReveal = {
    mounted(el, binding) {
        el.classList.add('scroll-reveal')

        const index = Math.min(Math.max(Number(binding.value) || 0, 0), 8)
        el.style.setProperty('--reveal-delay', `${index * 65}ms`)

        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches

        if (reducedMotion) {
            el.classList.add('is-visible')
            return
        }

        const observer = getRevealObserver()

        if (!observer) {
            el.classList.add('is-visible')
            return
        }

        observer.observe(el)
    },
    beforeUnmount(el) {
        revealObserver?.unobserve(el)
    },
}

onMounted(() => {
    const content = document.querySelector('.mahasiswa-content')
    const wrapper = content?.parentElement

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches

    if (wrapper && content && !reducedMotion) {
        lenis = new Lenis({
            wrapper,
            content,
            eventsTarget: wrapper,
            smoothWheel: true,
            lerp: 0.085,
            wheelMultiplier: 0.9,
            syncTouch: false,
            anchors: true,
            autoRaf: true,
        })
    }
})

onBeforeUnmount(() => {
    window.clearTimeout(toastTimer)
    lenis?.destroy()
    revealObserver?.disconnect()
    lenis = null
    revealObserver = null
})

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

function openMenu(menu) {
    router.visit(`/mahasiswa/menu/${menu.id}`)
}

async function toggleTenantFavorite(tenant) {
    try {
        const payload = await mahasiswaStore.toggleFavoriteStan(tenant.id)
        showToast(payload.message || 'Status favorit tenant diperbarui.')
    } catch (error) {
        showToast(error.message || 'Gagal memperbarui favorit tenant.')
    }
}
</script>

<template>
    <Head title="Jelajah Tenant · Foodcourt UNESA"/>

    <div class="w-full space-y-6">
        <!-- HEADER HALAMAN -->
        <div v-reveal="0" class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">JELAJAHI TENANT</h1>

            <Link href="/mahasiswa/cart" class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm font-semibold text-[#0b3c6f] hover:bg-[#f8fafc]">
                <MahasiswaIcon name="cart" :size="16"/>
                Keranjang
                <span class="rounded-full bg-[#edf3fa] px-2 py-0.5 text-xs">{{ mahasiswaStore.itemCount }}</span>
            </Link>
        </div>

        <!-- PENCARIAN DAN FILTER -->
        <section v-reveal="1" class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-4">
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(220px,1.5fr)_1fr_1fr]">
                <label class="flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] bg-[#fafbfd] px-3">
                    <MahasiswaIcon name="search" :size="17" class="text-[#66758a]"/>
                    <input v-model="search" type="search" placeholder="Cari nama menu atau tenant..." class="min-w-0 flex-1 bg-transparent text-sm text-[#111827] outline-none placeholder:text-[#94a3b8]">
                </label>

                <label class="flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] px-3 text-sm text-[#111827]">
                    <MahasiswaIcon name="store" :size="16" class="text-[#66758a]"/>
                    <select v-model="tenantFilter" class="min-w-0 flex-1 bg-transparent outline-none">
                        <option v-for="tenant in tenantOptions" :key="tenant">{{ tenant }}</option>
                    </select>
                </label>

                <label class="flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] px-3 text-sm text-[#111827]">
                    <MahasiswaIcon name="grid" :size="16" class="text-[#66758a]"/>
                    <select v-model="sort" class="min-w-0 flex-1 bg-transparent outline-none">
                        <option value="rekomendasi">Urutan rekomendasi</option>
                        <option value="harga-rendah">Harga terendah</option>
                        <option value="harga-tinggi">Harga tertinggi</option>
                        <option value="nama">Nama menu</option>
                    </select>
                </label>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-2">
                    <button v-for="item in menuCategories" :key="item.id" type="button" class="rounded-full px-3 py-2 text-xs font-semibold transition" :class="category === item.id ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569] hover:bg-[#f5f7fa]'" @click="category = item.id">
                        {{ item.label }}
                    </button>
                    <button type="button" class="rounded-full px-3 py-2 text-xs font-semibold transition" :class="onlyOpen ? 'bg-emerald-700 text-white' : 'border border-[#dce4ee] bg-white text-[#475569] hover:bg-[#f5f7fa]'" @click="onlyOpen = !onlyOpen">
                        Hanya stan buka
                    </button>
                    <button type="button" class="rounded-full px-3 py-2 text-xs font-semibold transition" :class="onlyAvailable ? 'bg-emerald-700 text-white' : 'border border-[#dce4ee] bg-white text-[#475569] hover:bg-[#f5f7fa]'" @click="onlyAvailable = !onlyAvailable">
                        Stok tersedia
                    </button>
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-xs font-semibold transition" :class="onlyFavorites ? 'bg-rose-600 text-white' : 'border border-[#dce4ee] bg-white text-[#475569] hover:border-rose-200 hover:text-rose-600'" @click="onlyFavorites = !onlyFavorites">
                        <MahasiswaIcon :name="onlyFavorites ? 'heart-filled' : 'heart'" :size="13"/>
                        Favorit Saya
                    </button>
                </div>

                <button v-if="search || category !== 'Semua' || tenantFilter !== 'Semua Tenant' || sort !== 'rekomendasi' || onlyOpen || onlyAvailable || onlyFavorites" type="button" class="text-xs font-semibold text-[#0b3c6f] hover:underline" @click="resetAllFilters">
                    Reset filter
                </button>
            </div>
        </section>

        <!-- DAFTAR TENANT -->
        <div v-if="groupedTenants.length" class="space-y-7">
            <section v-for="(tenant, tenantIndex) in groupedTenants" :key="tenant.id" v-reveal="tenantIndex" class="space-y-3">
                <div class="flex items-center gap-3 rounded-xl border border-[#e1e7ef] bg-white p-3.5 sm:p-4">
                    <img :src="tenant.logo" :alt="tenant.nama_stan" loading="lazy" decoding="async" class="h-12 w-12 shrink-0 rounded-lg object-cover sm:h-14 sm:w-14">

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="truncate text-base font-bold text-[#111827]">{{ tenant.nama_stan }}</h2>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="tenant.is_open ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'">
                                <span class="h-1.5 w-1.5 rounded-full" :class="tenant.is_open ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                {{ tenant.is_open ? 'Buka' : 'Tutup' }}
                            </span>
                        </div>
                        <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs text-[#66758a]">
                            <span>{{ tenant.kategori }}</span>
                            <span>·</span>
                            <span>{{ tenant.menus.length }} menu ditampilkan</span>
                            <span>·</span>
                            <span>{{ tenant.eta }}</span>
                            <span>·</span>
                            <span class="inline-flex items-center gap-1 font-semibold text-[#111827]">
                                <MahasiswaIcon name="star-filled" :size="12" class="text-amber-500"/>
                                <template v-if="Number(tenant.rating_count) > 0">
                                    {{ Number(tenant.rating_avg).toFixed(1) }} ({{ tenant.rating_count }})
                                </template>
                                <template v-else>Belum ada ulasan</template>
                            </span>
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            class="flex h-10 w-10 items-center justify-center rounded-lg border transition"
                            :class="mahasiswaStore.isStanFavorite(tenant.id) ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-[#dce4ee] bg-white text-[#64748b] hover:border-rose-200 hover:text-rose-600'"
                            :aria-label="mahasiswaStore.isStanFavorite(tenant.id) ? `Hapus ${tenant.nama_stan} dari favorit` : `Simpan ${tenant.nama_stan} ke favorit`"
                            :aria-pressed="mahasiswaStore.isStanFavorite(tenant.id)"
                            @click="toggleTenantFavorite(tenant)"
                        >
                            <MahasiswaIcon :name="mahasiswaStore.isStanFavorite(tenant.id) ? 'heart-filled' : 'heart'" :size="16"/>
                        </button>

                        <button type="button" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg border border-[#dce4ee] px-3.5 text-sm font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]" @click="router.visit(`/mahasiswa/tenant/${tenant.id}`)">
                            Lihat tenant <MahasiswaIcon name="chevron-right" :size="14"/>
                        </button>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div v-for="(menu, menuIndex) in tenant.menus" :key="menu.id" v-reveal="menuIndex">
                        <FoodCard :menu="menu" :tenant-open="tenant.is_open" :cart-quantity="mahasiswaStore.getCartQuantity(menu.id)" compact @select="openMenu" @add="addMenu($event, tenant)"/>
                    </div>
                </div>
            </section>
        </div>

        <!-- EMPTY STATE -->
        <div v-else v-reveal class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center">
            <MahasiswaIcon name="search" :size="28" class="mx-auto text-[#94a3b8]"/>
            <p class="mt-3 text-sm font-semibold text-[#111827]">Menu tidak ditemukan</p>
            <p class="mt-1 text-xs text-[#66758a]">Coba ubah filter atau kata kunci pencarian.</p>
            <button type="button" class="mt-3 text-sm font-semibold text-[#0b3c6f] underline" @click="resetAllFilters">
                Reset filter
            </button>
        </div>
    </div>

    <div v-if="toast" class="fixed left-1/2 z-[80] -translate-x-1/2 rounded-lg bg-[#111827] px-4 py-3 text-sm font-medium text-white shadow-xl" :class="mahasiswaStore.itemCount > 0 ? 'bottom-24' : 'bottom-5'">
        {{ toast }}
    </div>
</template>

<style scoped>
.scroll-reveal {
    opacity: 0;
    transform: translate3d(0, 24px, 0) scale(0.985);
    filter: blur(3px);
    transition:
        opacity 600ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 600ms cubic-bezier(0.22, 1, 0.36, 1),
        filter 600ms cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--reveal-delay, 0ms);
    will-change: opacity, transform;
}

.scroll-reveal.is-visible {
    opacity: 1;
    transform: translate3d(0, 0, 0) scale(1);
    filter: blur(0);
}

@media (prefers-reduced-motion: reduce) {
    .scroll-reveal,
    .scroll-reveal.is-visible {
        opacity: 1;
        transform: none;
        filter: none;
        transition: none;
        will-change: auto;
    }
}
</style>
