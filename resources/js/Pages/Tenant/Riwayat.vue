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
const periodFilter = ref('semua')
const selectedOrder = ref(null)

function withinPeriod(dateString, period) {
    if (period === 'semua' || !dateString) return true
    const target = new Date(dateString)
    const now = new Date()
    if (period === 'hari_ini') return target.toDateString() === now.toDateString()
    if (period === '7_hari') {
        const limit = new Date(now)
        limit.setDate(now.getDate() - 7)
        return target >= limit
    }
    if (period === 'bulan_ini') return target.getMonth() === now.getMonth() && target.getFullYear() === now.getFullYear()
    return true
}

const filteredOrders = computed(() => {
    const keyword = search.value.trim().toLowerCase()
    return [...props.pesanans]
        .filter(order => {
            const matchSearch = !keyword || [order.nomor_antrean, order.pembeli?.name, order.transaksi?.kode_transaksi, order.id]
                .some(value => String(value ?? '').toLowerCase().includes(keyword))
            const matchStatus = statusFilter.value === 'semua' || order.status === statusFilter.value
            const matchType = typeFilter.value === 'semua' || order.tipe_pesanan === typeFilter.value
            const matchPeriod = withinPeriod(order.created_at, periodFilter.value)
            return matchSearch && matchStatus && matchType && matchPeriod
        })
        .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
})

const completedOrders = computed(() => filteredOrders.value.filter(o => o.status === 'selesai'))
const totalRevenue = computed(() => completedOrders.value.reduce((sum, o) => sum + Number(o.total_harga || 0), 0))
const detailItems = computed(() => selectedOrder.value?.menu_pesanans || selectedOrder.value?.menuPesanans || [])
</script>

