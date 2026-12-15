
<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import QRCode from 'qrcode'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

// DATA DARI INERTIA
const props = defineProps({
    mejas: { type: Array, default: () => [] },
})

const formatDate = value => {
    if (!value) return '-'
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('id-ID')
}

const normalizeMeja = meja => ({
    id: meja.id,
    nomor: String(meja.nomor_meja ?? meja.nomor ?? ''),
    lokasi: meja.keterangan ?? '',
    status: Boolean(meja.is_active) ? 'Aktif' : 'Nonaktif',
    tanggal: formatDate(meja.created_at),
    deleted: false,
})

const mapDeletedMeja = meja => ({
    id: meja.id,
    nomor: String(meja.nama ?? '').replace(/^Meja\s*/i, ''),
    lokasi: '-',
    status: 'Terhapus',
    tanggal: meja.tgl ?? '-',
    deleted: true,
    oleh: meja.oleh ?? '-',
})

const sortMejas = list => [...list].sort((first, second) => first.nomor.localeCompare(second.nomor, 'id', { numeric: true }))

const mejas = ref(sortMejas(props.mejas.map(normalizeMeja)))
const deletedMejas = ref([])

watch(() => props.mejas, value => {
    mejas.value = sortMejas(value.map(normalizeMeja))
})

// STATE DAN FORM
const search = ref('')
const statusFilter = ref('Semua')
const locationFilter = ref('Semua')
const activeTab = ref('daftar')

const showForm = ref(false)
const showDeleteModal = ref(false)
const showQrModal = ref(false)

const selectedMeja = ref(null)
const editingId = ref(null)

const form = ref({ nomor: '', lokasi: '', status: 'Aktif' })
const errorMessage = ref('')
const saving = ref(false)
const deleting = ref(false)
const loadingDeleted = ref(false)
const updatingId = ref(null)
const restoringId = ref(null)

// NOTIFIKASI
const toastMessage = ref('')
const toastType = ref('success')

const showToast = (message, type = 'success') => {
    toastMessage.value = message
    toastType.value = type
    window.clearTimeout(showToast.timeout)
    showToast.timeout = window.setTimeout(() => {
        toastMessage.value = ''
    }, 3200)
}

// STATISTIK
const totalMeja = computed(() => mejas.value.length)
const mejaAktif = computed(() => mejas.value.filter(meja => meja.status === 'Aktif').length)
const mejaNonaktif = computed(() => totalMeja.value - mejaAktif.value)
const mejaTerhapus = computed(() => deletedMejas.value.length)

const locations = computed(() => [
    ...new Set(mejas.value.map(meja => meja.lokasi).filter(lokasi => lokasi && lokasi !== '-'))
])

// PENCARIAN DAN FILTER
const filteredMejas = computed(() => {
    const keyword = search.value.trim().toLowerCase()
    const source = activeTab.value === 'sampah' ? deletedMejas.value : mejas.value

    return source.filter(meja => {
        const matchesSearch = meja.nomor.toLowerCase().includes(keyword) || meja.lokasi.toLowerCase().includes(keyword)
        const matchesStatus = activeTab.value === 'sampah' || statusFilter.value === 'Semua' || meja.status === statusFilter.value
        const matchesLocation = activeTab.value === 'sampah' || locationFilter.value === 'Semua' || meja.lokasi === locationFilter.value

        return matchesSearch && matchesStatus && matchesLocation
    })
})

function resetFilter() {
    search.value = ''
    statusFilter.value = 'Semua'
    locationFilter.value = 'Semua'
}

// REQUEST API MENGIKUTI KONVENSI PROJECT
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''

async function apiRequest(url, { method = 'GET', body = null } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    }

    if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method.toUpperCase())) {
        headers['X-CSRF-TOKEN'] = csrfToken()
    }

    if (body !== null) headers['Content-Type'] = 'application/json'

    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
        ...(body !== null ? { body: JSON.stringify(body) } : {}),
    })

    const payload = await response.json().catch(() => ({}))

    if (!response.ok) {
        const validationMessage = payload.errors ? Object.values(payload.errors).flat()[0] : null
        throw new Error(validationMessage || payload.message || 'Permintaan tidak dapat diproses.')
    }

    return payload
}

// DATA MEJA TERHAPUS
async function loadDeletedMejas() {
    loadingDeleted.value = true

    try {
        const payload = await apiRequest('/api/admin/pemulihan?jenis=meja')
        deletedMejas.value = (payload.data ?? []).map(mapDeletedMeja)
    } catch (error) {
        showToast(error.message, 'error')
    } finally {
        loadingDeleted.value = false
    }
}

