
<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import Lenis from 'lenis'
import 'lenis/dist/lenis.css'
import { Head, Link, router } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import { formatRupiah, imageUrl, mahasiswaStore } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    transaksis: { type: Array, default: () => [] },
    activeFilter: { type: String, default: 'Semua' },
    pagination: { type: Object, default: null },
})

const filter = ref(props.activeFilter || 'Semua')
const transaksiList = ref(props.transaksis || [])
const reorderingKode = ref('')
const activeReviewPesananId = ref(null)
const reviewRating = ref(5)
const reviewComment = ref('')
const submittingReview = ref(false)
const toast = ref('')
let toastTimer = null

function showToast(message) {
    toast.value = message
    window.clearTimeout(toastTimer)
    toastTimer = window.setTimeout(() => { toast.value = '' }, 3400)
}

async function reorder(order) {
    if (!order?.kode_transaksi || reorderingKode.value) return
    reorderingKode.value = order.kode_transaksi
    try {
        const payload = await mahasiswaStore.reorderTransaction(order.kode_transaksi)
        showToast(payload.message || 'Menu berhasil ditambahkan ke keranjang.')
    } catch (error) {
        showToast(error.message || 'Gagal menambahkan pesanan ke keranjang.')
    } finally {
        reorderingKode.value = ''
    }
}

function openReviewForm(pesanan) {
    if (activeReviewPesananId.value === pesanan.id) {
        activeReviewPesananId.value = null
        return
    }
    activeReviewPesananId.value = pesanan.id
    reviewRating.value = 5
    reviewComment.value = ''
}

async function submitReview(pesanan) {
    if (!pesanan?.id || submittingReview.value) return
    submittingReview.value = true
    try {
        const payload = await mahasiswaStore.submitReview(pesanan.id, {
            rating: reviewRating.value,
            komentar: reviewComment.value,
        })
        pesanan.ulasan = payload.data
        activeReviewPesananId.value = null
        reviewComment.value = ''
        showToast(payload.message || 'Ulasan berhasil disimpan.')
    } catch (error) {
        showToast(error.message || 'Gagal mengirim ulasan.')
    } finally {
        submittingReview.value = false
    }
}

let lenisInstance = null
let revealObserver = null

// Observer untuk animasi kemunculan elemen.
function getRevealObserver() {
    if (revealObserver || !('IntersectionObserver' in window)) return revealObserver

    const content = document.querySelector('.mahasiswa-content')
    const scrollWrapper = content?.parentElement || null

    revealObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return

            entry.target.classList.add('is-revealed')
            revealObserver?.unobserve(entry.target)
        })
    }, {
        root: scrollWrapper,
        threshold: 0.12,
        rootMargin: '0px 0px -40px 0px',
    })

    return revealObserver
}

// Directive scroll reveal.
const vReveal = {
    mounted(el, binding) {
        const delay = Math.min(Math.max(Number(binding.value) || 0, 0), 450)

        el.classList.add('scroll-reveal')
        el.style.setProperty('--reveal-delay', `${delay}ms`)

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            el.classList.add('is-revealed')
            return
        }

        const observer = getRevealObserver()
        observer?.observe(el)
        el._revealObserver = observer
    },

    updated(el, binding) {
        const delay = Math.min(Math.max(Number(binding.value) || 0, 0), 450)
        el.style.setProperty('--reveal-delay', `${delay}ms`)
    },

    unmounted(el) {
        el._revealObserver?.unobserve(el)
        delete el._revealObserver
    },
}

// Lenis memakai area scroll internal MahasiswaLayout.
function initLenisScroll() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

    const content = document.querySelector('.mahasiswa-content')
    const wrapper = content?.parentElement

    if (!wrapper || !content) return

    lenisInstance = new Lenis({
        wrapper,
        content,
        eventsTarget: wrapper,
        smoothWheel: true,
        lerp: 0.085,
        wheelMultiplier: 0.9,
        syncTouch: false,
        autoRaf: true,
        anchors: true,
    })
}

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
    if (transaksi.status_pembayaran === 'refunded') return 'dana dikembalikan'
    if (['expired', 'cancelled', 'failed'].includes(transaksi.status_pembayaran)) return 'dibatalkan'

    const statuses = (transaksi.pesanans || []).map(p => p.status)

    if (statuses.includes('siap diambil')) return 'siap diambil'
    if (statuses.includes('sedang diproses')) return 'sedang diproses'
    if (statuses.length && statuses.every(s => s === 'dibatalkan')) return 'dibatalkan'
    if (statuses.length && statuses.includes('selesai') && statuses.every(s => ['selesai', 'dibatalkan'].includes(s))) {
        return 'selesai'
    }

    return transaksi.status || 'sedang diproses'
}

