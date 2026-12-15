<script setup>
import { computed, onMounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { formatRupiah } from '../../Utils/mahasiswa'

const props = defineProps({
    transaksi: { type: Object, required: true },
})

const formattedDate = computed(() => {
    if (!props.transaksi?.created_at) return '-'
    return new Date(props.transaksi.created_at).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
})

const stanSummary = computed(() => {
    const pesanans = props.transaksi?.pesanans || []
    if (pesanans.length === 1) {
        return pesanans[0].stan?.nama_stan || 'Foodcourt UNESA'
    }
    return 'Foodcourt UNESA'
})

function printReceipt() {
    window.print()
}

onMounted(() => {
    if (typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('print') === '1') {
        window.setTimeout(() => window.print(), 250)
    }
})
</script>

<template>
    <Head :title="`Struk ${transaksi.kode_transaksi}`" />

    <div class="min-h-screen bg-white px-4 py-4 text-[#111] print:p-0" style="font-family: Arial, sans-serif;">
        <div class="mx-auto mb-4 flex w-[300px] items-center justify-between gap-2 print:hidden">
            <Link
                href="/mahasiswa/riwayat-pesanan"
                class="inline-flex h-8 items-center rounded border border-[#999] bg-white px-3 text-xs font-semibold text-[#111] hover:bg-neutral-100"
            >
                ← Kembali
            </Link>
            <button
                type="button"
                class="inline-flex h-8 items-center rounded bg-[#111] px-3 text-xs font-semibold text-white hover:bg-neutral-800"
                @click="printReceipt"
            >
                Cetak struk
            </button>
        </div>

        <main class="mx-auto w-[300px] text-[12px] text-[#111] print:m-0">
            <h1 class="m-0 mb-1 text-center text-[15px] font-bold">
                {{ stanSummary }}
            </h1>
            <div class="mb-2.5 text-center text-[11px] text-[#555]">
                <div>{{ transaksi.kode_transaksi }} · {{ String(transaksi.metode_pembayaran || 'QRIS').toUpperCase() }}</div>
                <div>{{ formattedDate }}</div>
            </div>

            <div class="my-2 border-t border-dashed border-[#999]"></div>

            <div class="space-y-0.5 text-[12px]">
                <div>
                    <strong>Pelanggan:</strong> {{ transaksi.pembeli?.name || 'Mahasiswa' }}<span v-if="transaksi.pembeli?.mahasiswa?.nim"> ({{ transaksi.pembeli.mahasiswa.nim }})</span>
                </div>
                <div>
                    <strong>Pembayaran:</strong> {{ String(transaksi.status_pembayaran || '').toUpperCase() }}
                </div>
            </div>

            <div v-for="pesanan in transaksi.pesanans || []" :key="pesanan.id">
                <div class="my-2 border-t border-dashed border-[#999]"></div>
                <div class="mb-1 flex justify-between gap-2 text-[11px] text-[#555]">
                    <span><strong>{{ pesanan.stan?.nama_stan || 'Tenant' }}</strong> · {{ pesanan.nomor_antrean }}</span>
                    <span>{{ pesanan.lokasi_pengantaran }}</span>
                </div>
                <table class="w-full border-collapse">
                    <tbody>
                        <tr v-for="item in pesanan.menu_pesanans || []" :key="item.id">
                            <td class="py-1 align-top">
                                {{ item.jumlah }}x {{ item.nama_menu }}
                                <div v-for="(addon, idx) in item.addons || []" :key="idx" class="text-[11px] text-[#555]">
                                    + {{ addon.nama_grup ? `${addon.nama_grup}: ` : '' }}{{ addon.nama_opsi }}<span v-if="Number(addon.harga_tambahan) > 0"> (+{{ formatRupiah(addon.harga_tambahan) }})</span>
                                </div>
                                <div v-if="item.catatan" class="text-[11px] text-[#555]">
                                    Catatan: {{ item.catatan }}
                                </div>
                            </td>
                            <td class="py-1 text-right align-top whitespace-nowrap">
                                {{ formatRupiah(Number(item.harga) * Number(item.jumlah)) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="my-2 border-t border-dashed border-[#999]"></div>

            <div class="mt-1.5 flex justify-between text-[14px] font-bold">
                <span>Total</span>
                <span>{{ formatRupiah(transaksi.total_bayar) }}</span>
            </div>
        </main>
    </div>
</template>
