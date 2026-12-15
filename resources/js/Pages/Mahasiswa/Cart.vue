<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import { mahasiswaStore, formatRupiah } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const busyItemId = ref(null)
const clearingCart = ref(false)
const confirmClear = ref(false)
const editingNoteId = ref(null)
const noteDraft = ref('')
const errorMessage = ref('')

const cart = computed(() => mahasiswaStore.state.cart)
const cartError = computed(() => mahasiswaStore.state.cartError)
const loading = computed(() => mahasiswaStore.state.loadingCart && !mahasiswaStore.state.cartLoaded)

const groups = computed(() => {
    const map = new Map()
    cart.value.forEach(item => {
        const key = item.tenantId ?? item.tenantName
        if (!map.has(key)) map.set(key, { id: key, name: item.tenantName, items: [] })
        map.get(key).items.push(item)
    })
    return [...map.values()]
})

async function updateQuantity(item, nextQty) {
    busyItemId.value = item.id
    errorMessage.value = ''
    try {
        await mahasiswaStore.setQuantity(item.id, nextQty)
    } catch (error) {
        errorMessage.value = error.message || 'Gagal memperbarui jumlah item.'
    } finally {
        busyItemId.value = null
    }
}

function startEditNote(item) {
    editingNoteId.value = item.id
    noteDraft.value = item.note || ''
}

function cancelEditNote() {
    editingNoteId.value = null
    noteDraft.value = ''
}

async function saveNote(item) {
    busyItemId.value = item.id
    errorMessage.value = ''
    try {
        await mahasiswaStore.updateItemNote(item.id, noteDraft.value)
        editingNoteId.value = null
        noteDraft.value = ''
    } catch (error) {
        errorMessage.value = error.message || 'Gagal memperbarui catatan item.'
    } finally {
        busyItemId.value = null
    }
}

async function removeItem(item) {
    busyItemId.value = item.id
    errorMessage.value = ''
    try {
        await mahasiswaStore.removeItem(item.id)
    } catch (error) {
        errorMessage.value = error.message || 'Gagal menghapus item dari keranjang.'
    } finally {
        busyItemId.value = null
    }
}

async function clearAllCart() {
    if (clearingCart.value || !cart.value.length) return
    clearingCart.value = true
    errorMessage.value = ''
    try {
        await mahasiswaStore.clearCart()
        confirmClear.value = false
    } catch (error) {
        errorMessage.value = error.message || 'Gagal mengosongkan keranjang.'
    } finally {
        clearingCart.value = false
    }
}

onMounted(() => {
    mahasiswaStore.fetchCart()
})
</script>

