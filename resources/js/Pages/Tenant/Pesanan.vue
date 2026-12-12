<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatCurrency, formatDateTime, formatNumber, localDate, orderStatusClass, orderStatusLabel, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
    mejas: { type: Array, default: () => [] },
})

const orders = ref([...props.pesanans])
const menus = ref([])
const loading = ref(false)
const savingWalkIn = ref(false)
const updatingId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')
const search = ref('')
const statusFilter = ref('semua')
const typeFilter = ref('semua')
const datePreset = ref('semua')
const customDate = ref('')
const showCustomDate = ref(false)
const showWalkInModal = ref(false)
const showDetailModal = ref(false)
const selectedOrder = ref(null)

const walkInForm = ref({
    tipe_order: 'take-away',
    id_meja: '',
    items: [{ id_menu: '', jumlah: 1, catatan: '' }],
})

const statusTabs = computed(() => [
    { label: 'Semua', value: 'semua', count: orders.value.length },
    { label: 'Diproses', value: 'sedang diproses', count: orders.value.filter(o => o.status === 'sedang diproses').length },
    { label: 'Siap Ambil', value: 'siap diambil', count: orders.value.filter(o => o.status === 'siap diambil').length },
    { label: 'Selesai', value: 'selesai', count: orders.value.filter(o => o.status === 'selesai').length },
])

const filteredOrders = computed(() => {
    const keyword = search.value.trim().toLowerCase()
    return [...orders.value]
        .filter(order => {
            const matchSearch = !keyword || [order.nomor_antrean, order.pembeli?.name, order.transaksi?.kode_transaksi, order.id]
                .some(value => String(value ?? '').toLowerCase().includes(keyword))
            const matchStatus = statusFilter.value === 'semua' || order.status === statusFilter.value
            const matchType = typeFilter.value === 'semua' || order.tipe_pesanan === typeFilter.value
            return matchSearch && matchStatus && matchType
        })
        .sort((a, b) => new Date(a.created_at) - new Date(b.created_at))
})

const availableMenus = computed(() => menus.value.filter(menu => Number(menu.stok) > 0))
const walkInTotal = computed(() => walkInForm.value.items.reduce((total, item) => {
    const menu = menus.value.find(record => Number(record.id) === Number(item.id_menu))
    return total + (menu ? Number(menu.harga) * Number(item.jumlah || 0) : 0)
}, 0))
const detailItems = computed(() => selectedOrder.value?.menu_pesanans || selectedOrder.value?.menuPesanans || [])

