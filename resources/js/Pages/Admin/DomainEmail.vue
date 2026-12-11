<script setup>
import { ref, computed, watch } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

const props = defineProps({
    domains: { type: Array, default: () => [] },
})

const page = usePage()
const domains = ref([...props.domains])

watch(() => props.domains, value => {
    domains.value = Array.isArray(value) ? [...value] : []
})

const search = ref('')
const activeFilter = ref('Semua')
const filters = ['Semua', 'Aktif', 'Nonaktif']

const showModal = ref(false)
const editId = ref(null)
const processingId = ref(null)
const saving = ref(false)
const form = ref({
    domain: '',
    keterangan: '',
    is_active: true,
})
const errors = ref({})
const toastMessage = ref('')
const errorBanner = ref('')

const DOMAIN_RE = /^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/

const activeCount = computed(() => domains.value.filter(item => item.is_active).length)
const inactiveCount = computed(() => domains.value.filter(item => !item.is_active).length)

const filteredDomains = computed(() => {
    const keyword = search.value.trim().toLowerCase()

    return domains.value.filter(item => {
        const matchSearch = !keyword || [item.domain, item.keterangan]
            .some(val => String(val ?? '').toLowerCase().includes(keyword))

        const matchFilter = activeFilter.value === 'Semua'
            || (activeFilter.value === 'Aktif' ? item.is_active : !item.is_active)

        return matchSearch && matchFilter
    })
})

const flashSuccess = computed(() => page.props.flash?.success || '')

function openCreate() {
    editId.value = null
    errors.value = {}
    errorBanner.value = ''
    form.value = {
        domain: '',
        keterangan: '',
        is_active: true,
    }
    showModal.value = true
}

function openEdit(item) {
    editId.value = item.id
    errors.value = {}
    errorBanner.value = ''
    form.value = {
        domain: item.domain,
        keterangan: item.keterangan || '',
        is_active: Boolean(item.is_active),
    }
    showModal.value = true
}

function closeModal() {
    if (saving.value) return
    showModal.value = false
    errors.value = {}
}

function normalizeDomain(raw) {
    return String(raw || '').trim().toLowerCase().replace(/^@+/, '')
}

function saveDomain() {
    errors.value = {}
    errorBanner.value = ''

    const normalized = normalizeDomain(form.value.domain)

    if (!normalized) {
        errors.value.domain = 'Nama domain wajib diisi.'
    } else if (!DOMAIN_RE.test(normalized)) {
        errors.value.domain = 'Format domain tidak valid (contoh: mhs.unesa.ac.id).'
    }

    if (Object.keys(errors.value).length) return

    saving.value = true
    const payload = {
        domain: normalized,
        keterangan: form.value.keterangan.trim() || null,
        is_active: Boolean(form.value.is_active),
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            toastMessage.value = editId.value !== null
                ? `Domain @${normalized} berhasil diperbarui.`
                : `Domain @${normalized} berhasil ditambahkan.`
            showModal.value = false
            errors.value = {}
        },
        onError: serverErrors => {
            errors.value = serverErrors
        },
        onFinish: () => {
            saving.value = false
        },
    }

    if (editId.value !== null) {
        router.put(`/admin/domain-email/${editId.value}`, payload, options)
    } else {
        router.post('/admin/domain-email', payload, options)
    }
}

function toggleDomain(item) {
    errorBanner.value = ''
    toastMessage.value = ''
    processingId.value = item.id

    router.patch(`/admin/domain-email/${item.id}/status`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            toastMessage.value = `Status @${item.domain} berhasil diperbarui.`
        },
        onError: serverErrors => {
            errorBanner.value = serverErrors.domain || 'Status domain tidak dapat diubah.'
        },
        onFinish: () => {
            processingId.value = null
        },
    })
}