async function switchTab(tab) {
    activeTab.value = tab
    resetFilter()

    if (tab === 'sampah') await loadDeletedMejas()
}

// TAMBAH DAN EDIT MEJA
function openForm(meja = null) {
    editingId.value = meja?.id ?? null
    form.value = meja
        ? { nomor: meja.nomor, lokasi: meja.lokasi, status: meja.status }
        : { nomor: '', lokasi: '', status: 'Aktif' }

    errorMessage.value = ''
    showForm.value = true
}

function closeForm() {
    showForm.value = false
    editingId.value = null
    errorMessage.value = ''
}

async function saveMeja() {
    const nomor = form.value.nomor.trim()
    const lokasi = form.value.lokasi.trim()

    if (!nomor || !lokasi) {
        errorMessage.value = 'Nomor dan lokasi meja wajib diisi.'
        return
    }

    const duplicate = [...mejas.value, ...deletedMejas.value].some(meja => meja.nomor.toLowerCase() === nomor.toLowerCase() && meja.id !== editingId.value)

    if (duplicate) {
        errorMessage.value = 'Nomor meja sudah digunakan.'
        return
    }

    saving.value = true
    errorMessage.value = ''

    const isEdit = Boolean(editingId.value)
    const url = isEdit ? `/api/admin/meja/${editingId.value}` : '/api/admin/meja'

    try {
        const payload = await apiRequest(url, {
            method: isEdit ? 'PUT' : 'POST',
            body: {
                nomor,
                keterangan: lokasi,
                is_active: form.value.status === 'Aktif',
            },
        })

        const savedMeja = normalizeMeja(payload.data)

        if (isEdit) {
            const index = mejas.value.findIndex(meja => meja.id === savedMeja.id)
            if (index !== -1) mejas.value[index] = savedMeja
        } else {
            mejas.value.push(savedMeja)
            mejas.value.sort((first, second) => first.nomor.localeCompare(second.nomor, 'id', { numeric: true }))
        }

        closeForm()
        activeTab.value = 'daftar'
        showToast(payload.message || (isEdit ? 'Data meja berhasil diperbarui.' : 'Meja berhasil ditambahkan.'))
    } catch (error) {
        errorMessage.value = error.message
    } finally {
        saving.value = false
    }
}

// STATUS MEJA
async function toggleStatus(meja) {
    updatingId.value = meja.id

    try {
        const isActive = meja.status !== 'Aktif'
        const payload = await apiRequest(`/api/admin/meja/${meja.id}`, {
            method: 'PATCH',
            body: { is_active: isActive },
        })

        const updatedMeja = normalizeMeja(payload.data)
        const index = mejas.value.findIndex(item => item.id === updatedMeja.id)
        if (index !== -1) mejas.value[index] = updatedMeja
        showToast(payload.message || `Status meja ${meja.nomor} berhasil diperbarui.`)
    } catch (error) {
        showToast(error.message, 'error')
    } finally {
        updatingId.value = null
    }
}

// HAPUS DAN PULIHKAN MEJA
function confirmDelete(meja) {
    selectedMeja.value = meja
    showDeleteModal.value = true
}

async function deleteMeja() {
    if (!selectedMeja.value) return

    deleting.value = true

    try {
        const meja = selectedMeja.value
        const payload = await apiRequest(`/api/admin/meja/${meja.id}`, { method: 'DELETE' })

        mejas.value = mejas.value.filter(item => item.id !== meja.id)
        showDeleteModal.value = false
        selectedMeja.value = null
        await loadDeletedMejas()
        showToast(payload.message || `Meja ${meja.nomor} berhasil dihapus.`)
    } catch (error) {
        showToast(error.message, 'error')
    } finally {
        deleting.value = false
    }
}

async function restoreMeja(meja) {
    restoringId.value = meja.id

    try {
        const payload = await apiRequest(`/api/admin/pemulihan/meja/${meja.id}/restore`, { method: 'POST' })
        const restoredMeja = normalizeMeja(payload.data)

        mejas.value.push(restoredMeja)
        mejas.value.sort((first, second) => first.nomor.localeCompare(second.nomor, 'id', { numeric: true }))
        deletedMejas.value = deletedMejas.value.filter(item => item.id !== meja.id)
        showToast(payload.message || `Meja ${meja.nomor} berhasil dipulihkan.`)
    } catch (error) {
        showToast(error.message, 'error')
    } finally {
        restoringId.value = null
    }
}

