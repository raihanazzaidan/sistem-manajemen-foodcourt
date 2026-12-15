
<script setup>
import { ref, computed, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    pengumumans: { type: Array, default: () => [] },
})

const pengumumans = ref(props.pengumumans)

watch(() => props.pengumumans, value => {
    pengumumans.value = value
})

// FILTER
const search = ref('')
const activeFilter = ref('Semua')
const filters = ['Semua', 'Aktif', 'Terjadwal', 'Berakhir']

// MODAL FORM
const showModal = ref(false)
const editId = ref(null)
const form = ref({
    judul: '',
    isi: '',
    mulai: '',
    selesai: '',
})
const errors = ref({})
const processing = ref(false)

// NOTIFIKASI
const toastMessage = ref('')

// STATUS PENGUMUMAN
function getToday() {
    const date = new Date()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')

    return `${date.getFullYear()}-${month}-${day}`
}

function getStatus(item) {
    const today = getToday()

    if (item.mulai && item.mulai > today) return 'Terjadwal'
    if (item.selesai && item.selesai < today) return 'Berakhir'

    return 'Aktif'
}

const filteredPengumumans = computed(() => {
    const keyword = search.value.trim().toLowerCase()

    return pengumumans.value.filter(item => {
        const matchesSearch = [item.judul, item.isi]
            .some(value => value.toLowerCase().includes(keyword))

        const matchesFilter = activeFilter.value === 'Semua' || getStatus(item) === activeFilter.value

        return matchesSearch && matchesFilter
    })
})

// FORMAT TANGGAL
function formatDate(value) {
    if (!value) return ''

    const [year, month, day] = value.split('-')

    return new Date(Number(year), Number(month) - 1, Number(day)).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    })
}

function getPeriod(item) {
    if (item.mulai && item.selesai) {
        return `${formatDate(item.mulai)} - ${formatDate(item.selesai)}`
    }

    if (item.mulai) return `Mulai ${formatDate(item.mulai)}`
    if (item.selesai) return `Sampai ${formatDate(item.selesai)}`

    return 'Tidak dibatasi'
}

function statusClass(status) {
    return {
        'Aktif': 'bg-emerald-50 text-emerald-700',
        'Terjadwal': 'bg-blue-50 text-blue-700',
        'Berakhir': 'bg-gray-100 text-gray-600',
    }[status]
}

// FORM PENGUMUMAN
function openCreate() {
    editId.value = null
    errors.value = {}
    form.value = {
        judul: '',
        isi: '',
        mulai: '',
        selesai: '',
    }
    showModal.value = true
}

function openEdit(item) {
    editId.value = item.id
    errors.value = {}
    form.value = {
        judul: item.judul,
        isi: item.isi,
        mulai: item.mulai,
        selesai: item.selesai,
    }
    showModal.value = true
}

function closeModal() {
    showModal.value = false
    errors.value = {}
}

function saveAnnouncement() {
    if (processing.value) return
    errors.value = {}

    const judul = form.value.judul.trim()
    const isi = form.value.isi.trim()

    if (!judul) errors.value.judul = 'Judul pengumuman wajib diisi.'
    if (!isi) errors.value.isi = 'Isi pengumuman wajib diisi.'

    if (form.value.mulai && form.value.selesai && form.value.selesai < form.value.mulai) {
        errors.value.selesai = 'Tanggal selesai tidak boleh sebelum tanggal mulai.'
    }

    if (Object.keys(errors.value).length) return

    const data = {
        judul,
        isi,
        mulai: form.value.mulai || null,
        selesai: form.value.selesai || null,
    }

    processing.value = true
    if (editId.value !== null) {
        router.put(`/admin/pengumuman/${editId.value}`, data, {
            preserveScroll: true,
            onSuccess: () => {
                toastMessage.value = 'Pengumuman berhasil diperbarui.'
                closeModal()
            },
            onError: serverErrors => {
                errors.value = serverErrors
            },
            onFinish: () => {
                processing.value = false
            },
        })
    } else {
        router.post('/admin/pengumuman', data, {
            preserveScroll: true,
            onSuccess: () => {
                toastMessage.value = 'Pengumuman berhasil dibuat.'
                closeModal()
            },
            onError: serverErrors => {
                errors.value = serverErrors
            },
            onFinish: () => {
                processing.value = false
            },
        })
    }
}

