
<script setup>
import { ref, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

// DATA LOG AKTIVITAS
const logs = ref([])
const penggunaOptions = ref([])

// FILTER
const search = ref('')
const selectedUser = ref('semua')
const selectedJenis = ref('semua')
const tanggal = ref('')

// STATUS
const loading = ref(false)
const exporting = ref(false)
const errorMessage = ref('')

// REQUEST API
async function apiRequest(url) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    })

    const payload = await response.json().catch(() => ({}))

    if (!response.ok) {
        throw new Error(payload.message || 'Data log aktivitas gagal dimuat.')
    }

    return payload
}

// PARAMETER FILTER
function getFilterParams() {
    const params = new URLSearchParams()

    if (search.value.trim()) params.set('q', search.value.trim())
    if (selectedUser.value !== 'semua') params.set('pengguna', selectedUser.value)
    if (selectedJenis.value !== 'semua') params.set('jenis', selectedJenis.value)
    if (tanggal.value) params.set('tanggal', tanggal.value)

    return params.toString()
}

// MEMUAT LOG AKTIVITAS
async function loadLogs(initial = false) {
    loading.value = true
    errorMessage.value = ''

    try {
        const query = getFilterParams()
        const payload = await apiRequest(`/api/admin/log-aktivitas${query ? `?${query}` : ''}`)

        logs.value = Array.isArray(payload.data) ? payload.data : []

        if (initial) {
            penggunaOptions.value = [...new Set(logs.value.map(item => item.pengguna).filter(Boolean))]
        }
    } catch (error) {
        errorMessage.value = error.message
    } finally {
        loading.value = false
    }
}

// FILTER
async function applyFilters() {
    await loadLogs()
}

async function resetFilters() {
    search.value = ''
    selectedUser.value = 'semua'
    selectedJenis.value = 'semua'
    tanggal.value = ''

    await loadLogs()
}

// FORMAT DATA
function formatDate(value) {
    if (!value || value === '-') return '-'

    const [year, month, day] = value.split('-')

    return `${day}/${month}/${year}`
}

function getJenisClass(jenis) {
    return {
        'Tambah': 'bg-emerald-50 text-emerald-700',
        'Ubah': 'bg-blue-50 text-blue-700',
        'Hapus': 'bg-red-50 text-red-700',
        'Pulihkan': 'bg-amber-50 text-amber-700',
        'Login': 'bg-gray-100 text-gray-600',
    }[jenis] || 'bg-gray-100 text-gray-600'
}

// EKSPOR LOG AKTIVITAS
async function exportLogs() {
    if (exporting.value) return
    exporting.value = true
    errorMessage.value = ''

    try {
        const query = getFilterParams()
        const response = await fetch(`/api/admin/log-aktivitas/export${query ? `?${query}` : ''}`, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/csv, application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })

        if (!response.ok) {
            const payload = await response.json().catch(() => ({}))
            const validationMessage = payload.errors ? Object.values(payload.errors).flat()[0] : null
            throw new Error(validationMessage || payload.message || 'Gagal mengekspor log aktivitas.')
        }

        const blob = await response.blob()
        const disposition = response.headers.get('content-disposition') || ''
        const fileMatch = disposition.match(/filename="?([^"]+)"?/i)
        const fileName = fileMatch ? fileMatch[1] : `log-aktivitas-${new Date().toISOString().slice(0, 10)}.csv`

        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        link.download = fileName
        document.body.appendChild(link)
        link.click()
        link.remove()
        window.setTimeout(() => URL.revokeObjectURL(url), 1000)
    } catch (error) {
        errorMessage.value = error.message || 'Gagal mengekspor log aktivitas.'
    } finally {
        exporting.value = false
    }
}

// MUAT DATA AWAL
onMounted(() => loadLogs(true))
</script>

<template>
    <Head title="Log Aktivitas" />

    <div class="w-full space-y-6">

