<script setup>
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'
import FoodCard from '../../Components/Customer/FoodCard.vue'
import { customerStore, dummyTenants } from '../../Utils/customer'

defineOptions({ layout: CustomerLayout })

const props = defineProps({
    tenantId: { type: [String, Number], default: 1 },
})

const tenant = computed(() => dummyTenants.find(item => String(item.id) === String(props.tenantId)) || dummyTenants[0])

function addMenu(menu) {
    customerStore.addToCart(menu, tenant.value)
}

function openMenu(menu) {
    router.visit(`/customer/menu/${menu.id}`)
}
</script>

<template>
    <Head :title="`${tenant.nama_stan} · Foodcourt UNESA`"/>

    <div class="space-y-5">
        <Link href="/customer/menu" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0b3c6f] hover:underline">
            <CustomerIcon name="arrow-left" :size="16"/> Kembali ke jelajah tenant
        </Link>

        <!-- INFORMASI TENANT -->
        <section class="overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="relative h-48 sm:h-64">
                <img :src="tenant.cover" :alt="tenant.nama_stan" class="h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-[#0b1f36]/85 via-transparent to-transparent"></div>
                <span class="absolute bottom-4 left-4 rounded-full bg-emerald-500 px-3 py-1 text-[10px] font-bold text-white">Tenant buka</span>
            </div>

            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-6">
                <img :src="tenant.logo" :alt="tenant.nama_stan" class="h-16 w-16 rounded-xl border border-[#e5eaf1] object-cover sm:h-20 sm:w-20">

                <div class="min-w-0 flex-1">
                    <h1 class="text-xl font-bold text-[#172033] sm:text-2xl">{{ tenant.nama_stan }}</h1>
                    <p class="mt-1 text-xs text-[#66758a] sm:text-sm">{{ tenant.deskripsi }}</p>

                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-[#66758a]">
                        <span class="flex items-center gap-1">
                            <CustomerIcon name="star" :size="14" class="text-amber-500"/> {{ tenant.rating }} rating
                        </span>
                        <span>{{ tenant.kategori }}</span>
                        <span>{{ tenant.eta }}</span>
                        <span>{{ tenant.menus.length }} menu tersedia</span>
                    </div>
                </div>

                <Link href="/customer/cart" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white hover:bg-[#164d80]">
                    <CustomerIcon name="cart" :size="16"/> Keranjang {{ customerStore.itemCount }}
                </Link>
            </div>
        </section>

        <!-- DAFTAR MENU TENANT -->
        <section class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-[#172033] sm:text-lg">Menu dari {{ tenant.nama_stan }}</h2>
                <p class="mt-0.5 text-xs text-[#66758a]">Pilih menu yang ingin kamu pesan.</p>
            </div>

            <div class="space-y-2.5">
                <FoodCard v-for="menu in tenant.menus" :key="menu.id" :menu="menu" compact @select="openMenu" @add="addMenu"/>
            </div>
        </section>
    </div>
</template>