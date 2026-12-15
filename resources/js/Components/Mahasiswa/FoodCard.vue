<script setup>
import { computed } from 'vue'
import { formatRupiah, mahasiswaStore } from '../../Utils/mahasiswa'
import MahasiswaIcon from './MahasiswaIcon.vue'

const props = defineProps({
    menu: { type: Object, required: true },
    compact: { type: Boolean, default: false },
    tenantOpen: { type: Boolean, default: true },
    cartQuantity: { type: Number, default: 0 },
})

const emit = defineEmits(['select', 'add'])

const isFavorite = computed(() => mahasiswaStore.isMenuFavorite(props.menu.id))

function toggleFavorite() {
    mahasiswaStore.toggleFavoriteMenu(props.menu.id).catch(() => {})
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
                    <p class="mt-1 text-[11px] font-medium" :class="menu.stok > 0 ? 'text-emerald-700' : 'text-rose-600'">{{ menu.stok > 0 ? `Tersedia ${menu.stok}` : 'Stok habis' }}</p>
                    <p v-if="cartQuantity > 0" class="mt-1 inline-block rounded-full bg-[#edf3fa] px-2 py-0.5 text-[10px] font-bold text-[#0b3c6f]">
                        {{ cartQuantity }} di keranjang
                    </p>
                </div>

                <button type="button" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-[#0b3c6f] px-3.5 text-xs font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:bg-slate-300 sm:h-10 sm:px-4 sm:text-[13px]" :disabled="menu.stok <= 0 || !tenantOpen || cartQuantity >= menu.stok" @click="emit('add', menu)">
                    <MahasiswaIcon name="plus" :size="15" /> {{ menu.stok <= 0 ? 'Habis' : (!tenantOpen ? 'Tutup' : (cartQuantity >= menu.stok ? 'Maksimal' : 'Tambah')) }}
                </button>
            </div>
        </div>
    </article>
</template>