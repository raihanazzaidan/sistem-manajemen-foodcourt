<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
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
    { label: 'Semua', value: 'semua' },
    { label: 'Makanan', value: 'makanan' },
    { label: 'Minuman', value: 'minuman' },
    { label: 'Add On', value: 'add on' },
]

const filteredMenus = computed(() => {
    const keyword = search.value.trim().toLowerCase()

    return menus.value.filter(menu => {
        const matchSearch = !keyword || String(menu.nama_menu || '').toLowerCase().includes(keyword)
        const matchCategory = categoryFilter.value === 'semua'
            || (categoryFilter.value === 'habis' ? Number(menu.stok) <= 0 : menu.kategori === categoryFilter.value)
        return matchSearch && matchCategory
    })
})

const filters = computed(() => [
    ...categories.map(category => ({
        ...category,
        count: menus.value.filter(menu => category.value === 'semua' || menu.kategori === category.value).length,
    })),
    { label: 'Habis', value: 'habis', count: menus.value.filter(menu => Number(menu.stok) <= 0).length },
])

const previewUrl = ref('')
const processingPhoto = ref(false)
const stockMenu = ref(null)
const stockValue = ref(0)
const savingStock = ref(false)
const stockError = ref('')

watch(selectedFile, file => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = file ? URL.createObjectURL(file) : ''
})
onBeforeUnmount(() => previewUrl.value && URL.revokeObjectURL(previewUrl.value))

function openStock(menu) {
    stockMenu.value = menu
    stockValue.value = Number(menu.stok)
    stockError.value = ''
}

function changeStock(target, delta) {
    return Math.max(0, (Number(target) || 0) + delta)
}

async function saveStock() {
    if (!Number.isInteger(stockValue.value) || stockValue.value < 0) {
        stockError.value = 'Stok harus berupa bilangan bulat minimal 0.'
        return
    }
    savingStock.value = true
    stockError.value = ''
    try {
        const payload = await tenantRequest(`/api/menu/${stockMenu.value.id}`, { method: 'PUT', body: { stok: stockValue.value } })
        menus.value = menus.value.map(menu => menu.id === payload.data.id ? payload.data : menu)
        successMessage.value = `Stok ${payload.data.nama_menu} diperbarui.`
        stockMenu.value = null
    } catch (error) {
        stockError.value = error.message || 'Stok gagal diperbarui.'
    } finally {
        savingStock.value = false
    }
}

async function shrinkPhoto(file) {
    const bitmap = await createImageBitmap(file)
    const scale = Math.min(1, 1200 / Math.max(bitmap.width, bitmap.height))
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(bitmap.width * scale)
    canvas.height = Math.round(bitmap.height * scale)
    const context = canvas.getContext('2d')
    context.fillStyle = '#fff'
    context.fillRect(0, 0, canvas.width, canvas.height)
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height)
    bitmap.close()
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.85))
    return new File([blob], 'menu.jpg', { type: 'image/jpeg' })
}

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

async function onFileChange(event) {
    const file = event.target.files?.[0]
    if (!file) return
    errorMessage.value = ''
    processingPhoto.value = true
    try {
        selectedFile.value = await shrinkPhoto(file)
    } catch {
        selectedFile.value = null
        errorMessage.value = 'Foto tidak bisa dibaca. Gunakan JPG, PNG, atau WEBP.'
    } finally {
        processingPhoto.value = false
    }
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
        showModal.value = false
        resetForm()
        successMessage.value = payload.message || 'Menu berhasil dihapus.'
    } catch (error) {
        errorMessage.value = error.message || 'Menu gagal dihapus.'
    } finally {
        deletingId.value = null
    }
}
</script>

