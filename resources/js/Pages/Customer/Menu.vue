<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'
import FoodCard from '../../Components/Customer/FoodCard.vue'
import { customerStore, dummyCategories, dummyTenants } from '../../Utils/customer'

defineOptions({ layout: CustomerLayout })

const search = ref('')
const category = ref('Semua')
const tenantFilter = ref('Semua Tenant')
const sort = ref('rekomendasi')
const toast = ref('')
let toastTimer = null

const tenantOptions = computed(() => ['Semua Tenant', ...dummyTenants.map(tenant => tenant.nama_stan)])

const groupedTenants = computed(() => dummyTenants
    .filter(tenant => tenantFilter.value === 'Semua Tenant' || tenant.nama_stan === tenantFilter.value)
    .map(tenant => ({
        ...tenant,
        menus: tenant.menus.filter(menu => {
            const matchesCategory = category.value === 'Semua'
                || (category.value === 'Favorit' ? Boolean(menu.tag) : menu.kategori === category.value)

            const matchesSearch = `${menu.nama_menu} ${menu.deskripsi} ${tenant.nama_stan}`.toLowerCase().includes(search.value.toLowerCase())

            return matchesCategory && matchesSearch
        }).sort((a, b) => sort.value === 'harga-rendah'
            ? a.harga - b.harga
            : sort.value === 'harga-tinggi'
                ? b.harga - a.harga
                : a.nama_menu.localeCompare(b.nama_menu)),
    }))
    .filter(tenant => tenant.menus.length))

function showToast(message) {
    toast.value = message
    window.clearTimeout(toastTimer)
    toastTimer = window.setTimeout(() => { toast.value = '' }, 2200)
}

function addMenu(menu, tenant) {
    customerStore.addToCart(menu, tenant)
    showToast(`${menu.nama_menu} ditambahkan ke keranjang`)
}

function openMenu(menu) {
    router.visit(`/customer/menu/${menu.id}`)
}
</script>

<template>
    <Head title="Jelajah Tenant · Foodcourt UNESA"/>

    <div class="space-y-5">
        <!-- HEADER HALAMAN -->
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Foodcourt UNESA</p>
                <h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Jelajahi tenant</h1>
                <p class="mt-1 text-xs text-[#66758a] sm:text-sm">Temukan menu favoritmu dari berbagai tenant kampus.</p>
            </div>

            <Link href="/customer/cart" class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] bg-white px-3 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f8fafc]">
                <CustomerIcon name="cart" :size="16"/>
                Keranjang
                <span class="rounded-full bg-[#edf3fa] px-2 py-0.5">{{ customerStore.itemCount }}</span>
            </Link>
        </div>

        <!-- PENCARIAN DAN FILTER -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-4">
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(220px,1.5fr)_1fr_1fr]">
                <label class="flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] bg-[#fafbfd] px-3">
                    <CustomerIcon name="search" :size="17" class="text-[#66758a]"/>
                    <input v-model="search" type="search" placeholder="Cari nama menu atau tenant..." class="min-w-0 flex-1 bg-transparent text-xs outline-none placeholder:text-[#94a3b8] sm:text-sm">
                </label>

                <label class="flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] px-3 text-xs text-[#475569]">
                    <CustomerIcon name="store" :size="16" class="text-[#66758a]"/>
                    <select v-model="tenantFilter" class="min-w-0 flex-1 bg-transparent outline-none">
                        <option v-for="tenant in tenantOptions" :key="tenant">{{ tenant }}</option>
                    </select>
                </label>

                <label class="flex h-10 items-center gap-2 rounded-lg border border-[#dce4ee] px-3 text-xs text-[#475569]">
                    <CustomerIcon name="grid" :size="16" class="text-[#66758a]"/>
                    <select v-model="sort" class="min-w-0 flex-1 bg-transparent outline-none">
                        <option value="rekomendasi">Urutan rekomendasi</option>
                        <option value="harga-rendah">Harga terendah</option>
                        <option value="harga-tinggi">Harga tertinggi</option>
                        <option value="nama">Nama menu</option>
                    </select>
                </label>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                <button v-for="item in dummyCategories" :key="item.id" type="button" class="rounded-full px-3 py-2 text-xs font-semibold transition" :class="category === item.id ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569] hover:bg-[#f5f7fa]'" @click="category = item.id">
                    {{ item.label }}
                </button>
            </div>
        </section>

        <!-- DAFTAR TENANT -->
        <div v-if="groupedTenants.length" class="space-y-7">
            <section v-for="tenant in groupedTenants" :key="tenant.id" class="space-y-3">

                <div class="flex items-center gap-3 rounded-xl border border-[#e1e7ef] bg-white p-3.5 sm:p-4">
                    <img :src="tenant.logo" :alt="tenant.nama_stan" class="h-12 w-12 shrink-0 rounded-lg object-cover sm:h-14 sm:w-14">

                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-sm font-bold text-[#172033] sm:text-base">{{ tenant.nama_stan }}</h2>
                        <p class="mt-0.5 text-xs text-[#66758a]">
                            {{ tenant.kategori }} · {{ tenant.menus.length }} menu ditampilkan · {{ tenant.eta }}
                        </p>
                    </div>

                    <button type="button" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg border border-[#dce4ee] px-3.5 text-[13px] font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]" @click="router.visit(`/customer/tenant/${tenant.id}`)">
                        Lihat tenant <CustomerIcon name="chevron-right" :size="14"/>
                    </button>
                </div>

                <div class="space-y-2.5">
                    <FoodCard v-for="menu in tenant.menus" :key="menu.id" :menu="menu" compact @select="openMenu" @add="addMenu($event, tenant)"/>
                </div>
            </section>
        </div>

        <!-- EMPTY STATE -->
        <div v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center">
            <CustomerIcon name="search" :size="28" class="mx-auto text-[#94a3b8]"/>
            <p class="mt-3 text-sm font-semibold text-[#172033]">Menu tidak ditemukan</p>
            <p class="mt-1 text-xs text-[#66758a]">Coba ubah filter atau kata kunci pencarian.</p>
            <button type="button" class="mt-3 text-xs font-semibold text-[#0b3c6f] underline" @click="search = ''; category = 'Semua'; tenantFilter = 'Semua Tenant'">
                Reset filter
            </button>
        </div>
    </div>

    <div v-if="toast" class="fixed bottom-5 left-1/2 z-[80] -translate-x-1/2 rounded-lg bg-[#172033] px-4 py-3 text-xs font-medium text-white shadow-xl">
        {{ toast }}
    </div>
</template>