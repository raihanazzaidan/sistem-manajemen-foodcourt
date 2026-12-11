<script setup>
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatCurrency, formatNumber, imageUrl, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    menus: { type: Array, default: () => [] },
})

const menus = ref([...props.menus])
const search = ref('')
const categoryFilter = ref('semua')
const availabilityFilter = ref('semua')
const loading = ref(false)
const saving = ref(false)
const deletingId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')
const showModal = ref(false)
const editingMenu = ref(null)
const selectedFile = ref(null)
const fileInput = ref(null)
const form = ref({ nama_menu: '', harga: '', stok: '', kategori: 'makanan' })

const categories = [
    { label: 'Semua kategori', value: 'semua' },
    { label: 'Makanan', value: 'makanan' },
    { label: 'Minuman', value: 'minuman' },
    { label: 'Add On', value: 'add on' },
]

const filteredMenus = computed(() => {
    const keyword = search.value.trim().toLowerCase()

    return menus.value.filter(menu => {
        const matchSearch = !keyword || String(menu.nama_menu || '').toLowerCase().includes(keyword)
        const matchCategory = categoryFilter.value === 'semua' || menu.kategori === categoryFilter.value
        const matchAvailability = availabilityFilter.value === 'semua'
            || (availabilityFilter.value === 'tersedia' ? Number(menu.stok) > 0 : Number(menu.stok) <= 0)
        return matchSearch && matchCategory && matchAvailability
    })
})

const availableCount = computed(() => menus.value.filter(menu => Number(menu.stok) > 0).length)
const outOfStockCount = computed(() => menus.value.filter(menu => Number(menu.stok) <= 0).length)
const totalMenuValue = computed(() => menus.value.reduce((total, menu) => total + (Number(menu.harga) * Number(menu.stok)), 0))
const previewUrl = computed(() => selectedFile.value ? URL.createObjectURL(selectedFile.value) : '')

function resetForm() {
    form.value = { nama_menu: '', harga: '', stok: '', kategori: 'makanan' }
    editingMenu.value = null
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''
}

function openCreate() {
    errorMessage.value = ''
    resetForm()
    showModal.value = true
}

function openEdit(menu) {
    errorMessage.value = ''
    editingMenu.value = menu
    form.value = {
        nama_menu: menu.nama_menu || '',
        harga: menu.harga ?? '',
        stok: menu.stok ?? '',
        kategori: menu.kategori || 'makanan',
    }
    selectedFile.value = null
    showModal.value = true
}

function closeModal() {
    if (saving.value) return
    showModal.value = false
    resetForm()
}

function onFileChange(event) {
    selectedFile.value = event.target.files?.[0] || null
}

function validateForm() {
    if (!form.value.nama_menu.trim()) return 'Nama menu wajib diisi.'
    if (form.value.harga === '' || Number(form.value.harga) < 0 || !Number.isInteger(Number(form.value.harga))) return 'Harga harus berupa bilangan bulat minimal 0.'
    if (form.value.stok === '' || Number(form.value.stok) < 0 || !Number.isInteger(Number(form.value.stok))) return 'Stok harus berupa bilangan bulat minimal 0.'
    if (!['makanan', 'minuman', 'add on'].includes(form.value.kategori)) return 'Kategori menu tidak valid.'
    if (selectedFile.value && selectedFile.value.size > 2 * 1024 * 1024) return 'Ukuran foto maksimal 2 MB.'
    return ''
}

async function saveMenu() {
    errorMessage.value = validateForm()
    successMessage.value = ''
    if (errorMessage.value) return
    if (!props.stan?.id) {
        errorMessage.value = 'Akun ini belum memiliki stan. Menu belum dapat disimpan.'
        return
    }

    saving.value = true
    try {
        const body = new FormData()
        body.append('id_stan', String(props.stan.id))
        body.append('nama_menu', form.value.nama_menu.trim())
        body.append('harga', String(Number(form.value.harga)))
        body.append('stok', String(Number(form.value.stok)))
        body.append('kategori', form.value.kategori)
        if (selectedFile.value) body.append('foto', selectedFile.value)
        if (editingMenu.value) body.append('_method', 'PUT')

        const url = editingMenu.value ? `/api/menu/${editingMenu.value.id}` : '/api/menu'
        const payload = await tenantRequest(url, { method: 'POST', body })
        const savedMenu = payload.data

        if (editingMenu.value) {
            menus.value = menus.value.map(menu => Number(menu.id) === Number(savedMenu.id) ? savedMenu : menu)
            successMessage.value = 'Menu berhasil diperbarui.'
        } else {
            menus.value = [savedMenu, ...menus.value]
            successMessage.value = 'Menu baru berhasil ditambahkan.'
        }

        showModal.value = false
        resetForm()
    } catch (error) {
        errorMessage.value = error.message || 'Menu gagal disimpan.'
    } finally {
        saving.value = false
    }
}

