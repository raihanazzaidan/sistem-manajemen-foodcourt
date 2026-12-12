<script setup>
import { formatRupiah } from '../../Utils/mahasiswa'
import MahasiswaIcon from './MahasiswaIcon.vue'
defineProps({ tenant: { type: Object, required: true } })
const emit = defineEmits(['open', 'select-menu', 'add-menu'])
</script>

<template>
    <section class="overflow-hidden rounded-xl border border-[#e1e7ef] bg-white shadow-sm">
        <button type="button" class="block w-full text-left" @click="emit('open', tenant)">
            <div class="relative h-36 overflow-hidden bg-[#edf3fa] sm:h-40">
                <img :src="tenant.cover" :alt="tenant.nama_stan" class="h-full w-full object-cover transition duration-500 hover:scale-[1.03]">
                <span class="absolute left-3 top-3 rounded-full bg-emerald-500 px-2.5 py-1 text-[10px] font-semibold text-white">Buka</span>
            </div>
            <div class="flex items-center gap-3 p-3.5">
                <img :src="tenant.logo" :alt="tenant.nama_stan" class="h-11 w-11 rounded-lg border border-[#e5eaf1] object-cover">
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-bold text-[#172033]">{{ tenant.nama_stan }}</span>
                    <span class="mt-1 block text-xs text-[#66758a]">{{ tenant.kategori }} · {{ tenant.menuCount }} menu</span>
                </span>
                <span class="flex items-center gap-1 text-xs font-semibold text-[#475569]"><MahasiswaIcon name="star" :size="13" class="text-amber-500"/> {{ tenant.rating }}</span>
            </div>
        </button>
        <div class="grid grid-cols-2 gap-2 border-t border-[#edf1f6] p-3 sm:grid-cols-3">
            <article v-for="menu in tenant.menus.slice(0, 3)" :key="menu.id" class="min-w-0">
                <button type="button" class="w-full text-left" @click="emit('select-menu', menu)">
                    <img :src="menu.foto" :alt="menu.nama_menu" class="aspect-[5/4] w-full rounded-lg object-cover">
                    <span class="mt-1.5 block truncate text-xs font-semibold text-[#172033]">{{ menu.nama_menu }}</span>
                    <span class="mt-0.5 block text-xs font-bold text-[#0b3c6f]">{{ formatRupiah(menu.harga) }}</span>
                </button>
                <button type="button" class="mt-1 text-[11px] font-semibold text-[#0b3c6f] hover:underline" :disabled="menu.stok <= 0" @click="emit('add-menu', menu)">+ Tambah</button>
            </article>
        </div>
    </section>
</template>
