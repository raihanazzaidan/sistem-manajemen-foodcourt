<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatCurrency, formatDateTime, formatNumber, localDate, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const stan = ref(props.stan)
const summary = ref({
    jumlah_pesanan_lunas: 0,
    jumlah_belum_dicairkan: 0,
    jumlah_sudah_dicairkan: 0,
    total_pendapatan: 0,
    saldo_belum_dicairkan: 0,
    saldo_sudah_dicairkan: 0,
})
const orders = ref([])
const loading = ref(false)
const errorMessage = ref('')
const statusFilter = ref('semua')
const tanggalMulai = ref('')
const tanggalSelesai = ref('')
const selectedOrder = ref(null)
const showDetailModal = ref(false)

const totalShown = computed(() => orders.value.reduce((total, order) => total + Number(order.total_harga || 0), 0))

async function loadIncome() {
    if (tanggalMulai.value && tanggalSelesai.value && tanggalMulai.value > tanggalSelesai.value) {
        errorMessage.value = 'Tanggal mulai tidak boleh melewati tanggal selesai.'
        return
    }

    loading.value = true
    errorMessage.value = ''
    const params = new URLSearchParams()
    if (statusFilter.value !== 'semua') params.set('status_settlement', statusFilter.value)
    if (tanggalMulai.value) params.set('tanggal_mulai', tanggalMulai.value)
    if (tanggalSelesai.value) params.set('tanggal_selesai', tanggalSelesai.value)

    try {
        const payload = await tenantRequest(`/api/penjual/pendapatan${params.toString() ? `?${params.toString()}` : ''}`)
        const data = payload.data || {}
        stan.value = data.stan || null
        summary.value = { ...summary.value, ...(data.ringkasan || {}) }
        orders.value = Array.isArray(data.pesanans) ? data.pesanans : []
    } catch (error) {
        errorMessage.value = error.message || 'Data pendapatan gagal dimuat.'
    } finally {
        loading.value = false
    }
}

function setCurrentMonth() {
    const now = new Date()
    tanggalMulai.value = localDate(new Date(now.getFullYear(), now.getMonth(), 1))
    tanggalSelesai.value = localDate(now)
    loadIncome()
}

function resetFilters() {
    statusFilter.value = 'semua'
    tanggalMulai.value = ''
    tanggalSelesai.value = ''
    loadIncome()
}

function openDetails(order) {
    selectedOrder.value = order
    showDetailModal.value = true
}

function closeDetails() {
    showDetailModal.value = false
    selectedOrder.value = null
}

function settlementLabel(status) {
    return status === 'sudah_dicairkan' ? 'Sudah dicairkan' : 'Belum dicairkan'
}

function settlementClass(status) {
    return status === 'sudah_dicairkan' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200'
}

onMounted(loadIncome)
</script>

