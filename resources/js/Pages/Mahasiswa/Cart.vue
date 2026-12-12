<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'
import { customerStore, formatRupiah } from '../../Utils/customer'

defineOptions({ layout: CustomerLayout })
const cart = computed(() => customerStore.state.cart)
const groups = computed(() => {
    const map = new Map()
    cart.value.forEach(item => {
        if (!map.has(item.tenantId)) map.set(item.tenantId, { id: item.tenantId, name: item.tenantName, items: [] })
        map.get(item.tenantId).items.push(item)
    })
    return [...map.values()]
})
</script>

<template>
    <Head title="Keranjang · Foodcourt UNESA"/>
    <div class="space-y-5">
        <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Pesananmu</p><h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Keranjang</h1><p class="mt-1 text-xs text-[#66758a] sm:text-sm">Periksa pilihan menu sebelum melanjutkan pesanan.</p></div>
        <div v-if="cart.length" class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_340px]">
            <div class="space-y-4">
                <section v-for="group in groups" :key="group.id" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm"><header class="flex items-center gap-3 border-b border-[#edf1f6] px-4 py-3"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]"><CustomerIcon name="store"/></span><div><p class="text-sm font-bold text-[#172033]">{{ group.name }}</p><p class="mt-0.5 text-[11px] text-[#66758a]">{{ group.items.length }} menu dipilih</p></div></header><div class="divide-y divide-[#edf1f6]"><article v-for="item in group.items" :key="item.menuId" class="flex items-center gap-3 p-3.5 sm:p-4"><img :src="item.image" :alt="item.name" class="h-20 w-24 rounded-lg object-cover"><div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-[#172033]">{{ item.name }}</p><p class="mt-1 text-xs font-bold text-[#0b3c6f]">{{ formatRupiah(item.price) }}</p><p v-if="item.note" class="mt-1 line-clamp-1 text-[10px] text-[#8b99aa]">Catatan: {{ item.note }}</p><button type="button" class="mt-1 text-[11px] font-medium text-rose-600 hover:underline" @click="customerStore.removeItem(item.menuId)">Hapus</button></div><div class="flex h-9 items-center rounded-lg border border-[#dce4ee]"><button type="button" class="h-9 w-8 text-[#0b3c6f]" @click="customerStore.setQuantity(item.menuId, item.quantity - 1)"><CustomerIcon name="minus" class="mx-auto" :size="14"/></button><span class="w-6 text-center text-xs font-bold">{{ item.quantity }}</span><button type="button" class="h-9 w-8 text-[#0b3c6f]" @click="customerStore.setQuantity(item.menuId, item.quantity + 1)"><CustomerIcon name="plus" class="mx-auto" :size="14"/></button></div></article></div></section>
                <Link href="/customer/menu" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0b3c6f] hover:underline"><CustomerIcon name="arrow-left" :size="15"/> Tambah menu lainnya</Link>
            </div>
            <aside class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5 xl:sticky xl:top-28"><h2 class="text-base font-bold text-[#172033]">Ringkasan pesanan</h2><div class="mt-4 flex justify-between text-xs text-[#66758a]"><span>Total item</span><span>{{ customerStore.itemCount }}</span></div><div class="mt-3 flex justify-between text-xs text-[#66758a]"><span>Subtotal</span><span>{{ formatRupiah(customerStore.subtotal) }}</span></div><div class="my-4 h-px bg-[#edf1f6]"></div><div class="flex justify-between text-sm font-bold text-[#172033]"><span>Total</span><span class="text-[#0b3c6f]">{{ formatRupiah(customerStore.subtotal) }}</span></div><p class="mt-2 text-[11px] leading-5 text-[#66758a]">Biaya tambahan akan ditampilkan apabila berlaku pada proses checkout.</p><Link href="/customer/checkout" class="mt-5 flex h-11 w-full items-center justify-center rounded-lg bg-[#0b3c6f] text-xs font-semibold text-white hover:bg-[#164d80]">Lanjut ke checkout</Link></aside>
        </div>
        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center"><span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#edf3fa] text-[#0b3c6f]"><CustomerIcon name="cart" :size="26"/></span><h2 class="mt-4 text-base font-bold text-[#172033]">Keranjangmu masih kosong</h2><p class="mt-1 text-xs text-[#66758a]">Yuk, temukan menu dari tenant Foodcourt UNESA.</p><Link href="/customer/menu" class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-[#0b3c6f] px-5 text-xs font-semibold text-white hover:bg-[#164d80]">Jelajahi menu</Link></section>
    </div>
</template>
