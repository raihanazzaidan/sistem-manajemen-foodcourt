<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import StanLayout from '../../Layouts/StanLayout.vue'
import SelectMenu from '../../Components/Stan/SelectMenu.vue'
import {
    formatCurrency,
    formatDateTime,
    formatNumber,
    imageUrl,
    localDate,
    orderStatusClass,
    orderStatusLabel,
    stanRequest,
} from '../../Utils/stan'

defineOptions({ layout: StanLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    pesanans: { type: Array, default: () => [] },
    mejas: { type: Array, default: () => [] },
})

const orders = ref([...props.pesanans])
const menus = ref([])
const ops = ref(null)
const loading = ref(false)
const savingWalkIn = ref(false)
const updatingId = ref(null)
const confirmAction = ref(null)
const errorMessage = ref('')
const walkInError = ref('')
const successMessage = ref('')
const search = ref('')
const statusFilter = ref('aktif')
const typeFilter = ref('semua')
const periodFilter = ref('semua')
const customDate = ref('')
const showCustomDate = ref(false)
const showWalkInModal = ref(false)
const selectedOrder = ref(null)

const walkInForm = ref(createWalkInForm())

const statusOptions = [
    { label: 'Antrean aktif', value: 'aktif' },
    { label: 'Semua status', value: 'semua' },
    { label: 'Menunggu pembayaran', value: 'menunggu pembayaran' },
    { label: 'Sedang diproses', value: 'sedang diproses' },
    { label: 'Siap diambil', value: 'siap diambil' },
    { label: 'Selesai', value: 'selesai' },
    { label: 'Dibatalkan', value: 'dibatalkan' },
]
const typeOptions = [
    { label: 'Semua tipe', value: 'semua' },
    { label: 'Online', value: 'online' },
    { label: 'Walk-In', value: 'walk-in' },
]
const periodOptions = [
    { label: 'Semua periode', value: 'semua' },
    { label: 'Hari ini', value: 'hari_ini' },
    { label: 'Kemarin', value: 'kemarin' },
    { label: 'Tanggal tertentu', value: 'custom' },
]
const tableOptions = computed(() => props.mejas.map(meja => ({
    label: `Meja ${meja.nomor_meja || meja.nomor}`,
    value: String(meja.id),
})))
const menuOptions = computed(() => availableMenus.value.map(menu => ({
    label: `${menu.nama_menu} · ${formatCurrency(menu.harga)} · stok ${menu.stok}`,
    value: String(menu.id),
})))

function createWalkInForm() {
    return {
        tipe_order: 'take-away',
        id_meja: '',
        items: [{ id_menu: '', jumlah: 1, catatan: '', addons: [] }],
    }
}

const filteredOrders = computed(() => {
    const keyword = search.value.trim().toLowerCase()
    if (!keyword) return orders.value

    return orders.value.filter(order => {
        const items = order.menu_pesanans || order.menuPesanans || []
        const searchable = [
            order.nomor_antrean,
            order.pembeli?.name,
            order.transaksi?.kode_transaksi,
            order.id,
            ...items.map(item => item.nama_menu || item.menu?.nama_menu),
        ]
        return searchable.some(value => String(value ?? '').toLowerCase().includes(keyword))
    })
})

const availableMenus = computed(() =>
    menus.value.filter(menu => Number(menu.stok) > 0)
)

const walkInTotal = computed(() =>
    walkInForm.value.items.reduce((total, item) => {
        const menu = menus.value.find(record => Number(record.id) === Number(item.id_menu))
        if (!menu) return total
        const selectedSet = new Set((item.addons || []).map(id => Number(id)))
        let addonTotal = 0
        for (const group of menu.addon_groups || []) {
            for (const opt of group.options || []) {
                if (selectedSet.has(Number(opt.id))) addonTotal += Number(opt.harga_tambahan || 0)
            }
        }
        return total + (Number(menu.harga) + addonTotal) * Number(item.jumlah || 0)
    }, 0)
)

const detailItems = computed(() =>
    selectedOrder.value?.menu_pesanans || selectedOrder.value?.menuPesanans || []
)

const detailItemsTotal = computed(() =>
    detailItems.value.reduce((total, item) => total + itemSubtotal(item), 0)
)

function itemList(order) {
    return order.menu_pesanans || order.menuPesanans || []
}

function itemName(item) {
    return item.nama_menu || item.menu?.nama_menu || 'Menu'
}

function itemSubtotal(item) {
    return Number(item.harga || 0) * Number(item.jumlah || 0)
}

function itemImage(item) {
    const photo = item.menu?.foto || item.foto
    return photo ? imageUrl(photo) : ''
}

function itemCategory(item) {
    return item.menu?.kategori || 'Menu Foodcourt'
}

function itemDescription(item) {
    return item.menu?.deskripsi || item.deskripsi || ''
}

function buyerName(order) {
    return order.pembeli?.name ||
        (order.tipe_pesanan === 'walk-in' ? 'Pelanggan Walk-In' : 'Pembeli')
}

function orderLocation(order) {
    if (order.tipe_order === 'dine-in') {
        const table = order.meja?.nomor_meja || order.meja?.nomor
        return table ? `Dine-In · Meja ${table}` : 'Dine-In'
    }
    return 'Take-Away'
}