function yesterdayDate() {
    const d = new Date()
    d.setDate(d.getDate() - 1)
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

async function selectDatePreset(preset) {
    datePreset.value = preset
    if (preset === 'semua') customDate.value = ''
    else if (preset === 'hari_ini') customDate.value = localDate()
    else if (preset === 'kemarin') customDate.value = yesterdayDate()
    await loadOrders()
}

async function loadOrders() {
    loading.value = true
    errorMessage.value = ''
    const params = new URLSearchParams()
    if (statusFilter.value !== 'semua') params.set('status', statusFilter.value)
    if (customDate.value) params.set('tanggal', customDate.value)
    try {
        const payload = await tenantRequest(`/api/penjual/pesanan${params.toString() ? `?${params.toString()}` : ''}`)
        orders.value = Array.isArray(payload.data?.pesanans) ? payload.data.pesanans : []
    } catch (error) {
        errorMessage.value = error.message || 'Daftar pesanan gagal dimuat.'
    } finally {
        loading.value = false
    }
}

async function loadMenus() {
    if (!props.stan?.id) return
    try {
        const payload = await tenantRequest(`/api/menu?id_stan=${encodeURIComponent(props.stan.id)}`)
        menus.value = Array.isArray(payload.data) ? payload.data : []
    } catch (error) {
        errorMessage.value = error.message || 'Daftar menu untuk pesanan Walk-In gagal dimuat.'
    }
}

async function selectStatusTab(value) {
    statusFilter.value = value
    await loadOrders()
}

async function resetFilters() {
    search.value = ''
    statusFilter.value = 'semua'
    typeFilter.value = 'semua'
    datePreset.value = 'semua'
    customDate.value = ''
    showCustomDate.value = false
    await loadOrders()
}

async function updateOrderStatus(order, newStatus) {
    const actionText = newStatus === 'siap diambil' ? 'menandai pesanan siap diambil' : 'menyelesaikan pesanan'
    if (!window.confirm(`Yakin ingin ${actionText} ${order.nomor_antrean || `#${order.id}`}?`)) return

    updatingId.value = order.id
    errorMessage.value = ''
    successMessage.value = ''
    try {
        const payload = await tenantRequest(`/api/penjual/pesanan/${order.id}/status`, {
            method: 'PATCH',
            body: { status: newStatus },
        })
        const updated = payload.data
        orders.value = orders.value.map(item => Number(item.id) === Number(updated.id) ? updated : item)
        successMessage.value = payload.message || 'Status pesanan berhasil diperbarui.'
        if (selectedOrder.value?.id === updated.id) selectedOrder.value = updated
    } catch (error) {
        errorMessage.value = error.message || 'Status pesanan gagal diperbarui.'
    } finally {
        updatingId.value = null
    }
}

function openWalkInModal() {
    walkInForm.value = { tipe_order: 'take-away', id_meja: '', items: [{ id_menu: '', jumlah: 1, catatan: '' }] }
    showWalkInModal.value = true
}

function addWalkInItem() { walkInForm.value.items.push({ id_menu: '', jumlah: 1, catatan: '' }) }
function removeWalkInItem(index) { if (walkInForm.value.items.length > 1) walkInForm.value.items.splice(index, 1) }

async function submitWalkIn() {
    const items = walkInForm.value.items
        .filter(item => item.id_menu && Number(item.jumlah) > 0)
        .map(item => ({ id_menu: Number(item.id_menu), jumlah: Number(item.jumlah), catatan: item.catatan.trim() || null }))

    if (!items.length) { errorMessage.value = 'Pilih minimal satu menu dengan jumlah minimal 1.'; return }
    if (walkInForm.value.tipe_order === 'dine-in' && !walkInForm.value.id_meja) { errorMessage.value = 'Pilih nomor meja untuk pesanan dine-in.'; return }

    savingWalkIn.value = true
    errorMessage.value = ''
    successMessage.value = ''
    try {
        const payload = await tenantRequest('/api/penjual/pesanan/walk-in', {
            method: 'POST',
            body: {
                tipe_order: walkInForm.value.tipe_order,
                id_meja: walkInForm.value.tipe_order === 'dine-in' ? Number(walkInForm.value.id_meja) : null,
                items,
            },
        })
        if (payload.data) orders.value.unshift(payload.data)
        successMessage.value = payload.message || 'Pesanan Walk-In berhasil dicatat.'
        showWalkInModal.value = false
        await Promise.all([loadOrders(), loadMenus()])
    } catch (error) {
        errorMessage.value = error.message || 'Pesanan Walk-In gagal dicatat.'
    } finally {
        savingWalkIn.value = false
    }
}

function openDetail(order) { selectedOrder.value = order; showDetailModal.value = true }
function itemList(order) { return order.menu_pesanans || order.menuPesanans || [] }

onMounted(() => {
    loadOrders()
    loadMenus()
})
</script>

<template>
    <Head title="Pesanan" />

    <div class="space-y-4 sm:space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-xl font-bold tracking-tight text-[#111827] sm:text-2xl">Pesanan</h2>
                <p class="mt-1 text-xs text-[#64748b] sm:text-sm">Kelola antrean pesanan online dan catat pesanan Walk-In.</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    @click="loadOrders"
                    :disabled="!stan || loading"
                    class="inline-flex h-9 items-center rounded-lg border border-[#dce4ee] bg-white px-3.5 text-xs font-semibold text-[#1e3a5f] hover:bg-[#f8fafc] disabled:opacity-50 sm:h-10 sm:text-sm"
                >
                    {{ loading ? 'Memuat...' : 'Muat ulang' }}
                </button>
                <button
                    type="button"
                    @click="openWalkInModal"
                    :disabled="!stan"
                    class="inline-flex h-9 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:h-10 sm:text-sm"
                >
                    + Walk-In
                </button>
            </div>
        </div>

        <div v-if="!stan" class="rounded-xl border border-[#fde68a] bg-[#fffbeb] px-4 py-3 text-xs text-[#b45309] sm:text-sm">
            Akun ini belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan pesanan.
        </div>

        <div v-if="errorMessage" class="rounded-xl border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-xs font-medium text-[#b91c1c] sm:text-sm">{{ errorMessage }}</div>
        <div v-if="successMessage" class="rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3 text-xs font-medium text-[#15803d] sm:text-sm">{{ successMessage }}</div>

        <div class="flex flex-nowrap gap-2 overflow-x-auto pb-0.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <button
                v-for="tab in statusTabs"
                :key="tab.value"
                type="button"
                @click="selectStatusTab(tab.value)"
                class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-full px-3.5 text-xs font-semibold transition sm:h-9 sm:text-sm"
                :class="statusFilter === tab.value ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569]'"
            >
                <span>{{ tab.label }}</span>
                <span class="rounded-full px-1.5 py-0.5 text-[11px]" :class="statusFilter === tab.value ? 'bg-white/20 text-white' : 'bg-[#f1f5f9] text-[#64748b]'">{{ tab.count }}</span>
            </button>
        </div>

        <!-- tiap grup di 1 baris horizontal rapi -->
        <div class="space-y-2.5 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-4">
            <div class="grid grid-cols-1 gap-2.5 lg:grid-cols-[minmax(0,1fr)_auto]">
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari antrean, nama pembeli, atau kode transaksi..."
                    class="h-9 w-full rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] focus:bg-white sm:h-10 sm:text-sm"
                >
                <div class="flex flex-nowrap items-center gap-1.5 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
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
            </div>

            <div class="flex flex-nowrap items-center gap-1.5 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <button
                    v-for="d in [{ l: 'Semua Tanggal', v: 'semua' }, { l: 'Hari Ini', v: 'hari_ini' }, { l: 'Kemarin', v: 'kemarin' }]"
                    :key="d.v"
                    type="button"
                    @click="selectDatePreset(d.v)"
                    class="h-8 shrink-0 rounded-full px-3 text-xs font-semibold transition"
                    :class="datePreset === d.v ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-[#f8fafc] text-[#475569]'"
                >
                    {{ d.l }}
                </button>
                <button
                    type="button"
                    @click="showCustomDate = !showCustomDate"
                    class="h-8 shrink-0 rounded-full border border-[#dce4ee] bg-white px-3 text-xs font-semibold text-[#475569]"
                >
                    {{ showCustomDate ? 'Tutup Tgl' : 'Pilih Tgl' }}
                </button>
            </div>

            <div v-if="showCustomDate" class="flex items-center gap-2 pt-0.5">
                <input
                    v-model="customDate"
                    type="date"
                    @change="datePreset = 'custom'; loadOrders()"
                    class="h-9 flex-1 rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:text-sm"
                >
                <button type="button" @click="resetFilters" class="h-9 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f]">Reset</button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
            <article v-for="order in filteredOrders" :key="order.id" class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2 border-b border-[#eef2f6] pb-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-sm font-bold text-[#111827] sm:text-base">{{ order.nomor_antrean || `#${order.id}` }}</span>
                            <span class="rounded-full bg-[#f1f5f9] px-2.5 py-0.5 text-[11px] font-semibold text-[#334155]">{{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold" :class="orderStatusClass(order.status)">{{ orderStatusLabel(order.status) }}</span>
                        </div>
                        <p class="mt-1 truncate text-xs text-[#64748b]">{{ order.pembeli?.name || (order.tipe_pesanan === 'walk-in' ? 'Pelanggan Walk-In' : 'Pembeli') }} • {{ formatDateTime(order.created_at) }}</p>
                    </div>
                    <p class="shrink-0 text-sm font-bold text-[#0b3c6f] sm:text-base">{{ formatCurrency(order.total_harga) }}</p>
                </div>

                <div class="mt-3 space-y-1.5 text-xs sm:text-sm">
                    <div v-for="item in itemList(order).slice(0, 3)" :key="item.id" class="flex justify-between gap-2">
                        <span class="truncate text-[#1e293b]"><strong class="text-[#0b3c6f]">{{ item.jumlah }}x</strong> {{ item.menu?.nama_menu || 'Menu' }}</span>
                        <span class="shrink-0 text-[#64748b]">{{ formatCurrency(item.subtotal) }}</span>
                    </div>
                    <p v-if="itemList(order).length > 3" class="text-xs font-medium text-[#0b3c6f]">+{{ itemList(order).length - 3 }} item lainnya</p>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#eef2f6] pt-3">
                    <button type="button" @click="openDetail(order)" class="h-8 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#1e3a5f] hover:bg-[#f8fafc]">Detail</button>
                    <div class="flex items-center gap-2">
                        <button
                            v-if="order.status === 'sedang diproses'"
                            type="button"
                            @click="updateOrderStatus(order, 'siap diambil')"
                            :disabled="updatingId === order.id"
                            class="h-8 rounded-lg bg-[#0b3c6f] px-3.5 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50"
                        >
                            Siap Diambil
                        </button>
                        <button
                            v-if="order.status === 'siap diambil'"
                            type="button"
                            @click="updateOrderStatus(order, 'selesai')"
                            :disabled="updatingId === order.id"
                            class="h-8 rounded-lg bg-[#15803d] px-3.5 text-xs font-semibold text-white hover:bg-[#166534] disabled:opacity-50"
                        >
                            Selesaikan
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <div v-if="!filteredOrders.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-10 text-center shadow-sm">
            <p class="text-sm font-semibold text-[#111827] sm:text-base">Tidak ada pesanan ditemukan</p>
            <p class="mt-1 text-xs text-[#64748b] sm:text-sm">Coba ubah filter atau catat pesanan Walk-In baru.</p>
        </div>
    </div>

    <div v-if="showWalkInModal" class="fixed inset-0 z-50 flex items-end justify-center bg-[#0f172a]/50 sm:items-center sm:p-4">
        <div class="max-h-[90vh] w-full overflow-y-auto rounded-t-2xl bg-white p-4 shadow-xl sm:max-w-lg sm:rounded-2xl sm:p-6">
            <div class="flex items-center justify-between border-b border-[#eef2f6] pb-3">
                <h2 class="text-base font-bold text-[#111827]">Catat Pesanan Walk-In</h2>
                <button type="button" @click="showWalkInModal = false" class="rounded-md px-2 py-1 text-sm font-bold text-[#64748b] hover:bg-[#f1f5f9]">✕</button>
            </div>

            <div class="mt-4 space-y-3.5 text-xs sm:text-sm">
                <div>
                    <label class="mb-1.5 block font-semibold text-[#334155]">Tipe Pesanan</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="walkInForm.tipe_order = 'take-away'" class="h-9 rounded-lg border font-semibold" :class="walkInForm.tipe_order === 'take-away' ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#475569]'">Take-Away</button>
                        <button type="button" @click="walkInForm.tipe_order = 'dine-in'" class="h-9 rounded-lg border font-semibold" :class="walkInForm.tipe_order === 'dine-in' ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#475569]'">Dine-In</button>
                    </div>
                </div>

                <div v-if="walkInForm.tipe_order === 'dine-in'">
                    <label class="mb-1.5 block font-semibold text-[#334155]">Pilih Meja</label>
                    <select v-model="walkInForm.id_meja" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3 outline-none focus:border-[#0b3c6f]">
                        <option value="">Pilih nomor meja...</option>
                        <option v-for="meja in mejas" :key="meja.id" :value="meja.id">Meja {{ meja.nomor_meja }}</option>
                    </select>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-semibold text-[#334155]">Daftar Menu</label>
                        <button type="button" @click="addWalkInItem" class="text-xs font-semibold text-[#0b3c6f]">+ Tambah item</button>
                    </div>
                    <div v-for="(item, idx) in walkInForm.items" :key="idx" class="space-y-2 rounded-lg border border-[#dce4ee] bg-[#f8fafc] p-3">
                        <div class="flex gap-2">
                            <select v-model="item.id_menu" class="h-9 flex-1 rounded-md border border-[#dce4ee] bg-white px-2.5 text-xs sm:text-sm">
                                <option value="">Pilih menu...</option>
                                <option v-for="m in availableMenus" :key="m.id" :value="m.id">{{ m.nama_menu }} ({{ formatCurrency(m.harga) }})</option>
                            </select>
                            <input v-model.number="item.jumlah" type="number" min="1" class="h-9 w-16 rounded-md border border-[#dce4ee] bg-white px-2 text-center text-xs sm:text-sm">
                            <button v-if="walkInForm.items.length > 1" type="button" @click="removeWalkInItem(idx)" class="px-1.5 text-xs font-bold text-[#b91c1c]">✕</button>
                        </div>
                        <input v-model="item.catatan" type="text" placeholder="Catatan (opsional)" class="h-8 w-full rounded-md border border-[#dce4ee] bg-white px-2.5 text-xs">
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-lg bg-[#edf3fa] px-3.5 py-2.5">
                    <span class="font-semibold text-[#1e3a5f]">Total Tunai</span>
                    <span class="text-base font-bold text-[#0b3c6f]">{{ formatCurrency(walkInTotal) }}</span>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" @click="showWalkInModal = false" class="h-10 flex-1 rounded-lg border border-[#dce4ee] font-semibold text-[#475569]">Batal</button>
                    <button type="button" @click="submitWalkIn" :disabled="savingWalkIn" class="h-10 flex-1 rounded-lg bg-[#0b3c6f] font-semibold text-white disabled:opacity-50">{{ savingWalkIn ? 'Menyimpan...' : 'Simpan Pesanan' }}</button>
                </div>
            </div>
        </div>
    </div>

    <div v-if="showDetailModal && selectedOrder" class="fixed inset-0 z-50 flex items-end justify-center bg-[#0f172a]/50 sm:items-center sm:p-4">
        <div class="max-h-[85vh] w-full overflow-y-auto rounded-t-2xl bg-white p-4 shadow-xl sm:max-w-md sm:rounded-2xl sm:p-6">
            <div class="flex items-center justify-between border-b border-[#eef2f6] pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#111827]">Detail {{ selectedOrder.nomor_antrean || `#${selectedOrder.id}` }}</h2>
                    <p class="text-xs text-[#64748b]">{{ formatDateTime(selectedOrder.created_at) }}</p>
                </div>
                <button type="button" @click="showDetailModal = false" class="rounded-md px-2 py-1 text-sm font-bold text-[#64748b]">✕</button>
            </div>
            <div class="mt-4 space-y-2.5 text-xs sm:text-sm">
                <div class="flex justify-between"><span class="text-[#64748b]">Pembeli</span><span class="font-semibold text-[#111827]">{{ selectedOrder.pembeli?.name || 'Walk-In' }}</span></div>
                <div class="flex justify-between"><span class="text-[#64748b]">Tipe</span><span class="font-semibold text-[#111827]">{{ selectedOrder.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</span></div>
                <div class="border-t border-[#eef2f6] pt-2.5">
                    <p class="mb-2 font-semibold text-[#334155]">Rincian Item</p>
                    <div v-for="item in detailItems" :key="item.id" class="flex justify-between py-1">
                        <span>{{ formatNumber(item.jumlah) }}x {{ item.menu?.nama_menu || 'Menu' }}</span>
                        <span class="font-semibold">{{ formatCurrency(item.subtotal) }}</span>
                    </div>
                </div>
                <div class="flex justify-between border-t border-[#eef2f6] pt-2.5 text-base font-bold text-[#0b3c6f]">
                    <span>Total</span>
                    <span>{{ formatCurrency(selectedOrder.total_harga) }}</span>
                </div>
            </div>
        </div>
    </div>
</template>