<template>
    <Head title="Riwayat Pesanan" />

    <div class="space-y-4 sm:space-y-6">
        <section>
            <h2 class="text-xl font-bold tracking-tight text-[#111827] sm:text-2xl">Riwayat Pesanan</h2>
            <p class="mt-1 text-xs text-[#64748b] sm:text-sm">Telusuri seluruh pesanan selesai dan dibatalkan pada stan.</p>
        </section>

        <div class="grid grid-cols-3 gap-2.5 sm:gap-4">
            <div class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <p class="text-xs font-medium text-[#64748b] sm:text-sm">Total Riwayat</p>
                <p class="mt-1 text-xl font-bold text-[#111827] sm:text-[28px]">{{ filteredOrders.length }}</p>
            </div>
            <div class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <p class="text-xs font-medium text-[#64748b] sm:text-sm">Selesai</p>
                <p class="mt-1 text-xl font-bold text-[#15803d] sm:text-[28px]">{{ completedOrders.length }}</p>
            </div>
            <div class="rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-5">
                <p class="text-xs font-medium text-[#64748b] sm:text-sm">Omzet Selesai</p>
                <p class="mt-1 truncate text-base font-bold text-[#0b3c6f] sm:text-[28px]">{{ formatCurrency(totalRevenue) }}</p>
            </div>
        </div>

        <!-- Filter Bar: 1 baris per grup agar rapi di mobile & desktop -->
        <div class="space-y-2.5 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-4">
            <input
                v-model="search"
                type="text"
                placeholder="Cari nomor antrean, nama pembeli, atau kode..."
                class="h-9 w-full rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 text-xs outline-none focus:border-[#0b3c6f] focus:bg-white sm:h-10 sm:text-sm"
            >
            <div class="flex flex-nowrap gap-1.5 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <button
                    v-for="s in [{ l: 'Semua', v: 'semua' }, { l: 'Selesai', v: 'selesai' }, { l: 'Dibatalkan', v: 'dibatalkan' }]"
                    :key="s.v"
                    type="button"
                    @click="statusFilter = s.v"
                    class="h-8 shrink-0 rounded-full px-3 text-xs font-semibold transition"
                    :class="statusFilter === s.v ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569]'"
                >
                    {{ s.l }}
                </button>
                <span class="mx-0.5 my-1 w-px shrink-0 bg-[#e2e8f0]"></span>
                <button
                    v-for="t in [{ l: 'Semua Tipe', v: 'semua' }, { l: 'Online', v: 'online' }, { l: 'Walk-In', v: 'walk-in' }]"
                    :key="t.v"
                    type="button"
                    @click="typeFilter = t.v"
                    class="h-8 shrink-0 rounded-full px-3 text-xs font-semibold transition"
                    :class="typeFilter === t.v ? 'bg-[#edf3fa] text-[#0b3c6f] ring-1 ring-[#0b3c6f]' : 'border border-[#dce4ee] bg-white text-[#475569]'"
                >
                    {{ t.l }}
                </button>
            </div>
            <div class="flex flex-nowrap gap-1.5 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <button
                    v-for="p in [{ l: 'Semua Periode', v: 'semua' }, { l: 'Hari Ini', v: 'hari_ini' }, { l: '7 Hari', v: '7_hari' }, { l: 'Bulan Ini', v: 'bulan_ini' }]"
                    :key="p.v"
                    type="button"
                    @click="periodFilter = p.v"
                    class="h-8 shrink-0 rounded-full px-3 text-xs font-semibold transition"
                    :class="periodFilter === p.v ? 'bg-[#111827] text-white' : 'border border-[#dce4ee] bg-[#f8fafc] text-[#475569]'"
                >
                    {{ p.l }}
                </button>
            </div>
        </div>

        <div class="space-y-2.5 md:hidden">
            <article
                v-for="order in filteredOrders"
                :key="order.id"
                @click="selectedOrder = order"
                class="cursor-pointer rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm active:bg-[#f8fafc]"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-sm font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-[#64748b]">{{ order.pembeli?.name || 'Walk-In' }} • {{ formatDateTime(order.created_at) }}</p>
                    </div>
                    <span class="shrink-0 text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(order.total_harga) }}</span>
                </div>
            </article>
        </div>

        <div class="hidden overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#eef2f6] bg-[#f8fafc] text-xs uppercase text-[#64748b]">
                    <tr>
                        <th class="px-5 py-3.5">Pesanan</th>
                        <th class="px-5 py-3.5">Pembeli</th>
                        <th class="px-5 py-3.5">Tipe</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2f6]">
                    <tr v-for="order in filteredOrders" :key="order.id" @click="selectedOrder = order" class="cursor-pointer hover:bg-[#f8fafc]">
                        <td class="px-5 py-3.5 font-semibold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</td>
                        <td class="px-5 py-3.5 text-[#475569]">{{ order.pembeli?.name || 'Walk-In' }}</td>
                        <td class="px-5 py-3.5 text-[#475569]">{{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</td>
                        <td class="px-5 py-3.5"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span></td>
                        <td class="px-5 py-3.5 text-right font-bold text-[#0b3c6f]">{{ formatCurrency(order.total_harga) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="!filteredOrders.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-10 text-center shadow-sm">
            <p class="text-sm font-semibold text-[#111827] sm:text-base">Belum ada riwayat pesanan</p>
            <p class="mt-1 text-xs text-[#64748b] sm:text-sm">Data pesanan selesai atau dibatalkan akan muncul di sini.</p>
        </div>
    </div>

    <div v-if="selectedOrder" class="fixed inset-0 z-50 flex items-end justify-center bg-[#0f172a]/50 sm:items-center sm:p-4">
        <div class="max-h-[85vh] w-full overflow-y-auto rounded-t-2xl bg-white p-4 shadow-xl sm:max-w-md sm:rounded-2xl sm:p-6">
            <div class="flex items-center justify-between border-b border-[#eef2f6] pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#111827]">Riwayat {{ selectedOrder.nomor_antrean || `#${selectedOrder.id}` }}</h2>
                    <p class="text-xs text-[#64748b]">{{ formatDateTime(selectedOrder.created_at) }}</p>
                </div>
                <button type="button" @click="selectedOrder = null" class="rounded-md px-2 py-1 text-sm font-bold text-[#64748b]">✕</button>
            </div>
            <div class="mt-4 space-y-2.5 text-xs sm:text-sm">
                <div v-for="item in detailItems" :key="item.id" class="flex justify-between">
                    <span>{{ item.jumlah }}x {{ item.menu?.nama_menu || 'Menu' }}</span>
                    <span class="font-semibold">{{ formatCurrency(item.subtotal) }}</span>
                </div>
                <div class="flex justify-between border-t border-[#eef2f6] pt-2.5 text-base font-bold text-[#0b3c6f]">
                    <span>Total</span>
                    <span>{{ formatCurrency(selectedOrder.total_harga) }}</span>
                </div>
            </div>
        </div>
    </div>
</template>