async function deleteMenu(menu) {
    const confirmed = window.confirm(`Hapus menu "${menu.nama_menu}"? Menu akan masuk ke daftar pemulihan data.`)
    if (!confirmed) return

    deletingId.value = menu.id
    errorMessage.value = ''
    successMessage.value = ''
    try {
        const payload = await tenantRequest(`/api/menu/${menu.id}`, { method: 'DELETE' })
        menus.value = menus.value.filter(item => Number(item.id) !== Number(menu.id))
        successMessage.value = payload.message || 'Menu berhasil dihapus.'
    } catch (error) {
        errorMessage.value = error.message || 'Menu gagal dihapus.'
    } finally {
        deletingId.value = null
    }
}

function stockLabel(menu) {
    return Number(menu.stok) > 0 ? 'Tersedia' : 'Habis'
}

function stockClass(menu) {
    return Number(menu.stok) > 0 ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200'
}
</script>

<template>
    <Head title="Kelola Menu Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">KELOLA MENU</h2><p class="mt-1 text-sm text-[#111827]">Atur nama, harga, kategori, foto, dan stok menu stan.</p></div>
            <button type="button" @click="openCreate" :disabled="!stan" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>Tambah menu</button>
        </section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Akun ini belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan pengelolaan menu.</div>
        <div v-if="errorMessage && !showModal" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ errorMessage }}</div>
        <div v-if="successMessage" class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><p>{{ successMessage }}</p><button type="button" @click="successMessage = ''" class="font-semibold">×</button></div>

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Total menu</p><p class="mt-2 text-2xl font-bold text-[#111827]">{{ formatNumber(menus.length) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Menu pada stan</p></article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Menu tersedia</p><p class="mt-2 text-2xl font-bold text-emerald-700">{{ formatNumber(availableCount) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Stok lebih dari nol</p></article>
            <article class="col-span-2 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:col-span-1 sm:p-5"><p class="text-xs font-medium text-[#111827] sm:text-sm">Menu habis</p><p class="mt-2 text-2xl font-bold text-rose-700">{{ formatNumber(outOfStockCount) }}</p><p class="mt-1 text-[10px] text-[#66758a] sm:text-xs">Stok perlu diperbarui</p></article>
        </section>

        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="border-b border-[#edf1f6] p-4 sm:p-6">
                <div class="mb-4"><h3 class="text-base font-bold text-[#111827] sm:text-lg">Daftar Menu Stan</h3><p class="mt-1 text-xs text-[#66758a]">Cari dan saring menu berdasarkan kategori atau ketersediaan.</p></div>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3">
                    <input v-model="search" type="search" placeholder="Cari nama menu..." class="col-span-2 min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none focus:border-[#0b3c6f] sm:col-span-1">
                    <select v-model="categoryFilter" class="min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:text-sm"><option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option></select>
                    <select v-model="availabilityFilter" class="col-span-2 min-w-0 rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs text-[#111827] outline-none focus:border-[#0b3c6f] sm:col-span-1 sm:text-sm"><option value="semua">Semua stok</option><option value="tersedia">Tersedia</option><option value="habis">Habis</option></select>
                </div>
            </div>

            <div v-if="menus.length === 0" class="px-5 py-12 text-center sm:py-16"><div class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-[#edf3fa] text-[#0b3c6f]"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4" stroke-linecap="round"/></svg></div><p class="mt-3 text-sm font-semibold text-[#111827]">Belum ada menu</p><p class="mt-1 text-xs text-[#66758a]">Tambahkan menu pertama untuk memulai katalog stan.</p><button type="button" @click="openCreate" class="mt-4 text-sm font-semibold text-[#0b3c6f] hover:underline">Tambah menu sekarang</button></div>
            <div v-else-if="filteredMenus.length === 0" class="px-5 py-12 text-center text-sm text-[#66758a]">Tidak ada menu yang sesuai dengan filter.</div>

            <div v-else class="grid grid-cols-2 gap-3 p-3 sm:grid-cols-2 sm:gap-4 sm:p-5 xl:grid-cols-3 2xl:grid-cols-4">
                <article v-for="menu in filteredMenus" :key="menu.id" class="min-w-0 overflow-hidden rounded-xl border border-[#dce4ee] bg-white transition hover:shadow-sm">
                    <div class="relative h-28 bg-[#f5f7fa] sm:h-40">
                        <img v-if="menu.foto" :src="imageUrl(menu.foto)" :alt="menu.nama_menu" class="h-full w-full object-cover" loading="lazy" @error="$event.target.style.display = 'none'">
                        <div v-else class="grid h-full place-items-center text-[#9aa6b5]"><svg class="h-9 w-9 sm:h-12 sm:w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                        <span class="absolute left-2 top-2 max-w-[calc(100%-16px)] truncate rounded-full bg-white/95 px-2 py-1 text-[9px] font-semibold capitalize text-[#334155] shadow-sm sm:left-3 sm:top-3 sm:px-3 sm:text-[10px]">{{ menu.kategori }}</span>
                    </div>
                    <div class="p-3 sm:p-4">
                        <div class="flex min-w-0 items-start justify-between gap-2"><h4 class="min-w-0 truncate text-xs font-bold text-[#111827] sm:text-sm">{{ menu.nama_menu }}</h4><span class="shrink-0 rounded-full px-2 py-1 text-[9px] font-semibold ring-1 ring-inset sm:text-[10px]" :class="stockClass(menu)">{{ stockLabel(menu) }}</span></div>
                        <p class="mt-1 break-words text-sm font-bold text-[#0b3c6f] sm:text-base">{{ formatCurrency(menu.harga) }}</p>
                        <div class="mt-2 flex items-center justify-between border-t border-[#edf1f6] pt-2 text-[10px] sm:text-xs"><span class="text-[#66758a]">Stok</span><strong class="text-[#111827]">{{ formatNumber(menu.stok) }}</strong></div>
                        <div class="mt-3 grid grid-cols-2 gap-2"><button type="button" @click="openEdit(menu)" class="min-h-9 rounded-lg border border-[#dce4ee] px-2 text-[10px] font-semibold text-[#0b3c6f] hover:bg-[#f5f7fa] sm:text-xs">Edit</button><button type="button" @click="deleteMenu(menu)" :disabled="deletingId === menu.id" class="min-h-9 rounded-lg border border-rose-200 px-2 text-[10px] font-semibold text-rose-600 hover:bg-rose-50 disabled:opacity-50 sm:text-xs">{{ deletingId === menu.id ? '...' : 'Hapus' }}</button></div>
                    </div>
                </article>
            </div>
            <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-4 py-3 text-xs text-[#66758a] sm:px-5">Menampilkan {{ filteredMenus.length }} dari {{ menus.length }} menu.</div>
        </section>

        <div v-if="showModal" class="fixed inset-0 z-[70] flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" @click.self="closeModal">
            <section class="my-auto max-h-[94dvh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-[#edf1f6] bg-white px-4 py-4 sm:px-6"><div><h3 class="text-lg font-bold text-[#111827]">{{ editingMenu ? 'Ubah Menu' : 'Tambah Menu Baru' }}</h3><p class="mt-1 text-xs text-[#66758a]">Lengkapi informasi menu stan.</p></div><button type="button" @click="closeModal" class="rounded-lg p-2 text-xl text-[#66758a] hover:bg-[#f5f7fa]">×</button></header>
                <form class="space-y-4 p-4 sm:p-6" @submit.prevent="saveMenu">
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Nama menu</label><input v-model="form.nama_menu" type="text" maxlength="255" placeholder="Contoh: Nasi Ayam Geprek" class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div class="grid grid-cols-2 gap-3"><div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Harga (Rp)</label><input v-model="form.harga" type="number" min="0" step="1" placeholder="15000" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]"></div><div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Stok</label><input v-model="form.stok" type="number" min="0" step="1" placeholder="20" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]"></div></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Kategori</label><select v-model="form.kategori" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]"><option value="makanan">Makanan</option><option value="minuman">Minuman</option><option value="add on">Add On</option></select></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Foto menu <span class="font-normal text-[#66758a]">(JPG, PNG, WEBP · maksimal 2 MB)</span></label><input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" class="block w-full rounded-lg border border-[#dce4ee] p-2 text-xs text-[#475569] file:mr-2 file:rounded-md file:border-0 file:bg-[#edf3fa] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0b3c6f]"><img v-if="previewUrl" :src="previewUrl" alt="Pratinjau foto menu" class="mt-3 h-28 w-28 rounded-lg object-cover"><img v-else-if="editingMenu?.foto" :src="imageUrl(editingMenu.foto)" alt="Foto menu saat ini" class="mt-3 h-28 w-28 rounded-lg object-cover"></div>
                    <p v-if="errorMessage" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-700">{{ errorMessage }}</p>
                    <div class="sticky bottom-0 -mx-4 flex flex-col-reverse gap-2 border-t border-[#edf1f6] bg-white p-4 sm:static sm:mx-0 sm:flex-row sm:justify-end sm:border-0 sm:p-0"><button type="button" @click="closeModal" class="min-h-11 rounded-lg border border-[#dce4ee] px-5 py-3 text-sm font-semibold text-[#334155]">Batal</button><button type="submit" :disabled="saving" class="min-h-11 rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white disabled:opacity-50">{{ saving ? 'Menyimpan...' : (editingMenu ? 'Simpan perubahan' : 'Simpan menu') }}</button></div>
                </form>
            </section>
        </div>
    </div>
</template>