<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'
import { customerStore, formatRupiah } from '../../Utils/customer'

defineOptions({ layout: CustomerLayout })
const filter = ref('Semua')
const orders = computed(() => customerStore.state.orders.filter(order => filter.value === 'Semua' || (filter.value === 'Menunggu pembayaran' ? order.status === 'menunggu pembayaran' : filter.value === 'Diproses' ? ['sedang diproses', 'siap diambil'].includes(order.status) : order.status === 'selesai')))
function dateLabel(value) { return new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) }
function statusClass(status) { return status === 'sedang diproses' || status === 'siap diambil' ? 'bg-blue-50 text-blue-700' : status === 'selesai' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }
</script>

<template>
    <Head title="Riwayat Pesanan · Foodcourt UNESA"/>
    <div class="space-y-5">
        <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Aktivitas</p><h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Riwayat pesanan</h1><p class="mt-1 text-xs text-[#66758a] sm:text-sm">Semua pesanan yang pernah kamu buat.</p></div>
        <div class="flex flex-wrap gap-2"><button v-for="item in ['Semua', 'Menunggu pembayaran', 'Diproses', 'Selesai']" :key="item" type="button" class="rounded-full px-3 py-2 text-xs font-semibold" :class="filter === item ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569]'" @click="filter = item">{{ item }}</button></div>
        <div v-if="orders.length" class="space-y-3"><article v-for="order in orders" :key="order.code" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm"><div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf1f6] px-4 py-3"><div><p class="text-xs font-bold text-[#172033]">{{ order.code }}</p><p class="mt-1 text-[11px] text-[#66758a]">{{ dateLabel(order.createdAt) }}</p></div><span class="rounded-full px-2.5 py-1 text-[10px] font-semibold" :class="statusClass(order.status)">{{ order.status }}</span></div><div class="space-y-2 px-4 py-3"><div v-for="item in order.items" :key="item.menuId" class="flex items-center gap-3"><img :src="item.image" :alt="item.name" class="h-12 w-14 rounded-md object-cover"><div class="min-w-0 flex-1"><p class="truncate text-xs font-semibold text-[#172033]">{{ item.quantity }}× {{ item.name }}</p><p class="text-[11px] text-[#66758a]">{{ item.tenantName }}</p></div><span class="text-xs font-semibold text-[#172033]">{{ formatRupiah(item.price * item.quantity) }}</span></div></div><div class="flex items-center justify-between border-t border-[#edf1f6] px-4 py-3"><div><p class="text-[10px] text-[#66758a]">Total</p><p class="mt-0.5 text-sm font-bold text-[#0b3c6f]">{{ formatRupiah(order.total) }}</p></div><button type="button" class="inline-flex h-9 items-center gap-1 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]" @click="router.visit(`/customer/status-pesanan/${order.code}`)">Detail status <CustomerIcon name="chevron-right" :size="14"/></button></div></article></div>
        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center"><span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#edf3fa] text-[#0b3c6f]"><CustomerIcon name="receipt" :size="25"/></span><h2 class="mt-4 text-sm font-bold text-[#172033]">Belum ada riwayat pesanan</h2><p class="mt-1 text-xs text-[#66758a]">Pesanan yang kamu buat akan tercatat di halaman ini.</p><Link href="/customer/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">Mulai pesan</Link></section>
        <p class="text-[10px] text-[#8b99aa]">Data riwayat pada tahap ini disimpan secara lokal di browser dan belum tersinkron dengan server.</p>
    </div>
</template>
