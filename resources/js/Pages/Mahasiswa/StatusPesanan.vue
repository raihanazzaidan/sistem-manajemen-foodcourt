<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import { mahasiswaStore, formatRupiah } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    kode: { type: String, default: '' },
    transaksi: { type: Object, default: null },
})

const page = usePage()
const order = ref(props.transaksi || null)
const loading = ref(!props.transaksi)
const refundOpen = ref(false)
const refundReason = ref('')
const refundStanId = ref('')
const submittingRefund = ref(false)
const refundError = ref('')
const refundSuccess = ref('')
const cancellingOrder = ref(false)
const confirmCancelOrder = ref(false)
const cancelOrderError = ref('')
let pollTimer = null

const code = computed(() => {
    if (props.kode) return props.kode
    if (order.value?.kode_transaksi) return order.value.kode_transaksi
    const path = page.url.split('?')[0].replace(/\/+$/, '')
    const match = path.match(/^\/mahasiswa\/status-pesanan\/([^/]+)$/)
    return match ? decodeURIComponent(match[1]) : ''
})

const stages = [
    { label: 'Pesanan dibuat', description: 'Pesanan diterima dalam sistem.' },
    { label: 'Pembayaran berhasil', description: 'Pembayaran telah dikonfirmasi.' },
    { label: 'Sedang disiapkan', description: 'Tenant sedang menyiapkan pesananmu.' },
    { label: 'Siap diambil', description: 'Pesanan siap diambil di tenant.' },
    { label: 'Selesai', description: 'Selamat menikmati pesananmu.' },
]

function stageForPesanan(pesanan) {
    if (pesanan.status === 'selesai') return 4
    if (pesanan.status === 'siap diambil') return 3
    if (pesanan.status === 'sedang diproses') return 2
    if (order.value?.status_pembayaran === 'paid') return 1
    return 0
}

const hasActiveOrders = computed(() =>
    (order.value?.pesanans || []).some(item => !['selesai', 'dibatalkan'].includes(item.status))
)

const activeRefund = computed(() =>
    (order.value?.refunds || []).find(item => ['pending', 'approved', 'processed'].includes(item.status)) || null
)

const rejectedRefund = computed(() =>
    !activeRefund.value
        ? (order.value?.refunds || []).find(item => item.status === 'rejected') || null
        : null
)

const refundStanOptions = computed(() =>
    (order.value?.pesanans || [])
        .filter(pesanan => !['siap diambil', 'selesai', 'dibatalkan'].includes(pesanan.status))
        .map(pesanan => ({
            id: pesanan.id_stan,
            nama: pesanan.stan?.nama_stan || `Stan #${pesanan.id_stan}`,
        }))
)

const canRequestRefund = computed(() =>
    order.value?.status_pembayaran === 'paid' && !activeRefund.value && refundStanOptions.value.length > 0
)

function refundStatusLabel(status) {
    return {
        pending: 'Menunggu persetujuan admin',
        approved: 'Disetujui',
        processed: 'Dana dikembalikan',
        rejected: 'Ditolak',
    }[status] || status
}

function paymentStatusLabel(status) {
    return {
        paid: 'Pembayaran berhasil',
        pending: 'Menunggu pembayaran',
        expired: 'Kedaluwarsa',
        refunded: 'Dana dikembalikan',
        cancelled: 'Dibatalkan',
        failed: 'Gagal',
    }[status] || 'Dibatalkan'
}

watch(
    refundStanOptions,
    (options) => {
        if (!options.length) {
            refundStanId.value = ''
            return
        }
        if (!options.some(option => String(option.id) === String(refundStanId.value))) {
            refundStanId.value = String(options[0].id)
        }
    },
    { immediate: true }
)

function startPolling() {
    stopPolling()
    if (code.value && hasActiveOrders.value) {
        pollTimer = window.setInterval(() => {
            if (hasActiveOrders.value) {
                refreshOrder()
            } else {
                stopPolling()
            }
        }, 10000)
    }
}