<template>
    <Head title="Keranjang · Foodcourt UNESA" />

    <div class="w-full space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">KERANJANG</h1>

            <div v-if="cart.length && confirmClear" class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium text-rose-700">Kosongkan seluruh keranjang?</span>
                <button type="button" class="inline-flex h-9 items-center rounded-lg bg-rose-600 px-3 text-xs font-semibold text-white transition hover:bg-rose-700 disabled:opacity-50" :disabled="clearingCart" @click="clearAllCart">
                    {{ clearingCart ? 'Mengosongkan...' : 'Ya, kosongkan' }}
                </button>
                <button type="button" class="inline-flex h-9 items-center rounded-lg border border-[#dce4ee] bg-white px-3 text-xs font-semibold text-[#475569] transition hover:bg-[#f8fafc]" :disabled="clearingCart" @click="confirmClear = false">
                    Batal
                </button>
            </div>
            <button v-else-if="cart.length" type="button" class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 disabled:opacity-50" :disabled="clearingCart" @click="confirmClear = true">
                <MahasiswaIcon name="trash" :size="15" />
                Kosongkan keranjang
            </button>
        </div>

        <p v-if="errorMessage || cartError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
            {{ errorMessage || cartError }}
        </p>

        <section v-if="loading" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-12 text-center text-sm text-[#66758a]">
            Memuat isi keranjang...
        </section>

        <div v-else-if="cart.length" class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-4">
                <section v-for="group in groups" :key="group.id" class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                    <header class="flex items-center gap-3 border-b border-[#edf1f6] px-4 py-3.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                            <MahasiswaIcon name="store" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-[#111827]">{{ group.name }}</p>
                            <p class="mt-0.5 text-xs text-[#66758a]">{{ group.items.length }} menu dipilih</p>
                        </div>
                    </header>

                    <div class="divide-y divide-[#edf1f6]">
                        <article v-for="item in group.items" :key="item.id" class="flex flex-col gap-3 p-3.5 sm:flex-row sm:items-center sm:p-4">
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                <img :src="item.image" :alt="item.name" class="h-16 w-16 shrink-0 rounded-lg object-cover sm:h-20 sm:w-24">
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-2 text-sm font-semibold text-[#111827] sm:truncate">{{ item.name }}</p>
                                    <p class="mt-1 text-sm font-bold text-[#0b3c6f]">{{ formatRupiah(item.price) }}</p>
                                    <p class="mt-0.5 text-xs text-[#66758a]">Stok tersedia: {{ item.stok }}</p>

                                    <div v-if="editingNoteId === item.id" class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <input v-model="noteDraft" type="text" maxlength="500" placeholder="Tambahkan catatan (maks. 500 karakter)..." class="h-9 w-full min-w-0 rounded-md border border-[#dce4ee] px-2.5 text-sm text-[#111827] outline-none focus:border-[#0b3c6f] sm:w-auto sm:flex-1" @keyup.enter="saveNote(item)">
                                        <button type="button" class="h-9 rounded-md bg-[#0b3c6f] px-3 text-xs font-semibold text-white disabled:opacity-50" :disabled="busyItemId === item.id" @click="saveNote(item)">
                                            Simpan
                                        </button>
                                        <button type="button" class="h-9 rounded-md border border-[#dce4ee] px-3 text-xs font-semibold text-[#475569]" @click="cancelEditNote">
                                            Batal
                                        </button>
                                    </div>
                                    <p v-else-if="item.note" class="mt-1 line-clamp-2 text-xs text-[#66758a]">Catatan: {{ item.note }}</p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-3">
                                        <button type="button" class="text-xs font-medium text-[#0b3c6f] hover:underline disabled:opacity-50" :disabled="busyItemId === item.id" @click="startEditNote(item)">
                                            {{ item.note ? 'Ubah catatan' : '+ Tambah catatan' }}
                                        </button>
                                        <button type="button" class="text-xs font-medium text-rose-600 hover:underline disabled:opacity-50" :disabled="busyItemId === item.id" @click="removeItem(item)">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 border-t border-[#f1f5f9] pt-2.5 sm:border-t-0 sm:pt-0">
                                <span class="text-sm font-bold text-[#111827] sm:hidden">{{ formatRupiah(item.price * item.quantity) }}</span>
                                <div class="flex h-9 shrink-0 items-center rounded-lg border border-[#dce4ee]">
                                    <button type="button" aria-label="Kurangi jumlah" class="h-9 w-8 text-[#0b3c6f] disabled:opacity-50" :disabled="busyItemId === item.id" @click="updateQuantity(item, item.quantity - 1)">
                                        <MahasiswaIcon name="minus" class="mx-auto" :size="14" />
                                    </button>
                                    <span class="w-6 text-center text-sm font-bold text-[#111827]">{{ item.quantity }}</span>
                                    <button type="button" aria-label="Tambah jumlah" class="h-9 w-8 text-[#0b3c6f] disabled:opacity-40" :disabled="busyItemId === item.id || item.quantity >= item.stok" @click="updateQuantity(item, item.quantity + 1)">
                                        <MahasiswaIcon name="plus" class="mx-auto" :size="14" />
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <Link href="/mahasiswa/menu" class="inline-flex items-center gap-2 text-sm font-semibold text-[#0b3c6f] hover:underline">
                    <MahasiswaIcon name="arrow-left" :size="15" /> Tambah menu lainnya
                </Link>
            </div>

            <aside class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5 xl:sticky xl:top-5">
                <h2 class="text-base font-bold text-[#111827]">Ringkasan pesanan</h2>
                <div class="mt-4 flex justify-between text-sm text-[#66758a]">
                    <span>Total item</span>
                    <span class="font-medium text-[#111827]">{{ mahasiswaStore.itemCount }}</span>
                </div>
                <div class="mt-3 flex justify-between text-sm text-[#66758a]">
                    <span>Subtotal</span>
                    <span class="font-medium text-[#111827]">{{ formatRupiah(mahasiswaStore.subtotal) }}</span>
                </div>
                <div class="my-4 h-px bg-[#edf1f6]"></div>
                <div class="flex justify-between text-base font-bold text-[#111827]">
                    <span>Total</span>
                    <span class="text-[#0b3c6f]">{{ formatRupiah(mahasiswaStore.subtotal) }}</span>
                </div>
                <p class="mt-2 text-xs leading-5 text-[#66758a]">Pembayaran diproses melalui QRIS dinamis saat checkout.</p>
                <Link href="/mahasiswa/checkout" class="mt-5 flex h-11 w-full items-center justify-center rounded-lg bg-[#0b3c6f] text-sm font-semibold text-white hover:bg-[#164d80]">
                    Lanjut ke checkout
                </Link>
            </aside>
        </div>

        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#edf3fa] text-[#0b3c6f]">
                <MahasiswaIcon name="cart" :size="26" />
            </span>
            <h2 class="mt-4 text-base font-bold text-[#111827]">Keranjangmu masih kosong</h2>
            <p class="mt-1 text-sm text-[#66758a]">Yuk, temukan menu dari tenant Foodcourt UNESA.</p>
            <Link href="/mahasiswa/menu" class="mt-4 inline-flex h-10 items-center justify-center rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white hover:bg-[#164d80]">
                Jelajahi menu
            </Link>
        </section>
    </div>
</template>
