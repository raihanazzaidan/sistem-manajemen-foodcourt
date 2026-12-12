<script setup>
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'
import { customerStore, formatRupiah } from '../../Utils/customer'

defineOptions({ layout: CustomerLayout })
const props = defineProps({ kode: { type: String, default: '' } })
const page = usePage()
const code = computed(() => props.kode || decodeURIComponent(page.url.split('/').pop().split('?')[0] || ''))
const order = computed(() => customerStore.state.orders.find(item => item.code === code.value) || customerStore.state.activeOrder)
const stages = [
    { label: 'Pesanan dibuat', description: 'Pesanan diterima dalam sistem.' },
    { label: 'Pembayaran berhasil', description: 'Pembayaran telah dikonfirmasi.' },
    { label: 'Sedang disiapkan', description: 'Tenant sedang menyiapkan pesananmu.' },
    { label: 'Siap diambil', description: 'Pesanan siap diambil di tenant.' },
    { label: 'Selesai', description: 'Selamat menikmati pesananmu.' },
]
const currentStage = computed(() => order.value?.status === 'sedang diproses' ? 2 : order.value?.status === 'siap diambil' ? 3 : order.value?.status === 'selesai' ? 4 : 0)
</script>

<template>
    <Head title="Status Pesanan · Foodcourt UNESA"/>
    <div class="mx-auto max-w-4xl space-y-5">
        <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Pesananmu</p><h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Status pesanan</h1><p class="mt-1 text-xs text-[#66758a] sm:text-sm">Pantau perkembangan pesanan dari tenant.</p></div>
        <section v-if="order" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-[#edf1f6] p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"><div><p class="text-[11px] text-[#66758a]">Nomor pesanan</p><h2 class="mt-1 text-lg font-bold text-[#172033]">{{ order.code }}</h2></div><span class="inline-flex w-fit rounded-full bg-[#edf3fa] px-3 py-1.5 text-xs font-semibold text-[#0b3c6f]">{{ order.status === 'sedang diproses' ? 'Sedang diproses' : order.status }}</span></div>
            <div class="p-4 sm:p-6"><div class="space-y-0"><article v-for="(stage, index) in stages" :key="stage.label" class="relative flex gap-3 pb-6 last:pb-0"><div class="relative flex w-7 shrink-0 justify-center"><span class="z-10 flex h-7 w-7 items-center justify-center rounded-full" :class="index <= currentStage ? 'bg-[#0b3c6f] text-white' : 'bg-[#edf1f6] text-[#94a3b8]'"><CustomerIcon :name="index <= currentStage ? 'check' : 'clock'" :size="14"/></span><span v-if="index < stages.length - 1" class="absolute top-7 h-full w-px" :class="index < currentStage ? 'bg-[#0b3c6f]' : 'bg-[#e5eaf1]'"/></div><div class="min-w-0 pt-0.5"><p class="text-sm font-semibold" :class="index <= currentStage ? 'text-[#172033]' : 'text-[#94a3b8]'">{{ stage.label }}</p><p class="mt-1 text-xs text-[#66758a]">{{ stage.description }}</p></div></article></div></div>
            <div class="grid grid-cols-1 gap-3 border-t border-[#edf1f6] bg-[#fafbfd] p-4 sm:grid-cols-2 sm:px-6"><div><p class="text-[11px] text-[#66758a]">Metode</p><p class="mt-1 text-xs font-semibold text-[#172033]">{{ order.orderType === 'dine-in' ? `Dine-in · ${order.tableNumber}` : 'Take-away' }}</p></div><div><p class="text-[11px] text-[#66758a]">Total pembayaran</p><p class="mt-1 text-sm font-bold text-[#0b3c6f]">{{ formatRupiah(order.total) }}</p></div></div>
        </section>
        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center"><p class="text-sm font-semibold text-[#172033]">Belum ada pesanan aktif</p><p class="mt-1 text-xs text-[#66758a]">Pesanan yang kamu buat akan muncul di sini.</p><Link href="/customer/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">Pesan makanan</Link></section>
        <div class="flex flex-wrap gap-2"><Link href="/customer/riwayat-pesanan" class="inline-flex h-10 items-center rounded-lg border border-[#dce4ee] bg-white px-4 text-xs font-semibold text-[#0b3c6f]">Riwayat pesanan</Link><Link href="/customer/home" class="inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">Kembali ke beranda</Link></div>
    </div>
</template>