<template>
    <Head title="Pendapatan Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PENDAPATAN</h2><p class="mt-1 text-sm text-[#111827]">Pantau pendapatan online dan status settlement pesanan stan.</p></section>

        <div class="rounded-lg border border-[#dce4ee] bg-white px-4 py-3 text-xs leading-5 text-[#334155]"><strong class="text-[#111827]">Informasi perhitungan:</strong> API menghitung pesanan online yang memiliki transaksi berstatus <code class="rounded bg-[#f5f7fa] px-1">paid</code>. Pesanan Walk-In tidak termasuk dalam ringkasan pendapatan online.</div>
        <div v-if="errorMessage" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"><p>{{ errorMessage }}</p><button type="button" @click="loadIncome" class="font-semibold underline">Coba lagi</button></div>

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-3">
            <article class="col-span-2 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:col-span-1 sm:p-5"><p class="text-xs font-medium text-[#111827]">Total pendapatan online</p><p class="mt-2 break-words text-xl font-bold text-[#0b3c6f] sm:text-2xl">{{ formatCurrency(summary.total_pendapatan) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(summary.jumlah_pesanan_lunas) }} pesanan lunas</p></article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827]">Belum dicairkan</p><p class="mt-2 break-words text-base font-bold text-amber-700 sm:text-xl">{{ formatCurrency(summary.saldo_belum_dicairkan) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(summary.jumlah_belum_dicairkan) }} pesanan</p></article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827]">Sudah dicairkan</p><p class="mt-2 break-words text-base font-bold text-emerald-700 sm:text-xl">{{ formatCurrency(summary.saldo_sudah_dicairkan) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">{{ formatNumber(summary.jumlah_sudah_dicairkan) }} pesanan</p></article>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="border-b border-[#edf1f6] p-4 sm:p-6">
                <div class="mb-4"><h3 class="text-base font-bold text-[#111827] sm:text-lg">Rincian Pendapatan</h3><p class="mt-1 text-xs text-[#66758a]">Saring pesanan berdasarkan periode pembayaran dan status pencairan.</p></div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Tanggal mulai</label><input v-model="tanggalMulai" type="date" class="w-full min-w-0 rounded-lg border border-[#dce4ee] px-2.5 py-2.5 text-xs outline-none focus:border-[#0b3c6f] sm:px-3 sm:text-sm"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Tanggal selesai</label><input v-model="tanggalSelesai" type="date" :min="tanggalMulai || undefined" class="w-full min-w-0 rounded-lg border border-[#dce4ee] px-2.5 py-2.5 text-xs outline-none focus:border-[#0b3c6f] sm:px-3 sm:text-sm"></div>
                    <div class="col-span-2 sm:col-span-1"><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Status pencairan</label><select v-model="statusFilter" class="w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs outline-none focus:border-[#0b3c6f] sm:text-sm"><option value="semua">Semua status</option><option value="belum_dicairkan">Belum dicairkan</option><option value="sudah_dicairkan">Sudah dicairkan</option></select></div>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2 sm:flex sm:justify-end"><button type="button" @click="setCurrentMonth" class="min-h-10 rounded-lg bg-[#edf3fa] px-3 py-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#e1edf8]">Bulan ini</button><button type="button" @click="resetFilters" class="min-h-10 rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#334155] hover:bg-[#f5f7fa]">Semua periode</button><button type="button" @click="loadIncome" :disabled="loading" class="col-span-2 min-h-10 rounded-lg bg-[#0b3c6f] px-4 py-2 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:col-span-1">{{ loading ? 'Memuat...' : 'Terapkan filter' }}</button></div>
            </div>

            <!-- Kartu transaksi untuk HP -->
            <div class="divide-y divide-[#edf1f6] md:hidden">
                <div v-if="loading" class="px-4 py-10 text-center text-sm text-[#66758a]">Memuat riwayat pendapatan...</div>
                <div v-else-if="orders.length === 0" class="px-4 py-12 text-center"><p class="text-sm font-semibold text-[#111827]">Belum ada data pendapatan</p><p class="mt-1 text-xs text-[#66758a]">Tidak ada pesanan online lunas pada filter yang dipilih.</p></div>
                <article v-for="order in orders" :key="order.id" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-sm font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p><p class="mt-1 truncate text-[11px] text-[#66758a]">{{ order.transaksi?.kode_transaksi || 'Transaksi online' }}</p></div><span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="settlementClass(order.status_settlement)">{{ settlementLabel(order.status_settlement) }}</span></div>
                    <div class="flex items-center justify-between gap-3"><div><p class="text-[10px] text-[#66758a]">Pembeli</p><p class="mt-0.5 text-xs font-semibold text-[#111827]">{{ order.pembeli?.name || '-' }}</p></div><div class="text-right"><p class="text-[10px] text-[#66758a]">Total</p><p class="mt-0.5 text-sm font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</p></div></div>
                    <div class="flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-3"><p class="text-[10px] text-[#66758a]">Dibayar {{ formatDateTime(order.transaksi?.paid_at) }}</p><button type="button" @click="openDetails(order)" class="min-h-9 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f]">Lihat detail</button></div>
                </article>
            </div>

            <!-- Tabel desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="bg-[#f5f7fa] text-[11px] uppercase tracking-wide text-[#111827]"><tr><th class="px-5 py-4">Pesanan</th><th class="px-5 py-4">Waktu pembayaran</th><th class="px-5 py-4">Pembeli</th><th class="px-5 py-4 text-right">Total</th><th class="px-5 py-4">Status settlement</th><th class="px-5 py-4 text-center">Detail</th></tr></thead>
                    <tbody class="divide-y divide-[#edf1f6]"><tr v-if="loading"><td colspan="6" class="px-5 py-14 text-center text-sm text-[#66758a]">Memuat riwayat pendapatan...</td></tr><tr v-else-if="orders.length === 0"><td colspan="6" class="px-5 py-14 text-center"><p class="font-semibold text-[#111827]">Belum ada data pendapatan</p><p class="mt-1 text-xs text-[#66758a]">Tidak ada pesanan online lunas pada filter yang dipilih.</p></td></tr>
                        <tr v-for="order in orders" :key="order.id" class="transition hover:bg-[#fafbfd]"><td class="px-5 py-4"><p class="font-semibold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</p><p class="mt-1 text-[11px] text-[#66758a]">{{ order.transaksi?.kode_transaksi || 'Transaksi online' }}</p></td><td class="whitespace-nowrap px-5 py-4 text-xs text-[#66758a]">{{ formatDateTime(order.transaksi?.paid_at) }}</td><td class="px-5 py-4 text-xs font-semibold text-[#111827]">{{ order.pembeli?.name || '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-right font-bold text-[#111827]">{{ formatCurrency(order.total_harga) }}</td><td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold ring-1 ring-inset" :class="settlementClass(order.status_settlement)">{{ settlementLabel(order.status_settlement) }}</span></td><td class="px-5 py-4 text-center"><button type="button" @click="openDetails(order)" class="rounded-lg border border-[#dce4ee] px-3 py-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]">Lihat</button></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-1 border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-3 text-[11px] text-[#66758a] sm:flex-row sm:justify-between sm:px-5 sm:text-xs"><span>Menampilkan {{ formatNumber(orders.length) }} pesanan.</span><span>Total nilai pesanan: {{ formatCurrency(totalShown) }}</span></div>
        </section>

        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900"><strong>Pengajuan penarikan:</strong> fitur pengajuan dan pelacakan permintaan pencairan belum tersedia pada backend. Halaman ini hanya membaca status settlement dan tidak melakukan transfer dana.</div>

        <div v-if="showDetailModal && selectedOrder" class="fixed inset-0 z-[70] flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" @click.self="closeDetails">
            <section class="my-auto max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="flex items-start justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-6"><div><h3 class="text-lg font-bold text-[#111827]">{{ selectedOrder.nomor_antrean || `Pesanan #${selectedOrder.id}` }}</h3><p class="mt-1 text-xs text-[#66758a]">{{ selectedOrder.transaksi?.kode_transaksi || '-' }}</p></div><button type="button" @click="closeDetails" class="rounded-lg p-2 text-xl text-[#66758a] hover:bg-[#f5f7fa]">×</button></header>
                <div class="space-y-4 p-4 sm:p-6"><div class="grid grid-cols-2 gap-3"><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a]">Pembeli</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedOrder.pembeli?.name || '-' }}</p></div><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[10px] text-[#66758a]">Dibayar pada</p><p class="mt-1 text-xs font-semibold text-[#111827]">{{ formatDateTime(selectedOrder.transaksi?.paid_at) }}</p></div></div><div class="overflow-hidden rounded-lg border border-[#dce4ee]"><div class="bg-[#f5f7fa] px-4 py-3 text-xs font-bold text-[#111827]">Rincian item</div><div v-for="item in (selectedOrder.menu_pesanans || selectedOrder.menuPesanans || [])" :key="item.id" class="flex items-start justify-between gap-3 border-t border-[#edf1f6] px-4 py-3"><div><p class="text-sm font-semibold text-[#111827]">{{ item.nama_menu }} × {{ item.jumlah }}</p><p v-if="item.catatan" class="mt-1 text-xs text-[#66758a]">Catatan: {{ item.catatan }}</p></div><p class="whitespace-nowrap text-sm font-semibold text-[#111827]">{{ formatCurrency(Number(item.harga) * Number(item.jumlah)) }}</p></div><div class="flex justify-between border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-4"><span class="text-sm font-semibold text-[#111827]">Total</span><strong class="text-base font-bold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</strong></div></div></div>
                <footer class="border-t border-[#edf1f6] p-4 sm:flex sm:justify-end sm:px-6"><button type="button" @click="closeDetails" class="min-h-11 w-full rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-[#334155] sm:w-auto">Tutup</button></footer>
            </section>
        </div>
    </div>
</template>