<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import { mahasiswaStore, formatRupiah } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    mejas: { type: Array, default: () => [] },
})

const page = usePage()
const cart = computed(() => mahasiswaStore.state.cart)
const cartError = computed(() => mahasiswaStore.state.cartError)
const loading = computed(() => mahasiswaStore.state.loadingCart && !mahasiswaStore.state.cartLoaded)
const orderType = ref('take-away')
const selectedMejaId = ref('')
const submitting = ref(false)
const error = ref('')

const studentName = computed(() => page.props.auth?.user?.name || 'Mahasiswa UNESA')
const studentEmail = computed(() => page.props.auth?.user?.email || 'mahasiswa@unesa.ac.id')
const scannedMeja = computed(() => page.props.scannedMeja || null)
const hasAppliedScannedMeja = ref(false)

const groups = computed(() => {
    const map = new Map()
    cart.value.forEach(item => {
        const key = item.tenantId ?? item.tenantName
        if (!map.has(key)) {
            map.set(key, {
                id: key,
                name: item.tenantName,
                layananTakeaway: item.layananTakeaway !== false,
                layananDinein: item.layananDinein !== false,
                stanNote: item.stanNote || '',
                eta: item.eta || '10-15 mnt',
                items: [],
            })
        }
        map.get(key).items.push(item)
    })
    return [...map.values()]
})

const canTakeaway = computed(() => groups.value.length > 0 && groups.value.every(group => group.layananTakeaway))
const canDinein = computed(() => groups.value.length > 0 && groups.value.every(group => group.layananDinein))
const hasServiceConflict = computed(() => groups.value.length > 0 && !canTakeaway.value && !canDinein.value)

watch([canTakeaway, canDinein], ([takeawayOk, dineinOk]) => {
    if (orderType.value === 'take-away' && !takeawayOk && dineinOk) {
        orderType.value = 'dine-in'
    } else if (orderType.value === 'dine-in' && !dineinOk && takeawayOk) {
        orderType.value = 'take-away'
        selectedMejaId.value = ''
    }
}, { immediate: true })

watch([scannedMeja, () => props.mejas, canDinein], ([qrMeja, mejasList, dineinOk], [prevQrMeja]) => {
    if (!qrMeja) {
        if (prevQrMeja && String(selectedMejaId.value) === String(prevQrMeja.id)) {
            selectedMejaId.value = ''
            if (canTakeaway.value) {
                orderType.value = 'take-away'
            }
            hasAppliedScannedMeja.value = false
        }
        return
    }
    if (hasAppliedScannedMeja.value && String(prevQrMeja?.id) === String(qrMeja.id)) return
    if (!dineinOk) return
    const matched = mejasList.find(m => String(m.id) === String(qrMeja.id))
    if (matched) {
        orderType.value = 'dine-in'
        selectedMejaId.value = matched.id
        hasAppliedScannedMeja.value = true
    }
}, { immediate: true })

async function submitOrder() {
    if (!cart.value.length || submitting.value || hasServiceConflict.value) return
    if (orderType.value === 'take-away' && !canTakeaway.value) {
        error.value = 'Salah satu stan di keranjang tidak melayani Take-away.'
        return
    }
    if (orderType.value === 'dine-in' && !canDinein.value) {
        error.value = 'Salah satu stan di keranjang tidak melayani Dine-in.'
        return
    }
    if (orderType.value === 'dine-in' && !selectedMejaId.value) {
        error.value = 'Pilih nomor meja untuk pesanan dine-in.'
        return
    }

    submitting.value = true
    error.value = ''

    try {
        const transaksi = await mahasiswaStore.checkout({
            tipe_order: orderType.value,
            id_meja: orderType.value === 'dine-in' ? Number(selectedMejaId.value) : null,
        })
        router.visit(`/mahasiswa/pembayaran?order=${encodeURIComponent(transaksi.kode_transaksi)}`)
    } catch (err) {
        error.value = err.message || 'Checkout gagal diproses. Silakan coba lagi.'
    } finally {
        submitting.value = false
    }
}

