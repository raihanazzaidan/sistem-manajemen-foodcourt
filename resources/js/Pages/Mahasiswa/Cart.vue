<script setup>
import { computed, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import MenuAddonSelector from '../../Components/Mahasiswa/MenuAddonSelector.vue'
import { mahasiswaStore, formatRupiah, imageUrl } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const busyItemId = ref(null)
const clearingCart = ref(false)
const confirmClear = ref(false)
const editingNoteId = ref(null)
const noteDraft = ref('')
const editingAddonItem = ref(null)
const addonModalMode = ref('edit')
const addonDraft = ref([])
const addonSummary = ref({ addonTotal: 0, isValid: true })
const savingAddons = ref(false)
const addonModalError = ref('')
const quickAddingId = ref(null)
const carouselRefs = ref({})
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

function startEditAddons(item) {
    addonModalMode.value = 'edit'
    editingAddonItem.value = item
    addonDraft.value = (item.addons || []).map(addon => Number(addon.id_option)).filter(id => id > 0)
    addonModalError.value = ''
}

function startAddWithAddons(menu) {
    addonModalMode.value = 'add'
    editingAddonItem.value = {
        id: menu.id,
        menuId: menu.id,
        name: menu.nama_menu,
        basePrice: Number(menu.harga || 0),
        price: Number(menu.harga || 0),
        quantity: 1,
        addonGroups: Array.isArray(menu.addon_groups) ? menu.addon_groups : [],
    }
    addonDraft.value = []
    addonModalError.value = ''
}

function closeAddonModal() {
    if (savingAddons.value) return
    editingAddonItem.value = null
    addonDraft.value = []
    addonModalError.value = ''
}

async function saveAddons() {
    if (!editingAddonItem.value || !addonSummary.value.isValid || savingAddons.value) return
    savingAddons.value = true
    addonModalError.value = ''
    try {
        if (addonModalMode.value === 'add') {
            await mahasiswaStore.addToCart(
                { id: editingAddonItem.value.menuId },
                null,
                1,
                '',
                addonDraft.value,
            )
        } else {
            await mahasiswaStore.updateItemAddons(editingAddonItem.value.id, addonDraft.value)
        }
        editingAddonItem.value = null
        addonDraft.value = []
    } catch (error) {
        addonModalError.value = error.message || 'Gagal memperbarui add-on item.'
    } finally {
        savingAddons.value = false
    }
}

function stanSuggestions(group) {
    const rawList = mahasiswaStore.state.cartStanMenus?.[String(group.id)]
    if (!Array.isArray(rawList) || !rawList.length) return []

    const inCartMenuIds = new Set(group.items.map(item => Number(item.menuId)))

    return rawList
        .filter(menu => Number(menu.stok || 0) - mahasiswaStore.getCartQuantity(menu.id) > 0)
        .sort((a, b) => {
            const aInCart = inCartMenuIds.has(Number(a.id)) ? 1 : 0
            const bInCart = inCartMenuIds.has(Number(b.id)) ? 1 : 0
            return aInCart - bInCart
        })
}

function setCarouselRef(groupId, el) {
    if (el) {
        carouselRefs.value[String(groupId)] = el
    }
}

function scrollCarousel(groupId, direction) {
    const el = carouselRefs.value[String(groupId)]
    if (!el) return
    el.scrollBy({ left: direction * 260, behavior: 'smooth' })
}

async function handleQuickAdd(menu) {
    if (quickAddingId.value) return
    if (Array.isArray(menu.addon_groups) && menu.addon_groups.length > 0) {
        startAddWithAddons(menu)
        return
    }
    quickAddingId.value = menu.id
    errorMessage.value = ''
    try {
        await mahasiswaStore.addToCart(menu, null, 1, '', [])
    } catch (error) {
        errorMessage.value = error.message || 'Gagal menambahkan menu ke keranjang.'
    } finally {
        quickAddingId.value = null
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
                                    <ul v-if="item.addons?.length" class="mt-1.5 space-y-0.5 text-xs text-[#475569]">
                                        <li v-for="(addon, idx) in item.addons" :key="idx">
                                            + {{ addon.nama_grup ? `${addon.nama_grup}: ` : '' }}{{ addon.nama_opsi }}
                                            <span v-if="Number(addon.harga_tambahan) > 0" class="text-[#0b3c6f]">(+{{ formatRupiah(addon.harga_tambahan) }})</span>
                                        </li>
                                    </ul>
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
                                        <button
                                            v-if="item.addonGroups?.length"
                                            type="button"
                                            class="text-xs font-medium text-[#0b3c6f] hover:underline disabled:opacity-50"
                                            :disabled="busyItemId === item.id"
                                            @click="startEditAddons(item)"
                                        >
                                            Edit add-on
                                        </button>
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
                                    <button type="button" aria-label="Tambah jumlah" class="h-9 w-8 text-[#0b3c6f] disabled:opacity-40" :disabled="busyItemId === item.id || mahasiswaStore.getCartQuantity(item.menuId) >= item.stok" @click="updateQuantity(item, item.quantity + 1)">
                                        <MahasiswaIcon name="plus" class="mx-auto" :size="14" />
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div v-if="stanSuggestions(group).length" class="border-t border-[#edf1f6] bg-[#fafbfd] px-3.5 py-3.5 sm:px-4">
                        <div class="mb-2.5 flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#111827] sm:text-sm">
                                Lengkapi pesanan dari {{ group.name }}
                            </p>
                            <div class="hidden items-center gap-1.5 sm:flex">
                                <button
                                    type="button"
                                    aria-label="Geser menu ke kiri"
                                    class="flex h-7 w-7 items-center justify-center rounded-full border border-[#dce4ee] bg-white text-xs text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                                    @click="scrollCarousel(group.id, -1)"
                                >
                                    ‹
                                </button>
                                <button
                                    type="button"
                                    aria-label="Geser menu ke kanan"
                                    class="flex h-7 w-7 items-center justify-center rounded-full border border-[#dce4ee] bg-white text-xs text-[#0b3c6f] transition hover:bg-[#edf3fa]"
                                    @click="scrollCarousel(group.id, 1)"
                                >
                                    ›
                                </button>
                            </div>
                        </div>

                        <div
                            :ref="el => setCarouselRef(group.id, el)"
                            class="flex snap-x snap-mandatory gap-2.5 overflow-x-auto pb-1 [scrollbar-width:thin]"
                        >
                            <article
                                v-for="menu in stanSuggestions(group)"
                                :key="menu.id"
                                class="flex w-[248px] shrink-0 snap-start items-center gap-2.5 rounded-xl border border-[#dce4ee] bg-white p-2.5 transition hover:border-[#b8c9dc]"
                            >
                                <img
                                    :src="imageUrl(menu.foto, 'menu')"
                                    :alt="menu.nama_menu"
                                    loading="lazy"
                                    class="h-14 w-14 shrink-0 rounded-lg bg-[#edf3fa] object-cover"
                                >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-[#111827]">{{ menu.nama_menu }}</p>
                                    <p class="mt-0.5 text-xs font-extrabold text-[#0b3c6f]">{{ formatRupiah(menu.harga) }}</p>
                                    <div class="mt-1.5 flex items-center justify-between gap-2">
                                        <span class="truncate text-[10px] font-medium text-[#64748b]">
                                            {{ menu.addon_groups?.length ? 'Bisa kustom' : `Stok ${menu.stok}` }}
                                        </span>
                                        <button
                                            type="button"
                                            :disabled="Number(quickAddingId) === Number(menu.id)"
                                            class="inline-flex h-7 shrink-0 items-center justify-center rounded-lg border border-[#0b3c6f] bg-white px-2.5 text-[11px] font-semibold text-[#0b3c6f] transition hover:bg-[#0b3c6f] hover:text-white disabled:opacity-50"
                                            @click="handleQuickAdd(menu)"
                                        >
                                            {{ Number(quickAddingId) === Number(menu.id) ? '...' : (menu.addon_groups?.length ? 'Pilih' : '+ Tambah') }}
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </div>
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

        <Teleport to="body">
            <div
                v-if="editingAddonItem"
                class="fixed inset-0 z-[90] flex items-end justify-center bg-[#0f172a]/50 p-0 backdrop-blur-[1px] sm:items-center sm:p-4"
                @click.self="closeAddonModal"
            >
                <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border border-[#dce4ee] bg-white shadow-2xl sm:rounded-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-[#edf1f6] px-5 py-4">
                        <div class="min-w-0">
                            <h3 class="truncate text-base font-bold text-[#111827]">
                                {{ addonModalMode === 'add' ? `Pilih Add-On · ${editingAddonItem.name}` : `Edit Add-On · ${editingAddonItem.name}` }}
                            </h3>
                            <p class="mt-0.5 text-xs font-semibold text-[#0b3c6f]">
                                Harga dasar {{ formatRupiah(editingAddonItem.basePrice ?? editingAddonItem.price) }} · {{ editingAddonItem.quantity }}× porsi
                            </p>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup modal edit add-on"
                            :disabled="savingAddons"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#dce4ee] text-[#64748b] hover:bg-[#f5f7fa] hover:text-[#111827] disabled:opacity-50"
                            @click="closeAddonModal"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <MenuAddonSelector
                            v-model="addonDraft"
                            :groups="editingAddonItem.addonGroups"
                            @change="addonSummary = $event"
                        />
                        <p v-if="addonModalError" class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ addonModalError }}</p>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-4">
                        <div>
                            <p class="text-[11px] text-[#64748b]">Subtotal item</p>
                            <p class="text-sm font-extrabold text-[#0b3c6f]">
                                {{ formatRupiah(((editingAddonItem.basePrice ?? editingAddonItem.price) + addonSummary.addonTotal) * editingAddonItem.quantity) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                :disabled="savingAddons"
                                class="h-10 rounded-lg border border-[#dce4ee] bg-white px-4 text-sm font-semibold text-[#475569] hover:bg-[#f8fafc] disabled:opacity-50"
                                @click="closeAddonModal"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                :disabled="!addonSummary.isValid || savingAddons"
                                class="h-10 rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:bg-slate-300"
                                @click="saveAddons"
                            >
                                {{ savingAddons ? 'Menyimpan...' : (addonModalMode === 'add' ? 'Tambah ke keranjang' : 'Simpan') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
