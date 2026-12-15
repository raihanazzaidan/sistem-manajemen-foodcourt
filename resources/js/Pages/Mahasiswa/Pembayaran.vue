<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import { mahasiswaStore, formatRupiah } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    orderCode: { type: String, default: '' },
    transaksi: { type: Object, default: null },
    paymentInstructions: { type: String, default: '' },
})

const page = usePage()
const order = ref(props.transaksi || null)
const loading = ref(!props.transaksi)
const checking = ref(false)
const cancelling = ref(false)
const confirmCancel = ref(false)
const errorMessage = ref('')
const qrUrlFailed = ref(false)
const copiedQr = ref(false)
const nowTick = ref(Date.now())
let pollTimer = null
let countdownTimer = null
let pollingInFlight = false

const remainingLabel = computed(() => {
    if (!order.value?.expires_at || paymentStatus.value !== 'pending') return ''
    const diffMs = new Date(order.value.expires_at).getTime() - nowTick.value
    if (Number.isNaN(diffMs)) return ''
    if (diffMs <= 0) return '00:00 (menunggu sinkronisasi)'
    const totalSeconds = Math.floor(diffMs / 1000)
    const minutes = String(Math.floor(totalSeconds / 60)).padStart(2, '0')
    const seconds = String(totalSeconds % 60).padStart(2, '0')
    return `${minutes}:${seconds} tersisa`
})

watch(
    () => order.value?.qr_url,
    () => {
        qrUrlFailed.value = false
    }
)

async function copyQrString() {
    if (!order.value?.qr_string || !navigator?.clipboard) return
    try {
        await navigator.clipboard.writeText(order.value.qr_string)
        copiedQr.value = true
        window.setTimeout(() => { copiedQr.value = false }, 2000)
    } catch {
        // Abaikan jika browser memblokir clipboard.
    }
}

const resolvedCode = computed(() => {
    if (props.orderCode) return props.orderCode
    const query = page.url.split('?')[1] || ''
    return new URLSearchParams(query).get('order') || order.value?.kode_transaksi || ''
})

const paymentStatus = computed(() => order.value?.status_pembayaran || 'pending')
const isTerminalFailure = computed(() => ['expired', 'cancelled', 'failed', 'refunded'].includes(paymentStatus.value))

const paymentStatusLabel = computed(() => ({
    pending: 'Menunggu pembayaran',
    paid: 'Pembayaran berhasil',
    expired: 'Kedaluwarsa',
    cancelled: 'Dibatalkan',
    failed: 'Gagal',
    refunded: 'Dana dikembalikan',
}[paymentStatus.value] || paymentStatus.value))

const paymentGatewayLabel = computed(() => {
    const gateway = String(order.value?.payment_gateway || '').toLowerCase()
    if (gateway === 'midtrans') return 'Midtrans · QRIS'
    if (gateway === 'ipaymu') return 'iPaymu · QRIS'
    return order.value?.payment_url ? 'iPaymu · QRIS' : 'QRIS'
})

function startPolling() {
    stopPolling()
    if (resolvedCode.value && paymentStatus.value === 'pending') {
        countdownTimer = window.setInterval(() => {
            nowTick.value = Date.now()
        }, 1000)
        pollTimer = window.setInterval(() => {
            if (paymentStatus.value !== 'pending') {
                stopPolling()
                return
            }
            checkStatus(true)
        }, 5000)
    }
}

watch(
    () => props.transaksi,
    (next) => {
        order.value = next || null
        loading.value = false
        confirmCancel.value = false
        errorMessage.value = ''
        if (order.value?.status_pembayaran === 'paid') {
            stopPolling()
            router.visit(`/mahasiswa/status-pesanan/${encodeURIComponent(order.value.kode_transaksi)}`)
            return
        }
        startPolling()
    }
)

function stopPolling() {
    if (pollTimer !== null) {
        window.clearInterval(pollTimer)
        pollTimer = null
    }
    if (countdownTimer !== null) {
        window.clearInterval(countdownTimer)
        countdownTimer = null
    }
}