function latestRefund(order) {
    const refunds = order?.refunds || []
    return refunds.length ? refunds[refunds.length - 1] : null
}

function refundStatusLabel(status) {
    return {
        pending: 'Menunggu persetujuan',
        approved: 'Disetujui',
        processed: 'Dana dikembalikan',
        rejected: 'Ditolak',
    }[status] || status
}

const orders = computed(() =>
    transaksiList.value.filter(transaksi => {
        const status = summaryStatus(transaksi)

        if (filter.value === 'Semua') return true
        if (filter.value === 'Menunggu pembayaran') return status === 'menunggu pembayaran'
        if (filter.value === 'Diproses') return ['sedang diproses', 'siap diambil'].includes(status)
        if (filter.value === 'Dibatalkan') return ['dibatalkan', 'dana dikembalikan', 'expired', 'cancelled'].includes(status)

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
    if (status === 'dibatalkan' || status === 'dana dikembalikan') return 'bg-rose-50 text-rose-700'

    return 'bg-amber-50 text-amber-700'
}

onMounted(() => {
    initLenisScroll()
})

onBeforeUnmount(() => {
    lenisInstance?.destroy()
    lenisInstance = null

    revealObserver?.disconnect()
    revealObserver = null
})
</script>

<template>
    <Head title="Riwayat Pesanan · Foodcourt UNESA"/>

    <div class="w-full min-w-0 space-y-6">

        <!-- HEADER -->
        <header v-reveal class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">
                RIWAYAT PESANAN
            </h1>

            <span class="inline-flex h-9 items-center gap-2 rounded-lg border border-[#dce4ee] bg-white px-3.5 text-xs font-semibold text-[#111827]">
                <MahasiswaIcon name="receipt" :size="16"/>
                {{ pagination?.total ?? transaksiList.length }} transaksi
            </span>
        </header>

        <!-- FILTER STATUS -->
        <section v-reveal="100" class="space-y-3 rounded-xl border border-[#e1e7ef] bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center gap-2">
                <MahasiswaIcon name="filter" :size="17" class="text-[#0b3c6f]"/>
                <h2 class="text-sm font-bold text-[#111827]">Filter pesanan</h2>
            </div>

            <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <button
                    v-for="(item, index) in ['Semua', 'Menunggu pembayaran', 'Diproses', 'Selesai', 'Dibatalkan']"
                    :key="item"
                    v-reveal="index * 45"
                    type="button"
                    class="h-9 shrink-0 rounded-full border px-4 text-xs font-semibold transition duration-200 sm:h-10 sm:text-sm"
                    :class="filter === item ? 'border-[#0b3c6f] bg-[#0b3c6f] text-white shadow-sm' : 'border-[#dce4ee] bg-white text-[#475569] hover:border-[#b8c9dc] hover:bg-[#f8fafc]'"
                    @click="selectFilter(item)"
                >
                    {{ item }}
                </button>
            </div>
        </section>

        <!-- DAFTAR TRANSAKSI -->
        <section v-if="orders.length" class="space-y-3.5">

            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#111827] sm:text-lg">Daftar transaksi</h2>
                    <p class="mt-0.5 text-xs text-[#66758a]">{{ orders.length }} transaksi pada halaman ini.</p>
                </div>
            </div>

            <article
                v-for="(order, index) in orders"
                :key="order.kode_transaksi"
                v-reveal="index * 65"
                class="group overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-[#b8c9dc] hover:shadow-md"
            >
                <!-- HEADER TRANSAKSI -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f6] px-4 py-3.5 sm:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#edf3fa] text-[#0b3c6f]">
                            <MahasiswaIcon name="receipt" :size="19"/>
                        </span>

                        <div class="min-w-0">
                            <p class="break-all text-sm font-bold text-[#111827]">
                                {{ order.kode_transaksi }}
                            </p>
                            <p class="mt-1 text-xs text-[#66758a]">
                                {{ dateLabel(order.created_at) }}
                            </p>
                        </div>
                    </div>

                    <span
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold capitalize"
                        :class="statusClass(summaryStatus(order))"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                        {{ summaryStatus(order) }}
                    </span>
                </div>

                <!-- DETAIL ITEM PESANAN -->
                <div class="divide-y divide-[#edf1f6] px-4 sm:px-5">
                    <template v-for="pesanan in order.pesanans || []" :key="pesanan.id">
                        <div
                            v-for="item in pesanan.menu_pesanans || []"
                            :key="item.id"
                            class="flex min-w-0 items-center gap-3 py-3.5"
                        >
                            <img
                                :src="imageUrl(item.menu?.foto, 'menu')"
                                :alt="item.nama_menu"
                                loading="lazy"
                                class="h-14 w-16 shrink-0 rounded-lg border border-[#edf1f6] bg-[#f8fafc] object-cover sm:h-16 sm:w-20"
                            >

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-[#111827]">
                                    {{ item.jumlah }}× {{ item.nama_menu }}
                                </p>
                                <p class="mt-1 truncate text-xs text-[#66758a]">
                                    {{ pesanan.stan?.nama_stan || 'Tenant' }} · {{ pesanan.nomor_antrean }}
                                </p>
                                <ul v-if="item.addons?.length" class="mt-1 space-y-0.5 text-xs text-[#475569]">
                                    <li v-for="(addon, idx) in item.addons" :key="idx">
                                        + {{ addon.nama_grup ? `${addon.nama_grup}: ` : '' }}{{ addon.nama_opsi }}
                                        <span v-if="Number(addon.harga_tambahan) > 0">(+{{ formatRupiah(addon.harga_tambahan) }})</span>
                                    </li>
                                </ul>
                                <p v-if="item.catatan" class="mt-1 truncate text-xs text-[#66758a]">
                                    Catatan: {{ item.catatan }}
                                </p>
                            </div>

                            <span class="shrink-0 text-sm font-bold text-[#111827]">
                                {{ formatRupiah(item.harga * item.jumlah) }}
                            </span>
                        </div>

                        <div v-if="pesanan.status === 'selesai'" class="bg-[#fafbfd] py-3">
                            <div v-if="pesanan.ulasan" class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 font-bold text-amber-700 ring-1 ring-inset ring-amber-200">
                                        <MahasiswaIcon name="star-filled" :size="12" class="text-amber-500"/>
                                        {{ pesanan.ulasan.rating }}/5
                                    </span>
                                    <span class="truncate text-[#66758a]">
                                        {{ pesanan.ulasan.komentar || `Ulasan untuk ${pesanan.stan?.nama_stan || 'tenant'}` }}
                                    </span>
                                </div>
                                <span class="text-[11px] font-medium text-emerald-700">Sudah diulas</span>
                            </div>

                            <div v-else>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs text-[#66758a]">
                                        Bagaimana pesanan dari <strong class="font-semibold text-[#111827]">{{ pesanan.stan?.nama_stan || 'tenant' }}</strong>?
                                    </span>
                                    <button
                                        type="button"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#dce4ee] bg-white px-3 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                                        @click="openReviewForm(pesanan)"
                                    >
                                        <MahasiswaIcon name="star" :size="13"/>
                                        {{ activeReviewPesananId === pesanan.id ? 'Tutup' : 'Beri Ulasan' }}
                                    </button>
                                </div>

                                <form v-if="activeReviewPesananId === pesanan.id" class="mt-3 space-y-2.5 rounded-xl border border-[#dce4ee] bg-white p-3" @submit.prevent="submitReview(pesanan)">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-semibold text-[#111827]">Rating:</span>
                                        <div class="flex items-center gap-1">
                                            <button
                                                v-for="star in 5"
                                                :key="star"
                                                type="button"
                                                class="rounded p-1 transition hover:scale-110"
                                                :class="star <= reviewRating ? 'text-amber-500' : 'text-[#cbd5e1]'"
                                                :aria-label="`Beri ${star} bintang`"
                                                @click="reviewRating = star"
                                            >
                                                <MahasiswaIcon :name="star <= reviewRating ? 'star-filled' : 'star'" :size="18"/>
                                            </button>
                                        </div>
                                        <span class="text-xs font-semibold text-[#66758a]">{{ reviewRating }} / 5</span>
                                    </div>

                                    <input
                                        v-model="reviewComment"
                                        type="text"
                                        maxlength="500"
                                        placeholder="Tulis komentar singkat (opsional)..."
                                        class="h-9 w-full rounded-lg border border-[#dce4ee] bg-[#fafbfd] px-3 text-xs text-[#111827] outline-none focus:border-[#0b3c6f]"
                                    >

                                    <div class="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            class="h-8 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#66758a] hover:bg-[#f5f7fa]"
                                            @click="activeReviewPesananId = null"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="submit"
                                            class="h-8 rounded-lg bg-[#0b3c6f] px-3.5 text-xs font-semibold text-white transition hover:bg-[#164d80] disabled:bg-slate-300"
                                            :disabled="submittingReview"
                                        >
                                            {{ submittingReview ? 'Mengirim...' : 'Kirim Ulasan' }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- FOOTER TRANSAKSI -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-3.5 sm:px-5">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-[#66758a]">Total pembayaran</p>
                        <p class="mt-1 text-lg font-extrabold text-[#0b3c6f]">
                            {{ formatRupiah(order.total_bayar) }}
                        </p>
                        <p v-if="latestRefund(order)" class="mt-1 text-xs font-semibold text-blue-700">
                            Refund: {{ refundStatusLabel(latestRefund(order).status) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            v-if="order.status_pembayaran === 'paid'"
                            :href="`/mahasiswa/struk/${encodeURIComponent(order.kode_transaksi)}`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                        >
                            <MahasiswaIcon name="receipt" :size="15"/>
                            Struk
                        </a>

                        <button
                            v-if="summaryStatus(order) === 'selesai'"
                            type="button"
                            class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="reorderingKode === order.kode_transaksi"
                            @click="reorder(order)"
                        >
                            <MahasiswaIcon name="cart" :size="15"/>
                            {{ reorderingKode === order.kode_transaksi ? 'Memproses...' : 'Pesan Lagi' }}
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80]"
                            @click="router.visit(order.status_pembayaran === 'pending' ? `/mahasiswa/pembayaran?order=${encodeURIComponent(order.kode_transaksi)}` : `/mahasiswa/status-pesanan/${encodeURIComponent(order.kode_transaksi)}`)"
                        >
                            {{ order.status_pembayaran === 'pending' ? 'Lanjutkan bayar' : 'Detail status' }}
                            <MahasiswaIcon name="chevron-right" :size="15"/>
                        </button>
                    </div>
                </div>
            </article>
        </section>

        <!-- EMPTY STATE -->
        <section v-else v-reveal class="rounded-2xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center shadow-sm">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#edf3fa] text-[#0b3c6f]">
                <MahasiswaIcon name="receipt" :size="25"/>
            </span>
            <h2 class="mt-4 text-base font-bold text-[#111827]">
                Belum ada riwayat pesanan
            </h2>
            <p class="mt-1 text-sm text-[#66758a]">
                Pesanan yang kamu buat akan tercatat di halaman ini.
            </p>
            <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center gap-2 rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white transition hover:bg-[#164d80]">
                Mulai pesan
                <MahasiswaIcon name="chevron-right" :size="14"/>
            </Link>
        </section>

        <!-- PAGINATION -->
        <div
            v-if="pagination && pagination.last_page > 1"
            v-reveal
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#dce4ee] bg-white px-4 py-3.5 shadow-sm"
        >
            <span class="text-xs text-[#66758a]">
                Halaman {{ pagination.current_page }} dari {{ pagination.last_page }} · {{ pagination.total }} transaksi
            </span>

            <div class="flex items-center gap-2">
                <Link
                    v-if="pagination.prev_page_url"
                    :href="pagination.prev_page_url"
                    class="inline-flex h-9 items-center gap-1 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#f5f7fa]"
                >
                    <MahasiswaIcon name="chevron-left" :size="14"/>
                    Sebelumnya
                </Link>
                <span v-else class="inline-flex h-9 items-center rounded-lg border border-[#edf1f6] px-3 text-xs font-semibold text-[#94a3b8]">
                    Sebelumnya
                </span>

                <Link
                    v-if="pagination.next_page_url"
                    :href="pagination.next_page_url"
                    class="inline-flex h-9 items-center gap-1 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#f5f7fa]"
                >
                    Berikutnya
                    <MahasiswaIcon name="chevron-right" :size="14"/>
                </Link>
                <span v-else class="inline-flex h-9 items-center rounded-lg border border-[#edf1f6] px-3 text-xs font-semibold text-[#94a3b8]">
                    Berikutnya
                </span>
            </div>
        </div>
    </div>

    <div v-if="toast" class="fixed inset-x-3 z-[80] flex items-center justify-between gap-3 rounded-xl bg-[#111827] px-4 py-3 text-sm font-medium text-white shadow-xl sm:inset-x-auto sm:left-1/2 sm:w-auto sm:max-w-md sm:-translate-x-1/2" :class="mahasiswaStore.itemCount > 0 ? 'bottom-24' : 'bottom-5'">
        <span class="min-w-0 flex-1">{{ toast }}</span>
        <Link href="/mahasiswa/cart" class="shrink-0 font-bold text-[#f6c453] hover:underline">Lihat keranjang →</Link>
    </div>
</template>

<style scoped>
.scroll-reveal {
    opacity: 0;
    transform: translate3d(0, 26px, 0) scale(.99);
    filter: blur(2px);
    transition:
        opacity 700ms cubic-bezier(.22, 1, .36, 1),
        transform 700ms cubic-bezier(.22, 1, .36, 1),
        filter 700ms cubic-bezier(.22, 1, .36, 1);
    transition-delay: var(--reveal-delay, 0ms);
    will-change: opacity, transform, filter;
}

.scroll-reveal.is-revealed {
    opacity: 1;
    transform: translate3d(0, 0, 0) scale(1);
    filter: blur(0);
}

@media (prefers-reduced-motion: reduce) {
    .scroll-reveal,
    .scroll-reveal.is-revealed {
        opacity: 1;
        transform: none;
        filter: none;
        transition: none;
        will-change: auto;
    }
}
</style>