onMounted(() => {
    mahasiswaStore.fetchCart()
})
</script>

<template>
    <Head title="Checkout · Foodcourt UNESA" />

    <div class="w-full space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">CHECKOUT</h1>
        </div>

        <p v-if="cartError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
            {{ cartError }}
        </p>

        <section v-if="loading" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-12 text-center text-sm text-[#66758a]">
            Memuat ringkasan checkout...
        </section>

        <div v-else-if="cart.length" class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
            <div class="space-y-5">
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="text-base font-bold text-[#111827]">Informasi pemesan</h2>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-lg bg-[#f5f7fa] p-3.5">
                            <p class="text-xs text-[#66758a]">Nama mahasiswa</p>
                            <p class="mt-1 text-sm font-semibold text-[#111827]">{{ studentName }}</p>
                        </div>
                        <div class="rounded-lg bg-[#f5f7fa] p-3.5">
                            <p class="text-xs text-[#66758a]">Email</p>
                            <p class="mt-1 break-all text-sm font-semibold text-[#111827]">{{ studentEmail }}</p>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="text-base font-bold text-[#111827]">Metode pemesanan</h2>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <button type="button" class="rounded-xl border p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50" :class="orderType === 'take-away' && canTakeaway ? 'border-[#0b3c6f] bg-[#edf3fa]' : 'border-[#dce4ee] hover:bg-[#fafbfd]'" :disabled="!canTakeaway" @click="orderType = 'take-away'; selectedMejaId = ''">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-[#0b3c6f]">
                                <MahasiswaIcon name="receipt" />
                            </span>
                            <span class="mt-3 block text-sm font-bold text-[#111827]">Take-away</span>
                            <span class="mt-1 block text-xs text-[#66758a]">
                                {{ canTakeaway ? 'Ambil pesanan langsung di tenant.' : 'Tidak tersedia untuk salah satu tenant di keranjang.' }}
                            </span>
                        </button>

                        <button type="button" class="rounded-xl border p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-50" :class="orderType === 'dine-in' && canDinein ? 'border-[#0b3c6f] bg-[#edf3fa]' : 'border-[#dce4ee] hover:bg-[#fafbfd]'" :disabled="!canDinein" @click="orderType = 'dine-in'">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-[#0b3c6f]">
                                <MahasiswaIcon name="store" />
                            </span>
                            <span class="mt-3 block text-sm font-bold text-[#111827]">Dine-in</span>
                            <span class="mt-1 block text-xs text-[#66758a]">
                                {{ canDinein ? 'Nikmati makanan di area foodcourt.' : 'Tidak tersedia untuk salah satu tenant di keranjang.' }}
                            </span>
                        </button>
                    </div>

                    <p v-if="hasServiceConflict" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Tenant di keranjang memiliki layanan yang saling bertentangan (hanya Take-away vs hanya Dine-in). Pisahkan pesanan per tenant untuk melanjutkan.
                    </p>

                    <p v-else-if="scannedMeja && cart.length && !canDinein" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Meja {{ scannedMeja.nomor }} dari scan QR tidak dapat digunakan karena salah satu tenant di keranjang hanya melayani Take-away.
                    </p>

                    <div v-if="orderType === 'dine-in' && canDinein" class="mt-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-[#111827]">Pilih nomor meja</p>
                            <span v-if="scannedMeja && String(selectedMejaId) === String(scannedMeja.id)" class="rounded-md bg-[#edf3fa] px-2.5 py-1 text-xs font-semibold text-[#0b3c6f]">
                                Otomatis dari QR Meja {{ scannedMeja.nomor }}
                            </span>
                        </div>
                        <div v-if="mejas.length" class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
                            <button
                                v-for="meja in mejas"
                                :key="meja.id"
                                type="button"
                                class="rounded-lg border px-3 py-2.5 text-left transition"
                                :class="String(selectedMejaId) === String(meja.id)
                                    ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f] ring-1 ring-[#0b3c6f]/20'
                                    : 'border-[#dce4ee] bg-white text-[#111827] hover:bg-[#fafbfd]'"
                                @click="selectedMejaId = meja.id"
                            >
                                <span class="block text-sm font-bold">Meja {{ meja.nomor }}</span>
                                <span v-if="meja.keterangan" class="mt-0.5 block truncate text-xs text-[#66758a]">{{ meja.keterangan }}</span>
                            </button>
                        </div>
                        <p v-else class="mt-2 rounded-lg border border-dashed border-[#cbd5e1] px-3 py-3 text-xs text-[#66758a]">
                            Belum ada meja aktif yang tersedia.
                        </p>
                    </div>
                </section>
            </div>

            <aside class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5 xl:sticky xl:top-5">
                <h2 class="text-base font-bold text-[#111827]">Ringkasan pesanan</h2>
                <div class="mt-3 space-y-3">
                    <div v-for="group in groups" :key="group.id" class="border-b border-[#edf1f6] pb-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-bold text-[#0b3c6f]">{{ group.name }}</p>
                            <span class="rounded-full bg-[#edf3fa] px-2.5 py-0.5 text-xs font-semibold text-[#0b3c6f]">
                                Estimasi {{ group.eta }}
                            </span>
                        </div>
                        <p v-if="group.stanNote" class="mt-1.5 rounded bg-[#f8fafc] px-2.5 py-1.5 text-xs text-[#475569]">
                            Info stan: {{ group.stanNote }}
                        </p>
                        <div v-for="item in group.items" :key="item.id" class="mt-2 flex justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <span class="text-[#66758a]">{{ item.quantity }}× {{ item.name }}</span>
                                <ul v-if="item.addons?.length" class="mt-0.5 space-y-0.5 text-xs text-[#475569]">
                                    <li v-for="(addon, idx) in item.addons" :key="idx">
                                        + {{ addon.nama_grup ? `${addon.nama_grup}: ` : '' }}{{ addon.nama_opsi }}
                                        <span v-if="Number(addon.harga_tambahan) > 0">(+{{ formatRupiah(addon.harga_tambahan) }})</span>
                                    </li>
                                </ul>
                                <p v-if="item.note" class="mt-0.5 truncate text-xs text-[#66758a]">Catatan: {{ item.note }}</p>
                            </div>
                            <span class="shrink-0 font-semibold text-[#111827]">{{ formatRupiah(item.price * item.quantity) }}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex justify-between text-sm text-[#66758a]">
                    <span>Subtotal</span>
                    <span class="font-medium text-[#111827]">{{ formatRupiah(mahasiswaStore.subtotal) }}</span>
                </div>
                <div class="my-3 h-px bg-[#edf1f6]"></div>
                <div class="flex justify-between text-base font-bold text-[#111827]">
                    <span>Total pembayaran</span>
                    <span class="text-[#0b3c6f]">{{ formatRupiah(mahasiswaStore.subtotal) }}</span>
                </div>

                <p v-if="error" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ error }}</p>

                <button type="button" class="mt-5 h-11 w-full rounded-lg bg-[#0b3c6f] text-sm font-semibold text-white hover:bg-[#164d80] disabled:bg-slate-300" :disabled="submitting || hasServiceConflict" @click="submitOrder">
                    {{ submitting ? 'Memproses...' : 'Buat pesanan & bayar QRIS' }}
                </button>
                <Link href="/mahasiswa/cart" class="mt-3 block text-center text-sm font-semibold text-[#0b3c6f] hover:underline">
                    Kembali ke keranjang
                </Link>
            </aside>
        </div>

        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center">
            <p class="text-sm font-semibold text-[#111827]">Belum ada item untuk checkout</p>
            <Link href="/mahasiswa/menu" class="mt-3 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white">
                Jelajahi menu
            </Link>
        </section>
    </div>
</template>