const expiresLabel = computed(() => {
    if (!order.value?.expires_at) return '-'
    const date = new Date(order.value.expires_at)
    return Number.isNaN(date.getTime())
        ? order.value.expires_at
        : date.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
})

async function loadOrder() {
    if (!resolvedCode.value) {
        loading.value = false
        return
    }

    loading.value = true
    errorMessage.value = ''
    try {
        order.value = await mahasiswaStore.fetchTransaction(resolvedCode.value)
        if (order.value?.status_pembayaran === 'paid') {
            router.visit(`/mahasiswa/status-pesanan/${encodeURIComponent(order.value.kode_transaksi)}`)
        }
    } catch (error) {
        errorMessage.value = error.message || 'Transaksi tidak ditemukan.'
    } finally {
        loading.value = false
    }
}

async function checkStatus(silent = false) {
    if (!resolvedCode.value || checking.value || pollingInFlight) return
    pollingInFlight = true
    if (!silent) checking.value = true
    errorMessage.value = ''

    try {
        const result = await mahasiswaStore.checkPaymentStatus(resolvedCode.value)
        if (result?.transaksi) order.value = result.transaksi
        if (result?.is_paid) {
            stopPolling()
            router.visit(`/mahasiswa/status-pesanan/${encodeURIComponent(resolvedCode.value)}`)
        } else if (result?.status_pembayaran && result.status_pembayaran !== 'pending') {
            stopPolling()
        }
    } catch (error) {
        if (!silent) errorMessage.value = error.message || 'Gagal memeriksa status pembayaran.'
    } finally {
        pollingInFlight = false
        if (!silent) checking.value = false
    }
}

async function cancelOrder() {
    if (!resolvedCode.value || cancelling.value) return
    cancelling.value = true
    errorMessage.value = ''

    try {
        const updated = await mahasiswaStore.cancelTransaction(resolvedCode.value)
        stopPolling()
        confirmCancel.value = false
        if (updated) {
            order.value = updated
        }
    } catch (error) {
        errorMessage.value = error.message || 'Gagal membatalkan pesanan.'
    } finally {
        cancelling.value = false
    }
}

onMounted(async () => {
    if (!order.value && resolvedCode.value) {
        await loadOrder()
    } else {
        loading.value = false
    }

    if (order.value?.status_pembayaran === 'paid') {
        router.visit(`/mahasiswa/status-pesanan/${encodeURIComponent(order.value.kode_transaksi)}`)
        return
    }

    startPolling()
})

onBeforeUnmount(() => {
    stopPolling()
})
</script>

