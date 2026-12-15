<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import MahasiswaLayout from '../../Layouts/MahasiswaLayout.vue'
import MahasiswaIcon from '../../Components/Mahasiswa/MahasiswaIcon.vue'
import FoodCard from '../../Components/Mahasiswa/FoodCard.vue'
import MenuAddonSelector from '../../Components/Mahasiswa/MenuAddonSelector.vue'
import { mahasiswaStore, formatRupiah, imageUrl, normalizeCategory } from '../../Utils/mahasiswa'

defineOptions({ layout: MahasiswaLayout })

const props = defineProps({
    menuId: { type: [String, Number], default: null },
    menu: { type: Object, default: null },
    ratingSummary: { type: Object, default: () => ({ avg: 0, count: 0, reviews: [] }) },
})

const quantity = ref(1)
const note = ref('')
const selectedAddons = ref([])
const addonSummary = ref({ addonTotal: 0, isValid: true })
const adding = ref(false)
const toast = ref('')
let toastTimer = null

function showToast(message) {
    toast.value = message
    window.clearTimeout(toastTimer)
    toastTimer = window.setTimeout(() => { toast.value = '' }, 2600)
}

onBeforeUnmount(() => window.clearTimeout(toastTimer))

const menuData = computed(() => {
    const raw = props.menu
    if (!raw) return null
    return {
        ...raw,
        foto: imageUrl(raw.foto, 'menu'),
        kategori: normalizeCategory(raw.kategori),
        deskripsi: raw.deskripsi || 'Menu pilihan dari tenant Foodcourt UNESA.',
        harga: Number(raw.harga || 0),
        stok: Number(raw.stok || 0),
    }
})

const tenant = computed(() => {
    const stan = props.menu?.stan
    if (!stan) return null
    return {
        ...stan,
        logo: imageUrl(stan.logo, 'stan'),
        eta: stan.estimasi_siap || '10-15 mnt',
        is_open: stan.is_open !== false,
        menus: (stan.menus || [])
            .filter(item => Number(item.id) !== Number(props.menu?.id))
            .map(item => ({
                ...item,
                foto: imageUrl(item.foto, 'menu'),
                kategori: normalizeCategory(item.kategori),
                deskripsi: item.deskripsi || 'Menu pilihan dari tenant.',
                harga: Number(item.harga || 0),
                stok: Number(item.stok || 0),
            })),
    }
})

const inCartQuantity = computed(() => menuData.value ? mahasiswaStore.getCartQuantity(menuData.value.id) : 0)
const remainingStock = computed(() => menuData.value ? Math.max(0, menuData.value.stok - inCartQuantity.value) : 0)
const isFavorite = computed(() => menuData.value ? mahasiswaStore.isMenuFavorite(menuData.value.id) : false)
const addonGroups = computed(() => Array.isArray(props.menu?.addon_groups) ? props.menu.addon_groups : [])
const unitPrice = computed(() => (menuData.value?.harga || 0) + Number(addonSummary.value.addonTotal || 0))
const totalPrice = computed(() => unitPrice.value * Number(quantity.value || 1))

async function toggleFavorite() {
    if (!menuData.value) return
    try {
        const payload = await mahasiswaStore.toggleFavoriteMenu(menuData.value.id)
        showToast(payload.message || 'Status favorit menu diperbarui.')
    } catch (error) {
        showToast(error.message || 'Gagal memperbarui favorit.')
    }
}

async function addMainMenu() {
    if (!menuData.value || remainingStock.value <= 0 || adding.value || !addonSummary.value.isValid) return
    if (tenant.value && !tenant.value.is_open) {
        showToast(`${tenant.value.nama_stan} sedang tutup saat ini.`)
        return
    }
    adding.value = true
    toast.value = ''
    try {
        await mahasiswaStore.addToCart(menuData.value, tenant.value, quantity.value, note.value, selectedAddons.value)
        showToast(`${quantity.value}× ${menuData.value.nama_menu} ditambahkan ke keranjang`)
        note.value = ''
        selectedAddons.value = []
        quantity.value = 1
    } catch (error) {
        showToast(error.message || 'Gagal menambahkan menu ke keranjang.')
    } finally {
        adding.value = false
    }
}

