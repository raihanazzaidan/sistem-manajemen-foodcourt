<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import { formatRupiah, imageUrl } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    transaksis: { type: Array, default: () => [] },
    activeFilter: { type: String, default: 'Semua' },
    pagination: { type: Object, default: null },
})

const filter = ref(props.activeFilter || 'Semua')
const transaksiList = ref(props.transaksis || [])

watch(
    () => props.transaksis,
    (next) => {
        transaksiList.value = next || []
    }
)

watch(
    () => props.activeFilter,
    (next) => {
        filter.value = next || 'Semua'
    }
)

function selectFilter(item) {
    filter.value = item
    router.get(
        '/mahasiswa/riwayat-pesanan',
        item === 'Semua' ? {} : { status: item },
        { preserveState: true, preserveScroll: true, replace: true }
    )
}

function summaryStatus(transaksi) {
    if (transaksi.status_pembayaran === 'pending') return 'menunggu pembayaran'
    const statuses = (transaksi.pesanans || []).map(p => p.status)
    if (statuses.includes('siap diambil')) return 'siap diambil'
    if (statuses.includes('sedang diproses')) return 'sedang diproses'
    if (statuses.length && statuses.every(s => s === 'selesai')) return 'selesai'
    if (statuses.length && statuses.every(s => s === 'dibatalkan')) return 'dibatalkan'
    return transaksi.status || 'sedang diproses'
}

const orders = computed(() =>
    transaksiList.value.filter(transaksi => {
        const status = summaryStatus(transaksi)
        if (filter.value === 'Semua') return true
        if (filter.value === 'Menunggu pembayaran') return status === 'menunggu pembayaran'
        if (filter.value === 'Diproses') return ['sedang diproses', 'siap diambil'].includes(status)
        if (filter.value === 'Dibatalkan') return ['dibatalkan', 'expired', 'cancelled'].includes(status)
        return status === 'selesai'
    })
)

function dateLabel(value) {
    if (!value) return '-'
    return new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
}

function statusClass(status) {
    if (status === 'sedang diproses' || status === 'siap diambil') return 'bg-blue-50 text-blue-700'
    if (status === 'selesai') return 'bg-emerald-50 text-emerald-700'
    if (status === 'dibatalkan') return 'bg-rose-50 text-rose-700'
    return 'bg-amber-50 text-amber-700'
}
</script>

<template>
    <Head title="Riwayat Pesanan · Foodcourt UNESA" />

    <div class="space-y-5">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Aktivitas</p>
            <h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Riwayat pesanan</h1>
            <p class="mt-1 text-xs text-[#66758a] sm:text-sm">Semua pesanan yang pernah kamu buat.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <button v-for="item in ['Semua', 'Menunggu pembayaran', 'Diproses', 'Selesai', 'Dibatalkan']" :key="item" type="button" class="rounded-full px-3 py-2 text-xs font-semibold" :class="filter === item ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-[#475569]'" @click="selectFilter(item)">
                {{ item }}
            </button>
        </div>

        <div v-if="orders.length" class="space-y-3">
            <article v-for="order in orders" :key="order.kode_transaksi" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf1f6] px-4 py-3">
                    <div>
                        <p class="text-xs font-bold text-[#172033]">{{ order.kode_transaksi }}</p>
                        <p class="mt-1 text-[11px] text-[#66758a]">{{ dateLabel(order.created_at) }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-semibold capitalize" :class="statusClass(summaryStatus(order))">
                        {{ summaryStatus(order) }}
                    </span>
                </div>

                <div class="space-y-2 px-4 py-3">
                    <template v-for="pesanan in order.pesanans || []" :key="pesanan.id">
                        <div v-for="item in pesanan.menu_pesanans || []" :key="item.id" class="flex items-center gap-3">
                            <img :src="imageUrl(item.menu?.foto, 'menu')" :alt="item.nama_menu" class="h-12 w-14 rounded-md object-cover">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-[#172033]">{{ item.jumlah }}× {{ item.nama_menu }}</p>
                                <p class="text-[11px] text-[#66758a]">{{ pesanan.stan?.nama_stan || 'Tenant' }} · {{ pesanan.nomor_antrean }}</p>
                                <p v-if="item.catatan" class="mt-0.5 truncate text-[10px] text-[#8b99aa]">Catatan: {{ item.catatan }}</p>
                            </div>
                            <span class="text-xs font-semibold text-[#172033]">{{ formatRupiah(item.harga * item.jumlah) }}</span>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-between border-t border-[#edf1f6] px-4 py-3">
                    <div>
                        <p class="text-[10px] text-[#66758a]">Total</p>
                        <p class="mt-0.5 text-sm font-bold text-[#0b3c6f]">{{ formatRupiah(order.total_bayar) }}</p>
                        <p v-if="order.refunds?.length" class="mt-0.5 text-[10px] font-semibold text-blue-700">
                            Refund: {{ order.refunds[0].status }}
                        </p>
                    </div>
                    <button type="button" class="inline-flex h-9 items-center gap-1 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]" @click="router.visit(order.status_pembayaran === 'pending' ? `/mahasiswa/pembayaran?order=${encodeURIComponent(order.kode_transaksi)}` : `/mahasiswa/status-pesanan/${encodeURIComponent(order.kode_transaksi)}`)">
                        {{ order.status_pembayaran === 'pending' ? 'Lanjutkan bayar' : 'Detail status' }}
                        <MahasiswaIcon name="chevron-right" :size="14" />
                    </button>
                </div>
            </article>
        </div>

        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#edf3fa] text-[#0b3c6f]">
                <MahasiswaIcon name="receipt" :size="25" />
            </span>
            <h2 class="mt-4 text-sm font-bold text-[#172033]">Belum ada riwayat pesanan</h2>
            <p class="mt-1 text-xs text-[#66758a]">Pesanan yang kamu buat akan tercatat di halaman ini.</p>
            <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">
                Mulai pesan
            </Link>
        </section>

        <div v-if="pagination && pagination.last_page > 1" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#dce4ee] bg-white px-4 py-3 text-xs">
            <span class="text-[#66758a]">
                Halaman {{ pagination.current_page }} dari {{ pagination.last_page }} · {{ pagination.total }} transaksi
            </span>
            <div class="flex items-center gap-2">
                <Link v-if="pagination.prev_page_url" :href="pagination.prev_page_url" class="inline-flex h-8 items-center rounded-lg border border-[#dce4ee] px-3 font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]">
                    Sebelumnya
                </Link>
                <span v-else class="inline-flex h-8 items-center rounded-lg border border-[#edf1f6] px-3 font-semibold text-[#94a3b8]">
                    Sebelumnya
                </span>
                <Link v-if="pagination.next_page_url" :href="pagination.next_page_url" class="inline-flex h-8 items-center rounded-lg border border-[#dce4ee] px-3 font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]">
                    Berikutnya
                </Link>
                <span v-else class="inline-flex h-8 items-center rounded-lg border border-[#edf1f6] px-3 font-semibold text-[#94a3b8]">
                    Berikutnya
                </span>
            </div>
        </div>
    </div>
</template>