<template>
    <Head title="Pembayaran · Foodcourt UNESA"/>

    <div class="w-full min-w-0 space-y-6">
        <!-- HEADER HALAMAN -->
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PEMBAYARAN</h1>

            <span v-if="order" class="inline-flex shrink-0 items-center gap-2 rounded-full px-3.5 py-2 text-xs font-bold uppercase tracking-wide" :class="paymentStatus === 'paid' ? 'bg-emerald-50 text-emerald-700' : paymentStatus === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'">
                <span class="h-2 w-2 rounded-full" :class="paymentStatus === 'paid' ? 'bg-emerald-500' : paymentStatus === 'pending' ? 'bg-amber-500' : 'bg-rose-500'"></span>
                {{ paymentStatusLabel }}
            </span>
        </header>

        <!-- LOADING -->
        <section v-if="loading" class="rounded-2xl border border-[#dce4ee] bg-white px-5 py-16 text-center text-sm text-[#66758a] shadow-sm">
            Memuat detail pembayaran QRIS...
        </section>

        <!-- LAYOUT UTAMA: PEMBAYARAN DAN RINGKASAN -->
        <div v-else-if="order" class="grid w-full min-w-0 grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1.12fr)_minmax(0,0.88fr)] xl:gap-5">

            <!-- KOLOM PEMBAYARAN -->
            <section class="min-w-0 overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">

                <!-- HEADER TRANSAKSI -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#edf3fa] text-[#0b3c6f]">
                            <span class="text-lg font-extrabold">Q</span>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-[#111827]">QRIS Foodcourt UNESA</h2>
                            <p class="mt-0.5 break-all text-xs text-[#66758a]">{{ order.kode_transaksi }}</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 p-4 sm:p-5">

                    <!-- STATUS EXPIRED / CANCELLED -->
                    <div v-if="isTerminalFailure" class="rounded-xl border border-rose-200 bg-rose-50 p-5 text-center">
                        <h3 class="text-base font-bold text-rose-800">
                            {{ paymentStatus === 'expired' ? 'Waktu pembayaran telah habis' : paymentStatus === 'refunded' ? 'Dana pembayaran telah dikembalikan' : 'Pembayaran dibatalkan' }}
                        </h3>
                        <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-rose-700">
                            Transaksi ini telah dibatalkan dan stok menu sudah dikembalikan. Silakan buat pesanan baru jika masih ingin memesan.
                        </p>
                        <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-[#0b3c6f] px-5 text-sm font-bold text-white transition hover:bg-[#164d80]">
                            Pesan ulang di menu
                        </Link>
                    </div>

                    <template v-else>
                        <!-- NOMINAL DAN METODE PEMBAYARAN -->
                        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-[#0b3c6f] px-4 py-4 text-white sm:px-5">
                            <div>
                                <p class="text-xs font-medium text-[#d7e2ef]">Total yang harus dibayar</p>
                                <p class="mt-1 text-2xl font-extrabold tracking-tight sm:text-[30px]">{{ formatRupiah(order.total_bayar) }}</p>
                            </div>

                            <div class="flex items-center gap-2.5 border-l border-white/20 pl-4 sm:pl-5">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-[#f6c453]">
                                    <span class="text-sm font-extrabold">Q</span>
                                </span>
                                <div>
                                    <p class="text-xs text-[#d7e2ef]">Metode pembayaran</p>
                                    <p class="mt-0.5 text-sm font-bold text-white">{{ paymentGatewayLabel }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- IPAYMU REDIRECT -->
                        <div v-if="order.payment_url" class="rounded-xl border border-[#dce4ee] bg-[#f8fafc] p-4 sm:p-5">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#eaf1f8] text-[#0b3c6f]">
                                    <span class="text-base font-extrabold">Q</span>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-base font-bold text-[#111827]">Lanjutkan ke pembayaran iPaymu</h3>
                                    <p class="mt-1 text-sm leading-5 text-[#66758a]">
                                        Buka halaman iPaymu melalui tombol berikut, lalu pilih QRIS dan selesaikan pembayaran.
                                    </p>
                                </div>
                            </div>

                            <a
                                :href="order.payment_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-4 flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 text-sm font-bold text-white shadow-sm transition hover:bg-[#164d80] sm:h-12"
                            >
                                Bayar Sekarang <span aria-hidden="true">→</span>
                            </a>

                            <!-- WAKTU PEMBAYARAN -->
                            <div class="mt-4 grid grid-cols-2 divide-x divide-[#dce4ee] rounded-lg border border-[#e1e7ef] bg-white">
                                <div class="min-w-0 px-3 py-3 sm:px-4">
                                    <p class="text-xs font-medium text-[#66758a]">Batas pembayaran</p>
                                    <p class="mt-1 text-sm font-bold text-[#111827]">{{ expiresLabel }}</p>
                                </div>
                                <div class="min-w-0 px-3 py-3 sm:px-4">
                                    <p class="text-xs font-medium text-[#66758a]">Sisa waktu</p>
                                    <p class="mt-1 text-sm font-bold text-amber-700">{{ remainingLabel || '-' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- QRIS LANGSUNG -->
                        <div v-else class="rounded-xl border border-[#dce4ee] bg-[#f8fafc] p-4 text-center sm:p-5">
                            <h3 class="text-base font-bold text-[#111827]">Scan QRIS untuk membayar</h3>
                            <p class="mt-1 text-sm text-[#66758a]">Gunakan aplikasi e-wallet atau mobile banking.</p>

                            <div class="mx-auto mt-4 flex min-h-[240px] w-full max-w-[300px] items-center justify-center rounded-xl border border-[#e1e7ef] bg-white p-3">
                                <img
                                    v-if="order.qr_url && !qrUrlFailed"
                                    :src="order.qr_url"
                                    alt="QRIS Pembayaran"
                                    class="aspect-square w-full max-w-[270px] object-contain"
                                    @error="qrUrlFailed = true"
                                >
                                <div v-else-if="order.qr_string" class="w-full rounded-lg bg-[#f8fafc] p-3 text-left">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-[#111827]">QR String QRIS</p>
                                        <button type="button" class="text-xs font-bold text-[#0b3c6f] hover:underline" @click="copyQrString">
                                            {{ copiedQr ? 'Tersalin' : 'Salin' }}
                                        </button>
                                    </div>
                                    <p class="mt-2 break-all font-mono text-xs leading-5 text-[#66758a]">{{ order.qr_string }}</p>
                                </div>
                                <p v-else class="text-sm text-[#66758a]">Kode QRIS belum tersedia.</p>
                            </div>

                            <p class="mt-3 text-xs text-[#66758a]">Batas pembayaran: {{ expiresLabel }}</p>
                            <p v-if="remainingLabel" class="mt-1 text-xs font-bold text-amber-700">{{ remainingLabel }}</p>

                            <a
                                v-if="order.qr_url && !qrUrlFailed"
                                :href="order.qr_url"
                                :download="`QRIS-${order.kode_transaksi}.png`"
                                target="_blank"
                                rel="noopener"
                                class="mt-3 inline-flex h-9 items-center justify-center rounded-lg border border-[#dce4ee] bg-white px-4 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                            >
                                Simpan gambar QRIS
                            </a>

                            <p class="mx-auto mt-3 max-w-md text-xs leading-5 text-[#66758a]">
                                Simpan kode QRIS, buka aplikasi e-wallet atau mobile banking, lalu gunakan fitur pindai QRIS dari galeri.
                            </p>
                        </div>
                    </template>

                    <!-- ERROR / INSTRUKSI TAMBAHAN -->
                    <p v-if="errorMessage" class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs leading-5 text-rose-700">
                        {{ errorMessage }}
                    </p>
                    <p v-if="!isTerminalFailure && paymentInstructions" class="rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3.5 py-2.5 text-xs leading-5 text-[#475569]">
                        {{ paymentInstructions }}
                    </p>

                    <!-- AKSI STATUS -->
                    <template v-if="!isTerminalFailure">
                        <div class="border-t border-[#edf1f6] pt-4">
                            <button
                                type="button"
                                class="flex h-11 w-full items-center justify-center rounded-lg border border-[#0b3c6f] bg-white px-4 text-sm font-bold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="checking || cancelling || paymentStatus !== 'pending'"
                                @click="checkStatus(false)"
                            >
                                {{ checking ? 'Memeriksa status...' : 'Cek status pembayaran' }}
                            </button>
                            <p class="mt-2 text-center text-xs text-[#66758a]">
                                Status pembayaran diperiksa otomatis setiap 5 detik.
                            </p>
                        </div>

                        <!-- PEMBATALAN -->
                        <div v-if="paymentStatus === 'pending'" class="border-t border-[#edf1f6] pt-3 text-center">
                            <div v-if="confirmCancel" class="space-y-3 rounded-lg border border-rose-200 bg-rose-50 p-4">
                                <p class="text-xs font-semibold text-rose-800">
                                    Batalkan pesanan ini dan kembalikan stok menu?
                                </p>
                                <div class="flex flex-wrap justify-center gap-2">
                                    <button type="button" class="h-9 rounded-lg bg-rose-600 px-4 text-xs font-bold text-white transition hover:bg-rose-700 disabled:opacity-50" :disabled="cancelling" @click="cancelOrder">
                                        {{ cancelling ? 'Membatalkan...' : 'Ya, batalkan' }}
                                    </button>
                                    <button type="button" class="h-9 rounded-lg border border-[#dce4ee] bg-white px-4 text-xs font-semibold text-[#475569]" :disabled="cancelling" @click="confirmCancel = false">
                                        Kembali
                                    </button>
                                </div>
                            </div>
                            <button v-else type="button" class="text-xs font-semibold text-rose-600 transition hover:text-rose-800 hover:underline" @click="confirmCancel = true">
                                Batalkan pesanan
                            </button>
                        </div>
                    </template>
                </div>
            </section>

            <!-- KOLOM RINGKASAN PESANAN -->
            <aside class="min-w-0 overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm lg:sticky lg:top-5">
                <div class="flex items-center justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-5">
                    <div>
                        <h2 class="text-base font-bold text-[#111827] sm:text-lg">Ringkasan pesanan</h2>
                        <p class="mt-0.5 text-xs text-[#66758a]">Periksa kembali menu yang dipesan</p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-[#edf3fa] px-3 py-1.5 text-xs font-bold text-[#0b3c6f]">
                        {{ (order.pesanans || []).length }} stan
                    </span>
                </div>

                <!-- DAFTAR MENU -->
                <div class="space-y-4 p-4 sm:p-5">
                    <section v-for="pesanan in order.pesanans || []" :key="pesanan.id" class="space-y-3">
                        <div class="flex items-start gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-sm font-extrabold text-[#0b3c6f]">S</span>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-bold leading-5 text-[#0b3c6f]">
                                    {{ pesanan.stan?.nama_stan || 'Tenant' }}
                                </h3>
                                <p class="mt-0.5 text-xs text-[#66758a]">
                                    Nomor antrean: {{ pesanan.nomor_antrean }}
                                </p>
                            </div>
                        </div>

                        <div class="divide-y divide-[#e9eef4] rounded-xl bg-[#f8fafc] px-3.5">
                            <div v-for="item in pesanan.menu_pesanans || []" :key="item.id" class="flex items-start justify-between gap-3 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold leading-5 text-[#111827]">{{ item.nama_menu }}</p>
                                    <p class="mt-1 text-xs text-[#66758a]">{{ item.jumlah }} × {{ formatRupiah(item.harga) }}</p>
                                    <p v-if="item.catatan" class="mt-1 text-xs text-[#66758a]">Catatan: {{ item.catatan }}</p>
                                </div>
                                <p class="shrink-0 text-sm font-bold text-[#111827]">
                                    {{ formatRupiah(item.harga * item.jumlah) }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- TOTAL -->
                    <div class="space-y-3 border-t border-dashed border-[#dce4ee] pt-4">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-[#66758a]">Subtotal pesanan</span>
                            <span class="font-semibold text-[#111827]">{{ formatRupiah(order.total_bayar) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-[#0b3c6f] px-4 py-3.5 text-white">
                            <span class="text-sm font-semibold text-[#d7e2ef]">Total pembayaran</span>
                            <span class="text-lg font-extrabold sm:text-xl">{{ formatRupiah(order.total_bayar) }}</span>
                        </div>
                    </div>

                    <!-- KODE TRANSAKSI -->
                    <div class="rounded-lg border border-[#e1e7ef] px-3.5 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[#66758a]">Kode transaksi</p>
                        <p class="mt-1.5 break-all text-sm font-bold text-[#111827]">{{ order.kode_transaksi }}</p>
                    </div>

                    <!-- STATUS PESANAN -->
                    <Link
                        :href="`/mahasiswa/status-pesanan/${encodeURIComponent(order.kode_transaksi)}`"
                        class="flex h-11 w-full items-center justify-center rounded-lg border border-[#dce4ee] bg-white px-4 text-sm font-bold text-[#0b3c6f] transition hover:bg-[#f5f7fa]"
                    >
                        Lihat status pesanan
                    </Link>
                </div>
            </aside>
        </div>

        <!-- TRANSAKSI TIDAK DITEMUKAN -->
        <section v-else class="rounded-2xl border border-dashed border-[#cbd5e1] bg-white px-5 py-14 text-center">
            <p class="text-base font-bold text-[#111827]">Transaksi tidak ditemukan</p>
            <p class="mt-1 text-sm text-[#66758a]">
                {{ errorMessage || 'Buat pesanan terlebih dahulu dari keranjang.' }}
            </p>
            <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-5 text-sm font-bold text-white transition hover:bg-[#164d80]">
                Jelajahi menu
            </Link>
        </section>
    </div>
</template>