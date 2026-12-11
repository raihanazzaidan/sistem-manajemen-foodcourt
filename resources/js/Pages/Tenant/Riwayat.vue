<script setup>
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatCurrency, formatDateTime, orderStatusClass, orderStatusLabel } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
})

const search = ref('')
const statusFilter = ref('semua')
const typeFilter = ref('semua')
const selectedOrder = ref(null)
const showDetailModal = ref(false)

const completedCount = computed(() => props.pesanans.filter(order => order.status === 'selesai').length)
const cancelledCount = computed(() => props.pesanans.filter(order => order.status === 'dibatalkan').length)
const completedRevenue = computed(() => props.pesanans.filter(order => order.status === 'selesai').reduce((total, order) => total + Number(order.total_harga || 0), 0))
const filteredOrders = computed(() => {
    const keyword = search.value.trim().toLowerCase()
    return [...props.pesanans]
        .filter(order => {
            const matchSearch = !keyword || [order.nomor_antrean, order.transaksi?.kode_transaksi, order.id]
                .some(value => String(value ?? '').toLowerCase().includes(keyword))
            const matchStatus = statusFilter.value === 'semua' || order.status === statusFilter.value
            const matchType = typeFilter.value === 'semua' || order.tipe_pesanan === typeFilter.value
            return matchSearch && matchStatus && matchType
        })
        .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
})

const detailItems = computed(() => selectedOrder.value?.menu_pesanans || selectedOrder.value?.menuPesanans || [])

function openDetails(order) {
    selectedOrder.value = order
    showDetailModal.value = true
}

function closeDetails() {
    showDetailModal.value = false
    selectedOrder.value = null
}

function resetFilters() {
    search.value = ''
    statusFilter.value = 'semua'
    typeFilter.value = 'semua'
}
</script>