function deleteAnnouncement(item) {
    if (processing.value) return
    const confirmed = window.confirm(`Hapus pengumuman "${item.judul}"?`)

    if (!confirmed) return

    processing.value = true
    router.delete(`/admin/pengumuman/${item.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toastMessage.value = 'Pengumuman berhasil dihapus.'
        },
        onFinish: () => {
            processing.value = false
        },
    })
}
</script>

<template>
    <Head title="Pengumuman" />

    <div class="w-full space-y-6">

        <!-- JUDUL -->
        <section class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PENGUMUMAN</h2>

            <button type="button" @click="openCreate" class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80]">
                + Buat Pengumuman
            </button>
        </section>

        <!-- NOTIFIKASI -->
        <section v-if="toastMessage" class="flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ toastMessage }}
            <button type="button" @click="toastMessage = ''" class="font-semibold">Tutup</button>
        </section>

        <!-- FILTER -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
            <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
                <input v-model="search" type="search" placeholder="Cari judul atau isi pengumuman..." class="w-full rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm outline-none transition focus:border-[#0b3c6f] xl:max-w-sm">

                <div class="flex flex-wrap items-center gap-2">
                    <button v-for="filter in filters" :key="filter" type="button" @click="activeFilter = filter" class="rounded-lg px-4 py-2 text-xs font-semibold transition" :class="activeFilter === filter ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-gray-600 hover:bg-gray-50'">
                        {{ filter }}
                    </button>
                </div>
            </div>
        </section>

        <!-- DAFTAR PENGUMUMAN -->
        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-[#edf1f6] px-5 py-4">
                <h3 class="font-bold text-[#111827]">Daftar Pengumuman</h3>
                <p class="text-xs text-gray-500">{{ filteredPengumumans.length }} pengumuman</p>
            </div>

            <div v-if="filteredPengumumans.length" class="divide-y divide-[#edf1f6]">
                <article v-for="item in filteredPengumumans" :key="item.id" class="flex flex-col gap-4 px-5 py-4 transition hover:bg-[#fafbfd] sm:flex-row sm:items-center">

                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 16v-5a6 6 0 10-12 0v5l-2 2h16l-2-2zM10 21h4"/>
                        </svg>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h4 class="font-semibold text-[#111827]">{{ item.judul }}</h4>
                        <p class="mt-1 text-sm text-gray-600">{{ item.isi }}</p>
                        <p class="mt-2 text-xs text-gray-400">Periode tayang: {{ getPeriod(item) }}</p>
                    </div>

                    <span class="w-fit rounded-full px-3 py-1.5 text-xs font-semibold" :class="statusClass(getStatus(item))">
                        {{ getStatus(item) }}
                    </span>

                    <div class="flex items-center gap-3 sm:ml-3">
                        <button type="button" @click="openEdit(item)" class="text-xs font-semibold text-[#0b3c6f] transition hover:underline">
                            Ubah
                        </button>
                        <button type="button" :disabled="processing" @click="deleteAnnouncement(item)" class="text-xs font-semibold text-red-600 transition hover:underline disabled:opacity-50">
                            Hapus
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="px-5 py-14 text-center">
                <p class="font-semibold text-gray-700">Belum ada pengumuman</p>
                <p class="mt-1 text-sm text-gray-500">Tidak ada pengumuman yang sesuai dengan pencarian atau filter.</p>
            </div>

            <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-3 text-xs text-gray-500">
                Menampilkan {{ filteredPengumumans.length }} dari {{ pengumumans.length }} pengumuman.
            </div>
        </section>

        <!-- MODAL FORM -->
        <div v-if="showModal" class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 p-3 sm:p-6" @click.self="closeModal">
            <section class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-2xl">
                <header class="flex items-center justify-between border-b border-[#edf1f6] px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">{{ editId !== null ? 'Ubah Pengumuman' : 'Buat Pengumuman' }}</h3>
                        <p class="mt-1 text-xs text-gray-500">Informasi yang akan ditampilkan kepada pengguna foodcourt.</p>
                    </div>
                    <button type="button" @click="closeModal" class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100" aria-label="Tutup modal">
                        ✕
                    </button>
                </header>

                <form @submit.prevent="saveAnnouncement" class="space-y-4 p-5 sm:p-6">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Judul Pengumuman</label>
                        <input v-model="form.judul" type="text" maxlength="150" placeholder="Masukkan judul pengumuman..." class="w-full rounded-lg border px-4 py-3 text-sm outline-none transition focus:border-[#0b3c6f]" :class="errors.judul ? 'border-red-400' : 'border-[#dce4ee]'">
                        <p v-if="errors.judul" class="mt-1 text-xs text-red-600">{{ errors.judul }}</p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Isi Pengumuman</label>
                        <textarea v-model="form.isi" rows="4" maxlength="5000" placeholder="Tuliskan informasi pengumuman..." class="w-full resize-y rounded-lg border px-4 py-3 text-sm outline-none transition focus:border-[#0b3c6f]" :class="errors.isi ? 'border-red-400' : 'border-[#dce4ee]'"></textarea>
                        <p v-if="errors.isi" class="mt-1 text-xs text-red-600">{{ errors.isi }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Tayang Mulai <span class="font-normal text-gray-400">(Opsional)</span></label>
                            <input v-model="form.mulai" type="date" class="w-full rounded-lg border border-[#dce4ee] px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Tayang Sampai <span class="font-normal text-gray-400">(Opsional)</span></label>
                            <input v-model="form.selesai" type="date" :min="form.mulai || undefined" class="w-full rounded-lg border px-3 py-3 text-sm outline-none focus:border-[#0b3c6f]" :class="errors.selesai ? 'border-red-400' : 'border-[#dce4ee]'">
                            <p v-if="errors.selesai" class="mt-1 text-xs text-red-600">{{ errors.selesai }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-2 border-t border-[#edf1f6] pt-4 sm:flex-row">
                        <button type="button" :disabled="processing" @click="closeModal" class="rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50">
                            Batal
                        </button>
                        <button type="submit" :disabled="processing" class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">
                            {{ processing ? 'Menyimpan...' : (editId !== null ? 'Simpan Perubahan' : 'Terbitkan Pengumuman') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</template>
