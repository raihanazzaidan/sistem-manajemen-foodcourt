<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import StanLayout from '../../Layouts/StanLayout.vue'
import { formatCurrency, formatNumber, imageUrl, stanRequest } from '../../Utils/stan.js'

defineOptions({ layout: StanLayout })

const props = defineProps({
    stan: { type: Object, default: null },
    menus: { type: Array, default: () => [] },
})

const menus = ref([...props.menus])
const search = ref('')
const categoryFilter = ref('semua')
const saving = ref(false)
const deletingId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')
const showModal = ref(false)
const editingMenu = ref(null)
const selectedFile = ref(null)
const fileInput = ref(null)
const previewUrl = ref('')
const processingPhoto = ref(false)
const stockMenu = ref(null)
const stockValue = ref(0)
const savingStock = ref(false)
const stockError = ref('')
const form = ref(createForm())

function createForm() {
    return { nama_menu: '', deskripsi: '', harga: '', stok: '', kategori: 'makanan' }
}

const categories = [
    { label: 'Semua kategori', value: 'semua' },
    { label: 'Makanan', value: 'makanan' },
    { label: 'Minuman', value: 'minuman' },
    { label: 'Add On', value: 'add on' },
    { label: 'Stok habis', value: 'habis' },
]

const filteredMenus = computed(() => {
    const keyword = search.value.trim().toLowerCase()
    return menus.value.filter(menu => {
        const matchesSearch = !keyword || `${menu.nama_menu || ''} ${menu.deskripsi || ''}`.toLowerCase().includes(keyword)
        const matchesCategory = categoryFilter.value === 'semua' || (categoryFilter.value === 'habis' ? Number(menu.stok) <= 0 : menu.kategori === categoryFilter.value)
        return matchesSearch && matchesCategory
    })
})

const availableCount = computed(() => menus.value.filter(menu => Number(menu.stok) > 0).length)
const emptyCount = computed(() => menus.value.filter(menu => Number(menu.stok) <= 0).length)
const filterOptions = computed(() => categories.map(category => ({
    ...category,
    label: `${category.label} (${category.value === 'semua' ? menus.value.length : category.value === 'habis' ? emptyCount.value : menus.value.filter(menu => menu.kategori === category.value).length})`,
})))

watch(selectedFile, file => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = file ? URL.createObjectURL(file) : ''
})

onBeforeUnmount(() => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})

function changeStock(value, delta) {
    return Math.max(0, (Number(value) || 0) + delta)
}

function openCreate() {
    errorMessage.value = ''
    successMessage.value = ''
    form.value = createForm()
    editingMenu.value = null
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''
    showModal.value = true
}

function openEdit(menu) {
    errorMessage.value = ''
    successMessage.value = ''
    editingMenu.value = menu
    form.value = {
        nama_menu: menu.nama_menu || '',
        deskripsi: menu.deskripsi || '',
        harga: menu.harga ?? '',
        stok: menu.stok ?? '',
        kategori: menu.kategori || 'makanan',
    }
    selectedFile.value = null
    showModal.value = true
}

function closeModal() {
    if (saving.value || processingPhoto.value || Boolean(deletingId.value)) return
    showModal.value = false
    editingMenu.value = null
    selectedFile.value = null
    errorMessage.value = ''
    form.value = createForm()
}

async function onFileChange(event) {
    const file = event.target.files?.[0]
    if (!file) return
    errorMessage.value = ''
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        errorMessage.value = 'Gunakan foto JPG, PNG, atau WEBP.'
        event.target.value = ''
        return
    }
    if (file.size > 2 * 1024 * 1024) {
        errorMessage.value = 'Ukuran foto maksimal 2 MB.'
        event.target.value = ''
        return
    }
    processingPhoto.value = true
    try {
        selectedFile.value = file
    } finally {
        processingPhoto.value = false
    }
}