<template>
    <Head title="Riwayat Pesanan Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">RIWAYAT PESANAN</h2><p class="mt-1 text-sm text-[#111827]">Telusuri pesanan selesai dan dibatalkan yang tercatat pada stan.</p></section>

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Total riwayat</p><p class="mt-2 text-2xl font-bold text-[#111827]">{{ props.pesanans.length.toLocaleString('id-ID') }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Selesai dan dibatalkan</p></article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Pesanan selesai</p><p class="mt-2 text-2xl font-bold text-emerald-700">{{ completedCount.toLocaleString('id-ID') }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Sudah diselesaikan</p></article>
            <article class="col-span-2 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:col-span-1 sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Nilai pesanan selesai</p><p class="mt-2 break-words text-xl font-bold text-[#0b3c6f] sm:text-2xl">{{ formatCurrency(completedRevenue) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Tidak termasuk pembatalan</p></article>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="border-b border-[#edf1f6] p-4 sm:p-6">
                <div class="mb-4"><h3 class="text-base font-bold text-[#111827] sm:text-lg">Arsip Pesanan</h3><p class="mt-1 text-xs text-[#66758a]">Cari transaksi dan filter berdasarkan statusnya.</p></div>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3">
                    <input v-model="search" type="search" placeholder="Cari antrean / kode..." class="col-span-2 min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none focus:border-[#0b3c6f] sm:col-span-1">
                    <select v-model="statusFilter" class="min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:text-sm"><option value="semua">Semua status</option><option value="selesai">Selesai</option><option value="dibatalkan">Dibatalkan</option></select>
                    <select v-model="typeFilter" class="col-span-2 min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:col-span-1 sm:text-sm"><option value="semua">Semua tipe</option><option value="online">Online / QRIS</option><option value="walk-in">Walk-In</option></select>
                </div>
                <div class="mt-3 flex justify-end"><button type="button" @click="resetFilters" class="min-h-9 text-xs font-semibold text-[#0b3c6f] hover:underline">Reset filter</button></div>
            </div>

            <!-- Kartu riwayat pada HP -->
            <div class="divide-y divide-[#edf1f6] md:hidden">
                <div v-if="filteredOrders.length === 0" class="px-4 py-12 text-center"><p class="text-sm font-semibold text-[#111827]">Belum ada riwayat pesanan</p><p class="mt-1 text-xs text-[#66758a]">Data selesai atau dibatalkan akan muncul di sini.</p></div>
                <article v-for="order in filteredOrders" :key="order.id" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-sm font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p><p class="mt-1 text-[11px] text-[#66758a]">ID pesanan {{ order.id }}</p></div><span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></div>
                    <div class="flex flex-wrap items-center gap-2 text-[10px]"><span class="rounded-full px-2.5 py-1 font-semibold" :class="order.tipe_pesanan === 'walk-in' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700'">{{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online / QRIS' }}</span><span class="text-[#66758a]">{{ formatDateTime(order.created_at) }}</span></div>
                    <div class="flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-3"><div class="min-w-0"><p class="text-[10px] text-[#66758a]">{{ order.tipe_pesanan === 'walk-in' ? 'Tunai di stan' : 'QRIS / Online' }}</p><p class="mt-0.5 truncate text-[10px] text-[#66758a]">{{ order.transaksi?.kode_transaksi || 'Tanpa kode transaksi' }}</p><p class="mt-1 text-sm font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</p></div><button type="button" @click="openDetails(order)" class="min-h-9 shrink-0 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f]">Lihat detail</button></div>
                </article>
            </div>

            <!-- Tabel desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#f5f7fa] text-[11px] uppercase tracking-wide text-[#111827]"><tr><th class="px-5 py-4">Nomor antrean</th><th class="px-5 py-4">Waktu</th><th class="px-5 py-4">Tipe pesanan</th><th class="px-5 py-4">Pembayaran</th><th class="px-5 py-4 text-right">Total</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-center">Detail</th></tr></thead>
                    <tbody class="divide-y divide-[#edf1f6]"><tr v-if="filteredOrders.length === 0"><td colspan="7" class="px-5 py-16 text-center"><p class="font-semibold text-[#111827]">Belum ada riwayat pesanan</p><p class="mt-1 text-xs text-[#66758a]">Data selesai atau dibatalkan akan muncul di sini.</p></td></tr>
                        <tr v-for="order in filteredOrders" :key="order.id" class="transition hover:bg-[#fafbfd]"><td class="px-5 py-4"><p class="font-semibold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p><p class="mt-1 text-[11px] text-[#66758a]">ID pesanan {{ order.id }}</p></td><td class="whitespace-nowrap px-5 py-4 text-xs text-[#66758a]">{{ formatDateTime(order.created_at) }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-[10px] font-semibold" :class="order.tipe_pesanan === 'walk-in' ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700'">{{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online / QRIS' }}</span></td><td class="px-5 py-4"><p class="text-xs font-semibold text-[#111827]">{{ order.tipe_pesanan === 'walk-in' ? 'Tunai di stan' : 'QRIS / Online' }}</p><p class="mt-1 text-[10px] text-[#66758a]">{{ order.transaksi?.kode_transaksi || 'Tanpa kode transaksi' }}</p></td><td class="whitespace-nowrap px-5 py-4 text-right font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</td><td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></td><td class="px-5 py-4 text-center"><button type="button" @click="openDetails(order)" class="rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]">Lihat detail</button></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-3 text-xs text-[#66758a] sm:px-5">Menampilkan {{ filteredOrders.length }} dari {{ props.pesanans.length }} riwayat.</div>
        </section>

        <div v-if="showDetailModal && selectedOrder" class="fixed inset-0 z-[70] flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" @click.self="closeDetails">
            <section class="my-auto max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-6"><div><h3 class="text-lg font-bold text-[#111827]">{{ selectedOrder.nomor_antrean || `Pesanan #${selectedOrder.id}` }}</h3><p class="mt-1 text-xs text-[#66758a]">{{ formatDateTime(selectedOrder.created_at) }}</p></div><button type="button" @click="closeDetails" class="rounded-lg p-2 text-xl text-[#66758a] hover:bg-[#f5f7fa]">×</button></header>
                <div class="space-y-4 p-4 sm:p-6"><div class="grid grid-cols-2 gap-3"><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a]">Status pesanan</p><span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="orderStatusClass(selectedOrder.status)">{{ orderStatusLabel(selectedOrder.status) }}</span></div><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a]">Lokasi</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedOrder.lokasi_pengantaran || (selectedOrder.tipe_order === 'dine-in' ? `Meja ${selectedOrder.meja?.nomor || '-'}` : 'Takeaway') }}</p></div></div><div class="overflow-hidden rounded-lg border border-[#dce4ee]"><div class="bg-[#f5f7fa] px-4 py-3 text-xs font-bold text-[#111827]">Item pesanan</div><div v-for="item in detailItems" :key="item.id" class="flex items-start justify-between gap-3 border-t border-[#edf1f6] px-4 py-3"><div><p class="text-sm font-semibold text-[#111827]">{{ item.nama_menu }} × {{ item.jumlah }}</p><p v-if="item.catatan" class="mt-1 text-xs text-[#66758a]">Catatan: {{ item.catatan }}</p></div><p class="whitespace-nowrap text-sm font-semibold text-[#111827]">{{ formatCurrency(Number(item.harga) * Number(item.jumlah)) }}</p></div><div class="flex justify-between border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-4"><span class="text-sm font-semibold text-[#111827]">Total</span><strong class="text-base font-bold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</strong></div></div><p v-if="selectedOrder.transaksi?.paid_at" class="text-xs text-[#66758a]">Pembayaran diterima: {{ formatDateTime(selectedOrder.transaksi.paid_at) }}</p></div>
                <footer class="border-t border-[#edf1f6] p-4 sm:flex sm:justify-end sm:px-6"><button type="button" @click="closeDetails" class="min-h-11 w-full rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-[#334155] sm:w-auto">Tutup</button></footer>
            </section>
        </div>
    </div>
</template>