// QR CODE MENGIKUTI IMPLEMENTASI PROJECT
const foodcourtUrl = () => {
    const url = new URL('/', window.location.origin)
    url.searchParams.set('meja', selectedMeja.value.nomor)
    return url.toString()
}

const qrImage = ref('')
const qrTarget = ref('')
const qrLoading = ref(false)
const qrError = ref('')

const showBulkQrModal = ref(false)
const bulkQrItems = ref([])
const bulkQrLoading = ref(false)
const bulkQrError = ref('')

const mejaUrlFor = nomor => {
    const url = new URL('/', window.location.origin)
    url.searchParams.set('meja', nomor)
    return url.toString()
}

async function openBulkQr() {
    const activeMejas = mejas.value.filter(meja => meja.status === 'Aktif')
    if (!activeMejas.length) {
        showToast('Tidak ada meja aktif untuk dicetak.', 'error')
        return
    }

    showBulkQrModal.value = true
    bulkQrLoading.value = true
    bulkQrError.value = ''
    bulkQrItems.value = []

    try {
        bulkQrItems.value = await Promise.all(
            activeMejas.map(async meja => {
                const target = mejaUrlFor(meja.nomor)
                const image = await QRCode.toDataURL(target, {
                    width: 280,
                    margin: 2,
                    color: { dark: '#0b3c6f', light: '#ffffff' },
                })

                return {
                    id: meja.id,
                    nomor: meja.nomor,
                    lokasi: meja.lokasi || '-',
                    target,
                    image,
                }
            })
        )
    } catch {
        bulkQrError.value = 'Sebagian QR Code gagal dibuat. Silakan coba lagi.'
    } finally {
        bulkQrLoading.value = false
    }
}

function closeBulkQr() {
    showBulkQrModal.value = false
    bulkQrItems.value = []
    bulkQrError.value = ''
}

function printBulkQr() {
    if (bulkQrItems.value.length && !bulkQrError.value) {
        window.print()
    }
}

async function openQr(meja) {
    selectedMeja.value = meja
    showQrModal.value = true
    qrLoading.value = true
    qrError.value = ''
    qrImage.value = ''
    qrTarget.value = foodcourtUrl()

    try {
        qrImage.value = await QRCode.toDataURL(qrTarget.value, {
            width: 360,
            margin: 2,
            color: { dark: '#0b3c6f', light: '#ffffff' },
        })
    } catch {
        qrError.value = 'QR Code gagal dibuat. Silakan coba lagi.'
    } finally {
        qrLoading.value = false
    }
}

function closeQr() {
    showQrModal.value = false
    selectedMeja.value = null
    qrImage.value = ''
    qrTarget.value = ''
    qrError.value = ''
}

function downloadQr() {
    if (!qrImage.value || !selectedMeja.value) return

    const link = document.createElement('a')
    link.href = qrImage.value
    link.download = `QR-Meja-${selectedMeja.value.nomor}.png`
    link.click()
}

function printQr() {
    if (qrImage.value && !qrError.value) window.print()
}

const statusClass = status => status === 'Aktif'
    ? 'bg-emerald-50 text-emerald-700'
    : 'bg-red-50 text-red-600'

 // MUAT DATA TERHAPUS UNTUK BADGE TAB
onMounted(() => loadDeletedMejas())
</script>

<template>
    <Head title="Manajemen Meja & QR" />

    <div class="w-full space-y-7 print:hidden">

<!-- JUDUL -->
        <section class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PUSAT PENGATURAN MEJA</h2>
            </div>

            <div v-if="activeTab === 'daftar'" class="flex flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    @click="openBulkQr()"
                    :disabled="mejaAktif === 0"
                    class="flex items-center justify-center gap-2 rounded-lg border border-[#0b3c6f] bg-white px-4 py-3 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:cursor-not-allowed disabled:opacity-40"
                >
                    Cetak Semua QR ({{ mejaAktif }})
                </button>
                <button type="button" @click="openForm()" class="flex items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80]">
                    <span class="text-lg">+</span> Tambah Meja
                </button>
            </div>
        </section>

        <section v-if="toastMessage" class="rounded-lg px-4 py-3 text-sm" :class="toastType === 'error' ? 'border border-red-200 bg-red-50 text-red-700' : 'border border-emerald-200 bg-emerald-50 text-emerald-700'">
            {{ toastMessage }}
        </section>

