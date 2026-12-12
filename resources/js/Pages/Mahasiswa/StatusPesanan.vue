<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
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

const code = computed(() => props.kode || order.value?.kode_transaksi || decodeURIComponent(page.url.split('/').pop().split('?')[0] || ''))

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
    (order.value?.pesanans || []).map(pesanan => ({
        id: pesanan.id_stan,
        nama: pesanan.stan?.nama_stan || `Stan #${pesanan.id_stan}`,
    }))
)

const canRequestRefund = computed(() =>
    order.value?.status_pembayaran === 'paid' && !activeRefund.value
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

    if (code.value && hasActiveOrders.value) {
        pollTimer = window.setInterval(() => {
            if (hasActiveOrders.value) {
                refreshOrder()
            } else {
                stopPolling()
            }
        }, 10000)
    }
})

onBeforeUnmount(() => {
    stopPolling()
})
</script>

<template>
    <Head title="Status Pesanan · Foodcourt UNESA" />

    <div class="mx-auto max-w-4xl space-y-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Pesananmu</p>
            <h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Status pesanan</h1>
            <p class="mt-1 text-xs text-[#66758a] sm:text-sm">Pantau perkembangan pesanan dari setiap tenant secara langsung.</p>
        </div>

        <section v-if="loading" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-14 text-center text-xs text-[#66758a]">
            Memuat status pesanan...
        </section>

        <div v-else-if="order" class="space-y-4">
            <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] text-[#66758a]">Kode transaksi</p>
                        <h2 class="mt-1 text-lg font-bold text-[#172033]">{{ order.kode_transaksi }}</h2>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] text-[#66758a]">Total pembayaran</p>
                        <p class="mt-1 text-sm font-bold text-[#0b3c6f]">{{ formatRupiah(order.total_bayar) }}</p>
                    </div>
                </div>

                <div v-if="order.status_pembayaran === 'pending'" class="mt-4 space-y-2.5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span>Menunggu pembayaran QRIS diselesaikan.</span>
                        <div class="flex flex-wrap items-center gap-3">
                            <button v-if="!confirmCancelOrder" type="button" class="font-semibold text-rose-600 hover:underline" @click="confirmCancelOrder = true">
                                Batalkan pesanan
                            </button>
                            <Link :href="`/mahasiswa/pembayaran?order=${encodeURIComponent(order.kode_transaksi)}`" class="font-bold text-[#0b3c6f] hover:underline">
                                Bayar sekarang →
                            </Link>
                        </div>
                    </div>

                    <div v-if="confirmCancelOrder" class="flex flex-wrap items-center justify-between gap-2 border-t border-amber-200 pt-2">
                        <span class="font-medium text-rose-800">Batalkan pesanan dan kembalikan stok menu?</span>
                        <div class="flex items-center gap-2">
                            <button type="button" class="h-8 rounded-md bg-rose-600 px-3 text-[11px] font-semibold text-white hover:bg-rose-700 disabled:opacity-50" :disabled="cancellingOrder" @click="cancelPendingOrder">
                                {{ cancellingOrder ? 'Membatalkan...' : 'Ya, batalkan' }}
                            </button>
                            <button type="button" class="h-8 rounded-md border border-amber-300 bg-white px-3 text-[11px] font-semibold text-[#475569]" :disabled="cancellingOrder" @click="confirmCancelOrder = false">
                                Kembali
                            </button>
                        </div>
                    </div>
                    <p v-if="cancelOrderError" class="text-xs font-medium text-rose-700">{{ cancelOrderError }}</p>
                </div>

                <div v-else-if="['expired', 'cancelled', 'failed'].includes(order.status_pembayaran)" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                    <span>
                        {{ order.status_pembayaran === 'expired'
                            ? 'Pembayaran QRIS kedaluwarsa. Pesanan dibatalkan otomatis dan stok telah dikembalikan.'
                            : 'Transaksi ini telah dibatalkan dan stok menu sudah dikembalikan.' }}
                    </span>
                    <Link href="/mahasiswa/menu" class="font-bold text-[#0b3c6f] hover:underline">
                        Pesan ulang di menu →
                    </Link>
                </div>

                <div v-if="activeRefund" class="mt-4 rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-2.5 text-xs text-blue-800">
                    <span class="font-semibold">Status Refund: {{ activeRefund.status }}</span>
                    <span v-if="activeRefund.alasan"> · {{ activeRefund.alasan }}</span>
                </div>

                <div v-else-if="rejectedRefund" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                    <span class="font-semibold">Pengajuan refund sebelumnya ditolak</span>
                    <span v-if="rejectedRefund.catatan_admin"> · {{ rejectedRefund.catatan_admin }}</span>
                </div>

                <p v-if="refundSuccess" class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-700">
                    {{ refundSuccess }}
                </p>

                <div v-if="canRequestRefund" class="mt-4 border-t border-[#edf1f6] pt-3">
                    <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="refundOpen = !refundOpen">
                        {{ refundOpen ? 'Tutup form refund' : 'Ajukan pengembalian dana (Refund)' }}
                    </button>

                    <form v-if="refundOpen" class="mt-3 space-y-2.5 rounded-lg bg-[#fafbfd] p-3" @submit.prevent="submitRefund">
                        <label v-if="refundStanOptions.length > 1" class="block text-xs font-medium text-[#475569]">
                            Stan terkait
                            <select v-model="refundStanId" class="mt-1.5 h-9 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-xs outline-none focus:border-[#0b3c6f]">
                                <option v-for="stanOpt in refundStanOptions" :key="stanOpt.id" :value="stanOpt.id">
                                    {{ stanOpt.nama }}
                                </option>
                            </select>
                        </label>
                        <label class="block text-xs font-medium text-[#475569]">
                            Alasan pengajuan refund
                            <textarea v-model="refundReason" rows="2" maxlength="500" placeholder="Jelaskan alasan pengajuan refund..." class="mt-1.5 w-full rounded-lg border border-[#dce4ee] bg-white px-3 py-2 text-xs outline-none focus:border-[#0b3c6f]"></textarea>
                        </label>
                        <p v-if="refundError" class="text-xs text-rose-700">{{ refundError }}</p>
                        <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white hover:bg-rose-700 disabled:bg-slate-300" :disabled="submittingRefund">
                            {{ submittingRefund ? 'Mengirim...' : 'Kirim pengajuan refund' }}
                        </button>
                    </form>
                </div>
            </section>

            <section v-for="pesanan in order.pesanans || []" :key="pesanan.id" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-[#edf1f6] p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex shrink-0 flex-col items-center justify-center rounded-xl px-3.5 py-2 text-center"
                            :class="pesanan.status === 'siap diambil'
                                ? 'bg-[#f6c453] text-[#172033]'
                                : pesanan.status === 'dibatalkan'
                                    ? 'bg-rose-50 text-rose-700'
                                    : pesanan.status === 'selesai'
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-[#0b3c6f] text-white'"
                        >
                            <span class="text-[9px] font-bold uppercase tracking-wider opacity-80">Antrean</span>
                            <span class="text-base font-extrabold leading-tight">{{ pesanan.nomor_antrean }}</span>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-[#172033]">{{ pesanan.stan?.nama_stan || 'Tenant' }}</p>
                            <p class="mt-0.5 text-xs text-[#66758a]">{{ pesanan.tipe_order === 'dine-in' ? `Dine-in · Meja ${pesanan.meja?.nomor || '-'}` : 'Take-away' }}</p>
                        </div>
                    </div>
                    <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-semibold capitalize" :class="pesananBadgeClass(pesanan.status)">
                        {{ pesanan.status }}
                    </span>
                </div>

                <div v-if="pesanan.status === 'dibatalkan'" class="p-4 sm:p-6">
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-xs text-rose-800">
                        <p class="font-bold">Pesanan dibatalkan</p>
                        <p class="mt-1 leading-5 text-rose-700">
                            {{ order.status_pembayaran === 'expired'
                                ? 'Batas waktu pembayaran QRIS telah habis sehingga pesanan dibatalkan otomatis dan stok menu dikembalikan.'
                                : 'Pesanan ini telah dibatalkan. Silakan buat pesanan baru jika masih ingin memesan.' }}
                        </p>
                    </div>
                </div>

                <div v-else class="p-4 sm:p-6">
                    <div class="space-y-0">
                        <article v-for="(stage, index) in stages" :key="stage.label" class="relative flex gap-3 pb-6 last:pb-0">
                            <div class="relative flex w-7 shrink-0 justify-center">
                                <span class="z-10 flex h-7 w-7 items-center justify-center rounded-full" :class="index <= stageForPesanan(pesanan) ? 'bg-[#0b3c6f] text-white' : 'bg-[#edf1f6] text-[#94a3b8]'">
                                    <MahasiswaIcon :name="index <= stageForPesanan(pesanan) ? 'check' : 'clock'" :size="14" />
                                </span>
                                <span v-if="index < stages.length - 1" class="absolute top-7 h-full w-px" :class="index < stageForPesanan(pesanan) ? 'bg-[#0b3c6f]' : 'bg-[#e5eaf1]'" />
                            </div>
                            <div class="min-w-0 pt-0.5">
                                <p class="text-sm font-semibold" :class="index <= stageForPesanan(pesanan) ? 'text-[#172033]' : 'text-[#94a3b8]'">{{ stage.label }}</p>
                                <p class="mt-1 text-xs text-[#66758a]">{{ stage.description }}</p>
                            </div>
                        </article>
                    </div>
                </div>

                <div class="border-t border-[#edf1f6] bg-[#fafbfd] p-4 sm:px-6">
                    <div v-for="item in pesanan.menu_pesanans || []" :key="item.id" class="flex justify-between gap-3 py-1 text-xs text-[#475569]">
                        <div class="min-w-0">
                            <span>{{ item.jumlah }}× {{ item.nama_menu }}</span>
                            <p v-if="item.catatan" class="mt-0.5 text-[11px] text-[#66758a]">Catatan: {{ item.catatan }}</p>
                        </div>
                        <span class="shrink-0 font-semibold text-[#172033]">{{ formatRupiah(item.harga * item.jumlah) }}</span>
                    </div>
                </div>
            </section>
        </div>

        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center">
            <p class="text-sm font-semibold text-[#172033]">Belum ada pesanan aktif</p>
            <p class="mt-1 text-xs text-[#66758a]">Pesanan yang kamu buat akan muncul di sini.</p>
            <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">
                Pesan makanan
            </Link>
        </section>

        <div class="flex flex-wrap gap-2">
            <Link href="/mahasiswa/riwayat-pesanan" class="inline-flex h-10 items-center rounded-lg border border-[#dce4ee] bg-white px-4 text-xs font-semibold text-[#0b3c6f]">
                Riwayat pesanan
            </Link>
            <Link href="/mahasiswa/home" class="inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">
                Kembali ke beranda
            </Link>
        </div>
    </div>
</template>
