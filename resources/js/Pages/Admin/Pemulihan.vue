
<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

// DATA PEMULIHAN
const items = ref([])
const search = ref('')
const activeFilter = ref('semua')
const filters = [
    { label: 'Semua', value: 'semua' },
    { label: 'Tenant', value: 'tenant' },
    { label: 'Menu', value: 'menu' },
    { label: 'Meja', value: 'meja' },
]

// STATUS
const loading = ref(false)
const restoringId = ref(null)
const errorMessage = ref('')
const toastMessage = ref('')
const toastType = ref('success')

// REQUEST API
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''

async function apiRequest(url, { method = 'GET' } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    }

    if (method !== 'GET') headers['X-CSRF-TOKEN'] = csrfToken()

    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
    })

    const payload = await response.json().catch(() => ({}))

    if (!response.ok) {
        throw new Error(payload.message || 'Permintaan tidak dapat diproses.')
    }

    return payload
}

// MEMUAT DATA TERHAPUS
async function loadItems() {
    loading.value = true
    errorMessage.value = ''

    try {
        const params = new URLSearchParams()

        if (activeFilter.value !== 'semua') params.set('jenis', activeFilter.value)
        if (search.value.trim()) params.set('q', search.value.trim())

        const query = params.toString()
        const payload = await apiRequest(`/api/admin/pemulihan${query ? `?${query}` : ''}`)

        items.value = payload.data ?? []
    } catch (error) {
        errorMessage.value = error.message
    } finally {
        loading.value = false
    }
}

// FILTER
async function changeFilter(value) {
    activeFilter.value = value
    await loadItems()
}

async function resetFilter() {
    search.value = ''
    activeFilter.value = 'semua'
    await loadItems()
}

// PENCARIAN
const totalItems = computed(() => items.value.length)

const typeClass = jenis => ({
    Tenant: 'bg-blue-50 text-blue-700',
    Menu: 'bg-emerald-50 text-emerald-700',
    Meja: 'bg-amber-50 text-amber-700',
}[jenis] || 'bg-gray-100 text-gray-600')

// NOTIFIKASI
function showToast(message, type = 'success') {
    toastMessage.value = message
    toastType.value = type
}

// MEMULIHKAN DATA
async function restoreItem(item) {
    const key = `${item.tipe}-${item.id}`
    if (restoringId.value !== null) return

    const confirmed = window.confirm(
        `Pulihkan ${item.jenis} "${item.nama}"?\n\nData akan dikembalikan ke dalam sistem.`
    )

    if (!confirmed) return

    restoringId.value = key
    errorMessage.value = ''

    try {
        const payload = await apiRequest(`/api/admin/pemulihan/${item.tipe}/${item.id}/restore`, {
            method: 'POST',
        })

        items.value = items.value.filter(data => `${data.tipe}-${data.id}` !== key)
        showToast(payload.message || `${item.jenis} berhasil dipulihkan.`)
    } catch (error) {
        showToast(error.message, 'error')
    } finally {
        restoringId.value = null
    }
}

// MUAT DATA AWAL
onMounted(loadItems)
</script>

<template>
    <Head title="Pemulihan Data" />

    <div class="w-full space-y-6">

<!-- JUDUL -->
        <section class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PEMULIHAN DATA</h2>

            <button type="button" @click="loadItems" :disabled="loading" class="rounded-lg border border-[#dce4ee] bg-white px-4 py-2.5 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:opacity-50">
                {{ loading ? 'Memuat...' : 'Muat Ulang' }}
            </button>
        </section>

<!-- NOTIFIKASI -->
        <section v-if="toastMessage" class="flex items-center justify-between gap-3 rounded-lg border px-4 py-3 text-sm" :class="toastType === 'error' ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'">
            {{ toastMessage }}
            <button type="button" @click="toastMessage = ''" class="font-semibold">Tutup</button>
        </section>

        <section v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ errorMessage }}
        </section>

<!-- FILTER -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
                <div class="flex flex-wrap items-center gap-2">
                    <button v-for="filter in filters" :key="filter.value" type="button" @click="changeFilter(filter.value)" class="rounded-lg px-4 py-2.5 text-xs font-semibold transition" :class="activeFilter === filter.value ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-gray-600 hover:bg-gray-50'">
                        {{ filter.label }}
                    </button>
                </div>

                <div class="flex flex-wrap gap-2">
                    <input v-model="search" type="search" @keyup.enter="loadItems" placeholder="Cari nama data..." class="w-full rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm outline-none focus:border-[#0b3c6f] sm:w-64">

                    <button type="button" @click="loadItems" :disabled="loading" class="rounded-lg bg-[#0b3c6f] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">
                        Cari
                    </button>

                    <button type="button" @click="resetFilter" class="rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50">
                        Reset
                    </button>
                </div>
            </div>
        </section>

<!-- DAFTAR DATA TERHAPUS -->
        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-[#edf1f6] px-5 py-4">
                <h3 class="font-bold text-[#111827]">Daftar Data Terhapus</h3>
                <p class="text-xs text-gray-500">{{ totalItems }} data</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="border-b border-[#edf1f6] bg-[#f5f7fa]">
                        <tr>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Jenis Data</th>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Nama Data</th>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Dihapus Oleh</th>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Tanggal Dihapus</th>
                            <th class="px-5 py-4 text-center font-semibold text-[#111827]">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#edf1f6]">
                        <tr v-if="loading">
                            <td colspan="5" class="px-5 py-12 text-center text-gray-500">
                                Memuat data terhapus...
                            </td>
                        </tr>

                        <tr v-else-if="items.length === 0">
                            <td colspan="5" class="px-5 py-12 text-center text-gray-500">
                                Tidak ada data terhapus.
                            </td>
                        </tr>

                        <tr v-for="item in items" :key="`${item.tipe}-${item.id}`" class="transition hover:bg-[#fafbfd]">
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-semibold" :class="typeClass(item.jenis)">
                                    {{ item.jenis }}
                                </span>
                            </td>

                            <td class="px-5 py-4 font-semibold text-[#111827]">
                                {{ item.nama }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ item.oleh || 'Sistem' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-gray-600">
                                {{ item.tgl || '-' }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                <button type="button" @click="restoreItem(item)" :disabled="restoringId !== null" class="rounded-lg border border-[#dce4ee] px-4 py-2 text-xs font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:cursor-not-allowed disabled:opacity-50">
                                    {{ restoringId === `${item.tipe}-${item.id}` ? 'Memulihkan...' : 'Pulihkan' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-3 text-xs text-gray-500">
                Menampilkan {{ totalItems }} data terhapus.
            </div>
        </section>
    </div>
</template>