function validateForm() {
    if (!form.value.nama_menu.trim()) return 'Nama menu wajib diisi.'
    if (form.value.harga === '' || !Number.isInteger(Number(form.value.harga)) || Number(form.value.harga) < 0) return 'Harga harus berupa bilangan bulat minimal 0.'
    if (form.value.stok === '' || !Number.isInteger(Number(form.value.stok)) || Number(form.value.stok) < 0) return 'Stok harus berupa bilangan bulat minimal 0.'
    if (!['makanan', 'minuman', 'add on'].includes(form.value.kategori)) return 'Kategori menu tidak valid.'
    return ''
}

async function saveMenu() {
    errorMessage.value = validateForm()
    successMessage.value = ''
    if (errorMessage.value) return
    if (!props.stan?.id) {
        errorMessage.value = 'Akun ini belum memiliki stan.'
        return
    }

    saving.value = true
    try {
        const body = new FormData()
        body.append('id_stan', String(props.stan.id))
        body.append('nama_menu', form.value.nama_menu.trim())
        body.append('deskripsi', form.value.deskripsi.trim())
        body.append('harga', String(Number(form.value.harga)))
        body.append('stok', String(Number(form.value.stok)))
        body.append('kategori', form.value.kategori)
        if (selectedFile.value) body.append('foto', selectedFile.value)
        if (editingMenu.value) body.append('_method', 'PUT')

        const url = editingMenu.value ? `/api/menu/${editingMenu.value.id}` : '/api/menu'
        const payload = await stanRequest(url, { method: 'POST', body })
        if (editingMenu.value) {
            menus.value = menus.value.map(menu => Number(menu.id) === Number(payload.data.id) ? payload.data : menu)
            successMessage.value = 'Menu berhasil diperbarui.'
        } else {
            menus.value = [payload.data, ...menus.value]
            successMessage.value = 'Menu baru berhasil ditambahkan.'
        }
        showModal.value = false
        editingMenu.value = null
        selectedFile.value = null
        form.value = createForm()
    } catch (error) {
        errorMessage.value = error.message || 'Menu gagal disimpan.'
    } finally {
        saving.value = false
    }
}

function openStock(menu) {
    stockMenu.value = menu
    stockValue.value = Number(menu.stok) || 0
    stockError.value = ''
}

async function saveStock() {
    if (stockValue.value === '' || stockValue.value === null || !Number.isInteger(Number(stockValue.value)) || Number(stockValue.value) < 0) {
        stockError.value = 'Stok harus berupa bilangan bulat minimal 0.'
        return
    }
    savingStock.value = true
    stockError.value = ''
    try {
        const payload = await stanRequest(`/api/menu/${stockMenu.value.id}`, { method: 'PUT', body: { stok: Number(stockValue.value) } })
        menus.value = menus.value.map(menu => Number(menu.id) === Number(payload.data.id) ? payload.data : menu)
        successMessage.value = `Stok ${payload.data.nama_menu} berhasil diperbarui.`
        stockMenu.value = null
    } catch (error) {
        stockError.value = error.message || 'Stok gagal diperbarui.'
    } finally {
        savingStock.value = false
    }
}

async function deleteMenu(menu) {
    if (!window.confirm(`Hapus menu "${menu.nama_menu}"?`)) return
    deletingId.value = menu.id
    errorMessage.value = ''
    try {
        const payload = await stanRequest(`/api/menu/${menu.id}`, { method: 'DELETE' })
        menus.value = menus.value.filter(item => Number(item.id) !== Number(menu.id))
        showModal.value = false
        editingMenu.value = null
        selectedFile.value = null
        form.value = createForm()
        successMessage.value = payload.message || 'Menu berhasil dihapus.'
    } catch (error) {
        errorMessage.value = error.message || 'Menu gagal dihapus.'
    } finally {
        deletingId.value = null
    }
}
</script>