<!-- STATISTIK -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <article class="flex min-h-[135px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#111827]">Total Meja</p>
                <p class="text-3xl font-bold text-[#111827]">{{ totalMeja }}</p>
                <p class="text-xs text-[#111827]">Seluruh meja terdaftar</p>
            </article>

            <article class="flex min-h-[135px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#111827]">Meja Aktif</p>
                <p class="text-3xl font-bold text-[#111827]">{{ mejaAktif }}</p>
                <p class="text-xs text-[#111827]">Meja yang dapat digunakan</p>
            </article>

            <article class="flex min-h-[135px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#111827]">Meja Nonaktif</p>
                <p class="text-3xl font-bold text-[#111827]">{{ mejaNonaktif }}</p>
                <p class="text-xs text-[#111827]">Meja yang dinonaktifkan</p>
            </article>
        </section>

<!-- DAFTAR MEJA -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">

<!-- TAB -->
            <div class="mb-6 flex gap-6 border-b border-[#edf1f6]">
                <button type="button" @click="switchTab('daftar')" class="relative pb-4 text-sm font-semibold" :class="activeTab === 'daftar' ? 'text-[#0b3c6f]' : 'text-gray-500'">
                    Daftar Meja
                    <span v-if="activeTab === 'daftar'" class="absolute bottom-0 left-0 h-[3px] w-full rounded-full bg-[#0b3c6f]"></span>
                </button>

                <button type="button" @click="switchTab('sampah')" class="relative pb-4 text-sm font-semibold" :class="activeTab === 'sampah' ? 'text-[#0b3c6f]' : 'text-gray-500'">
                    Data Terhapus ({{ mejaTerhapus }})
                    <span v-if="activeTab === 'sampah'" class="absolute bottom-0 left-0 h-[3px] w-full rounded-full bg-[#0b3c6f]"></span>
                </button>
            </div>

<!-- HEADER TABEL -->
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">{{ activeTab === 'daftar' ? 'Daftar Meja Foodcourt' : 'Data Meja Terhapus' }}</h3>
                </div>
            </div>

<!-- PENCARIAN DAN FILTER -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <input v-model="search" type="text" placeholder="Cari nomor atau lokasi meja..." class="w-full rounded-lg border border-[#dce4ee] px-4 py-3 text-sm outline-none focus:border-[#0b3c6f] sm:col-span-2 xl:col-span-1" />

                <select v-if="activeTab === 'daftar'" v-model="statusFilter" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                    <option value="Semua">Semua Status</option>
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>

                <select v-if="activeTab === 'daftar'" v-model="locationFilter" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                    <option value="Semua">Semua Lokasi</option>
                    <option v-for="location in locations" :key="location" :value="location">{{ location }}</option>
                </select>
            </div>

            <div class="mt-3 flex justify-end">
                <button type="button" @click="resetFilter" class="text-xs font-semibold text-[#0b3c6f] hover:underline">Reset Filter</button>
            </div>