<!-- JUDUL -->
        <section class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">LOG AKTIVITAS</h2>

            <button type="button" @click="loadLogs(false)" :disabled="loading" class="rounded-lg border border-[#dce4ee] bg-white px-4 py-2.5 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#edf3fa] disabled:opacity-50">
                {{ loading ? 'Memuat...' : 'Muat Ulang' }}
            </button>
        </section>

<!-- NOTIFIKASI -->
        <section v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ errorMessage }}
        </section>

<!-- FILTER -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1.5fr)_minmax(160px,1fr)_minmax(150px,1fr)_minmax(150px,1fr)_auto_auto] xl:items-end">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Cari Aktivitas</label>
                    <input v-model="search" type="search" placeholder="Cari aktivitas atau objek..." @keyup.enter="applyFilters" class="w-full rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm outline-none transition focus:border-[#0b3c6f]">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Pengguna</label>
                    <select v-model="selectedUser" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none focus:border-[#0b3c6f]">
                        <option value="semua">Semua Pengguna</option>
                        <option v-for="user in penggunaOptions" :key="user" :value="user">{{ user }}</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Jenis Aksi</label>
                    <select v-model="selectedJenis" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none focus:border-[#0b3c6f]">
                        <option value="semua">Semua Aksi</option>
                        <option value="Tambah">Tambah</option>
                        <option value="Ubah">Ubah</option>
                        <option value="Hapus">Hapus</option>
                        <option value="Pulihkan">Pulihkan</option>
                        <option value="Login">Login</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Tanggal</label>
                    <input v-model="tanggal" type="date" class="w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-sm outline-none focus:border-[#0b3c6f]">
                </div>

                <button type="button" @click="applyFilters" :disabled="loading" class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">
                    Terapkan
                </button>

                <button type="button" @click="resetFilters" class="rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50">
                    Reset
                </button>
            </div>
        </section>

<!-- TABEL LOG AKTIVITAS -->
        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f6] px-5 py-4">
                <div>
                    <h3 class="font-bold text-[#111827]">Riwayat Aktivitas Pengguna</h3>
                </div>

                <button type="button" @click="exportLogs" :disabled="loading || exporting || !logs.length" class="rounded-lg border border-emerald-600 px-4 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50">
                    {{ exporting ? 'Mengekspor...' : 'Ekspor Log' }}
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="border-b border-[#edf1f6] bg-[#f5f7fa]">
                        <tr>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Pengguna</th>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Aktivitas</th>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Objek</th>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Jenis Aksi</th>
                            <th class="px-5 py-4 font-semibold text-[#111827]">Waktu</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#edf1f6]">
                        <tr v-if="loading">
                            <td colspan="5" class="px-5 py-12 text-center text-gray-500">
                                Memuat log aktivitas...
                            </td>
                        </tr>

                        <tr v-else-if="logs.length === 0">
                            <td colspan="5" class="px-5 py-12 text-center text-gray-500">
                                Tidak ada aktivitas yang sesuai dengan filter.
                            </td>
                        </tr>

                        <tr v-for="log in logs" :key="log.id" class="transition hover:bg-[#fafbfd]">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#111827]">{{ log.pengguna }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ log.peran }}</p>
                            </td>

                            <td class="px-5 py-4 text-gray-700">
                                {{ log.aktivitas }}
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ log.objek }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-semibold" :class="getJenisClass(log.jenis)">
                                    {{ log.jenis }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-gray-600">
                                <p>{{ formatDate(log.tgl) }}</p>
                                <p class="mt-1 text-xs text-gray-400">{{ log.waktu }} WIB</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-3 text-xs text-gray-500">
                Menampilkan {{ logs.length }} aktivitas.
            </div>
        </section>

        <p class="rounded-lg border border-[#dce4ee] bg-white px-4 py-3 text-xs text-gray-500">
            Log aktivitas merupakan catatan audit sistem dan tidak dapat diubah atau dihapus melalui halaman ini.
        </p>
    </div>
</template>
