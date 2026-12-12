<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatCurrency, formatDateTime, formatNumber, localDate, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const stan = ref(props.stan)
const activeTab = ref('pesanan')
const summary = ref({
    jumlah_pesanan_lunas: 0,
    jumlah_belum_dicairkan: 0,
    jumlah_sudah_dicairkan: 0,
    total_pendapatan: 0,
    total_belum_dicairkan: 0,
    total_sudah_dicairkan: 0,
})
const allOrders = ref([])
const filteredOrders = ref([])
const withdrawals = ref([])
const saldoBisaDitarik = ref(0)
const loading = ref(false)
const loadingWithdraw = ref(false)
const submittingWithdraw = ref(false)
const errorMessage = ref('')
const withdrawError = ref('')
const withdrawSuccess = ref('')
const statusFilter = ref('semua')
const periodPreset = ref('semua')
const showCustomRange = ref(false)
const tanggalMulai = ref('')
const tanggalSelesai = ref('')
const selectedOrder = ref(null)
const showWithdrawModal = ref(false)

const withdrawForm = ref({ catatan_tenant: '' })

const hasPendingWithdrawal = computed(() => withdrawals.value.some(w => w.status === 'menunggu'))

const todayStats = computed(() => {
    const todayStr = localDate()
    const list = allOrders.value.filter(order => {
        const raw = order.transaksi?.paid_at || order.transaksi?.waktu_pembayaran || order.created_at
        if (!raw) return false
        const d = new Date(raw)
        const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
        return key === todayStr
    })
    return {
        count: list.length,
        total: list.reduce((sum, item) => sum + Number(item.total_harga || 0), 0),
    }
})

const filteredTotal = computed(() => filteredOrders.value.reduce((sum, item) => sum + Number(item.total_harga || 0), 0))