async function addRelatedMenu(item) {
    if (tenant.value && !tenant.value.is_open) {
        showToast(`${tenant.value.nama_stan} sedang tutup saat ini.`)
        return
    }
    try {
        await mahasiswaStore.addToCart(item, tenant.value)
        showToast(`${item.nama_menu} ditambahkan ke keranjang`)
    } catch (error) {
        showToast(error.message || 'Gagal menambahkan menu ke keranjang.')
    }
}

function openMenu(item) {
    router.visit(`/mahasiswa/menu/${item.id}`)
}
</script>

<template>
    <Head :title="`${menuData?.nama_menu || 'Detail Menu'} · Foodcourt UNESA`" />

    <div class="space-y-5">
        <Link href="/mahasiswa/menu" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0b3c6f] hover:underline">
            <MahasiswaIcon name="arrow-left" :size="16" /> Kembali ke jelajah menu
        </Link>

        <section v-if="menuData" class="overflow-hidden rounded-2xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,420px)_1fr]">
                <div class="aspect-[4/3] w-full bg-[#edf3fa] lg:aspect-auto lg:h-full">
                    <img :src="menuData.foto" :alt="menuData.nama_menu" class="h-full w-full object-cover">
                </div>

                <div class="flex flex-col justify-between gap-5 p-5 sm:p-6">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-[#edf3fa] px-3 py-1 text-xs font-bold text-[#0b3c6f]">{{ menuData.kategori }}</span>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="menuData.stok > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'">
                                    {{ menuData.stok > 0 ? `Tersedia ${menuData.stok}` : 'Stok habis' }}
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                                    <MahasiswaIcon name="star-filled" :size="12" class="text-amber-500" />
                                    <template v-if="ratingSummary?.count > 0">
                                        {{ Number(ratingSummary.avg).toFixed(1) }} ({{ ratingSummary.count }})
                                    </template>
                                    <template v-else>Belum ada ulasan</template>
                                </span>
                            </div>

                            <button
                                type="button"
                                class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition"
                                :class="isFavorite ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-[#dce4ee] bg-white text-[#475569] hover:border-rose-200 hover:text-rose-600'"
                                :aria-pressed="isFavorite"
                                @click="toggleFavorite"
                            >
                                <MahasiswaIcon :name="isFavorite ? 'heart-filled' : 'heart'" :size="14" />
                                <span>{{ isFavorite ? 'Favorit' : 'Simpan' }}</span>
                            </button>
                        </div>

                        <h1 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">{{ menuData.nama_menu }}</h1>
                        <p class="text-sm leading-6 text-[#66758a]">{{ menuData.deskripsi }}</p>
                        <p class="text-xl font-extrabold text-[#0b3c6f]">{{ formatRupiah(menuData.harga) }}</p>

                        <div v-if="tenant" class="flex items-center gap-3 rounded-xl border border-[#edf1f6] bg-[#fafbfd] p-3">
                            <img :src="tenant.logo" :alt="tenant.nama_stan" class="h-11 w-11 rounded-lg border border-[#e5eaf1] object-cover">
                            <div class="min-w-0 flex-1">
                                <Link :href="`/mahasiswa/tenant/${tenant.id}`" class="block truncate text-sm font-bold text-[#111827] hover:text-[#0b3c6f]">
                                    {{ tenant.nama_stan }}
                                </Link>
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs text-[#66758a]">
                                    <span>{{ tenant.is_open ? 'Buka' : 'Tutup' }}</span>
                                    <span>·</span>
                                    <span>{{ tenant.eta }}</span>
                                    <span>·</span>
                                    <span class="inline-flex items-center gap-1 font-semibold text-[#111827]">
                                        <MahasiswaIcon name="star-filled" :size="12" class="text-amber-500" />
                                        <template v-if="Number(tenant.rating_count) > 0">
                                            {{ Number(tenant.rating_avg).toFixed(1) }} ({{ tenant.rating_count }})
                                        </template>
                                        <template v-else>Belum ada ulasan</template>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 border-t border-[#edf1f6] pt-4">
                        <MenuAddonSelector
                            v-if="addonGroups.length"
                            v-model="selectedAddons"
                            :groups="addonGroups"
                            @change="addonSummary = $event"
                        />

                        <div>
                            <label class="text-sm font-semibold text-[#111827]">Catatan untuk tenant (opsional)</label>
                            <input v-model="note" type="text" maxlength="500" placeholder="Contoh: pedas sedang, tanpa bawang..." class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]">
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <div class="flex h-10 items-center rounded-lg border border-[#dce4ee]">
                                <button type="button" aria-label="Kurangi jumlah" class="h-10 w-9 text-[#0b3c6f]" @click="quantity = Math.max(1, quantity - 1)">
                                    <MahasiswaIcon name="minus" class="mx-auto" :size="14" />
                                </button>
                                <span class="w-8 text-center text-sm font-bold text-[#111827]">{{ quantity }}</span>
                                <button type="button" aria-label="Tambah jumlah" class="h-10 w-9 text-[#0b3c6f] disabled:opacity-40" :disabled="quantity >= Math.max(1, remainingStock)" @click="quantity = Math.min(Math.max(1, remainingStock), quantity + 1)">
                                    <MahasiswaIcon name="plus" class="mx-auto" :size="14" />
                                </button>
                            </div>

                            <button type="button" class="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white hover:bg-[#164d80] disabled:bg-slate-300" :disabled="remainingStock <= 0 || (tenant && !tenant.is_open) || adding || !addonSummary.isValid" @click="addMainMenu">
                                <MahasiswaIcon name="cart" :size="16" />
                                {{ adding ? 'Menambahkan...' : (menuData.stok <= 0 ? 'Stok habis' : (tenant && !tenant.is_open ? 'Stan sedang tutup' : (remainingStock <= 0 ? 'Stok sudah di keranjang' : (!addonSummary.isValid ? 'Pilih opsi wajib dahulu' : `Tambah · ${formatRupiah(totalPrice)}`)))) }}
                            </button>

                            <Link href="/mahasiswa/cart" class="inline-flex h-10 items-center justify-center rounded-lg border border-[#dce4ee] px-4 text-sm font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa]">
                                Keranjang ({{ mahasiswaStore.itemCount }})
                            </Link>
                        </div>

                        <p v-if="inCartQuantity > 0" class="text-xs font-medium text-[#0b3c6f]">
                            Sudah ada {{ inCartQuantity }}× di keranjang (sisa stok dapat ditambah: {{ remainingStock }}).
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="ratingSummary?.reviews?.length" class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#111827] sm:text-lg">Ulasan pembeli</h2>
                    <p class="mt-0.5 text-xs text-[#66758a]">Penilaian dari mahasiswa yang memesan menu ini.</p>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 ring-1 ring-inset ring-amber-200">
                    <MahasiswaIcon name="star-filled" :size="13" class="text-amber-500" />
                    {{ Number(ratingSummary.avg).toFixed(1) }} / 5
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <article v-for="review in ratingSummary.reviews" :key="review.id" class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <p class="truncate text-sm font-bold text-[#111827]">{{ review.user_name }}</p>
                        <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-amber-600">
                            <MahasiswaIcon name="star-filled" :size="13" class="text-amber-500" />
                            {{ review.rating }}/5
                        </span>
                    </div>
                    <p v-if="review.komentar" class="mt-1.5 text-xs leading-5 text-[#475569]">{{ review.komentar }}</p>
                    <p v-else class="mt-1.5 text-xs italic text-[#94a3b8]">Memberikan penilaian bintang {{ review.rating }}.</p>
                    <p class="mt-2 text-[11px] text-[#94a3b8]">{{ review.created_at }}</p>
                </article>
            </div>
        </section>

        <section v-if="tenant?.menus?.length" class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-[#111827] sm:text-lg">Menu lain dari {{ tenant.nama_stan }}</h2>
                <p class="mt-0.5 text-xs text-[#66758a]">Lengkapi pesananmu dari tenant yang sama.</p>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 2xl:grid-cols-3">
                <FoodCard v-for="item in tenant.menus" :key="item.id" :menu="item" :tenant-open="tenant.is_open" :cart-quantity="mahasiswaStore.getCartQuantity(item.id)" @select="openMenu" @add="addRelatedMenu" />
            </div>
        </section>
    </div>

    <div v-if="toast" class="fixed inset-x-3 z-[80] flex items-center justify-between gap-3 rounded-xl bg-[#111827] px-4 py-3 text-sm font-medium text-white shadow-xl sm:inset-x-auto sm:left-1/2 sm:w-auto sm:max-w-md sm:-translate-x-1/2" :class="mahasiswaStore.itemCount > 0 ? 'bottom-24' : 'bottom-5'">
        <span class="min-w-0 flex-1">{{ toast }}</span>
        <Link href="/mahasiswa/cart" class="shrink-0 font-bold text-[#f6c453] hover:underline">Lihat keranjang →</Link>
    </div>
</template>
