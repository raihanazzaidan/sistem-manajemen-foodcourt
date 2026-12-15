<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import FoodCard from '../../Components/Mahasiswa/FoodCard.vue'
import { mahasiswaStore, imageUrl, normalizeCategory } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    tenantId: { type: [String, Number], default: null },
    stan: { type: Object, default: null },
})

const toast = ref('')
let toastTimer = null

function showToast(message) {
    toast.value = message
    window.clearTimeout(toastTimer)
    toastTimer = window.setTimeout(() => { toast.value = '' }, 2600)
}

onBeforeUnmount(() => window.clearTimeout(toastTimer))

const tenant = computed(() => {
    const raw = props.stan
    if (!raw) return null
    return {
        ...raw,
        logo: imageUrl(raw.logo, 'stan'),
        cover: imageUrl(raw.logo, 'stan'),
        kategori: raw.kategori ? raw.kategori.charAt(0).toUpperCase() + raw.kategori.slice(1) : 'Makanan',
        deskripsi: raw.deskripsi || 'Menyediakan pilihan menu foodcourt kampus.',
        eta: raw.estimasi_siap || '10-15 mnt',
        is_open: raw.is_open !== false,
        menus: (raw.menus || []).map(menu => ({
            ...menu,
            foto: imageUrl(menu.foto, 'menu'),
            kategori: normalizeCategory(menu.kategori),
            deskripsi: menu.deskripsi || 'Menu pilihan dari tenant.',
            harga: Number(menu.harga || 0),
            stok: Number(menu.stok || 0),
        })),
    }
})

async function addMenu(menu) {
    if (tenant.value && !tenant.value.is_open) {
        showToast(`${tenant.value.nama_stan} sedang tutup saat ini.`)
        return
    }
    try {
        await mahasiswaStore.addToCart(menu, tenant.value)
        showToast(`${menu.nama_menu} ditambahkan ke keranjang`)
    } catch (error) {
        showToast(error.message || 'Gagal menambahkan menu ke keranjang.')
    }
}

function openMenu(menu) {
    router.visit(`/mahasiswa/menu/${menu.id}`)
}
</script>

<template>
    <Head :title="`${tenant?.nama_stan || 'Detail Tenant'} · Foodcourt UNESA`" />

    <div class="space-y-5">
        <Link href="/mahasiswa/menu" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0b3c6f] hover:underline">
            <MahasiswaIcon name="arrow-left" :size="16" /> Kembali ke jelajah tenant
        </Link>

        <section v-if="tenant" class="overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="relative h-44 bg-[#0b3c6f] sm:h-56">
                <img :src="tenant.cover" :alt="tenant.nama_stan" class="h-full w-full object-cover opacity-80">
                <div class="absolute inset-0 bg-gradient-to-t from-[#0b1f36]/85 via-transparent to-transparent"></div>
                <span class="absolute bottom-4 left-4 rounded-full px-3 py-1 text-xs font-bold text-white" :class="tenant.is_open ? 'bg-emerald-500' : 'bg-rose-500'">
                    {{ tenant.is_open ? 'Tenant buka' : 'Tenant tutup' }}
                </span>
            </div>

            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-6">
                <img :src="tenant.logo" :alt="tenant.nama_stan" class="h-16 w-16 rounded-xl border border-[#e5eaf1] object-cover sm:h-20 sm:w-20">
                <div class="min-w-0 flex-1">
                    <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">{{ tenant.nama_stan }}</h1>
                    <p class="mt-1 text-sm text-[#66758a]">{{ tenant.deskripsi }}</p>
                    <p v-if="tenant.alamat" class="mt-1 text-xs text-[#66758a]">Lokasi: {{ tenant.alamat }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-[#66758a]">
                        <span>{{ tenant.kategori }}</span>
                        <span>·</span>
                        <span>{{ tenant.eta }}</span>
                        <span>·</span>
                        <span>{{ tenant.menus.filter(item => item.stok > 0).length }} menu tersedia</span>
                    </div>
                </div>
                <Link href="/mahasiswa/cart" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white hover:bg-[#164d80]">
                    <MahasiswaIcon name="cart" :size="16" /> Keranjang {{ mahasiswaStore.itemCount }}
                </Link>
            </div>
        </section>

        <section v-if="tenant" class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-[#111827] sm:text-lg">Menu dari {{ tenant.nama_stan }}</h2>
                <p class="mt-0.5 text-xs text-[#66758a]">Pilih menu yang ingin kamu pesan.</p>
            </div>
            <div v-if="tenant.menus.length" class="grid grid-cols-1 gap-3 md:grid-cols-2 2xl:grid-cols-3">
                <FoodCard v-for="menu in tenant.menus" :key="menu.id" :menu="menu" :tenant-open="tenant.is_open" :cart-quantity="mahasiswaStore.getCartQuantity(menu.id)" @select="openMenu" @add="addMenu" />
            </div>
            <div v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-10 text-center text-sm text-[#66758a]">
                Tenant ini belum memiliki menu tersedia.
            </div>
        </section>
    </div>

    <div v-if="toast" class="fixed inset-x-3 z-[80] flex items-center justify-between gap-3 rounded-xl bg-[#111827] px-4 py-3 text-sm font-medium text-white shadow-xl sm:inset-x-auto sm:left-1/2 sm:w-auto sm:max-w-md sm:-translate-x-1/2" :class="mahasiswaStore.itemCount > 0 ? 'bottom-24' : 'bottom-5'">
        <span class="min-w-0 flex-1">{{ toast }}</span>
        <Link href="/mahasiswa/cart" class="shrink-0 font-bold text-[#f6c453] hover:underline">Lihat keranjang →</Link>
    </div>
</template>