<template>
    <Head title="Kelola Menu Tenant" />

    <div class="w-full min-w-0 space-y-4 sm:space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0"><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">KELOLA MENU</h2></div>
            <button type="button" :disabled="!stan" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#164d80] disabled:opacity-50 sm:w-auto" @click="openCreate"><span class="text-lg leading-none">+</span> Tambah menu</button>
        </header>

        <div v-if="errorMessage && !showModal" role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ errorMessage }}</div>
        <div v-if="successMessage" role="status" class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><span>{{ successMessage }}</span><button type="button" aria-label="Tutup" class="shrink-0 font-bold" @click="successMessage = ''">×</button></div>

        <section class="grid min-w-0 grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4">
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-4"><p class="text-sm font-medium text-[#111827]">Total Menu</p><p class="mt-1 text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatNumber(menus.length) }}</p></article>
            <article class="min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:p-4"><p class="text-sm font-medium text-[#111827]">Tersedia</p><p class="mt-1 text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatNumber(availableCount) }}</p></article>
            <article class="col-span-2 min-w-0 rounded-xl border border-[#dce4ee] bg-white p-3 shadow-sm sm:col-span-1 sm:p-4"><p class="text-sm font-medium text-[#111827]">Stok Habis</p><p class="mt-1 text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ formatNumber(emptyCount) }}</p></article>
        </section>

        <section class="space-y-3 rounded-xl border border-[#dce4ee] bg-white p-3.5 shadow-sm sm:p-4">
            <label class="block"><span class="mb-1.5 block text-sm font-medium text-[#64748b]">Cari menu</span><input v-model="search" type="search" placeholder="Cari nama atau deskripsi menu..." class="h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-3 text-sm outline-none placeholder:text-[#94a3b8] focus:border-[#0b3c6f] focus:bg-white"></label>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                <button v-for="filter in filterOptions" :key="filter.value" type="button" :aria-pressed="categoryFilter === filter.value" class="inline-flex min-h-10 min-w-0 items-center justify-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition sm:min-h-9 sm:rounded-full" :class="categoryFilter === filter.value ? 'border-[#0b3c6f] bg-[#0b3c6f] text-white' : 'border-[#dce4ee] bg-white text-[#475569] hover:bg-[#f8fafc]'" @click="categoryFilter = filter.value"><span class="truncate">{{ filter.label }}</span></button>
            </div>
        </section>

        <div v-if="!menus.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-12 text-center shadow-sm"><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#edf3fa] text-xl text-[#0b3c6f]">＋</div><p class="mt-3 text-sm font-semibold text-[#111827]">Belum ada menu</p><p class="mt-1 text-xs text-[#64748b]">Tambahkan produk pertama pada stan Anda.</p><button type="button" class="mt-4 h-10 rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white" :disabled="!stan" @click="openCreate">Tambah menu</button></div>
        <div v-else-if="!filteredMenus.length" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-10 text-center text-sm text-[#64748b]">Tidak ada menu yang cocok dengan pencarian atau kategori.</div>

        <ul v-else class="grid min-w-0 grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
            <li v-for="menu in filteredMenus" :key="menu.id" class="flex min-w-0 gap-2.5 rounded-xl border border-[#dce4ee] bg-white p-2.5 shadow-sm transition hover:shadow-md min-[390px]:gap-3 min-[390px]:p-3 sm:gap-3 sm:p-4">
                <div class="h-[68px] w-[68px] shrink-0 overflow-hidden rounded-lg bg-[#edf3fa] min-[390px]:h-[76px] min-[390px]:w-[76px] sm:h-20 sm:w-20"><img v-if="menu.foto" :src="imageUrl(menu.foto)" :alt="menu.nama_menu" loading="lazy" class="h-full w-full object-cover" :class="Number(menu.stok) <= 0 ? 'grayscale' : ''"><div v-else class="flex h-full w-full items-center justify-center text-2xl font-bold text-[#0b3c6f]">{{ menu.nama_menu?.slice(0,1)?.toUpperCase() || 'M' }}</div></div>
                <div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-1.5"><span class="rounded-full bg-[#edf3fa] px-2 py-0.5 text-xs font-semibold capitalize text-[#0b3c6f]">{{ menu.kategori }}</span><span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="Number(menu.stok) > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'">{{ Number(menu.stok) > 0 ? 'Tersedia' : 'Habis' }}</span></div><h3 class="mt-1.5 line-clamp-2 break-words text-sm font-bold text-[#111827]">{{ menu.nama_menu }}</h3><p class="mt-1 text-sm font-bold text-[#0b3c6f]">{{ formatCurrency(menu.harga) }}</p><p class="mt-0.5 text-xs text-[#64748b]">Stok: {{ formatNumber(menu.stok) }}</p><p v-if="menu.deskripsi" class="mt-1 line-clamp-2 text-xs leading-4 text-[#64748b]">{{ menu.deskripsi }}</p><div class="mt-2.5 grid grid-cols-2 gap-1.5"><button type="button" class="h-8 rounded-lg bg-[#edf3fa] px-2 text-xs font-semibold text-[#0b3c6f] hover:bg-[#dce8f6]" @click="openStock(menu)">Atur stok</button><button type="button" class="h-8 rounded-lg border border-[#dce4ee] px-2 text-xs font-semibold text-[#334155] hover:bg-[#f8fafc]" @click="openEdit(menu)">Ubah menu</button></div></div>
            </li>
        </ul>
    </div>

    <!-- FORM TAMBAH / EDIT MENU -->
    <div v-if="showModal" class="fixed inset-0 z-[80] flex items-end justify-center bg-[#0f172a]/55 sm:items-center sm:p-5" @click.self="closeModal">
        <form role="dialog" aria-modal="true" aria-labelledby="menu-modal-title" class="flex max-h-[96dvh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:max-h-[92dvh] sm:max-w-2xl sm:rounded-2xl" @submit.prevent="saveMenu">
            <header class="flex shrink-0 items-center justify-between gap-3 border-b border-[#edf1f6] px-4 py-3.5 sm:px-6"><div><h3 id="menu-modal-title" class="text-lg font-bold text-[#111827]">{{ editingMenu ? 'Ubah menu' : 'Tambah menu baru' }}</h3><p class="mt-0.5 text-xs text-[#64748b]">Lengkapi informasi produk yang tampil pada katalog.</p></div><button type="button" aria-label="Tutup" :disabled="saving || processingPhoto || Boolean(deletingId)" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#f1f5f9] text-lg text-[#475569] disabled:opacity-50" @click="closeModal">×</button></header>
            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:grid sm:grid-cols-[180px_minmax(0,1fr)] sm:gap-5 sm:space-y-0 sm:p-6">
                <div class="space-y-2"><label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-[#b8c7da] bg-[#f8fafc] p-3 text-center sm:min-h-[180px]"><div class="h-28 w-full overflow-hidden rounded-lg bg-[#edf3fa] sm:h-32"><img v-if="previewUrl || editingMenu?.foto" :src="previewUrl || imageUrl(editingMenu.foto)" alt="Foto menu" class="h-full w-full object-cover"><div v-else class="flex h-full items-center justify-center text-3xl text-[#0b3c6f]">＋</div></div><span class="mt-2 text-xs font-semibold text-[#0b3c6f]">{{ processingPhoto ? 'Memproses...' : 'Pilih foto menu' }}</span><span class="mt-0.5 text-xs text-[#94a3b8]">JPG, PNG, WEBP · maks. 2 MB</span><input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="onFileChange"></label><p class="text-xs leading-4 text-[#94a3b8]">Gunakan foto makanan asli dengan pencahayaan jelas dan tanpa watermark.</p></div>
                <div class="min-w-0 space-y-3.5">
                    <label class="block text-sm font-medium text-[#334155]">Nama menu<input v-model="form.nama_menu" type="text" maxlength="255" required placeholder="Contoh: Nasi Ayam Geprek" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label>
                    <label class="block text-sm font-medium text-[#334155]">Deskripsi menu<textarea v-model="form.deskripsi" rows="3" maxlength="1000" placeholder="Jelaskan bahan, rasa, porsi, atau keunggulan menu..." class="mt-1.5 w-full resize-y rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></textarea><span class="mt-1 block text-right text-xs font-normal text-[#94a3b8]">{{ form.deskripsi.length }}/1000</span></label>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2"><label class="block text-sm font-medium text-[#334155]">Harga (Rp)<input v-model="form.harga" type="number" min="0" step="1" inputmode="numeric" required placeholder="15000" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label><label class="block text-sm font-medium text-[#334155]">Stok<input v-model="form.stok" type="number" min="0" step="1" inputmode="numeric" required placeholder="20" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] px-3 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label></div>
                    <fieldset><legend class="mb-1.5 text-sm font-medium text-[#334155]">Kategori</legend><div class="grid grid-cols-3 gap-2"><button v-for="category in [{label:'Makanan',value:'makanan'},{label:'Minuman',value:'minuman'},{label:'Add On',value:'add on'}]" :key="category.value" type="button" class="h-10 rounded-lg border text-xs font-semibold" :class="form.kategori === category.value ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#475569]'" @click="form.kategori = category.value">{{ category.label }}</button></div></fieldset>
                    <p v-if="errorMessage" role="alert" class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ errorMessage }}</p>
                </div>
            </div>
            <footer class="flex shrink-0 flex-col-reverse gap-2 border-t border-[#edf1f6] bg-white p-3.5 sm:flex-row sm:justify-between sm:px-6"><button v-if="editingMenu" type="button" class="h-10 rounded-lg border border-rose-200 px-4 text-sm font-semibold text-rose-600 disabled:opacity-50 sm:mr-auto" :disabled="saving || processingPhoto || Boolean(deletingId)" @click="deleteMenu(editingMenu)">{{ deletingId ? 'Menghapus...' : 'Hapus menu' }}</button><div class="grid grid-cols-2 gap-2 sm:ml-auto sm:flex"><button type="button" :disabled="saving || processingPhoto || Boolean(deletingId)" class="h-10 rounded-lg border border-[#dce4ee] px-5 text-sm font-semibold text-[#475569] disabled:opacity-50" @click="closeModal">Batal</button><button type="submit" :disabled="saving || processingPhoto || Boolean(deletingId)" class="h-10 rounded-lg bg-[#0b3c6f] px-5 text-sm font-semibold text-white disabled:opacity-50">{{ saving ? 'Menyimpan...' : 'Simpan menu' }}</button></div></footer>
        </form>
    </div>

    <!-- ATUR STOK -->
    <div v-if="stockMenu" class="fixed inset-0 z-[85] flex items-end justify-center bg-[#0f172a]/55 sm:items-center sm:p-4" @click.self="!savingStock && (stockMenu = null)">
        <form class="w-full max-w-sm space-y-4 rounded-t-2xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] shadow-2xl sm:rounded-2xl sm:p-5" @submit.prevent="saveStock"><div class="flex items-center justify-between"><div><h3 class="text-lg font-bold text-[#111827]">Atur stok</h3><p class="mt-0.5 text-xs text-[#64748b]">{{ stockMenu.nama_menu }}</p></div><button type="button" class="h-9 w-9 rounded-full bg-[#f1f5f9] text-lg" :disabled="savingStock" @click="stockMenu = null">×</button></div><div class="flex items-center gap-2"><button type="button" class="h-11 w-12 rounded-lg border border-[#dce4ee] text-xl text-[#0b3c6f]" @click="stockValue = changeStock(stockValue,-1)">−</button><input v-model.number="stockValue" type="number" min="0" step="1" inputmode="numeric" class="h-11 min-w-0 flex-1 rounded-lg border border-[#dce4ee] text-center text-lg font-bold outline-none focus:border-[#0b3c6f]"><button type="button" class="h-11 w-12 rounded-lg border border-[#dce4ee] text-xl text-[#0b3c6f]" @click="stockValue = changeStock(stockValue,1)">+</button></div><p v-if="stockError" class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ stockError }}</p><div class="grid grid-cols-2 gap-2"><button type="button" class="h-10 rounded-lg border border-rose-200 text-sm font-semibold text-rose-600" @click="stockValue = 0">Tandai habis</button><button type="submit" :disabled="savingStock" class="h-10 rounded-lg bg-[#0b3c6f] text-sm font-semibold text-white">{{ savingStock ? 'Menyimpan...' : 'Simpan stok' }}</button></div></form>
    </div>
</template>