watch(
    () => props.transaksi,
    (next) => {
        order.value = next || null
        loading.value = false
        refundOpen.value = false
        confirmCancelOrder.value = false
        refundError.value = ''
        refundSuccess.value = ''
        cancelOrderError.value = ''
        startPolling()
    }
)

async function submitRefund() {
    if (!order.value?.kode_transaksi || submittingRefund.value) return
    if (!refundReason.value.trim()) {
        refundError.value = 'Tuliskan alasan pengajuan refund.'
        return
    }

    submittingRefund.value = true
    refundError.value = ''
    refundSuccess.value = ''

    try {
        const selectedStan = refundStanId.value || refundStanOptions.value[0]?.id || null
        const payload = await mahasiswaStore.requestRefund(
            order.value.kode_transaksi,
            refundReason.value.trim(),
            selectedStan
        )
        refundSuccess.value = payload.message || 'Permintaan refund berhasil dikirim.'
        refundReason.value = ''
        refundStanId.value = ''
        refundOpen.value = false
        await refreshOrder()
    } catch (error) {
        refundError.value = error.message || 'Gagal mengajukan refund.'
    } finally {
        submittingRefund.value = false
    }
}

function stopPolling() {
    if (pollTimer !== null) {
        window.clearInterval(pollTimer)
        pollTimer = null
    }
}

function pesananBadgeClass(status) {
    if (status === 'dibatalkan') return 'bg-rose-50 text-rose-700'
    if (status === 'selesai') return 'bg-emerald-50 text-emerald-700'
    return 'bg-[#edf3fa] text-[#0b3c6f]'
}

async function cancelPendingOrder() {
    if (!order.value?.kode_transaksi || cancellingOrder.value) return
    cancellingOrder.value = true
    cancelOrderError.value = ''

    try {
        const updated = await mahasiswaStore.cancelTransaction(order.value.kode_transaksi)
        stopPolling()
        confirmCancelOrder.value = false
        if (updated) {
            order.value = updated
        }
    } catch (error) {
        cancelOrderError.value = error.message || 'Gagal membatalkan pesanan.'
    } finally {
        cancellingOrder.value = false
    }
}

async function refreshOrder() {
    if (!code.value) {
        loading.value = false
        return
    }
    try {
        if (order.value?.status_pembayaran === 'pending') {
            const statusPayload = await mahasiswaStore.checkPaymentStatus(code.value)
            if (statusPayload?.transaksi) {
                order.value = statusPayload.transaksi
            }
        } else {
            order.value = await mahasiswaStore.fetchTransaction(code.value)
        }
        if (!hasActiveOrders.value) {
            stopPolling()
        }
    } catch {
        // Pertahankan state terakhir jika polling gagal sementara.
    } finally {
        loading.value = false
    }
}

onMounted(async () => {
    if (code.value && !order.value) {
        await refreshOrder()
    } else {
        loading.value = false
    }

    startPolling()
})

onBeforeUnmount(() => {
    stopPolling()
})
</script>