function paymentLabel(order) {
    const status = String(order.transaksi?.status_pembayaran || '').toLowerCase()
    if (!status) return order.tipe_pesanan === 'walk-in' ? 'Pembayaran langsung' : 'Belum tersedia'
    return {
        paid: 'Lunas',
        pending: 'Menunggu pembayaran',
        expired: 'Kedaluwarsa',
        cancelled: 'Dibatalkan',
        failed: 'Gagal',
        refunded: 'Dana dikembalikan',
    }[status] || status.replaceAll('_', ' ').replaceAll('-', ' ')
}

function yesterdayDate() {
    const date = new Date()
    date.setDate(date.getDate() - 1)
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

async function loadOrders({ silent = false } = {}) {
    if (!props.stan?.id) return

    if (!silent) {
        loading.value = true
        errorMessage.value = ''
    }

    const params = new URLSearchParams()
    if (statusFilter.value !== 'aktif') params.set('status', statusFilter.value)
    if (typeFilter.value !== 'semua') params.set('tipe_pesanan', typeFilter.value)
    if (customDate.value) params.set('tanggal', customDate.value)

    try {
        const query = params.toString()
        const payload = await stanRequest(`/api/stan/pesanan${query ? `?${query}` : ''}`)
        orders.value = Array.isArray(payload.data?.pesanans) ? payload.data.pesanans : []
    } catch (error) {
        if (!silent) errorMessage.value = error.message || 'Daftar pesanan gagal dimuat.'
    } finally {
        if (!silent) loading.value = false
    }
}

async function loadMenus() {
    if (!props.stan?.id) return

    try {
        const payload = await stanRequest(`/api/menu?id_stan=${encodeURIComponent(props.stan.id)}`)
        menus.value = Array.isArray(payload.data) ? payload.data : []
    } catch (error) {
        errorMessage.value = error.message || 'Daftar menu gagal dimuat.'
    }
}

async function loadOperational() {
    if (!props.stan?.id) return

    try {
        const payload = await stanRequest('/api/stan/operasional')
        ops.value = payload.data?.pengaturan || null
    } catch {
        ops.value = null
    }
}

async function handlePeriodChange(value) {
    periodFilter.value = value
    showCustomDate.value = value === 'custom'

    if (value === 'semua') customDate.value = ''
    else if (value === 'hari_ini') customDate.value = localDate()
    else if (value === 'kemarin') customDate.value = yesterdayDate()

    if (value !== 'custom') await loadOrders()
}

async function handleCustomDateChange() {
    periodFilter.value = 'custom'
    await loadOrders()
}

async function resetFilters() {
    search.value = ''
    statusFilter.value = 'aktif'
    typeFilter.value = 'semua'
    periodFilter.value = 'semua'
    customDate.value = ''
    showCustomDate.value = false
    await loadOrders()
}

function requestOrderStatus(order, status) {
    confirmAction.value = { id: order.id, status }
}

function cancelConfirmAction() {
    confirmAction.value = null
}

function isConfirming(order, status) {
    return confirmAction.value !== null
        && Number(confirmAction.value.id) === Number(order.id)
        && confirmAction.value.status === status
}

async function updateOrderStatus(order, status) {
    updatingId.value = order.id
    errorMessage.value = ''
    successMessage.value = ''

    try {
        const payload = await stanRequest(`/api/stan/pesanan/${order.id}/status`, {
            method: 'PATCH',
            body: { status },
        })

        const updated = payload.data
        const matchesCurrentFilter = statusFilter.value === 'semua'
            || (statusFilter.value === 'aktif' && !['menunggu pembayaran', 'dibatalkan'].includes(updated.status))
            || updated.status === statusFilter.value

        orders.value = matchesCurrentFilter
            ? orders.value.map(item => Number(item.id) === Number(updated.id) ? updated : item)
            : orders.value.filter(item => Number(item.id) !== Number(updated.id))

        if (selectedOrder.value && Number(selectedOrder.value.id) === Number(updated.id)) {
            selectedOrder.value = updated
        }
        if (status === 'dibatalkan') {
            loadMenus()
        }
        successMessage.value = payload.message || 'Status pesanan berhasil diperbarui.'
    } catch (error) {
        errorMessage.value = error.message || 'Status pesanan gagal diperbarui.'
    } finally {
        confirmAction.value = null
        updatingId.value = null
    }
}

function openWalkInModal() {
    const canTakeaway = ops.value ? ops.value.layanan_takeaway !== false : true
    const canDinein = ops.value ? ops.value.layanan_dinein !== false : true
    walkInForm.value = createWalkInForm()
    if (!canTakeaway && canDinein) {
        walkInForm.value.tipe_order = 'dine-in'
    }
    walkInError.value = ''
    showWalkInModal.value = true
}

function escapeHtml(text) {
    return String(text ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
}

function printOrderReceipt(order) {
    if (!order) return
    const items = itemList(order)
    const rows = items.map(item => {
        const addonHtml = Array.isArray(item.addons) && item.addons.length
            ? item.addons.map(addon => `<div style="font-size:11px;color:#555;">+ ${escapeHtml(addon.nama_grup ? `${addon.nama_grup}: ` : '')}${escapeHtml(addon.nama_opsi)}${Number(addon.harga_tambahan) > 0 ? ` (+${escapeHtml(formatCurrency(addon.harga_tambahan))})` : ''}</div>`).join('')
            : ''
        return `
        <tr>
            <td style="padding:4px 0;">${escapeHtml(item.jumlah)}x ${escapeHtml(itemName(item))}${addonHtml}${item.catatan ? `<div style="font-size:11px;color:#555;">Catatan: ${escapeHtml(item.catatan)}</div>` : ''}</td>
            <td style="padding:4px 0;text-align:right;white-space:nowrap;">${escapeHtml(formatCurrency(itemSubtotal(item)))}</td>
        </tr>
    `
    }).join('')

    const html = `<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Struk ${escapeHtml(order.nomor_antrean || `#${order.id}`)}</title>
<style>
  body { font-family: Arial, sans-serif; width: 300px; margin: 16px auto; color: #111; font-size: 12px; }
  h1 { font-size: 15px; margin: 0 0 4px; text-align: center; }
  .meta { text-align: center; color: #555; font-size: 11px; margin-bottom: 10px; }
  .line { border-top: 1px dashed #999; margin: 8px 0; }
  table { width: 100%; border-collapse: collapse; }
  .total { font-size: 14px; font-weight: bold; display: flex; justify-content: space-between; margin-top: 6px; }
  @media print { body { margin: 0; } }
</style>
</head>
<body>
  <h1>${escapeHtml(props.stan?.nama_stan || 'Foodcourt UNESA')}</h1>
  <div class="meta">${escapeHtml(order.nomor_antrean || `#${order.id}`)} · ${escapeHtml(order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online')}<br>${escapeHtml(formatDateTime(order.created_at))}</div>
  <div class="line"></div>
  <div><strong>Pelanggan:</strong> ${escapeHtml(buyerName(order))}</div>
  <div><strong>Penyajian:</strong> ${escapeHtml(orderLocation(order))}</div>
  <div class="line"></div>
  <table>${rows}</table>
  <div class="line"></div>
  <div class="total"><span>Total</span><span>${escapeHtml(formatCurrency(order.total_harga))}</span></div>
  <script>window.onload = function () { window.print(); };<\/script>
</body>
</html>`

    const popup = window.open('', '_blank', 'width=380,height=600')
    if (popup) {
        popup.document.open()
        popup.document.write(html)
        popup.document.close()
    } else {
        errorMessage.value = 'Jendela cetak diblokir oleh browser. Izinkan pop-up untuk mencetak struk.'
    }
}

function addWalkInItem() {
    walkInForm.value.items.push({ id_menu: '', jumlah: 1, catatan: '', addons: [] })
}

function walkInMenu(item) {
    return menus.value.find(record => Number(record.id) === Number(item.id_menu)) || null
}

function walkInAddonGroups(item) {
    return walkInMenu(item)?.addon_groups || []
}

function onWalkInMenuChange(item) {
    item.addons = []
}

function isWalkInAddonSelected(item, optionId) {
    return (item.addons || []).map(id => Number(id)).includes(Number(optionId))
}

function toggleWalkInAddon(item, group, option) {
    if (option.is_available === false) return
    const optionId = Number(option.id)
    const groupOptionIds = new Set((group.options || []).map(opt => Number(opt.id)))
    const next = new Set((item.addons || []).map(id => Number(id)))

    if (Number(group.max_pilih) === 1) {
        const already = next.has(optionId)
        for (const id of groupOptionIds) next.delete(id)
        if (!already || group.is_required) next.add(optionId)
    } else if (next.has(optionId)) {
        next.delete(optionId)
    } else {
        const countInGroup = (group.options || []).filter(opt => next.has(Number(opt.id))).length
        const max = Number(group.max_pilih || 0)
        if (max > 0 && countInGroup >= max) return
        next.add(optionId)
    }

    item.addons = Array.from(next)
}

function removeWalkInItem(index) {
    if (walkInForm.value.items.length > 1) walkInForm.value.items.splice(index, 1)
}

watch(() => walkInForm.value.tipe_order, value => {
    if (value !== 'dine-in') walkInForm.value.id_meja = ''
})

async function submitWalkIn() {
    walkInError.value = ''
    const selectedRows = walkInForm.value.items.filter(item => item.id_menu)
    const hasInvalidQty = selectedRows.some(item => {
        const qty = Number(item.jumlah)
        return !Number.isInteger(qty) || qty <= 0
    })

    if (hasInvalidQty) {
        walkInError.value = 'Jumlah setiap menu harus berupa bilangan bulat minimal 1.'
        return
    }

    for (const row of selectedRows) {
        const menu = walkInMenu(row)
        const selectedSet = new Set((row.addons || []).map(id => Number(id)))
        for (const group of menu?.addon_groups || []) {
            const count = (group.options || []).filter(opt => selectedSet.has(Number(opt.id))).length
            const minRequired = group.is_required ? Math.max(1, Number(group.min_pilih || 1)) : Number(group.min_pilih || 0)
            if (count < minRequired) {
                walkInError.value = `Menu "${menu.nama_menu}" memerlukan pilihan wajib "${group.nama_grup}".`
                return
            }
        }
    }

    const items = selectedRows
        .map(item => ({
            id_menu: Number(item.id_menu),
            jumlah: Number(item.jumlah),
            catatan: item.catatan.trim() || null,
            addons: Array.isArray(item.addons) && item.addons.length ? item.addons.map(id => Number(id)) : [],
        }))

    if (!items.length) {
        walkInError.value = 'Pilih minimal satu menu dengan jumlah minimal 1.'
        return
    }
    if (walkInForm.value.tipe_order === 'dine-in' && !walkInForm.value.id_meja) {
        walkInError.value = 'Pilih nomor meja untuk pesanan dine-in.'
        return
    }

    savingWalkIn.value = true
    errorMessage.value = ''
    successMessage.value = ''

    try {
        const payload = await stanRequest('/api/stan/pesanan/walk-in', {
            method: 'POST',
            body: {
                tipe_order: walkInForm.value.tipe_order,
                id_meja: walkInForm.value.tipe_order === 'dine-in'
                    ? Number(walkInForm.value.id_meja)
                    : null,
                items,
            },
        })

        showWalkInModal.value = false
        successMessage.value = payload.message || 'Pesanan Walk-In berhasil dicatat.'
        await Promise.all([loadOrders(), loadMenus()])
    } catch (error) {
        walkInError.value = error.message || 'Pesanan Walk-In gagal dicatat.'
    } finally {
        savingWalkIn.value = false
    }
}

function openDetail(order) {
    selectedOrder.value = order
}

let autoRefreshTimer = null

function handleOrdersUpdated() {
    loadOrders({ silent: true })
}

onMounted(() => {
    loadOrders()
    loadMenus()
    loadOperational()
    window.addEventListener('stan:orders-updated', handleOrdersUpdated)
    autoRefreshTimer = window.setInterval(() => {
        if (document.visibilityState === 'visible') loadOrders({ silent: true })
    }, 15000)
})

onBeforeUnmount(() => {
    window.removeEventListener('stan:orders-updated', handleOrdersUpdated)
    window.clearInterval(autoRefreshTimer)
})
</script>

<template>
    <Head title="Pesanan" />

    <div class="w-full min-w-0 space-y-4 sm:space-y-6">
        <!-- HEADER HALAMAN -->
        <section class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PESANAN</h2>
            </div>

            <div class="grid w-full grid-cols-2 gap-2 sm:w-auto sm:shrink-0 sm:flex">
                <button
                    type="button"
                    :disabled="!props.stan || loading"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-[#dce4ee] bg-white px-4 text-sm font-semibold text-[#1e3a5f] transition hover:bg-[#f8fafc] disabled:cursor-not-allowed disabled:opacity-50 sm:h-11"
                    @click="loadOrders"
                >
                    {{ loading ? 'Memuat...' : 'Muat ulang' }}
                </button>
                <button
                    type="button"
                    :disabled="!props.stan || props.stan.status !== 'aktif'"
                    class="inline-flex h-10 items-center justify-center rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50 sm:h-11"
                    @click="openWalkInModal"
                >
                    + Walk-In
                </button>
            </div>
        </section>

        <div v-if="!props.stan" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Akun ini belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan pesanan.
        </div>
        <div v-else-if="props.stan.status !== 'aktif'" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Outlet sedang menunggu aktivasi administrator. Pencatatan pesanan Walk-In akan tersedia setelah stan diaktifkan.
        </div>
        <div v-if="errorMessage" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
            {{ errorMessage }}
        </div>
        <div v-if="successMessage" class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <span>{{ successMessage }}</span>
            <button type="button" aria-label="Tutup pesan" class="shrink-0 text-base leading-none" @click="successMessage = ''">×</button>
        </div>

        <!-- FILTER RINGKAS: VERTIKAL DI MOBILE, 3 KOLOM DI DESKTOP -->
        <section class="w-full min-w-0 space-y-3 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-4">
            <div>
                <label for="pesanan-search" class="mb-1.5 block text-sm font-medium text-[#64748b]">Cari pesanan</label>
                <input
                    id="pesanan-search"
                    v-model="search"
                    type="search"
                    autocomplete="off"
                    placeholder="Cari antrean, nama pembeli, atau kode transaksi..."
                    class="h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 text-sm text-[#111827] outline-none transition placeholder:text-[#94a3b8] focus:border-[#0b3c6f] focus:bg-white"
                >
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div class="min-w-0">
                    <label class="mb-1.5 block text-sm font-medium text-[#64748b]">Status pesanan</label>
                    <SelectMenu v-model="statusFilter" :options="statusOptions" placeholder="Pilih status" @change="loadOrders" />
                </div>

                <div class="min-w-0">
                    <label class="mb-1.5 block text-sm font-medium text-[#64748b]">Tipe pesanan</label>
                    <SelectMenu v-model="typeFilter" :options="typeOptions" placeholder="Pilih tipe" @change="loadOrders" />
                </div>

                <div class="min-w-0">
                    <label class="mb-1.5 block text-sm font-medium text-[#64748b]">Periode</label>
                    <SelectMenu v-model="periodFilter" :options="periodOptions" placeholder="Pilih periode" @change="handlePeriodChange" />
                </div>
            </div>

            <div v-if="showCustomDate" class="flex min-w-0 flex-wrap items-center gap-2 border-t border-[#eef2f6] pt-3">
                <input
                    v-model="customDate"
                    type="date"
                    aria-label="Pilih tanggal pesanan"
                    class="h-10 min-w-0 flex-1 rounded-lg border border-[#dce4ee] bg-white px-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]"
                    @change="handleCustomDateChange"
                >
                <button type="button" class="h-10 shrink-0 rounded-lg border border-[#dce4ee] px-4 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#f8fafc]" @click="resetFilters">
                    Reset filter
                </button>
            </div>
        </section>

        <!-- DAFTAR PESANAN -->
        <section class="w-full min-w-0 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">Daftar pesanan</h3>
                    <p class="mt-0.5 text-xs text-[#64748b]">{{ filteredOrders.length }} pesanan ditemukan</p>
                </div>
                <span v-if="loading" class="text-xs font-medium text-[#64748b]">Memuat data...</span>
            </div>

            <div v-if="loading && !filteredOrders.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-12 text-center">
                <p class="text-sm font-semibold text-[#334155]">Memuat pesanan...</p>
                <p class="mt-1 text-xs text-[#64748b]">Data pesanan sedang diambil.</p>
            </div>

            <div v-else-if="filteredOrders.length" class="grid w-full min-w-0 grid-cols-1 gap-3">
                <article v-for="order in filteredOrders" :key="order.id" class="w-full min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm transition-shadow hover:shadow-md sm:p-5">
                    <div class="flex min-w-0 items-start justify-between gap-3 border-b border-[#eef2f6] pb-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <h3 class="text-sm font-bold text-[#111827]">{{ order.nomor_antrean || `#${order.id}` }}</h3>
                                <span class="rounded-full bg-[#f1f5f9] px-2 py-0.5 text-xs font-semibold text-[#334155]">
                                    {{ order.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}
                                </span>
                                <span class="rounded-full bg-[#edf3fa] px-2 py-0.5 text-xs font-semibold text-[#0b3c6f]">
                                    {{ orderLocation(order) }}
                                </span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset" :class="orderStatusClass(order.status)">
                                    {{ orderStatusLabel(order.status) }}
                                </span>
                            </div>
                            <p class="mt-1 truncate text-xs text-[#64748b]">
                                {{ buyerName(order) }} · {{ formatDateTime(order.created_at) }}
                            </p>
                        </div>
                        <p class="shrink-0 whitespace-nowrap text-sm font-bold text-[#0b3c6f]">
                            {{ formatCurrency(order.total_harga) }}
                        </p>
                    </div>

                    <div class="mt-3 space-y-2">
                        <div v-for="item in itemList(order).slice(0, 3)" :key="item.id" class="space-y-1 text-sm">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <span class="min-w-0 truncate text-[#1e293b]"><strong class="text-[#0b3c6f]">{{ item.jumlah }}×</strong> {{ item.nama_menu || item.menu?.nama_menu || 'Menu' }}</span>
                                <span class="shrink-0 text-[#64748b]">{{ formatCurrency(itemSubtotal(item)) }}</span>
                            </div>
                            <ul v-if="item.addons?.length" class="space-y-0.5 pl-3 text-xs text-[#475569]">
                                <li v-for="(addon, idx) in item.addons" :key="idx">
                                    + {{ addon.nama_grup ? `${addon.nama_grup}: ` : '' }}{{ addon.nama_opsi }}
                                    <span v-if="Number(addon.harga_tambahan) > 0" class="text-[#0b3c6f]">(+{{ formatCurrency(addon.harga_tambahan) }})</span>
                                </li>
                            </ul>
                            <p v-if="item.catatan" class="line-clamp-2 rounded bg-amber-50 px-2 py-1 text-xs font-medium text-amber-800">
                                Catatan: {{ item.catatan }}
                            </p>
                        </div>
                        <p v-if="itemList(order).length > 3" class="text-xs font-medium text-[#0b3c6f]">+{{ itemList(order).length - 3 }} item lainnya</p>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#eef2f6] pt-3">
                        <button type="button" class="h-9 rounded-lg border border-[#dce4ee] px-3.5 text-xs font-semibold text-[#1e3a5f] transition hover:bg-[#f8fafc] sm:px-4" @click="openDetail(order)">
                            Detail pesanan
                        </button>

                        <div v-if="order.status === 'sedang diproses' || order.status === 'siap diambil'" class="flex flex-wrap items-center gap-2">
                            <template v-if="order.status === 'sedang diproses'">
                                <div v-if="isConfirming(order, 'dibatalkan')" class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        :disabled="Number(updatingId) === Number(order.id)"
                                        class="h-9 rounded-lg bg-rose-600 px-3 text-xs font-semibold text-white transition hover:bg-rose-700 disabled:opacity-50"
                                        @click="updateOrderStatus(order, 'dibatalkan')"
                                    >
                                        {{ Number(updatingId) === Number(order.id) ? 'Membatalkan...' : 'Ya, batalkan' }}
                                    </button>
                                    <button type="button" class="h-9 rounded-lg border border-[#dce4ee] px-2.5 text-xs font-semibold text-[#475569]" @click="cancelConfirmAction">
                                        Batal
                                    </button>
                                </div>
                                <button
                                    v-else
                                    type="button"
                                    :disabled="Number(updatingId) === Number(order.id)"
                                    class="h-9 rounded-lg border border-rose-200 px-3 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50"
                                    @click="requestOrderStatus(order, 'dibatalkan')"
                                >
                                    Batalkan
                                </button>
                            </template>

                            <template v-if="isConfirming(order, order.status === 'siap diambil' ? 'selesai' : 'siap diambil')">
                                <button
                                    type="button"
                                    :disabled="Number(updatingId) === Number(order.id)"
                                    class="h-9 rounded-lg px-3.5 text-xs font-semibold text-white transition disabled:opacity-50"
                                    :class="order.status === 'siap diambil' ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-[#0b3c6f] hover:bg-[#164d80]'"
                                    @click="updateOrderStatus(order, order.status === 'siap diambil' ? 'selesai' : 'siap diambil')"
                                >
                                    {{ Number(updatingId) === Number(order.id) ? 'Memproses...' : 'Yakin?' }}
                                </button>
                                <button type="button" class="h-9 rounded-lg border border-[#dce4ee] px-2.5 text-xs font-semibold text-[#475569]" @click="cancelConfirmAction">
                                    Batal
                                </button>
                            </template>
                            <button
                                v-else
                                type="button"
                                :disabled="Number(updatingId) === Number(order.id)"
                                class="h-9 rounded-lg px-3.5 text-xs font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-50 sm:px-4"
                                :class="order.status === 'siap diambil' ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-[#0b3c6f] hover:bg-[#164d80]'"
                                @click="requestOrderStatus(order, order.status === 'siap diambil' ? 'selesai' : 'siap diambil')"
                            >
                                {{ order.status === 'siap diambil' ? 'Selesaikan' : 'Siap diambil' }}
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="rounded-xl border border-[#dce4ee] bg-white px-4 py-10 text-center shadow-sm">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#edf3fa] text-xl text-[#0b3c6f]">⌕</div>
                <p class="mt-3 text-sm font-semibold text-[#111827]">Tidak ada pesanan ditemukan</p>
                <p class="mt-1 text-xs text-[#64748b]">Coba ubah kata kunci atau pilihan filter pesanan.</p>
                <button type="button" class="mt-4 h-9 rounded-lg border border-[#dce4ee] px-4 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#f8fafc]" @click="resetFilters">
                    Reset filter
                </button>
            </div>
        </section>

        <!-- MODAL DETAIL PESANAN -->
        <div v-if="selectedOrder" class="fixed inset-0 z-[90] flex items-end justify-center bg-[#0f172a]/55 sm:items-center sm:p-5" @click.self="selectedOrder = null">
            <section class="flex max-h-[94dvh] w-full flex-col overflow-hidden rounded-t-[22px] bg-white shadow-2xl sm:max-h-[90dvh] sm:max-w-2xl sm:rounded-2xl">
                <header class="flex shrink-0 items-center justify-between gap-3 border-b border-[#e8edf3] px-4 py-4 sm:px-6">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#64748b]">Rincian transaksi</p>
                        <h2 class="mt-1 truncate text-lg font-bold text-[#111827]">{{ selectedOrder.nomor_antrean || `Pesanan #${selectedOrder.id}` }}</h2>
                    </div>
                    <button type="button" aria-label="Tutup detail pesanan" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#f1f5f9] text-lg text-[#475569] transition hover:bg-[#e2e8f0]" @click="selectedOrder = null">×</button>
                </header>

                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto overscroll-contain p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset" :class="orderStatusClass(selectedOrder.status)">{{ orderStatusLabel(selectedOrder.status) }}</span>
                        <span class="text-xs text-[#64748b]">{{ formatDateTime(selectedOrder.created_at) }}</span>
                    </div>

                    <section class="rounded-xl border border-[#e5eaf1] bg-[#f8fafc] p-4">
                        <h3 class="mb-3 text-sm font-bold text-[#111827]">Informasi pesanan</h3>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div><p class="text-xs text-[#64748b]">Nama pelanggan</p><p class="mt-1 break-words text-sm font-semibold text-[#1e293b]">{{ buyerName(selectedOrder) }}</p></div>
                            <div><p class="text-xs text-[#64748b]">Tipe pesanan</p><p class="mt-1 text-sm font-semibold text-[#1e293b]">{{ selectedOrder.tipe_pesanan === 'walk-in' ? 'Walk-In' : 'Online' }}</p></div>
                            <div><p class="text-xs text-[#64748b]">Metode penyajian</p><p class="mt-1 text-sm font-semibold text-[#1e293b]">{{ orderLocation(selectedOrder) }}</p></div>
                            <div><p class="text-xs text-[#64748b]">Kode transaksi</p><p class="mt-1 break-all text-sm font-semibold text-[#1e293b]">{{ selectedOrder.transaksi?.kode_transaksi || 'Transaksi Walk-In' }}</p></div>
                        </div>
                    </section>

                    <section>
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-[#111827]">Detail menu</h3>
                            <span class="text-xs text-[#64748b]">{{ detailItems.length }} item</span>
                        </div>

                        <div v-if="detailItems.length" class="space-y-3">
                            <article v-for="item in detailItems" :key="item.id" class="rounded-xl border border-[#e5eaf1] bg-white p-3 sm:p-4">
                                <div class="flex min-w-0 gap-3">
                                    <div class="h-[76px] w-[76px] shrink-0 overflow-hidden rounded-lg bg-[#f1f5f9] sm:h-24 sm:w-24">
                                        <img v-if="itemImage(item)" :src="itemImage(item)" :alt="itemName(item)" class="h-full w-full object-cover">
                                        <div v-else class="flex h-full w-full items-center justify-center text-2xl text-[#94a3b8]">🍽️</div>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="inline-flex max-w-full rounded-full bg-[#edf3fa] px-2 py-1 text-xs font-semibold capitalize text-[#0b3c6f]">{{ itemCategory(item) }}</span>
                                        <h4 class="mt-1.5 break-words text-sm font-bold text-[#111827]">{{ itemName(item) }}</h4>
                                        <p class="mt-1 text-xs text-[#64748b]">{{ formatCurrency(item.harga) }} / item</p>
                                        <p v-if="itemDescription(item)" class="mt-2 text-xs leading-5 text-[#64748b]">{{ itemDescription(item) }}</p>
                                        <p v-else class="mt-2 text-xs italic text-[#94a3b8]">Deskripsi belum ditambahkan pada menu.</p>
                                    </div>
                                </div>
                                <div class="mt-3 flex items-center justify-between border-t border-[#eef2f6] pt-3">
                                    <span class="rounded-lg bg-[#f1f5f9] px-3 py-1.5 text-xs font-semibold text-[#334155]">{{ formatNumber(item.jumlah) }} ×</span>
                                    <span class="text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(itemSubtotal(item)) }}</span>
                                </div>
                                <div v-if="item.addons?.length" class="mt-3 rounded-lg border border-[#dce4ee] bg-[#fafbfd] px-3 py-2.5">
                                    <p class="text-xs font-bold uppercase tracking-wide text-[#0b3c6f]">Add-on pilihan</p>
                                    <ul class="mt-1 space-y-0.5 text-xs text-[#334155]">
                                        <li v-for="(addon, idx) in item.addons" :key="idx" class="flex items-center justify-between gap-2">
                                            <span>+ {{ addon.nama_grup ? `${addon.nama_grup}: ` : '' }}{{ addon.nama_opsi }}</span>
                                            <span class="font-semibold text-[#0b3c6f]">{{ Number(addon.harga_tambahan) > 0 ? `+${formatCurrency(addon.harga_tambahan)}` : 'Gratis' }}</span>
                                        </li>
                                    </ul>
                                </div>
                                <div v-if="item.catatan" class="mt-3 rounded-lg bg-amber-50 px-3 py-2.5">
                                    <p class="text-xs font-bold uppercase tracking-wide text-amber-800">Catatan pesanan</p>
                                    <p class="mt-1 break-words text-xs leading-5 text-amber-900">{{ item.catatan }}</p>
                                </div>
                            </article>
                        </div>
                        <div v-else class="rounded-xl border border-dashed border-[#dce4ee] px-4 py-8 text-center text-xs text-[#64748b]">Rincian menu tidak tersedia.</div>
                    </section>

                    <section class="rounded-xl border border-[#e5eaf1] p-4">
                        <h3 class="mb-3 text-sm font-bold text-[#111827]">Informasi pembayaran</h3>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs text-[#64748b]">Status pembayaran</span>
                            <span class="text-right text-xs font-semibold capitalize text-[#334155]">{{ paymentLabel(selectedOrder) }}</span>
                        </div>
                        <div v-if="selectedOrder.transaksi?.paid_at" class="mt-3 flex items-center justify-between gap-3">
                            <span class="text-xs text-[#64748b]">Waktu pembayaran</span>
                            <span class="text-right text-xs font-medium text-[#334155]">{{ formatDateTime(selectedOrder.transaksi.paid_at) }}</span>
                        </div>
                    </section>

                    <section class="rounded-xl bg-[#edf3fa] p-4">
                        <div class="flex items-center justify-between gap-3 text-xs text-[#475569]">
                            <span>Total rincian item</span>
                            <span class="font-semibold">{{ formatCurrency(detailItemsTotal) }}</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-3 border-t border-[#d5e1ef] pt-3">
                            <span class="text-sm font-bold text-[#1e3a5f]">Total pesanan</span>
                            <span class="text-lg font-extrabold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</span>
                        </div>
                    </section>
                </div>

                <footer class="grid shrink-0 grid-cols-2 gap-2 border-t border-[#e8edf3] bg-white p-4 sm:px-6">
                    <button type="button" class="h-11 rounded-lg border border-[#dce4ee] text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#f8fafc]" @click="printOrderReceipt(selectedOrder)">Cetak struk</button>
                    <button type="button" class="h-11 rounded-lg bg-[#0b3c6f] text-sm font-semibold text-white transition hover:bg-[#164d80]" @click="selectedOrder = null">Tutup detail</button>
                </footer>
            </section>
        </div>

        <!-- MODAL PESANAN WALK-IN -->
        <div v-if="showWalkInModal" class="fixed inset-0 z-[80] flex items-end justify-center bg-[#0f172a]/50 sm:items-center sm:p-4" @click.self="!savingWalkIn && (showWalkInModal = false)">
            <section class="flex max-h-[94dvh] w-full flex-col overflow-hidden rounded-t-[22px] bg-white shadow-2xl sm:max-w-lg sm:rounded-2xl">
                <header class="flex shrink-0 items-center justify-between border-b border-[#eef2f6] px-4 py-4 sm:px-6">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Catat pesanan Walk-In</h2>
                        <p class="mt-0.5 text-xs text-[#64748b]">Masukkan menu dan jumlah pesanan pelanggan.</p>
                    </div>
                    <button type="button" :disabled="savingWalkIn" aria-label="Tutup formulir" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#f1f5f9] text-lg text-[#475569] disabled:opacity-50" @click="showWalkInModal = false">×</button>
                </header>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
                    <p v-if="ops && ops.is_currently_open === false" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Outlet sedang di luar jam buka atau ditutup sementara. Pesanan Walk-In hanya dapat dicatat saat outlet buka.
                    </p>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-[#334155]">Tipe pesanan</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" :disabled="ops && ops.layanan_takeaway === false" class="h-10 rounded-lg border text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-45" :class="walkInForm.tipe_order === 'take-away' ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#475569]'" @click="walkInForm.tipe_order = 'take-away'">Take-Away</button>
                            <button type="button" :disabled="ops && ops.layanan_dinein === false" class="h-10 rounded-lg border text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-45" :class="walkInForm.tipe_order === 'dine-in' ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#475569]'" @click="walkInForm.tipe_order = 'dine-in'">Dine-In</button>
                        </div>
                    </div>

                    <div v-if="walkInForm.tipe_order === 'dine-in'">
                        <label class="mb-1.5 block text-sm font-medium text-[#334155]">Nomor meja</label>
                        <SelectMenu v-model="walkInForm.id_meja" :options="tableOptions" placeholder="Pilih nomor meja..." />
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-sm font-medium text-[#334155]">Daftar menu</label>
                            <button type="button" class="text-xs font-semibold text-[#0b3c6f] hover:underline" @click="addWalkInItem">+ Tambah item</button>
                        </div>

                        <div v-for="(item, index) in walkInForm.items" :key="index" class="space-y-2 rounded-xl border border-[#dce4ee] bg-[#f8fafc] p-3">
                            <div class="flex min-w-0 gap-2">
                                <div class="min-w-0 flex-1"><SelectMenu v-model="item.id_menu" :options="menuOptions" placeholder="Pilih menu..." :menu-width="'auto'" @update:model-value="onWalkInMenuChange(item)" /></div>
                                <input v-model.number="item.jumlah" type="number" min="1" step="1" inputmode="numeric" aria-label="Jumlah menu" class="h-10 w-[68px] shrink-0 rounded-lg border border-[#dce4ee] bg-white px-2 text-center text-sm outline-none focus:border-[#0b3c6f]">
                                <button v-if="walkInForm.items.length > 1" type="button" aria-label="Hapus item" class="h-10 w-8 shrink-0 rounded-lg text-sm font-bold text-rose-600 hover:bg-rose-50" @click="removeWalkInItem(index)">×</button>
                            </div>
                            <div v-if="walkInAddonGroups(item).length" class="space-y-2 rounded-lg border border-[#e5eaf1] bg-white p-2.5">
                                <div v-for="group in walkInAddonGroups(item)" :key="group.id" class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-[#111827]">{{ group.nama_grup }}</span>
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold" :class="group.is_required ? 'bg-[#edf3fa] text-[#0b3c6f]' : 'bg-slate-100 text-[#64748b]'">
                                            {{ group.is_required ? 'Wajib' : 'Opsional' }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            v-for="option in group.options || []"
                                            :key="option.id"
                                            type="button"
                                            :disabled="option.is_available === false"
                                            class="rounded-lg border px-2.5 py-1 text-xs font-medium transition disabled:cursor-not-allowed disabled:opacity-45"
                                            :class="isWalkInAddonSelected(item, option.id)
                                                ? 'border-[#0b3c6f] bg-[#edf3fa] font-semibold text-[#0b3c6f]'
                                                : 'border-[#dce4ee] bg-white text-[#334155] hover:bg-[#f8fafc]'"
                                            @click="toggleWalkInAddon(item, group, option)"
                                        >
                                            {{ option.nama_opsi }}<template v-if="Number(option.harga_tambahan || 0) > 0"> (+{{ formatCurrency(option.harga_tambahan) }})</template>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <input v-model="item.catatan" type="text" placeholder="Catatan khusus (opsional)" class="h-9 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm outline-none focus:border-[#0b3c6f]">
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-xl bg-[#edf3fa] px-4 py-3">
                        <span class="text-sm font-semibold text-[#1e3a5f]">Total pesanan</span>
                        <span class="text-base font-bold text-[#0b3c6f]">{{ formatCurrency(walkInTotal) }}</span>
                    </div>
                    <p v-if="walkInError" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-700" role="alert">{{ walkInError }}</p>
                </div>

                <footer class="grid shrink-0 grid-cols-2 gap-2 border-t border-[#eef2f6] bg-white p-4 sm:px-6">
                    <button type="button" :disabled="savingWalkIn" class="h-11 rounded-lg border border-[#dce4ee] text-sm font-semibold text-[#475569] transition hover:bg-[#f8fafc] disabled:opacity-50" @click="showWalkInModal = false">Batal</button>
                    <button type="button" :disabled="savingWalkIn" class="h-11 rounded-lg bg-[#0b3c6f] text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50" @click="submitWalkIn">{{ savingWalkIn ? 'Menyimpan...' : 'Simpan pesanan' }}</button>
                </footer>
            </section>
        </div>
    </div>
</template>
