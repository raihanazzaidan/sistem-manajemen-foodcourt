<script setup>
import { computed, ref } from 'vue'
import { formatRupiah, mahasiswaStore } from '../../Utils/mahasiswa'
import MahasiswaIcon from './MahasiswaIcon.vue'
import MenuAddonSelector from './MenuAddonSelector.vue'

const props = defineProps({
    menu: { type: Object, required: true },
    compact: { type: Boolean, default: false },
    tenantOpen: { type: Boolean, default: true },
    cartQuantity: { type: Number, default: 0 },
})

const emit = defineEmits(['select', 'add'])

const isFavorite = computed(() => mahasiswaStore.isMenuFavorite(props.menu.id))
const addonGroups = computed(() => Array.isArray(props.menu.addon_groups) ? props.menu.addon_groups : [])
const hasAddons = computed(() => addonGroups.value.length > 0)
const remainingStock = computed(() => Math.max(0, Number(props.menu.stok || 0) - Number(props.cartQuantity || 0)))

const showAddonModal = ref(false)
const selectedAddons = ref([])
const modalQuantity = ref(1)
const modalNote = ref('')
const addonSummary = ref({ addonTotal: 0, isValid: true })

const modalUnitPrice = computed(() => Number(props.menu.harga || 0) + Number(addonSummary.value.addonTotal || 0))
const modalTotalPrice = computed(() => modalUnitPrice.value * Number(modalQuantity.value || 1))

function toggleFavorite() {
    mahasiswaStore.toggleFavoriteMenu(props.menu.id).catch(() => {})
}

function handleAddClick() {
    if (hasAddons.value) {
        selectedAddons.value = []
        modalQuantity.value = 1
        modalNote.value = ''
        showAddonModal.value = true
        return
    }
    emit('add', props.menu)
}

function confirmAddonOrder() {
    if (!addonSummary.value.isValid || remainingStock.value <= 0) return
    emit('add', {
        ...props.menu,
        _addonSelection: {
            quantity: modalQuantity.value,
            note: modalNote.value,
            addons: [...selectedAddons.value],
        },
    })
    showAddonModal.value = false
}
</script>