<template>
    <Head title="Status Pesanan · Foodcourt UNESA"/>

    <div class="w-full min-w-0 space-y-6">

        <!-- HEADER HALAMAN -->
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">STATUS PESANAN</h1>
        </header>

        <!-- LOADING -->
        <section v-if="loading" class="rounded-2xl border border-[#dce4ee] bg-white px-5 py-16 text-center text-sm text-[#66758a] shadow-sm">
            Memuat status pesanan...
        </section>

        <div v-else-if="order" class="space-y-4 sm:space-y-5">

            <!-- RINGKASAN TRANSAKSI -->
            <section class="overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="grid grid-cols-1 gap-4 p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_auto_auto] lg:items-center lg:gap-6">

                    <!-- KODE TRANSAKSI -->
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#edf3fa] text-[#0b3c6f]">
                            <MahasiswaIcon name="receipt" :size="21"/>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-[#66758a]">Kode transaksi</p>
                            <h2 class="mt-1 break-all text-base font-bold text-[#111827]">{{ order.kode_transaksi }}</h2>
                        </div>
                    </div>

                    <!-- TOTAL PEMBAYARAN -->
                    <div class="border-t border-[#edf1f6] pt-3 lg:border-l lg:border-t-0 lg:py-1 lg:pl-6 lg:pt-1">
                        <p class="text-xs text-[#66758a]">Total pembayaran</p>
                        <p class="mt-1 text-xl font-extrabold text-[#0b3c6f]">{{ formatRupiah(order.total_bayar) }}</p>
                    </div>

                    <!-- STATUS TRANSAKSI -->
                    <div class="flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-3 lg:border-l lg:border-t-0 lg:py-1 lg:pl-6 lg:pt-1">
                        <div>
                            <p class="text-xs font-medium text-[#66758a]">Status transaksi</p>
                            <span class="mt-1.5 inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold" :class="order.status_pembayaran === 'paid' ? 'bg-emerald-50 text-emerald-700' : order.status_pembayaran === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'">
                                <span class="h-1.5 w-1.5 rounded-full" :class="order.status_pembayaran === 'paid' ? 'bg-emerald-500' : order.status_pembayaran === 'pending' ? 'bg-amber-500' : 'bg-rose-500'"></span>
                                {{ paymentStatusLabel(order.status_pembayaran) }}
                            </span>
                        </div>
                        <span class="text-right text-xs text-[#66758a]">
                            {{ (order.pesanans || []).reduce((total, pesanan) => total + (pesanan.menu_pesanans || []).reduce((sum, item) => sum + Number(item.jumlah || 0), 0), 0) }} item
                        </span>
                    </div>
                </div>

                <!-- MENUNGGU PEMBAYARAN -->
                <div v-if="order.status_pembayaran === 'pending'" class="border-t border-amber-200 bg-amber-50/80 px-4 py-3 sm:px-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-2.5">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                <MahasiswaIcon name="clock" :size="16"/>
                            </span>
                            <div>
                                <p class="text-sm font-bold text-amber-900">Menunggu pembayaran QRIS</p>
                                <p class="mt-0.5 text-xs leading-5 text-amber-800">Selesaikan pembayaran agar tenant dapat mulai memproses pesananmu.</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-3">
                            <button v-if="!confirmCancelOrder" type="button" class="text-xs font-semibold text-rose-600 transition hover:underline" @click="confirmCancelOrder = true">
                                Batalkan pesanan
                            </button>
                            <Link :href="`/mahasiswa/pembayaran?order=${encodeURIComponent(order.kode_transaksi)}`" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80]">
                                Bayar sekarang <MahasiswaIcon name="chevron-right" :size="15"/>
                            </Link>
                        </div>
                    </div>

                    <!-- KONFIRMASI PEMBATALAN -->
                    <div v-if="confirmCancelOrder" class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-amber-200 pt-3">
                        <p class="text-xs font-semibold text-rose-800">Batalkan pesanan dan kembalikan stok menu?</p>
                        <div class="flex items-center gap-2">
                            <button type="button" class="h-8 rounded-lg bg-rose-600 px-3.5 text-xs font-bold text-white transition hover:bg-rose-700 disabled:opacity-50" :disabled="cancellingOrder" @click="cancelPendingOrder">
                                {{ cancellingOrder ? 'Membatalkan...' : 'Ya, batalkan' }}
                            </button>
                            <button type="button" class="h-8 rounded-lg border border-amber-300 bg-white px-3.5 text-xs font-semibold text-[#475569]" :disabled="cancellingOrder" @click="confirmCancelOrder = false">
                                Kembali
                            </button>
                        </div>
                    </div>
                    <p v-if="cancelOrderError" class="mt-2 text-xs font-medium text-rose-700">{{ cancelOrderError }}</p>
                </div>

                <div v-else-if="order.status_pembayaran === 'paid'" class="flex flex-wrap items-center justify-between gap-3 border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-3 sm:px-5">
                    <p class="text-xs text-[#66758a]">Pembayaran telah terkonfirmasi. Anda dapat melihat atau mencetak bukti transaksi.</p>
                    <a
                        :href="`/mahasiswa/struk/${encodeURIComponent(order.kode_transaksi)}`"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-[#dce4ee] bg-white px-3.5 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                    >
                        <MahasiswaIcon name="receipt" :size="14"/>
                        Lihat / Cetak Struk
                    </a>
                </div>

                <!-- EXPIRED / CANCELLED / REFUNDED -->
                <div v-else-if="['expired', 'cancelled', 'failed', 'refunded'].includes(order.status_pembayaran)" class="flex flex-wrap items-center justify-between gap-3 border-t border-rose-200 bg-rose-50 px-4 py-3 sm:px-5">
                    <div>
                        <p class="text-sm font-bold text-rose-800">{{ order.status_pembayaran === 'expired' ? 'Pembayaran kedaluwarsa' : order.status_pembayaran === 'refunded' ? 'Dana dikembalikan' : 'Transaksi dibatalkan' }}</p>
                        <p class="mt-1 text-xs leading-5 text-rose-700">{{ order.status_pembayaran === 'refunded' ? 'Pengembalian dana untuk transaksi ini telah diproses.' : 'Pesanan telah dibatalkan dan stok menu dikembalikan.' }}</p>
                    </div>
                    <Link href="/mahasiswa/menu" class="text-sm font-bold text-[#0b3c6f] hover:underline">Pesan ulang di menu →</Link>
                </div>

                <!-- STATUS REFUND -->
                <div v-if="activeRefund" class="border-t border-blue-200 bg-blue-50 px-4 py-3 text-xs text-blue-800 sm:px-5">
                    <span class="font-bold">Status Refund: {{ refundStatusLabel(activeRefund.status) }}</span>
                    <span v-if="activeRefund.alasan"> · {{ activeRefund.alasan }}</span>
                </div>
                <div v-else-if="rejectedRefund" class="border-t border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 sm:px-5">
                    <span class="font-bold">Pengajuan refund sebelumnya ditolak.</span>
                    <span v-if="rejectedRefund.alasan_penolakan"> {{ rejectedRefund.alasan_penolakan }}</span>
                </div>

                <p v-if="refundSuccess" class="border-t border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-700 sm:px-5">{{ refundSuccess }}</p>
            </section>

            <!-- PROGRES DAN DETAIL PESANAN -->
            <section v-if="(order.pesanans || []).length" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Perkembangan pesanan</h2>
                    </div>
                    <span class="rounded-full border border-[#dce4ee] bg-white px-3 py-1.5 text-xs font-semibold text-[#475569]">
                        {{ order.pesanans.length }} tenant
                    </span>
                </div>

                <div v-for="pesanan in order.pesanans" :key="pesanan.id" class="grid min-w-0 grid-cols-1 items-stretch gap-4 lg:grid-cols-2">

                    <!-- PANEL PROGRES -->
                    <section class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">
                        <div class="flex items-center gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                                <MahasiswaIcon name="clock" :size="19"/>
                            </span>
                            <div>
                                <h3 class="text-base font-bold text-[#111827]">Progres pesanan</h3>
                                <p class="mt-0.5 text-xs text-[#66758a]">Tahapan pemrosesan pesananmu.</p>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col justify-center p-4 sm:p-5">
                            <div v-if="pesanan.status === 'dibatalkan'" class="rounded-xl border border-rose-200 bg-rose-50 p-4 sm:p-5">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                                        <MahasiswaIcon name="close" :size="19"/>
                                    </span>
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-extrabold text-rose-800">Pesanan dibatalkan</h4>
                                        <p class="mt-1 text-xs leading-5 text-rose-700">
                                            {{ order.status_pembayaran === 'expired'
                                                ? 'Batas waktu pembayaran QRIS telah habis. Pesanan dibatalkan otomatis dan stok menu telah dikembalikan.'
                                                : 'Pesanan ini telah dibatalkan. Silakan buat pesanan baru jika masih ingin memesan.' }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="space-y-0">
                                <article v-for="(stage, index) in stages" :key="stage.label" class="relative flex gap-3 pb-5 last:pb-0">
                                    <div class="relative flex w-7 shrink-0 justify-center">
                                        <span class="z-10 flex h-7 w-7 items-center justify-center rounded-full" :class="index <= stageForPesanan(pesanan) ? 'bg-[#0b3c6f] text-white' : 'bg-[#edf1f6] text-[#94a3b8]'">
                                            <MahasiswaIcon :name="index <= stageForPesanan(pesanan) ? 'check' : 'clock'" :size="14"/>
                                        </span>
                                        <span v-if="index < stages.length - 1" class="absolute top-7 h-full w-px" :class="index < stageForPesanan(pesanan) ? 'bg-[#0b3c6f]' : 'bg-[#e5eaf1]'"/>
                                    </div>
                                    <div class="min-w-0 flex-1 pt-0.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-sm font-bold" :class="index <= stageForPesanan(pesanan) ? 'text-[#111827]' : 'text-[#94a3b8]'">{{ stage.label }}</p>
                                            <span v-if="index === stageForPesanan(pesanan)" class="rounded-full bg-[#edf3fa] px-2.5 py-0.5 text-[10px] font-bold text-[#0b3c6f]">Tahap aktif</span>
                                        </div>
                                        <p class="mt-1 text-xs leading-5 text-[#66758a]">{{ stage.description }}</p>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </section>

                    <!-- PANEL DETAIL PESANAN -->
                    <section class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">
                        <div class="flex items-center gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                                <MahasiswaIcon name="store" :size="19"/>
                            </span>
                            <div>
                                <h3 class="text-base font-bold text-[#111827]">Detail pesanan</h3>
                                <p class="mt-0.5 text-xs text-[#66758a]">Informasi tenant, antrean, dan menu.</p>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col gap-4 p-4 sm:p-5">

                            <!-- IDENTITAS TENANT -->
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-[#edf1f6] bg-[#f8fafc] p-3.5">
                                <div class="flex h-11 min-w-[56px] w-auto shrink-0 flex-col items-center justify-center rounded-lg bg-[#0b3c6f] px-2 text-white">
                                    <span class="text-[9px] font-bold uppercase tracking-wide text-[#d7e2ef]">Antrean</span>
                                    <span class="text-sm font-extrabold leading-tight">{{ pesanan.nomor_antrean }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-sm font-bold leading-5 text-[#111827]">{{ pesanan.stan?.nama_stan || 'Tenant' }}</h4>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#66758a]">
                                        <span>{{ pesanan.tipe_order === 'dine-in' ? 'Dine-in' : 'Take-away' }}</span>
                                        <span v-if="pesanan.tipe_order === 'dine-in'">Meja {{ pesanan.meja?.nomor || '-' }}</span>
                                    </div>
                                </div>
                                <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-bold capitalize" :class="pesananBadgeClass(pesanan.status)">
                                    {{ pesanan.status }}
                                </span>
                            </div>

                            <!-- DAFTAR MENU -->
                            <div class="min-w-0 flex-1">
                                <div class="mb-2.5 flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-bold uppercase tracking-wide text-[#66758a]">Menu pesanan</h4>
                                    <span class="text-xs text-[#66758a]">{{ (pesanan.menu_pesanans || []).length }} jenis menu</span>
                                </div>

                                <div class="divide-y divide-[#edf1f6] rounded-xl border border-[#e1e7ef] px-3.5">
                                    <div v-for="item in pesanan.menu_pesanans || []" :key="item.id" class="flex items-start justify-between gap-3 py-3">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold leading-5 text-[#111827]">{{ item.nama_menu }}</p>
                                            <p class="mt-1 text-xs text-[#66758a]">{{ item.jumlah }} × {{ formatRupiah(item.harga) }}</p>
                                            <ul v-if="item.addons?.length" class="mt-1 space-y-0.5 text-xs text-[#475569]">
                                                <li v-for="(addon, idx) in item.addons" :key="idx">
                                                    + {{ addon.nama_grup ? `${addon.nama_grup}: ` : '' }}{{ addon.nama_opsi }}
                                                    <span v-if="Number(addon.harga_tambahan) > 0">(+{{ formatRupiah(addon.harga_tambahan) }})</span>
                                                </li>
                                            </ul>
                                            <p v-if="item.catatan" class="mt-1 text-xs text-[#66758a]">Catatan: {{ item.catatan }}</p>
                                        </div>
                                        <p class="shrink-0 text-sm font-bold text-[#111827]">{{ formatRupiah(item.harga * item.jumlah) }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- TOTAL TENANT -->
                            <div class="flex items-center justify-between gap-3 border-t border-[#edf1f6] pt-3">
                                <span class="text-sm font-medium text-[#66758a]">Total tenant</span>
                                <span class="text-base font-extrabold text-[#0b3c6f]">{{ formatRupiah(pesanan.total_harga) }}</span>
                            </div>
                        </div>
                    </section>
                </div>
            </section>

            <!-- FORM REFUND -->
            <section v-if="canRequestRefund" class="overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                            <MahasiswaIcon name="receipt" :size="18"/>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-[#111827]">Pengembalian dana</h3>
                            <p class="mt-0.5 text-xs text-[#66758a]">Ajukan refund untuk transaksi ini.</p>
                        </div>
                    </div>
                    <button type="button" class="inline-flex h-10 items-center rounded-lg border border-rose-200 px-3.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50" @click="refundOpen = !refundOpen">
                        {{ refundOpen ? 'Tutup form' : 'Ajukan refund' }}
                    </button>
                </div>

                <div v-if="refundOpen" class="border-t border-[#edf1f6] bg-[#fafbfd] p-4 sm:p-5">
                    <form class="space-y-3" @submit.prevent="submitRefund">
                        <label v-if="refundStanOptions.length > 1" class="block text-sm font-semibold text-[#111827]">
                            Stan terkait
                            <select v-model="refundStanId" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm font-normal text-[#111827] outline-none focus:border-[#0b3c6f]">
                                <option v-for="stanOpt in refundStanOptions" :key="stanOpt.id" :value="stanOpt.id">{{ stanOpt.nama }}</option>
                            </select>
                        </label>
                        <label class="block text-sm font-semibold text-[#111827]">
                            Alasan pengajuan refund
                            <textarea v-model="refundReason" rows="3" maxlength="500" placeholder="Jelaskan alasan pengajuan refund..." class="mt-1.5 w-full rounded-lg border border-[#dce4ee] bg-white px-3 py-2.5 text-sm font-normal text-[#111827] outline-none transition focus:border-[#0b3c6f]"></textarea>
                        </label>
                        <p v-if="refundError" class="text-xs font-medium text-rose-700">{{ refundError }}</p>
                        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:bg-slate-300" :disabled="submittingRefund">
                            {{ submittingRefund ? 'Mengirim...' : 'Kirim pengajuan refund' }}
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <!-- PESANAN TIDAK DITEMUKAN -->
        <section v-else class="rounded-2xl border border-dashed border-[#cbd5e1] bg-white px-5 py-14 text-center">
            <p class="text-base font-semibold text-[#111827]">Belum ada pesanan aktif</p>
            <p class="mt-1 text-sm text-[#66758a]">Pesanan yang kamu buat akan muncul di sini.</p>
            <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white">
                Pesan makanan
            </Link>
        </section>
    </div>
</template>