<!-- TABEL DESKTOP -->
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead class="border-y border-[#edf1f6] bg-[#f5f7fa]">
                        <tr>
                            <th class="px-4 py-4 font-semibold text-[#111827]">No.</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">Nomor Meja</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">{{ activeTab === 'daftar' ? 'Lokasi' : 'Dihapus Oleh' }}</th>
                            <th class="px-4 py-4 font-semibold text-[#111827]">{{ activeTab === 'daftar' ? 'Tanggal Dibuat' : 'Tanggal Dihapus' }}</th>
                            <th v-if="activeTab === 'daftar'" class="px-4 py-4 font-semibold text-[#111827]">Status</th>
                            <th class="px-4 py-4 text-center font-semibold text-[#111827]">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="(meja, index) in filteredMejas" :key="meja.id" class="border-b border-[#edf1f6] transition hover:bg-[#f8fafc]">
                            <td class="px-4 py-4 text-gray-500">{{ index + 1 }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex h-10 min-w-12 items-center justify-center rounded-lg bg-[#edf3fa] px-3 font-bold text-[#0b3c6f]">{{ meja.nomor }}</span>
                            </td>
                            <td class="px-4 py-4 font-medium text-[#111827]">{{ activeTab === 'daftar' ? (meja.lokasi || '-') : (meja.oleh || '-') }}</td>
                            <td class="px-4 py-4 text-gray-600">{{ meja.tanggal }}</td>
                            <td v-if="activeTab === 'daftar'" class="px-4 py-4">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="statusClass(meja.status)">{{ meja.status }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <template v-if="activeTab === 'daftar'">
                                        <button type="button" @click="openQr(meja)" :disabled="meja.status !== 'Aktif'" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100 disabled:opacity-40">QR</button>
                                        <button type="button" @click="openForm(meja)" class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-100">Edit</button>
                                        <button type="button" :disabled="updatingId === meja.id" @click="toggleStatus(meja)" class="rounded-lg px-3 py-2 text-xs font-semibold" :class="meja.status === 'Aktif' ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-700'">{{ meja.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        <button type="button" @click="confirmDelete(meja)" class="rounded-lg bg-gray-100 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-200">Hapus</button>
                                    </template>
                                    <button v-else type="button" :disabled="restoringId === meja.id" @click="restoreMeja(meja)" class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Pulihkan</button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="activeTab === 'sampah' && loadingDeleted">
                            <td colspan="5" class="px-4 py-12 text-center text-sm text-gray-500">Memuat data meja terhapus...</td>
                        </tr>
                        <tr v-else-if="filteredMejas.length === 0">
                            <td :colspan="activeTab === 'daftar' ? 6 : 5" class="px-4 py-12 text-center text-sm text-gray-500">Tidak ada data meja yang ditemukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

<!-- MODAL TAMBAH / EDIT -->
    <div v-if="showForm" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/50 p-4" @click.self="closeForm">
        <section class="w-full max-w-lg rounded-xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-[#edf1f6] px-6 py-5">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">{{ editingId ? 'Edit Data Meja' : 'Tambah Meja Baru' }}</h3>
                </div>
                <button type="button" @click="closeForm" class="rounded-lg px-3 py-2 text-gray-500 hover:bg-gray-100">✕</button>
            </div>

            <form class="space-y-5 p-6" @submit.prevent="saveMeja">
                <div>
                    <label for="nomor-meja" class="mb-2 block text-xs font-semibold text-gray-600">Nomor Meja</label>
                    <input id="nomor-meja" v-model="form.nomor" type="text" placeholder="Contoh: 13" class="w-full rounded-lg border border-[#dce4ee] px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]" />
                </div>

                <div>
                    <label for="lokasi-meja" class="mb-2 block text-xs font-semibold text-gray-600">Lokasi Meja</label>
                    <input id="lokasi-meja" v-model="form.lokasi" type="text" placeholder="Contoh: Area Tengah" class="w-full rounded-lg border border-[#dce4ee] px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]" />
                </div>

                <div>
                    <label for="status-meja" class="mb-2 block text-xs font-semibold text-gray-600">Status Meja</label>
                    <select id="status-meja" v-model="form.status" class="w-full rounded-lg border border-[#dce4ee] px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>

                <p v-if="errorMessage" class="rounded-lg bg-red-50 px-4 py-3 text-xs text-red-600">{{ errorMessage }}</p>

                <div class="flex flex-col-reverse gap-2 border-t border-[#edf1f6] pt-5 sm:flex-row sm:justify-end">
                    <button type="button" @click="closeForm" class="rounded-lg border border-gray-300 px-5 py-3 text-sm font-semibold text-gray-600">Batal</button>
                    <button type="submit" :disabled="saving" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Tambah Meja' }}</button>
                </div>
            </form>
        </section>
    </div>

<!-- MODAL HAPUS -->
    <div v-if="showDeleteModal" class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 p-4" @click.self="showDeleteModal = false">
        <section class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-[#111827]">Hapus Meja {{ selectedMeja?.nomor }}?</h3>
            <p class="mt-3 text-sm leading-6 text-gray-500">Meja akan dipindahkan ke daftar data terhapus dan dapat dipulihkan kembali.</p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" @click="showDeleteModal = false" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-gray-600">Batal</button>
                <button type="button" @click="deleteMeja" :disabled="deleting" class="rounded-lg bg-red-600 px-5 py-3 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50">{{ deleting ? 'Menghapus...' : 'Ya, Hapus' }}</button>
            </div>
        </section>
    </div>

<!-- MODAL QR CODE -->
    <div v-if="showQrModal" class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-black/50 p-4 print:static print:block print:overflow-visible print:bg-transparent print:p-0" @click.self="closeQr">
        <section class="qr-print-area my-auto w-full max-w-md rounded-xl bg-white p-6 shadow-xl print:max-w-none print:rounded-none print:p-0 print:shadow-none">
            <div class="text-center">
                <p class="text-xs font-bold tracking-widest text-gray-500">FOODCOURT UNIVERSITAS NEGERI SURABAYA</p>
                <h3 class="mt-3 text-3xl font-extrabold text-[#0b3c6f]">MEJA {{ selectedMeja?.nomor }}</h3>
                <p class="mt-2 text-sm text-gray-500">{{ selectedMeja?.lokasi || '-' }}</p>
            </div>

            <div class="mt-6 flex min-h-[270px] items-center justify-center">
                <p v-if="qrLoading" class="text-sm text-gray-500">Membuat QR Code...</p>
                <p v-else-if="qrError" class="text-sm text-red-600">{{ qrError }}</p>
                <img v-else-if="qrImage && !qrError" :src="qrImage" :alt="`QR Meja ${selectedMeja?.nomor}`" class="h-[250px] w-[250px] object-contain" @error="qrError = 'QR Code gagal dimuat.'" />
            </div>

            <p class="break-all text-center text-xs text-gray-400">{{ qrTarget }}</p>

            <div class="qr-screen-actions mt-6 flex flex-col-reverse gap-2 sm:flex-row">
                <button type="button" @click="closeQr" class="flex-1 rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-gray-600">Tutup</button>
                <button type="button" @click="downloadQr" :disabled="!qrImage || Boolean(qrError) || qrLoading" class="flex-1 rounded-lg border border-[#0b3c6f] px-4 py-3 text-sm font-semibold text-[#0b3c6f] disabled:opacity-40">Unduh PNG</button>
                <button type="button" @click="printQr" :disabled="!qrImage || Boolean(qrError) || qrLoading" class="flex-1 rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white disabled:opacity-40">Cetak QR</button>
            </div>
        </section>
    </div>

<!-- MODAL CETAK MASSAL QR CODE -->
    <div v-if="showBulkQrModal" class="qr-bulk-backdrop fixed inset-0 z-[95] flex items-start justify-center overflow-y-auto bg-black/50 p-4 sm:py-8 print:static print:block print:overflow-visible print:bg-transparent print:p-0" @click.self="closeBulkQr">
        <section class="qr-print-area w-full max-w-5xl rounded-xl bg-white p-6 shadow-xl print:max-w-none print:rounded-none print:p-0 print:shadow-none">
            <div class="qr-screen-actions mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f6] pb-4">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">Cetak Kartu QR Meja Aktif</h3>
                    <p class="mt-0.5 text-xs text-gray-500">Total {{ bulkQrItems.length }} meja aktif siap cetak dalam tata letak kartu potong.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="closeBulkQr" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50">Tutup</button>
                    <button type="button" @click="printBulkQr" :disabled="!bulkQrItems.length || Boolean(bulkQrError) || bulkQrLoading" class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-40">
                        Cetak Semua
                    </button>
                </div>
            </div>

            <div v-if="bulkQrLoading" class="py-16 text-center text-sm text-gray-500">
                Menyiapkan QR Code seluruh meja aktif...
            </div>
            <div v-else-if="bulkQrError" class="rounded-lg bg-red-50 px-4 py-4 text-center text-sm text-red-600">
                {{ bulkQrError }}
            </div>
            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-3 print:gap-3">
                <article
                    v-for="item in bulkQrItems"
                    :key="item.id"
                    class="qr-cut-card flex flex-col items-center rounded-xl border border-dashed border-[#94a3b8] bg-white p-4 text-center"
                >
                    <p class="text-[10px] font-bold tracking-[0.14em] text-gray-500">FOODCOURT UNESA</p>
                    <h4 class="mt-1.5 text-xl font-extrabold text-[#0b3c6f]">MEJA {{ item.nomor }}</h4>
                    <p class="text-xs text-gray-500">{{ item.lokasi }}</p>

                    <div class="my-3 flex items-center justify-center rounded-lg border border-[#edf1f6] bg-white p-2">
                        <img :src="item.image" :alt="`QR Meja ${item.nomor}`" class="h-[150px] w-[150px] object-contain" />
                    </div>

                    <p class="text-[11px] font-semibold text-[#111827]">Scan untuk pesan langsung</p>
                    <p class="mt-0.5 break-all text-[9px] text-gray-400">{{ item.target }}</p>
                </article>
            </div>
        </section>
    </div>
</template>

<style>
@media print {
    .qr-print-area { position: static !important; width: 100% !important; max-width: none !important; margin: 0 !important; border: 0 !important; box-shadow: none !important; }
    .qr-screen-actions { display: none !important; }
    .qr-cut-card { break-inside: avoid; page-break-inside: avoid; }
}
</style>
