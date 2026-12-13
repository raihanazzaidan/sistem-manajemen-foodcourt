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
const isTerminalFailure = computed(() => ['expired', 'cancelled', 'failed'].includes(paymentStatus.value))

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
    if (!resolvedCode.value || checking.value) return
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
})

onBeforeUnmount(() => {
    stopPolling()
})
</script>

<template>
    <Head title="Pembayaran · Foodcourt UNESA" />

    <div class="mx-auto max-w-5xl space-y-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Pembayaran</p>
            <h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Selesaikan pembayaran</h1>
            <p class="mt-1 text-xs text-[#66758a] sm:text-sm">
                {{ order?.payment_url ? 'Lanjutkan pembayaran melalui halaman iPaymu untuk menyelesaikan pesananmu.' : 'Scan QRIS di bawah ini untuk menyelesaikan pesananmu.' }}
            </p>
        </div>

        <section v-if="loading" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-14 text-center text-xs text-[#66758a]">
            Memuat detail pembayaran QRIS...
        </section>

        <div v-else-if="order" class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
                <div class="flex items-center justify-between border-b border-[#edf1f6] pb-4">
                    <div>
                        <p class="text-xs font-semibold text-[#172033]">QRIS Foodcourt UNESA</p>
                        <p class="mt-1 text-[11px] text-[#66758a]">Kode transaksi: {{ order.kode_transaksi }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-[10px] font-bold uppercase" :class="paymentStatus === 'paid' ? 'bg-emerald-50 text-emerald-700' : paymentStatus === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'">
                        {{ paymentStatus }}
                    </span>
                </div>

                <div v-if="isTerminalFailure" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-center">
                    <p class="text-sm font-bold text-rose-800">
                        {{ paymentStatus === 'expired' ? 'Waktu pembayaran QRIS telah habis' : 'Pembayaran dibatalkan' }}
                    </p>
                    <p class="mt-1 text-xs leading-5 text-rose-700">
                        Transaksi ini telah dibatalkan secara otomatis dan stok menu sudah dikembalikan. Silakan buat pesanan baru jika masih ingin memesan.
                    </p>
                    <Link href="/mahasiswa/menu" class="mt-3 inline-flex h-10 items-center justify-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white hover:bg-[#164d80]">
                        Pesan ulang di menu
                    </Link>
                </div>

                <div v-else-if="order.payment_url" class="mx-auto mt-5 max-w-md rounded-2xl border border-[#e5eaf1] bg-[#f8fafc] p-5 text-center">
                    <p class="text-sm font-bold text-[#172033]">Pembayaran via Halaman iPaymu</p>
                    <p class="mt-1.5 text-xs leading-5 text-[#66758a]">
                        Klik tombol di bawah untuk membuka halaman pembayaran iPaymu (QRIS) di tab baru. Status pesanan akan diperbarui otomatis setelah pembayaran berhasil.
                    </p>
                    <a
                        :href="order.payment_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 inline-flex h-12 w-full items-center justify-center rounded-xl bg-[#0b3c6f] px-5 text-sm font-bold text-white shadow-sm transition hover:bg-[#164d80]"
                    >
                        Bayar Sekarang
                    </a>
                    <p class="mt-3 text-[11px] text-[#66758a]">Batas bayar: {{ expiresLabel }}</p>
                    <p v-if="remainingLabel" class="mt-1.5 inline-block rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                        {{ remainingLabel }}
                    </p>
                </div>

                <div v-else class="mx-auto mt-5 max-w-[300px] rounded-2xl border border-[#e5eaf1] bg-white p-4 text-center">
                    <img v-if="order.qr_url && !qrUrlFailed" :src="order.qr_url" alt="QRIS Pembayaran" class="mx-auto aspect-square w-full max-w-[230px] rounded-lg object-contain" @error="qrUrlFailed = true">
                    <div v-else-if="order.qr_string" class="rounded-lg bg-[#f8fafc] p-3 text-left">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold text-[#172033]">QR String QRIS</p>
                            <button type="button" class="text-[10px] font-semibold text-[#0b3c6f] hover:underline" @click="copyQrString">
                                {{ copiedQr ? 'Tersalin' : 'Salin' }}
                            </button>
                        </div>
                        <p class="mt-1.5 break-all font-mono text-[10px] text-[#66758a]">{{ order.qr_string }}</p>
                    </div>
                    <p class="mt-3 text-sm font-extrabold tracking-[0.18em] text-[#172033]">QRIS</p>
                    <p class="mt-1 text-[10px] text-[#66758a]">Batas bayar: {{ expiresLabel }}</p>
                    <p v-if="remainingLabel" class="mt-1.5 inline-block rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                        {{ remainingLabel }}
                    </p>
                    <a
                        v-if="order.qr_url && !qrUrlFailed"
                        :href="order.qr_url"
                        :download="`QRIS-${order.kode_transaksi}.png`"
                        target="_blank"
                        rel="noopener"
                        class="mt-3 inline-flex h-8 items-center justify-center rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 text-[11px] font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                    >
                        Simpan / buka gambar QRIS
                    </a>
                </div>

                <div v-if="!isTerminalFailure && !order.payment_url" class="mt-4 rounded-xl border border-[#e5eaf1] bg-[#fafbfd] p-3 text-xs text-[#475569]">
                    <p class="font-bold text-[#172033]">Bayar dari HP yang sama?</p>
                    <p class="mt-1 text-[11px] leading-5 text-[#66758a]">
                        1. Simpan atau screenshot kode QRIS di atas. 2. Buka aplikasi e-wallet/m-banking lalu pilih fitur pindai dari galeri. 3. Status pesanan akan otomatis diperbarui setelah pembayaran berhasil.
                    </p>
                </div>

                <p v-if="errorMessage" class="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ errorMessage }}</p>

                <template v-if="!isTerminalFailure">
                    <p v-if="paymentInstructions" class="mt-4 rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 py-2.5 text-xs leading-5 text-[#475569]">
                        {{ paymentInstructions }}
                    </p>
                    <button type="button" class="mt-4 h-11 w-full rounded-lg bg-[#0b3c6f] text-xs font-semibold text-white hover:bg-[#164d80] disabled:bg-slate-300" :disabled="checking || cancelling || paymentStatus !== 'pending'" @click="checkStatus(false)">
                        {{ checking ? 'Memeriksa status...' : 'Cek status pembayaran' }}
                    </button>
                    <p class="mt-2 text-center text-[10px] text-[#8b99aa]">Status pembayaran diperiksa otomatis setiap 5 detik.</p>

                    <div v-if="paymentStatus === 'pending'" class="mt-4 border-t border-[#edf1f6] pt-4 text-center">
                        <div v-if="confirmCancel" class="space-y-2 rounded-lg border border-rose-200 bg-rose-50 p-3">
                            <p class="text-xs font-medium text-rose-800">Batalkan pesanan ini dan kembalikan stok menu?</p>
                            <div class="flex justify-center gap-2">
                                <button type="button" class="h-9 rounded-lg bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-50" :disabled="cancelling" @click="cancelOrder">
                                    {{ cancelling ? 'Membatalkan...' : 'Ya, batalkan' }}
                                </button>
                                <button type="button" class="h-9 rounded-lg border border-[#dce4ee] bg-white px-3.5 text-xs font-semibold text-[#475569]" :disabled="cancelling" @click="confirmCancel = false">
                                    Kembali
                                </button>
                            </div>
                        </div>
                        <button v-else type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="confirmCancel = true">
                            Batalkan pesanan
                        </button>
                    </div>
                </template>
            </section>

            <aside class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                <h2 class="text-sm font-bold text-[#172033]">Ringkasan transaksi</h2>
                <div class="mt-3 space-y-2 border-b border-[#edf1f6] pb-3">
                    <div v-for="pesanan in order.pesanans || []" :key="pesanan.id" class="text-xs">
                        <p class="font-semibold text-[#0b3c6f]">{{ pesanan.stan?.nama_stan || 'Tenant' }} ({{ pesanan.nomor_antrean }})</p>
                        <div v-for="item in pesanan.menu_pesanans || []" :key="item.id" class="mt-1 flex justify-between text-[#66758a]">
                            <span>{{ item.jumlah }}× {{ item.nama_menu }}</span>
                            <span>{{ formatRupiah(item.harga * item.jumlah) }}</span>
                        </div>
                    </div>
                </div>
                <div class="mt-3 flex justify-between text-sm font-bold text-[#172033]">
                    <span>Total</span>
                    <span class="text-[#0b3c6f]">{{ formatRupiah(order.total_bayar) }}</span>
                </div>
                <Link :href="`/mahasiswa/status-pesanan/${encodeURIComponent(order.kode_transaksi)}`" class="mt-4 flex h-10 w-full items-center justify-center rounded-lg border border-[#dce4ee] text-xs font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]">
                    Lihat status pesanan
                </Link>
            </aside>
        </div>

        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center">
            <p class="text-sm font-semibold text-[#172033]">Transaksi tidak ditemukan</p>
            <p class="mt-1 text-xs text-[#66758a]">{{ errorMessage || 'Buat pesanan terlebih dahulu dari keranjang.' }}</p>
            <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">
                Jelajahi menu
            </Link>
        </section>
    </div>
</template>