<template>
    <article class="group flex min-w-0 gap-3 rounded-xl border border-[#e5eaf1] bg-white p-3 transition hover:border-[#c8d7e8] hover:shadow-sm sm:gap-4 sm:p-3.5" :class="compact ? 'flex-row items-center' : 'flex-col'">
        <div v-if="compact" class="relative h-[92px] w-[108px] shrink-0 overflow-hidden rounded-lg bg-[#edf3fa] sm:h-[112px] sm:w-[132px]">
            <button type="button" class="h-full w-full text-left" @click="emit('select', menu)">
                <img :src="menu.foto" :alt="menu.nama_menu" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
            </button>
            <span v-if="menu.tag" class="pointer-events-none absolute left-1.5 top-1.5 max-w-[calc(100%-40px)] truncate rounded-full bg-white/95 px-2 py-1 text-[10px] font-bold text-[#8a5a09] shadow-sm">{{ menu.tag }}</span>
            <button
                type="button"
                class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105"
                :class="isFavorite ? 'text-rose-600' : 'text-[#64748b] hover:text-rose-600'"
                :aria-label="isFavorite ? `Hapus ${menu.nama_menu} dari favorit` : `Simpan ${menu.nama_menu} ke favorit`"
                :aria-pressed="isFavorite"
                @click.stop="toggleFavorite"
            >
                <MahasiswaIcon :name="isFavorite ? 'heart-filled' : 'heart'" :size="14" />
            </button>
        </div>

        <div v-else class="relative aspect-[5/3] w-full overflow-hidden rounded-lg bg-[#edf3fa]">
            <button type="button" class="h-full w-full text-left" @click="emit('select', menu)">
                <img :src="menu.foto" :alt="menu.nama_menu" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
            </button>
            <span v-if="menu.tag" class="pointer-events-none absolute left-2 top-2 max-w-[calc(100%-48px)] truncate rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-bold text-[#8a5a09] shadow-sm">{{ menu.tag }}</span>
            <button
                type="button"
                class="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105"
                :class="isFavorite ? 'text-rose-600' : 'text-[#64748b] hover:text-rose-600'"
                :aria-label="isFavorite ? `Hapus ${menu.nama_menu} dari favorit` : `Simpan ${menu.nama_menu} ke favorit`"
                :aria-pressed="isFavorite"
                @click.stop="toggleFavorite"
            >
                <MahasiswaIcon :name="isFavorite ? 'heart-filled' : 'heart'" :size="15" />
            </button>
        </div>

        <div class="flex min-w-0 flex-1 flex-col justify-between gap-2 self-stretch">
            <button type="button" class="min-w-0 text-left" @click="emit('select', menu)">
                <span class="block truncate text-sm font-bold text-[#172033] sm:text-[15px]">{{ menu.nama_menu }}</span>
                <span class="mt-1 line-clamp-2 block text-xs leading-5 text-[#66758a]">{{ menu.deskripsi }}</span>
            </button>

            <div class="flex flex-wrap items-end justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-[#0b3c6f] sm:text-[15px]">{{ formatRupiah(menu.harga) }}</p>
                    <p v-if="menu.harga_normal" class="mt-0.5 text-[11px] text-[#9aa4b2] line-through">{{ formatRupiah(menu.harga_normal) }}</p>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] font-medium" :class="menu.stok > 0 ? 'text-emerald-700' : 'text-rose-600'">{{ menu.stok > 0 ? `Tersedia ${menu.stok}` : 'Stok habis' }}</span>
                        <span v-if="hasAddons" class="rounded bg-[#edf3fa] px-1.5 py-0.5 text-[10px] font-semibold text-[#0b3c6f]">
                            Bisa kustom
                        </span>
                    </div>
                    <p v-if="cartQuantity > 0" class="mt-1 inline-block rounded-full bg-[#edf3fa] px-2 py-0.5 text-[10px] font-bold text-[#0b3c6f]">
                        {{ cartQuantity }} di keranjang
                    </p>
                </div>

                <button type="button" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-[#0b3c6f] px-3.5 text-xs font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:bg-slate-300 sm:h-10 sm:px-4 sm:text-[13px]" :disabled="menu.stok <= 0 || !tenantOpen || cartQuantity >= menu.stok" @click="handleAddClick">
                    <MahasiswaIcon name="plus" :size="15" /> {{ menu.stok <= 0 ? 'Habis' : (!tenantOpen ? 'Tutup' : (cartQuantity >= menu.stok ? 'Maksimal' : (hasAddons ? 'Pilih' : 'Tambah'))) }}
                </button>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="showAddonModal"
                class="fixed inset-0 z-[90] flex items-end justify-center bg-[#0f172a]/50 p-0 backdrop-blur-[1px] sm:items-center sm:p-4"
                @click.self="showAddonModal = false"
            >
                <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border border-[#dce4ee] bg-white shadow-2xl sm:rounded-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-[#edf1f6] px-5 py-4">
                        <div class="min-w-0">
                            <h3 class="truncate text-base font-bold text-[#111827]">{{ menu.nama_menu }}</h3>
                            <p class="mt-0.5 text-xs font-semibold text-[#0b3c6f]">Harga dasar {{ formatRupiah(menu.harga) }}</p>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup modal kustomisasi"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#dce4ee] text-[#64748b] hover:bg-[#f5f7fa] hover:text-[#111827]"
                            @click="showAddonModal = false"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <MenuAddonSelector
                            v-model="selectedAddons"
                            :groups="addonGroups"
                            @change="addonSummary = $event"
                        />

                        <div>
                            <label class="text-xs font-semibold text-[#334155]">Catatan untuk stan (opsional)</label>
                            <input
                                v-model="modalNote"
                                type="text"
                                maxlength="500"
                                placeholder="Contoh: tanpa bawang, kuah dipisah..."
                                class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]"
                            >
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-4">
                        <div class="flex h-10 items-center rounded-lg border border-[#dce4ee] bg-white">
                            <button type="button" aria-label="Kurangi jumlah" class="h-10 w-9 text-[#0b3c6f]" @click="modalQuantity = Math.max(1, modalQuantity - 1)">
                                <MahasiswaIcon name="minus" class="mx-auto" :size="14" />
                            </button>
                            <span class="w-8 text-center text-sm font-bold text-[#111827]">{{ modalQuantity }}</span>
                            <button type="button" aria-label="Tambah jumlah" class="h-10 w-9 text-[#0b3c6f] disabled:opacity-40" :disabled="modalQuantity >= Math.max(1, remainingStock)" @click="modalQuantity = Math.min(Math.max(1, remainingStock), modalQuantity + 1)">
                                <MahasiswaIcon name="plus" class="mx-auto" :size="14" />
                            </button>
                        </div>

                        <button
                            type="button"
                            class="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:bg-slate-300"
                            :disabled="!addonSummary.isValid || remainingStock <= 0"
                            @click="confirmAddonOrder"
                        >
                            <span>Tambah · {{ formatRupiah(modalTotalPrice) }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </article>
</template>