function deleteDomain(item) {
    if (!window.confirm(`Hapus domain "@${item.domain}" dari daftar izin?`)) return

    errorBanner.value = ''
    toastMessage.value = ''
    processingId.value = item.id

    router.delete(`/admin/domain-email/${item.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            toastMessage.value = `Domain @${item.domain} berhasil dihapus.`
        },
        onError: serverErrors => {
            errorBanner.value = serverErrors.domain || 'Domain tidak dapat dihapus.'
        },
        onFinish: () => {
            processingId.value = null
        },
    })
}
</script>

<template>
    <Head title="Domain Email" />

    <div class="w-full space-y-6">
        <!-- HEADER -->
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">DOMAIN EMAIL</h2>
                <p class="mt-1 text-sm text-[#66758a]">
                    Kelola daftar domain email kampus yang diizinkan untuk login dan registrasi akun mahasiswa.
                </p>
            </div>

            <button
                type="button"
                class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80]"
                @click="openCreate"
            >
                + Tambah Domain
            </button>
        </section>

        <!-- NOTIFIKASI -->
        <section
            v-if="toastMessage || flashSuccess"
            class="flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"
        >
            <span>{{ toastMessage || flashSuccess }}</span>
            <button v-if="toastMessage" type="button" class="font-semibold" @click="toastMessage = ''">Tutup</button>
        </section>

        <section
            v-if="errorBanner"
            class="flex items-center justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
            <span>{{ errorBanner }}</span>
            <button type="button" class="font-semibold" @click="errorBanner = ''">Tutup</button>
        </section>

        <!-- RINGKASAN -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-[#66758a] sm:text-sm">Total Domain Terdaftar</p>
                <p class="mt-2 text-2xl font-bold text-[#111827]">{{ domains.length }}</p>
                <p class="mt-1 text-xs text-[#66758a]">Seluruh aturan domain email</p>
            </article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-[#66758a] sm:text-sm">Domain Aktif</p>
                <p class="mt-2 text-2xl font-bold text-emerald-700">{{ activeCount }}</p>
                <p class="mt-1 text-xs text-[#66758a]">Diizinkan untuk masuk sebagai mahasiswa</p>
            </article>
            <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-[#66758a] sm:text-sm">Domain Nonaktif</p>
                <p class="mt-2 text-2xl font-bold text-gray-600">{{ inactiveCount }}</p>
                <p class="mt-1 text-xs text-[#66758a]">Ditangguhkan sementara</p>
            </article>
        </section>

        <!-- FILTER -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
            <div class="flex flex-col justify-between gap-4 xl:flex-row xl:items-center">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari domain atau keterangan..."
                    class="w-full rounded-lg border border-[#dce4ee] px-4 py-2.5 text-sm outline-none transition focus:border-[#0b3c6f] xl:max-w-sm"
                >

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="filter in filters"
                        :key="filter"
                        type="button"
                        class="rounded-lg px-4 py-2 text-xs font-semibold transition"
                        :class="activeFilter === filter ? 'bg-[#0b3c6f] text-white' : 'border border-[#dce4ee] bg-white text-gray-600 hover:bg-gray-50'"
                        @click="activeFilter = filter"
                    >
                        {{ filter }}
                    </button>
                </div>
            </div>
        </section>

        <!-- DAFTAR DOMAIN -->
        <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-[#edf1f6] px-5 py-4">
                <div>
                    <h3 class="font-bold text-[#111827]">Daftar Domain Email Mahasiswa</h3>
                    <p class="mt-0.5 text-xs text-[#66758a]">Perubahan langsung berlaku pada form login web, Google OAuth, dan registrasi API.</p>
                </div>
                <p class="text-xs text-gray-500">{{ filteredDomains.length }} domain</p>
            </div>

            <div v-if="filteredDomains.length" class="divide-y divide-[#edf1f6]">
                <article
                    v-for="item in filteredDomains"
                    :key="item.id"
                    class="flex flex-col gap-4 px-5 py-4 transition hover:bg-[#fafbfd] sm:flex-row sm:items-center"
                >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#edf3fa] text-base font-extrabold text-[#0b3c6f]">
                        @
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="font-bold text-[#111827]">@{{ item.domain }}</h4>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                :class="item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'"
                            >
                                {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-[#66758a]">{{ item.keterangan || 'Tanpa keterangan tambahan' }}</p>
                        <p class="mt-1 text-[11px] text-gray-400">Diperbarui: {{ item.updated_at }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 sm:ml-3">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="item.is_active"
                            :aria-label="`Ubah status domain ${item.domain}`"
                            :disabled="processingId === item.id"
                            class="relative h-6 w-11 shrink-0 rounded-full transition disabled:opacity-50"
                            :class="item.is_active ? 'bg-emerald-600' : 'bg-gray-300'"
                            @click="toggleDomain(item)"
                        >
                            <span
                                class="absolute left-0 top-0.5 h-5 w-5 rounded-full bg-white shadow transition"
                                :class="item.is_active ? 'translate-x-5' : 'translate-x-0.5'"
                            ></span>
                        </button>

                        <button
                            type="button"
                            class="text-xs font-semibold text-[#0b3c6f] transition hover:underline"
                            @click="openEdit(item)"
                        >
                            Ubah
                        </button>

                        <button
                            type="button"
                            :disabled="processingId === item.id"
                            class="text-xs font-semibold text-red-600 transition hover:underline disabled:opacity-50"
                            @click="deleteDomain(item)"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            </div>

            <div v-else class="px-5 py-14 text-center">
                <p class="font-semibold text-gray-700">Tidak ada domain ditemukan</p>
                <p class="mt-1 text-sm text-gray-500">Sesuaikan kata kunci pencarian atau tambahkan domain baru.</p>
            </div>

            <div class="border-t border-[#edf1f6] bg-[#fafbfd] px-5 py-3 text-xs text-gray-500">
                Menampilkan {{ filteredDomains.length }} dari {{ domains.length }} domain.
            </div>
        </section>

        <!-- MODAL TAMBAH / UBAH -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 p-3 sm:p-6"
            @click.self="closeModal"
        >
            <section class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl">
                <header class="flex items-center justify-between border-b border-[#edf1f6] px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">
                            {{ editId !== null ? 'Ubah Domain Email' : 'Tambah Domain Email' }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-500">Masukkan nama domain tanpa tanda @ di depan.</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100"
                        aria-label="Tutup modal"
                        @click="closeModal"
                    >
                        ✕
                    </button>
                </header>

                <form class="space-y-4 p-5 sm:p-6" @submit.prevent="saveDomain">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Nama Domain</label>
                        <div class="relative flex items-center">
                            <span class="pointer-events-none absolute left-3.5 text-sm font-bold text-[#0b3c6f]">@</span>
                            <input
                                v-model="form.domain"
                                type="text"
                                maxlength="150"
                                placeholder="mhs.unesa.ac.id"
                                class="w-full rounded-lg border py-3 pl-8 pr-4 text-sm outline-none transition focus:border-[#0b3c6f]"
                                :class="errors.domain ? 'border-red-400' : 'border-[#dce4ee]'"
                            >
                        </div>
                        <p v-if="errors.domain" class="mt-1 text-xs text-red-600">{{ errors.domain }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">
                            Keterangan <span class="font-normal text-gray-400">(Opsional)</span>
                        </label>
                        <input
                            v-model="form.keterangan"
                            type="text"
                            maxlength="255"
                            placeholder="Contoh: Domain email resmi mahasiswa aktif"
                            class="w-full rounded-lg border border-[#dce4ee] px-4 py-3 text-sm outline-none transition focus:border-[#0b3c6f]"
                        >
                        <p v-if="errors.keterangan" class="mt-1 text-xs text-red-600">{{ errors.keterangan }}</p>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-[#edf1f6] bg-[#fafbfd] px-3.5 py-3 text-sm text-[#111827]">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 rounded border-gray-300 accent-[#0b3c6f]"
                        >
                        <span>Aktifkan domain ini untuk autentikasi mahasiswa</span>
                    </label>

                    <div class="flex flex-col-reverse justify-end gap-2 border-t border-[#edf1f6] pt-4 sm:flex-row">
                        <button
                            type="button"
                            :disabled="saving"
                            class="rounded-lg border border-[#dce4ee] px-5 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                            @click="closeModal"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="saving"
                            class="rounded-lg bg-[#0b3c6f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50"
                        >
                            {{ saving ? 'Menyimpan...' : (editId !== null ? 'Simpan Perubahan' : 'Simpan Domain') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</template>