<template>
    <div class="w-full space-y-3 sm:space-y-4">
        <Head title="Kelola Menu Tenant" />

        <section class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-[#111827] sm:text-2xl">Kelola Menu</h2>
                <p class="text-[11px] text-[#66758a] sm:text-xs">{{ formatNumber(menus.length) }} menu terdaftar di stan</p>
            </div>
            <button type="button" @click="openCreate" :disabled="!stan" class="hidden h-9 rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:inline-flex sm:items-center sm:text-sm">+ Tambah menu</button>
        </section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800 sm:text-sm">Akun ini belum terhubung dengan stan. Hubungi administrator untuk mengaktifkan pengelolaan menu.</div>
        <div v-if="errorMessage && !showModal" class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 sm:text-sm" role="alert">{{ errorMessage }}</div>
        <div v-if="successMessage" class="flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs text-emerald-800 sm:text-sm" role="status"><p>{{ successMessage }}</p><button type="button" aria-label="Tutup pesan" @click="successMessage = ''" class="px-1 text-base">×</button></div>

        <input v-model="search" type="search" aria-label="Cari menu" placeholder="Cari nama menu..." class="w-full rounded-lg border border-[#dce4ee] bg-white px-3 py-2 text-xs outline-none focus:border-[#0b3c6f] sm:text-sm">

        <div class="-mx-3 flex gap-1.5 overflow-x-auto px-3 pb-0.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:mx-0 sm:px-0">
            <button
                v-for="filter in filters"
                :key="filter.value"
                type="button"
                :aria-pressed="categoryFilter === filter.value"
                @click="categoryFilter = filter.value"
                class="h-8 shrink-0 rounded-full border px-3 text-xs font-semibold transition"
                :class="categoryFilter === filter.value ? 'border-[#0b3c6f] bg-[#0b3c6f] text-white' : 'border-[#dce4ee] bg-white text-[#334155] hover:bg-[#f5f7fa]'"
            >
                {{ filter.label }} ({{ filter.count }})
            </button>
        </div>

        <div v-if="menus.length === 0" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-10 text-center">
            <p class="text-sm font-semibold text-[#111827]">Belum ada menu</p>
            <p class="mt-0.5 text-xs text-[#66758a]">Tambahkan foto, nama, dan harga untuk mulai berjualan.</p>
            <button type="button" @click="openCreate" :disabled="!stan" class="mt-3.5 h-10 rounded-lg bg-[#0b3c6f] px-5 text-xs font-semibold text-white disabled:opacity-50 sm:text-sm">Tambah menu</button>
        </div>
        <p v-else-if="filteredMenus.length === 0" class="rounded-xl border border-[#dce4ee] bg-white px-4 py-8 text-center text-xs text-[#66758a] sm:text-sm">Tidak ada menu yang cocok.</p>

        <ul v-else class="grid grid-cols-1 gap-2.5 md:grid-cols-2 xl:grid-cols-3">
            <li v-for="menu in filteredMenus" :key="menu.id" class="flex items-center gap-3 rounded-xl border border-[#dce4ee] bg-white p-2.5 shadow-sm sm:p-3">
                <div class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-lg bg-[#edf3fa] text-lg font-bold text-[#0b3c6f]">
                    <img v-if="menu.foto" :src="imageUrl(menu.foto)" :alt="menu.nama_menu" loading="lazy" class="h-full w-full object-cover" :class="Number(menu.stok) <= 0 && 'grayscale'">
                    <span v-else>{{ menu.nama_menu.slice(0, 1).toUpperCase() }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="truncate text-xs font-bold text-[#111827] sm:text-sm">{{ menu.nama_menu }}</h3>
                    <p class="mt-0.5 text-xs font-bold text-[#0b3c6f] sm:text-sm">{{ formatCurrency(menu.harga) }}</p>
                    <p class="mt-0.5 text-[11px] font-semibold" :class="Number(menu.stok) > 0 ? 'text-emerald-700' : 'text-rose-700'">
                        {{ Number(menu.stok) > 0 ? `Stok ${formatNumber(menu.stok)}` : 'Habis' }}
                    </p>
                </div>
                <div class="flex shrink-0 flex-col gap-1.5">
                    <button type="button" @click="openStock(menu)" class="h-7 rounded-md bg-[#edf3fa] px-2.5 text-[11px] font-semibold text-[#0b3c6f] hover:bg-[#e1ebf7]">Stok</button>
                    <button type="button" @click="openEdit(menu)" class="h-7 rounded-md border border-[#dce4ee] px-2.5 text-[11px] font-semibold text-[#334155] hover:bg-[#f5f7fa]">Ubah</button>
                </div>
            </li>
        </ul>

        <button v-if="stan && menus.length" type="button" @click="openCreate" style="bottom: calc(76px + env(safe-area-inset-bottom));" class="fixed right-3 z-30 flex h-11 items-center gap-1 rounded-full bg-[#0b3c6f] px-4 text-xs font-bold text-white shadow-lg sm:hidden">+ Tambah menu</button>
        <div v-if="stan && menus.length" class="h-10 sm:hidden"></div>

        <div v-if="showModal" class="fixed inset-0 z-[70] flex items-stretch justify-center bg-slate-950/50 sm:items-center sm:p-5" @click.self="closeModal">
            <form role="dialog" aria-modal="true" aria-labelledby="judul-menu" class="flex h-[100dvh] w-full max-w-lg flex-col bg-white sm:h-auto sm:max-h-[92dvh] sm:rounded-2xl" @submit.prevent="saveMenu">
                <header class="flex items-center gap-2 border-b border-[#edf1f6] px-2 py-2">
                    <button type="button" aria-label="Kembali" @click="closeModal" class="h-10 w-10 text-xl text-[#334155]">←</button>
                    <h3 id="judul-menu" class="text-base font-bold text-[#111827] sm:text-lg">{{ editingMenu ? 'Ubah menu' : 'Tambah menu' }}</h3>
                </header>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-5">
                    <label class="relative flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-[#b8c7da] bg-[#f5f7fa] p-2.5 focus-within:border-[#0b3c6f]">
                        <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-lg bg-white text-2xl text-[#0b3c6f]">
                            <img v-if="previewUrl || editingMenu?.foto" :src="previewUrl || imageUrl(editingMenu.foto)" alt="Foto menu" class="h-full w-full object-cover">
                            <span v-else aria-hidden="true">+</span>
                        </span>
                        <span>
                            <span class="block text-xs font-bold text-[#0b3c6f] sm:text-sm">{{ processingPhoto ? 'Memproses foto...' : (previewUrl || editingMenu?.foto ? 'Ganti foto' : 'Tambah foto menu') }}</span>
                            <span class="mt-0.5 block text-[11px] leading-4 text-[#66758a]">Dari kamera atau galeri (maks. 2 MB).</span>
                        </span>
                        <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" class="absolute inset-0 cursor-pointer opacity-0">
                    </label>

                    <label class="block text-xs font-semibold text-[#111827]">Nama menu
                        <input v-model="form.nama_menu" type="text" maxlength="255" placeholder="Contoh: Nasi Ayam Geprek" class="mt-1 w-full rounded-lg border border-[#dce4ee] px-3 py-2 font-normal outline-none focus:border-[#0b3c6f]">
                    </label>

                    <label class="block text-xs font-semibold text-[#111827]">Harga (Rp)
                        <input v-model="form.harga" type="number" inputmode="numeric" min="0" step="1" placeholder="15000" class="mt-1 w-full rounded-lg border border-[#dce4ee] px-3 py-2 font-normal outline-none focus:border-[#0b3c6f]">
                    </label>

                    <fieldset>
                        <legend class="mb-1 text-xs font-semibold text-[#111827]">Kategori</legend>
                        <div class="grid grid-cols-3 gap-2">
                            <label v-for="category in categories.slice(1)" :key="category.value" class="flex h-10 cursor-pointer items-center justify-center rounded-lg border text-xs font-semibold focus-within:ring-2 focus-within:ring-[#0b3c6f] sm:text-sm" :class="form.kategori === category.value ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] text-[#334155]'">
                                <input v-model="form.kategori" type="radio" :value="category.value" class="sr-only">{{ category.label }}
                            </label>
                        </div>
                    </fieldset>

                    <div>
                        <p class="mb-1 text-xs font-semibold text-[#111827]">Stok</p>
                        <div class="flex gap-2">
                            <button type="button" aria-label="Kurangi stok" @click="form.stok = changeStock(form.stok, -1)" class="h-10 w-11 shrink-0 rounded-lg border border-[#dce4ee] text-lg text-[#0b3c6f]">−</button>
                            <input v-model="form.stok" type="number" inputmode="numeric" min="0" step="1" aria-label="Stok" placeholder="20" class="w-full rounded-lg border border-[#dce4ee] px-3 text-center outline-none focus:border-[#0b3c6f]">
                            <button type="button" aria-label="Tambah stok" @click="form.stok = changeStock(form.stok, 1)" class="h-10 w-11 shrink-0 rounded-lg border border-[#dce4ee] text-lg text-[#0b3c6f]">+</button>
                        </div>
                    </div>

                    <button v-if="editingMenu" type="button" @click="deleteMenu(editingMenu)" :disabled="deletingId === editingMenu.id || saving" class="h-10 w-full rounded-lg border border-rose-200 text-xs font-semibold text-rose-600 disabled:opacity-50 sm:text-sm">{{ deletingId ? 'Menghapus...' : 'Hapus menu' }}</button>
                </div>

                <footer class="border-t border-[#edf1f6] p-3.5 pb-[calc(0.875rem+env(safe-area-inset-bottom))]">
                    <p v-if="errorMessage" class="mb-2.5 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700" role="alert">{{ errorMessage }}</p>
                    <button type="submit" :disabled="saving || processingPhoto" class="h-11 w-full rounded-lg bg-[#0b3c6f] text-sm font-semibold text-white disabled:opacity-50">{{ saving ? 'Menyimpan...' : (editingMenu ? 'Simpan perubahan' : 'Simpan menu') }}</button>
                </footer>
            </form>
        </div>

        <div v-if="stockMenu" class="fixed inset-0 z-[70] flex items-end justify-center bg-slate-950/50 sm:items-center" @click.self="!savingStock && (stockMenu = null)">
            <form role="dialog" aria-modal="true" aria-label="Atur stok" class="w-full max-w-sm space-y-3.5 rounded-t-2xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:rounded-2xl" @submit.prevent="saveStock">
                <div class="flex items-start justify-between gap-3">
                    <div><h3 class="text-base font-bold text-[#111827]">Atur stok</h3><p class="text-xs text-[#66758a]">{{ stockMenu.nama_menu }}</p></div>
                    <button type="button" aria-label="Tutup" :disabled="savingStock" @click="stockMenu = null" class="h-9 w-9 text-xl text-[#66758a]">×</button>
                </div>
                <div class="flex gap-2">
                    <button type="button" aria-label="Kurangi stok" @click="stockValue = changeStock(stockValue, -1)" class="h-11 w-12 shrink-0 rounded-lg border border-[#dce4ee] text-lg text-[#0b3c6f]">−</button>
                    <input v-model.number="stockValue" type="number" inputmode="numeric" min="0" aria-label="Jumlah stok" class="w-full rounded-lg border border-[#dce4ee] text-center">
                    <button type="button" aria-label="Tambah stok" @click="stockValue = changeStock(stockValue, 1)" class="h-11 w-12 shrink-0 rounded-lg border border-[#dce4ee] text-lg text-[#0b3c6f]">+</button>
                </div>
                <p v-if="stockError" class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700" role="alert">{{ stockError }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="stockValue = 0" class="h-10 rounded-lg border border-rose-200 text-xs font-semibold text-rose-600 sm:text-sm">Tandai habis</button>
                    <button type="submit" :disabled="savingStock" class="h-10 rounded-lg bg-[#0b3c6f] text-xs font-semibold text-white disabled:opacity-50 sm:text-sm">{{ savingStock ? 'Menyimpan...' : 'Simpan stok' }}</button>
                </div>
            </form>
        </div>
    </div>
</template>