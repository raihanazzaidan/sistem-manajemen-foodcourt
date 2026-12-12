<script setup>
import { computed } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'
import { customerStore, formatRupiah } from '../../Utils/customer'

defineOptions({ layout: CustomerLayout })
const page = usePage()
const orderCode = computed(() => new URLSearchParams(page.url.split('?')[1] || '').get('order'))
const order = computed(() => customerStore.state.orders.find(item => item.code === orderCode.value) || customerStore.state.activeOrder)
const qrCells = Array.from({ length: 225 }, (_, index) => ((index * 17 + index * index * 3 + 11) % 7) < 3)
function payDemo() {
    if (!order.value) return
    customerStore.markPaid(order.value.code)
    router.visit(`/customer/status-pesanan/${encodeURIComponent(order.value.code)}`)
}
</script>

<template>
    <Head title="Pembayaran · Foodcourt UNESA"/>
    <div class="mx-auto max-w-5xl space-y-5">
        <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Pembayaran</p><h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Selesaikan pembayaran</h1><p class="mt-1 text-xs text-[#66758a] sm:text-sm">Gunakan QRIS untuk menyelesaikan pesananmu.</p></div>
        <div v-if="order" class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
                <div class="flex items-center justify-between border-b border-[#edf1f6] pb-4"><div><p class="text-xs font-semibold text-[#172033]">QRIS Foodcourt UNESA</p><p class="mt-1 text-[11px] text-[#66758a]">Kode pesanan: {{ order.code }}</p></div><span class="rounded-full bg-[#edf3fa] px-3 py-1 text-[10px] font-bold text-[#0b3c6f]">DEMO</span></div>
                <div class="mx-auto mt-5 max-w-[300px] rounded-2xl border border-[#e5eaf1] bg-white p-4 text-center"><div class="mx-auto grid aspect-square w-full max-w-[220px] grid-cols-[repeat(15,minmax(0,1fr))] gap-[2px] rounded-lg bg-white p-2" aria-label="Ilustrasi QRIS demo"><span v-for="(cell, index) in qrCells" :key="index" class="rounded-[1px]" :class="cell ? 'bg-[#172033]' : 'bg-white'"></span></div><p class="mt-3 text-sm font-extrabold tracking-[0.18em] text-[#172033]">QRIS</p><p class="mt-1 text-[10px] text-[#66758a]">Ilustrasi kode pembayaran</p></div>
                <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-xs leading-5 text-amber-800"><strong>Mode demonstrasi.</strong> Kode di atas bukan QR pembayaran yang valid. Jangan gunakan untuk transaksi sungguhan.</div>
                <button type="button" class="mt-4 h-11 w-full rounded-lg bg-[#0b3c6f] text-xs font-semibold text-white hover:bg-[#164d80]" @click="payDemo">Simulasikan pembayaran berhasil</button>
                <p class="mt-2 text-center text-[10px] text-[#8b99aa]">Tombol ini hanya mengubah status pada data dummy browser.</p>
            </section>
            <aside class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5"><h2 class="text-sm font-bold text-[#172033]">Detail transaksi</h2><div class="mt-4 space-y-3 text-xs"><div class="flex justify-between gap-3"><span class="text-[#66758a]">Nomor pesanan</span><strong class="text-right text-[#172033]">{{ order.code }}</strong></div><div class="flex justify-between gap-3"><span class="text-[#66758a]">Metode</span><strong class="text-[#172033]">QRIS (simulasi)</strong></div><div class="flex justify-between gap-3"><span class="text-[#66758a]">Jenis pesanan</span><strong class="text-[#172033]">{{ order.orderType === 'dine-in' ? `Dine-in · ${order.tableNumber}` : 'Take-away' }}</strong></div><div class="h-px bg-[#edf1f6]"></div><div class="flex justify-between text-sm font-bold"><span>Total</span><span class="text-[#0b3c6f]">{{ formatRupiah(order.total) }}</span></div></div><Link href="/customer/riwayat-pesanan" class="mt-5 block text-center text-xs font-semibold text-[#0b3c6f] hover:underline">Lihat riwayat pesanan</Link></aside>
        </div>
        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center"><p class="text-sm font-semibold text-[#172033]">Transaksi tidak ditemukan</p><p class="mt-1 text-xs text-[#66758a]">Buat pesanan terlebih dahulu dari keranjang.</p><Link href="/customer/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">Jelajahi menu</Link></section>
    </div>
</template>