function formatDateInput(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

async function applyPeriodPreset(preset) {
    periodPreset.value = preset
    const now = new Date()
    if (preset === 'semua') {
        tanggalMulai.value = ''
        tanggalSelesai.value = ''
    } else if (preset === 'hari_ini') {
        tanggalMulai.value = formatDateInput(now)
        tanggalSelesai.value = formatDateInput(now)
    } else if (preset === '7_hari') {
        const start = new Date(now)
        start.setDate(now.getDate() - 6)
        tanggalMulai.value = formatDateInput(start)
        tanggalSelesai.value = formatDateInput(now)
    } else if (preset === 'bulan_ini') {
        tanggalMulai.value = formatDateInput(new Date(now.getFullYear(), now.getMonth(), 1))
        tanggalSelesai.value = formatDateInput(now)
    }
    await loadPendapatan()
}

async function selectSettlement(val) {
    statusFilter.value = val
    await loadPendapatan()
}

async function loadPendapatan() {
    loading.value = true
    errorMessage.value = ''
    const params = new URLSearchParams()
    if (statusFilter.value !== 'semua') params.set('status_settlement', statusFilter.value)
    if (tanggalMulai.value) params.set('tanggal_mulai', tanggalMulai.value)
    if (tanggalSelesai.value) params.set('tanggal_selesai', tanggalSelesai.value)

    try {
        const payload = await tenantRequest(`/api/penjual/pendapatan${params.toString() ? `?${params.toString()}` : ''}`)
        const data = payload.data || {}
        stan.value = data.stan || stan.value
        summary.value = {
            jumlah_pesanan_lunas: Number(data.ringkasan?.jumlah_pesanan_lunas || 0),
            jumlah_belum_dicairkan: Number(data.ringkasan?.jumlah_belum_dicairkan || 0),
            jumlah_sudah_dicairkan: Number(data.ringkasan?.jumlah_sudah_dicairkan || 0),
            total_pendapatan: Number(data.ringkasan?.total_pendapatan || 0),
            total_belum_dicairkan: Number(data.ringkasan?.saldo_belum_dicairkan || 0),
            total_sudah_dicairkan: Number(data.ringkasan?.saldo_sudah_dicairkan || 0),
        }
        filteredOrders.value = Array.isArray(data.pesanans) ? data.pesanans : []
        if (!statusFilter.value || (statusFilter.value === 'semua' && !tanggalMulai.value && !tanggalSelesai.value)) {
            allOrders.value = filteredOrders.value
        }
    } catch (error) {
        errorMessage.value = error.message || 'Data pendapatan gagal dimuat.'
    } finally {
        loading.value = false
    }
}

async function loadWithdrawals() {
    if (!stan.value) return

    loadingWithdraw.value = true
    withdrawError.value = ''

    try {
        // Endpoint ini mengembalikan semua pengajuan dan saldo belum dicairkan.
        const payload = await tenantRequest('/api/penjual/pendapatan')
        const data = payload.data || {}
        withdrawals.value = Array.isArray(data.pengajuan_pencairans) ? data.pengajuan_pencairans : []
        saldoBisaDitarik.value = Number(data.ringkasan?.saldo_belum_dicairkan || 0)
        stan.value = data.stan || stan.value
    } catch (error) {
        withdrawError.value = error.message || 'Riwayat pengajuan belum dapat dimuat.'
    } finally {
        loadingWithdraw.value = false
    }
}

async function submitWithdraw() {
    if (!stan.value?.bank_name || !stan.value?.bank_account_name || !stan.value?.bank_account_number) {
        withdrawError.value = 'Lengkapi rekening pencairan melalui Pengaturan Toko terlebih dahulu.'
        return
    }

    submittingWithdraw.value = true
    withdrawError.value = ''
    withdrawSuccess.value = ''

    try {
        const payload = await tenantRequest('/api/penjual/pendapatan/ajukan-pencairan', {
            method: 'POST',
            body: { catatan_tenant: withdrawForm.value.catatan_tenant.trim() || null },
        })

        withdrawSuccess.value = payload.message || 'Pengajuan pencairan berhasil dikirim.'
        showWithdrawModal.value = false
        withdrawForm.value.catatan_tenant = ''
        await Promise.all([loadPendapatan(), loadWithdrawals()])
    } catch (error) {
        withdrawError.value = error.message || 'Pengajuan pencairan gagal.'
    } finally {
        submittingWithdraw.value = false
    }
}

function withdrawalBadge(status) {
    if (status === 'disetujui') return 'bg-[#ecfdf5] text-[#15803d]'
    if (status === 'ditolak') return 'bg-[#fef2f2] text-[#b91c1c]'
    return 'bg-[#fffbeb] text-[#b45309]'
}

function withdrawalLabel(status) {
    if (status === 'disetujui') return 'Disetujui'
    if (status === 'ditolak') return 'Ditolak'
    return 'Menunggu Admin'
}

onMounted(async () => {
    await Promise.all([loadPendapatan(), loadWithdrawals()])
})
</script>

<template>
    <Head title="Pendapatan" />

    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-[#0b3c6f] sm:text-2xl">Pendapatan</h1>
                <p class="text-[11px] text-[#64748b] sm:text-xs">Ringkasan penjualan dan pencairan dana</p>
            </div>
            <button
                type="button"
                @click="loadPendapatan(); loadWithdrawals()"
                :disabled="!stan || loading || loadingWithdraw"
                class="h-8 rounded-lg border border-[#dce4ee] bg-white px-3 text-[11px] font-semibold text-[#1e3a5f] disabled:opacity-50"
            >
                {{ loading ? 'Memuat...' : 'Muat ulang' }}
            </button>
        </div>

        <div v-if="!stan" class="rounded-lg border border-[#fde68a] bg-[#fffbeb] px-3 py-2 text-[11px] text-[#b45309]">
            Akun ini belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan ringkasan pendapatan.
        </div>

        <div v-if="errorMessage" class="rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] text-[#b91c1c]">{{ errorMessage }}</div>
        <div v-if="withdrawSuccess" class="rounded-lg border border-[#bbf7d0] bg-[#f0fdf4] px-3 py-2 text-[11px] text-[#15803d]">{{ withdrawSuccess }}</div>

        <section class="rounded-2xl bg-[#0b3c6f] p-3.5 text-white shadow-sm sm:p-4">
            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-medium text-[#cbd5e1]">Saldo bisa ditarik</p>
                    <p class="mt-0.5 text-2xl font-extrabold">{{ formatCurrency(saldoBisaDitarik) }}</p>
                </div>
                <button
                    type="button"
                    @click="showWithdrawModal = true"
                    :disabled="!stan || saldoBisaDitarik <= 0 || hasPendingWithdrawal"
                    class="h-9 rounded-lg bg-white px-4 text-xs font-bold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:opacity-50"
                >
                    {{ hasPendingWithdrawal ? 'Menunggu Persetujuan Admin' : 'Tarik dana' }}
                </button>
            </div>
            <div class="mt-3 flex items-center justify-between border-t border-white/15 pt-2.5 text-xs">
                <span class="text-[#d7e2ef]">Saldo diperoleh hari ini</span>
                <span class="font-bold">{{ formatCurrency(todayStats.total) }} ({{ formatNumber(todayStats.count) }} pesanan)</span>
            </div>
        </section>

        <div class="grid grid-cols-3 gap-2">
            <div class="rounded-xl border border-[#dce4ee] bg-white p-2.5 shadow-sm">
                <p class="text-[10px] font-semibold text-[#64748b]">Total Online</p>
                <p class="mt-0.5 truncate text-xs font-bold text-[#0b3c6f] sm:text-sm">{{ formatCurrency(summary.total_pendapatan) }}</p>
            </div>
            <div class="rounded-xl border border-[#dce4ee] bg-white p-2.5 shadow-sm">
                <p class="text-[10px] font-semibold text-[#64748b]">Belum Cair</p>
                <p class="mt-0.5 truncate text-xs font-bold text-[#b45309] sm:text-sm">{{ formatCurrency(summary.total_belum_dicairkan) }}</p>
            </div>
            <div class="rounded-xl border border-[#dce4ee] bg-white p-2.5 shadow-sm">
                <p class="text-[10px] font-semibold text-[#64748b]">Sudah Cair</p>
                <p class="mt-0.5 truncate text-xs font-bold text-[#15803d] sm:text-sm">{{ formatCurrency(summary.total_sudah_dicairkan) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-[#e2e8f0]/70 p-1">
            <button type="button" @click="activeTab = 'pesanan'" class="h-8 rounded-lg text-xs font-semibold transition" :class="activeTab === 'pesanan' ? 'bg-white text-[#0b3c6f] shadow-sm' : 'text-[#475569]'">
                Rincian Pesanan ({{ filteredOrders.length }})
            </button>
            <button type="button" @click="activeTab = 'penarikan'" class="h-8 rounded-lg text-xs font-semibold transition" :class="activeTab === 'penarikan' ? 'bg-white text-[#0b3c6f] shadow-sm' : 'text-[#475569]'">
                Riwayat Penarikan ({{ withdrawals.length }})
            </button>
        </div>

        <div v-if="activeTab === 'pesanan'" class="space-y-2.5">
            <div class="space-y-2 rounded-xl border border-[#dce4ee] bg-white p-2.5 shadow-sm">
                <div class="flex gap-1.5 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <button
                        v-for="p in [{ l: 'Semua', v: 'semua' }, { l: 'Hari Ini', v: 'hari_ini' }, { l: '7 Hari', v: '7_hari' }, { l: 'Bulan Ini', v: 'bulan_ini' }]"
                        :key="p.v"
                        type="button"
                        @click="applyPeriodPreset(p.v)"
                        class="h-7 shrink-0 rounded-full px-3 text-[11px] font-semibold transition"
                        :class="periodPreset === p.v ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569]'"
                    >
                        {{ p.l }}
                    </button>
                    <button
                        type="button"
                        @click="showCustomRange = !showCustomRange"
                        class="h-7 shrink-0 rounded-full border border-[#dce4ee] bg-[#f8fafc] px-3 text-[11px] font-semibold text-[#475569]"
                    >
                        {{ showCustomRange ? 'Tutup Tgl' : 'Atur Tgl' }}
                    </button>
                </div>

                <div v-if="showCustomRange" class="grid grid-cols-2 gap-2 pt-0.5">
                    <div>
                        <label class="mb-0.5 block text-[10px] font-semibold text-[#64748b]">Mulai</label>
                        <input v-model="tanggalMulai" type="date" @change="periodPreset = 'custom'; loadPendapatan()" class="h-8 w-full rounded-lg border border-[#dce4ee] px-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-0.5 block text-[10px] font-semibold text-[#64748b]">Selesai</label>
                        <input v-model="tanggalSelesai" type="date" @change="periodPreset = 'custom'; loadPendapatan()" class="h-8 w-full rounded-lg border border-[#dce4ee] px-2 text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="s in [{ l: 'Semua Status', v: 'semua' }, { l: 'Belum Cair', v: 'belum_dicairkan' }, { l: 'Sudah Cair', v: 'sudah_dicairkan' }]"
                        :key="s.v"
                        type="button"
                        @click="selectSettlement(s.v)"
                        class="h-7 rounded-full px-3 text-[11px] font-semibold transition"
                        :class="statusFilter === s.v ? 'bg-[#edf3fa] text-[#0b3c6f] ring-1 ring-[#0b3c6f]' : 'border border-[#dce4ee] bg-white text-[#475569]'"
                    >
                        {{ s.l }}
                    </button>
                </div>
            </div>

            <div class="space-y-2">
                <article
                    v-for="order in filteredOrders"
                    :key="order.id"
                    @click="selectedOrder = order"
                    class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm"
                >
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-[#10233f]">{{ order.nomor_antrean || `#${order.id}` }}</span>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                :class="order.status_settlement === 'sudah_dicairkan' ? 'bg-[#ecfdf5] text-[#15803d]' : 'bg-[#fffbeb] text-[#b45309]'"
                            >
                                {{ order.status_settlement === 'sudah_dicairkan' ? 'Sudah Cair' : 'Belum Cair' }}
                            </span>
                        </div>
                        <p class="mt-0.5 truncate text-[11px] text-[#64748b]">{{ order.pembeli?.name || 'Pembeli' }} • {{ formatDateTime(order.transaksi?.paid_at || order.transaksi?.waktu_pembayaran || order.created_at) }}</p>
                    </div>
                    <span class="shrink-0 text-xs font-bold text-[#0b3c6f]">{{ formatCurrency(order.total_harga) }}</span>
                </article>

                <div v-if="!filteredOrders.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-8 text-center">
                    <p class="text-sm font-semibold text-[#10233f]">Belum ada data pendapatan</p>
                    <p class="mt-0.5 text-xs text-[#64748b]">Tidak ada pesanan online lunas pada filter ini.</p>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-[#dce4ee] bg-white px-3 py-2 text-xs text-[#64748b]">
                    <span>{{ filteredOrders.length }} pesanan</span>
                    <span>Total: <strong class="text-[#0b3c6f]">{{ formatCurrency(filteredTotal) }}</strong></span>
                </div>
            </div>
        </div>

        <div v-else class="space-y-2">
            <div v-if="withdrawError" class="rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] text-[#b91c1c]">{{ withdrawError }}</div>
            <article v-for="w in withdrawals" :key="w.id" class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-[#10233f]">{{ formatCurrency(w.total_nominal) }}</p>
                        <p class="mt-0.5 text-[11px] text-[#64748b]">{{ w.kode_pengajuan }} • {{ w.bank_name }} · {{ w.bank_account_number }}</p>
                        <p class="mt-0.5 text-[10px] text-[#94a3b8]">{{ formatDateTime(w.created_at) }}</p>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="withdrawalBadge(w.status)">{{ withdrawalLabel(w.status) }}</span>
                </div>
                <p v-if="w.catatan_admin" class="mt-2 rounded-lg bg-[#f8fafc] px-2.5 py-1.5 text-[11px] text-[#475569]">Catatan admin: {{ w.catatan_admin }}</p>
                <p v-if="w.catatan_tenant" class="mt-1 text-[11px] text-[#64748b]">Catatan: {{ w.catatan_tenant }}</p>
            </article>
            <div v-if="!withdrawals.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-8 text-center">
                <p class="text-sm font-semibold text-[#10233f]">Belum ada riwayat penarikan</p>
                <p class="mt-0.5 text-xs text-[#64748b]">Pengajuan tarik dana ke admin akan tampil di sini.</p>
            </div>
        </div>
    </div>

    <div v-if="showWithdrawModal" class="fixed inset-0 z-50 flex items-end justify-center bg-[#0f172a]/50 sm:items-center sm:p-4">
        <div class="w-full rounded-t-2xl bg-white p-4 shadow-xl sm:max-w-md sm:rounded-2xl sm:p-5">
            <div class="flex items-center justify-between border-b border-[#eef2f6] pb-2.5">
                <h2 class="text-sm font-bold text-[#10233f]">Ajukan Penarikan Saldo</h2>
                <button type="button" @click="showWithdrawModal = false" class="rounded-md px-2 py-1 text-sm font-bold text-[#64748b]">✕</button>
            </div>
            <div class="mt-3 space-y-3 text-xs">
                <div class="rounded-lg bg-[#edf3fa] px-3 py-2">
                    <p class="text-[11px] text-[#475569]">Saldo yang diajukan</p>
                    <p class="text-base font-extrabold text-[#0b3c6f]">{{ formatCurrency(saldoBisaDitarik) }}</p>
                </div>
                <div class="rounded-xl border border-[#dce4ee] bg-[#f8fafc] p-3">
                    <p class="text-[11px] font-semibold text-[#64748b]">Rekening tujuan pencairan</p>
                    <p class="mt-1 text-sm font-bold text-[#111827]">{{ stan?.bank_name || 'Rekening belum diatur' }}</p>
                    <p class="mt-0.5 text-xs text-[#475569]">{{ stan?.bank_account_name || '-' }} · {{ stan?.bank_account_number || '-' }}</p>
                    <p class="mt-2 text-[11px] text-[#64748b]">Perubahan rekening dilakukan melalui Pengaturan Toko.</p>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-[#334155]">Catatan (opsional)</label>
                    <textarea v-model="withdrawForm.catatan_tenant" rows="2" maxlength="500" placeholder="Tambahkan catatan untuk admin" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2 text-xs outline-none focus:border-[#0b3c6f]"></textarea>
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="button" @click="showWithdrawModal = false" class="h-9 flex-1 rounded-lg border border-[#dce4ee] font-semibold text-[#475569]">Batal</button>
                    <button type="button" @click="submitWithdraw" :disabled="submittingWithdraw || !stan?.bank_name || !stan?.bank_account_name || !stan?.bank_account_number || hasPendingWithdrawal" class="h-9 flex-1 rounded-lg bg-[#0b3c6f] font-semibold text-white disabled:opacity-50">{{ submittingWithdraw ? 'Mengirim...' : 'Kirim Pengajuan' }}</button>
                </div>
            </div>
        </div>
    </div>

    <div v-if="selectedOrder" class="fixed inset-0 z-50 flex items-end justify-center bg-[#0f172a]/50 sm:items-center sm:p-4">
        <div class="max-h-[85vh] w-full overflow-y-auto rounded-t-2xl bg-white p-4 shadow-xl sm:max-w-md sm:rounded-2xl sm:p-5">
            <div class="flex items-center justify-between border-b border-[#eef2f6] pb-2.5">
                <h2 class="text-sm font-bold text-[#10233f]">Detail {{ selectedOrder.nomor_antrean || `#${selectedOrder.id}` }}</h2>
                <button type="button" @click="selectedOrder = null" class="rounded-md px-2 py-1 text-sm font-bold text-[#64748b]">✕</button>
            </div>
            <div class="mt-3 space-y-2 text-xs">
                <div class="flex justify-between"><span class="text-[#64748b]">Pembeli</span><span class="font-semibold">{{ selectedOrder.pembeli?.name || 'Pembeli' }}</span></div>
                <div class="flex justify-between"><span class="text-[#64748b]">Waktu Bayar</span><span>{{ formatDateTime(selectedOrder.transaksi?.waktu_pembayaran || selectedOrder.created_at) }}</span></div>
                <div class="flex justify-between"><span class="text-[#64748b]">Total</span><span class="font-bold text-[#0b3c6f]">{{ formatCurrency(selectedOrder.total_harga) }}</span></div>
            </div>
        </div>
    </div>
</template>