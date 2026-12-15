<script setup>
import { computed, ref, watch } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

const page = usePage()

const props = defineProps({
    tenants: { type: Array, default: () => [] },
    applications: { type: Array, default: () => [] },
})

const initialTab = typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('tab') === 'pengajuan' ? 'pengajuan' : 'tenant'
const activeTab = ref(initialTab)
const search = ref('')
const statusFilter = ref('Semua')
const showForm = ref(false)
const showDetail = ref(false)
const showApplicationDetail = ref(false)
const showDecision = ref(false)
const showDocument = ref(false)
const showReset = ref(false)
const showDeleteConfirm = ref(false)
const showBankNumber = ref(false)
const processing = ref(false)
const actionError = ref('')
const selectedTenant = ref(null)
const selectedApplication = ref(null)
const selectedDocument = ref(null)
const documentLoadError = ref(false)
const decisionType = ref('')
const decisionNote = ref('')
const bankOptions = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BTN', 'BSI', 'Bank lainnya']

function mapBankData(item) {
    const status = String(item.bankStatus ?? item.bank_account_status ?? item.bank_status ?? item.rekening_status ?? 'belum_diisi').toLowerCase()
    const statusMap = { pending: 'menunggu', waiting_verification: 'menunggu', menunggu_verifikasi: 'menunggu', verified: 'terverifikasi', revision_required: 'revisi', needs_revision: 'revisi', not_submitted: 'belum_diisi' }

    return {
        ...item,
        bankName: item.bankName ?? item.bank_name ?? item.nama_bank ?? item.rekening?.bank_name ?? '',
        bankAccountName: item.bankAccountName ?? item.bank_account_name ?? item.nama_pemilik_rekening ?? item.rekening?.nama_pemilik ?? '',
        bankAccountNumber: item.bankAccountNumber ?? item.bank_account_number ?? item.nomor_rekening ?? item.rekening?.nomor_rekening ?? '',
        bankStatus: statusMap[status] ?? status,
        bankNote: item.bankNote ?? item.bank_account_note ?? item.bank_note ?? item.catatan_rekening ?? item.rekening?.catatan ?? '',
        bankVerifiedAt: item.bankVerifiedAt ?? item.bank_account_verified_at ?? item.bank_verified_at ?? item.rekening_verified_at ?? item.rekening?.verified_at ?? null,
    }
}

const tenants = ref(props.tenants.map(mapBankData))
const applications = ref(props.applications.map(mapBankData))

watch(() => props.tenants, value => {
    tenants.value = value.map(mapBankData)
})

watch(() => props.applications, value => {
    applications.value = value.map(mapBankData)
})

const form = ref({ name: '', owner: '', email: '', phone: '', stall: '', category: 'Makanan berat', bankName: '', bankAccountName: '', bankAccountNumber: '' })

const flashSuccess = computed(() => page.props.flash?.success ?? null)
const firstPageError = computed(() => {
    const errors = page.props.errors || {}
    const firstKey = Object.keys(errors)[0]
    return firstKey ? errors[firstKey] : null
})
const displayError = computed(() => actionError.value || firstPageError.value)

const handleInertiaError = errors => {
    const firstKey = Object.keys(errors || {})[0]
    actionError.value = firstKey ? errors[firstKey] : 'Terjadi kesalahan saat memproses permintaan.'
}

const totalTenants = computed(() => tenants.value.length)
const activeTenants = computed(() => tenants.value.filter(tenant => tenant.status === 'Aktif').length)
const pendingApplications = computed(() => applications.value.filter(application => ['terkirim', 'menunggu', 'revisi'].includes(application.status)).length)

const inactiveTenants = computed(() => tenants.value.filter(tenant => tenant.status === 'Nonaktif').length)

const resolvedDocumentUrl = computed(() => {
    const doc = selectedDocument.value
    if (!doc) return ''

    if (doc.path) {
        return `/storage/${String(doc.path).replace(/^\/+/, '')}`
    }

    return doc.url || ''
})

const isPdfDocument = computed(() => {
    const doc = selectedDocument.value
    if (!doc) return false

    return (
        /\.pdf(\?.*)?$/i.test(resolvedDocumentUrl.value) ||
        String(doc.type || '').toUpperCase().includes('PDF')
    )
})

const filteredTenants = computed(() => {
    return tenants.value.filter(tenant => {
        const keyword = search.value.toLowerCase()
        const matchesSearch = tenant.name.toLowerCase().includes(keyword) || tenant.owner.toLowerCase().includes(keyword) || tenant.stall.toLowerCase().includes(keyword)
        const matchesStatus = statusFilter.value === 'Semua' || tenant.status === statusFilter.value

        return matchesSearch && matchesStatus
    })
})

const filteredApplications = computed(() => {
    return applications.value.filter(application => {
        const keyword = search.value.toLowerCase()
        const matchesSearch = application.businessName.toLowerCase().includes(keyword) || application.owner.toLowerCase().includes(keyword) || application.email.toLowerCase().includes(keyword)
        const matchesStatus = statusFilter.value === 'Semua' || application.status === statusFilter.value

        return matchesSearch && matchesStatus
    })
})

const applicationStatusLabel = status => ({
    terkirim: 'Terkirim',
    menunggu: 'Menunggu',
    revisi: 'Perlu Revisi',
    ditolak: 'Ditolak',
    disetujui: 'Disetujui'
}[status] || status)

const applicationStatusClass = status => ({
    terkirim: 'bg-blue-100 text-blue-700',
    menunggu: 'bg-amber-100 text-amber-700',
    revisi: 'bg-orange-100 text-orange-700',
    ditolak: 'bg-red-100 text-red-700',
    disetujui: 'bg-green-100 text-green-700'
}[status] || 'bg-gray-100 text-gray-600')

const bankStatusLabel = status => ({
    belum_diisi: 'Belum diisi',
    menunggu: 'Menunggu verifikasi',
    terverifikasi: 'Terverifikasi',
    revisi: 'Perlu perbaikan'
}[status] || status || 'Belum diisi')

const bankStatusClass = status => ({
    belum_diisi: 'bg-gray-100 text-gray-600',
    menunggu: 'bg-amber-100 text-amber-700',
    terverifikasi: 'bg-green-100 text-green-700',
    revisi: 'bg-orange-100 text-orange-700'
}[status] || 'bg-gray-100 text-gray-600')

const maskAccountNumber = number => {
    const value = String(number || '')
    return value ? `${'•'.repeat(Math.max(value.length - 4, 0))}${value.slice(-4)}` : '-'
}

const formatVerifiedAt = value => {
    if (!value) return ''
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return String(value)
    return `${date.toLocaleString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })} WIB`
}

const documentType = doc => {
    if (!doc) return 'FILE'
    if (doc.type) return String(doc.type).toUpperCase()
    const source = String(doc.path || doc.name || doc.url || '')
    const match = source.match(/\.([a-z0-9]+)(?:\?.*)?$/i)
    return match ? match[1].toUpperCase() : 'FILE'
}

const openEditForm = tenant => {
    actionError.value = ''
    selectedTenant.value = tenant
    form.value = { name: tenant.name, owner: tenant.owner, email: tenant.email, phone: tenant.phone, stall: tenant.stall, category: tenant.category, bankName: tenant.bankName || '', bankAccountName: tenant.bankAccountName || '', bankAccountNumber: tenant.bankAccountNumber || '' }
    showDetail.value = false
    showForm.value = true
}

const saveTenant = () => {
    if (processing.value) return
    actionError.value = ''
    if (!form.value.name.trim() || !form.value.owner.trim() || !form.value.email.trim() || !selectedTenant.value) {
        actionError.value = 'Lengkapi nama tenant, nama pemilik, dan email akun terlebih dahulu.'
        return
    }

    const hasBankData = form.value.bankName || form.value.bankAccountName || form.value.bankAccountNumber
    if (hasBankData && (!form.value.bankName || !form.value.bankAccountName || !form.value.bankAccountNumber)) {
        actionError.value = 'Lengkapi nama bank, nama pemilik rekening, dan nomor rekening.'
        return
    }

    processing.value = true
    router.put(`/admin/tenant/${selectedTenant.value.id}`, {
        name: form.value.name.trim(),
        owner: form.value.owner.trim(),
        email: form.value.email.trim(),
        phone: form.value.phone.trim(),
        category: form.value.category,
        bank_name: form.value.bankName,
        bank_account_name: form.value.bankAccountName,
        bank_account_number: form.value.bankAccountNumber,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false
            selectedTenant.value = null
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const openDetail = tenant => {
    actionError.value = ''
    selectedTenant.value = tenant
    showBankNumber.value = false
    showDetail.value = true
}

const toggleStatus = tenant => {
    if (processing.value) return
    actionError.value = ''
    processing.value = true
    router.patch(`/admin/tenant/${tenant.id}/status`, {}, {
        preserveScroll: true,
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const verifyTenantBankAccount = tenant => {
    if (processing.value) return
    actionError.value = ''
    if (!tenant.bankName || !tenant.bankAccountName || !tenant.bankAccountNumber) {
        actionError.value = 'Data rekening belum lengkap dan belum dapat diverifikasi.'
        return
    }

    processing.value = true
    router.patch(`/admin/tenant/${tenant.id}/rekening/verifikasi`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            selectedTenant.value = tenants.value.find(item => item.id === tenant.id) || selectedTenant.value
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const verifyApplicationBankAccount = application => {
    if (processing.value) return
    actionError.value = ''
    if (!application.bankName || !application.bankAccountName || !application.bankAccountNumber) {
        actionError.value = 'Data rekening belum lengkap dan belum dapat diverifikasi.'
        return
    }

    processing.value = true
    router.patch(`/admin/pengajuan-tenant/${application.id}/rekening/verifikasi`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            selectedApplication.value = applications.value.find(item => item.id === application.id) || selectedApplication.value
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const openResetPassword = tenant => {
    actionError.value = ''
    selectedTenant.value = tenant
    showReset.value = true
}

const resetPassword = () => {
    if (!selectedTenant.value || processing.value) return
    actionError.value = ''
    processing.value = true

    router.post(`/admin/tenant/${selectedTenant.value.id}/reset-password`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            showReset.value = false
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const openDeleteConfirm = tenant => {
    actionError.value = ''
    selectedTenant.value = tenant
    showDeleteConfirm.value = true
}

const deleteTenant = () => {
    if (!selectedTenant.value || processing.value) return
    actionError.value = ''
    processing.value = true

    router.delete(`/admin/tenant/${selectedTenant.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteConfirm.value = false
            showDetail.value = false
            selectedTenant.value = null
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const openApplicationDetail = application => {
    actionError.value = ''
    selectedApplication.value = application
    showBankNumber.value = false
    showApplicationDetail.value = true
}

const openDocument = document => {
    selectedDocument.value = document
    documentLoadError.value = false
    showDocument.value = true
}

const openDecision = type => {
    actionError.value = ''
    decisionType.value = type
    decisionNote.value = ''
    showDecision.value = true
}

const requestBankRevision = () => {
    if (processing.value) return
    actionError.value = ''
    if (!selectedApplication.value || !decisionNote.value.trim()) {
        actionError.value = 'Tuliskan alasan atau catatan perbaikan rekening terlebih dahulu.'
        return
    }

    processing.value = true
    router.patch(`/admin/pengajuan-tenant/${selectedApplication.value.id}/rekening/revisi`, {
        catatan: decisionNote.value.trim(),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            selectedApplication.value = applications.value.find(item => item.id === selectedApplication.value?.id) || null
            showDecision.value = false
            decisionNote.value = ''
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const approveApplication = () => {
    if (!selectedApplication.value || processing.value) return
    actionError.value = ''

    const application = selectedApplication.value
    if (!application.bankName || !application.bankAccountName || !application.bankAccountNumber) {
        actionError.value = 'Lengkapi rekening pencairan sebelum pengajuan disetujui.'
        return
    }

    processing.value = true
    router.post(`/admin/pengajuan-tenant/${application.id}/setujui`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            showApplicationDetail.value = false
            selectedApplication.value = null
            activeTab.value = 'tenant'
            search.value = ''
            statusFilter.value = 'Semua'
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const saveDecision = () => {
    if (processing.value) return
    actionError.value = ''
    if (!selectedApplication.value || !decisionNote.value.trim()) {
        actionError.value = 'Tuliskan alasan atau catatan terlebih dahulu.'
        return
    }

    processing.value = true
    router.patch(`/admin/pengajuan-tenant/${selectedApplication.value.id}/keputusan`, {
        status: decisionType.value,
        catatan: decisionNote.value.trim(),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showDecision.value = false
            showApplicationDetail.value = false
            selectedApplication.value = null
            decisionNote.value = ''
        },
        onError: handleInertiaError,
        onFinish: () => { processing.value = false },
    })
}

const closeApplicationDetail = () => {
    showApplicationDetail.value = false
    selectedApplication.value = null
}
</script>

<template>
    <Head title="Manajemen Tenant" />

    <AdminLayout>
        <div class="space-y-6">
<!-- HEADER HALAMAN -->
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-[#111827]">PENGATURAN TENANT</h1>
                </div>
            </div>

            <div v-if="flashSuccess" role="status" class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <span>{{ flashSuccess }}</span>
            </div>
            <div v-if="displayError" role="alert" class="flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <span>{{ displayError }}</span>
                <button type="button" class="shrink-0 font-bold" aria-label="Tutup pesan" @click="actionError = ''">×</button>
            </div>

<!-- STATISTIK -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-[#111827]">Total Tenant</p>
        <p class="mt-2 text-2xl font-bold text-[#111827]">{{ totalTenants }}</p>
    </div>

    <div class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-[#111827]">Tenant Aktif</p>
        <p class="mt-2 text-2xl font-bold text-[#111827]">{{ activeTenants }}</p>
    </div>

    <div class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-[#111827]">Pengajuan Belum Selesai</p>
        <p class="mt-2 text-2xl font-bold text-[#111827]">{{ pendingApplications }}</p>
    </div>
</div>

<!-- TAB NAVIGASI -->
            <div class="border-b border-gray-200">
                <div class="flex flex-wrap gap-6">
            <button @click="activeTab = 'tenant'; search = ''; statusFilter = 'Semua'" class="relative pb-4 text-sm font-semibold transition" :class="activeTab === 'tenant' ? 'text-[#0b3c6f]' : 'text-gray-500 hover:text-gray-800'">Tenant Terdaftar
                <span v-if="activeTab === 'tenant'" class="absolute bottom-0 left-0 h-[3px] w-full rounded-full bg-[#0b3c6f]"></span>
            </button>

                    <button @click="activeTab = 'pengajuan'; search = ''; statusFilter = 'Semua'" class="relative pb-4 text-sm font-semibold transition" :class="activeTab === 'pengajuan' ? 'text-[#0b3c6f]' : 'text-gray-500 hover:text-gray-800'">
                        Pengajuan Masuk
                        <span class="ml-1 rounded-full px-2 py-0.5 text-xs" :class="activeTab === 'pengajuan' ? 'bg-[#0b3c6f] text-white' : 'bg-gray-100 text-gray-600'">{{ pendingApplications }}</span>
                        <span v-if="activeTab === 'pengajuan'" class="absolute bottom-0 left-0 h-[3px] w-full rounded-full bg-[#0b3c6f]"></span>
                    </button>
                </div>
            </div>

<!-- TAB TENANT TERDAFTAR -->
            <div v-if="activeTab === 'tenant'" class="rounded-xl border border-gray-200 bg-white p-5">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row">
                    <input v-model="search" type="text" placeholder="Cari nama tenant, pemilik, atau nomor lapak..." class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f] focus:ring-1 focus:ring-[#0b3c6f]">
                    <select v-model="statusFilter" class="rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        <option>Semua</option>
                        <option>Aktif</option>
                        <option>Nonaktif</option>
                    </select>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 bg-gray-50 text-[#111827]">
                            <tr>
                                <th class="px-4 py-4 font-semibold">Tenant</th>
                                <th class="px-4 py-4 font-semibold">Pemilik</th>
                                <th class="px-4 py-4 font-semibold">Nomor Lapak</th>
                                <th class="px-4 py-4 font-semibold">Kategori</th>
                                <th class="px-4 py-4 font-semibold">Status</th>
                                <th class="px-4 py-4 font-semibold">Status Rekening</th>
                                <th class="px-4 py-4 text-center font-semibold">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="tenant in filteredTenants" :key="tenant.id" class="border-b border-gray-100 transition hover:bg-gray-50">
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-[#111827]">{{ tenant.name }}</p>
                                    <p class="mt-1 text-xs text-[#111827]">{{ tenant.email }}</p>
                                </td>
                                <td class="px-4 py-4 text-[#111827]">{{ tenant.owner }}</td>
                                <td class="px-4 py-4 font-medium text-[#111827]">{{ tenant.stall }}</td>
                                <td class="px-4 py-4 text-[#111827]">{{ tenant.category }}</td>
                                <td class="px-4 py-4">
                                    <span :class="tenant.status === 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'" class="rounded-full px-3 py-1 text-xs font-semibold">{{ tenant.status }}</span>
                                </td>
                                <td class="px-4 py-4"><span :class="bankStatusClass(tenant.bankStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ bankStatusLabel(tenant.bankStatus) }}</span></td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <button @click="openDetail(tenant)" class="rounded-md bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">Detail</button>
                                        <button @click="openEditForm(tenant)" class="rounded-md bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-100">Edit</button>
                                        <button :disabled="processing" @click="toggleStatus(tenant)" class="rounded-md bg-gray-100 px-3 py-2 text-xs font-semibold text-[#111827] hover:bg-gray-200 disabled:opacity-50">{{ tenant.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredTenants.length === 0">
                                <td colspan="7" class="px-4 py-10 text-center text-[#111827]">Data tenant tidak ditemukan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="space-y-4 md:hidden">
                    <div v-for="tenant in filteredTenants" :key="tenant.id" class="rounded-lg border border-gray-200 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-[#111827]">{{ tenant.name }}</h3>
                                <p class="mt-1 text-xs text-[#111827]">{{ tenant.owner }}</p>
                            </div>
                            <span :class="tenant.status === 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'" class="rounded-full px-3 py-1 text-xs font-semibold">{{ tenant.status }}</span>
                        </div>

                        <div class="mt-3 space-y-1 text-sm text-[#111827]">
                            <p>Lapak: {{ tenant.stall }}</p>
                            <p>Kategori: {{ tenant.category }}</p>
                            <p>{{ tenant.email }}</p>
                            <p>Status rekening: <span :class="bankStatusClass(tenant.bankStatus)" class="rounded-full px-2 py-1 text-xs font-semibold">{{ bankStatusLabel(tenant.bankStatus) }}</span></p>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <button @click="openDetail(tenant)" class="rounded-md bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700">Detail</button>
                            <button @click="openEditForm(tenant)" class="rounded-md bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">Edit</button>
                            <button :disabled="processing" @click="toggleStatus(tenant)" class="rounded-md bg-gray-100 px-3 py-2 text-xs font-semibold text-[#111827] disabled:opacity-50">{{ tenant.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </div>
                    </div>

                    <p v-if="filteredTenants.length === 0" class="py-8 text-center text-sm text-[#111827]">Data tenant tidak ditemukan.</p>
                </div>
            </div>

<!-- TAB PENGAJUAN MASUK -->
            <div v-else class="rounded-xl border border-gray-200 bg-white p-5">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row">
                    <input v-model="search" type="text" placeholder="Cari nama usaha, pemilik, atau email..." class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f] focus:ring-1 focus:ring-[#0b3c6f]">
                    <select v-model="statusFilter" class="rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        <option value="Semua">Semua Status</option>
                        <option value="terkirim">Terkirim</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="revisi">Perlu Revisi</option>
                        <option value="ditolak">Ditolak</option>
                        <option value="disetujui">Disetujui</option>
                    </select>
                </div>

                <div class="mb-5 rounded-lg border border-blue-100 bg-blue-50 p-4">
                    <p class="text-sm font-semibold text-[#111827]">Pemeriksaan Pengajuan Tenant</p>
                    <p class="mt-1 text-xs leading-5 text-[#111827]">Periksa informasi calon tenant dan dokumen pendukung sebelum menentukan keputusan penerimaan.</p>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 bg-gray-50 text-[#111827]">
                            <tr>
                                <th class="px-4 py-4 font-semibold">Calon Tenant</th>
                                <th class="px-4 py-4 font-semibold">Pemilik</th>
                                <th class="px-4 py-4 font-semibold">Kategori</th>
                                <th class="px-4 py-4 font-semibold">Tanggal Pengajuan</th>
                                <th class="px-4 py-4 font-semibold">Status Rekening</th>
                                <th class="px-4 py-4 font-semibold">Status</th>
                                <th class="px-4 py-4 text-center font-semibold">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="application in filteredApplications" :key="application.id" class="border-b border-gray-100 transition hover:bg-gray-50">
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-[#111827]">{{ application.businessName }}</p>
                                    <p class="mt-1 text-xs text-[#111827]">{{ application.email }}</p>
                                </td>
                                <td class="px-4 py-4 text-[#111827]">{{ application.owner }}</td>
                                <td class="px-4 py-4 text-[#111827]">{{ application.category }}</td>
                                <td class="px-4 py-4 text-[#111827]">{{ application.submittedAt }}</td>
                                <td class="px-4 py-4"><span :class="bankStatusClass(application.bankStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ bankStatusLabel(application.bankStatus) }}</span></td>
                                <td class="px-4 py-4">
                                    <span :class="applicationStatusClass(application.status)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ applicationStatusLabel(application.status) }}</span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <button @click="openApplicationDetail(application)" class="rounded-md bg-[#0b3c6f] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#164d80]">Periksa</button>
                                </td>
                            </tr>
                            <tr v-if="filteredApplications.length === 0">
                                <td colspan="7" class="px-4 py-10 text-center text-[#111827]">Tidak ada pengajuan yang ditemukan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="space-y-4 md:hidden">
                    <div v-for="application in filteredApplications" :key="application.id" class="rounded-lg border border-gray-200 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-[#111827]">{{ application.businessName }}</h3>
                                <p class="mt-1 text-xs text-[#111827]">{{ application.owner }}</p>
                            </div>
                            <span :class="applicationStatusClass(application.status)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ applicationStatusLabel(application.status) }}</span>
                        </div>

                        <div class="mt-3 space-y-1 text-sm text-[#111827]">
                            <p>{{ application.email }}</p>
                            <p>{{ application.category }}</p>
                            <p>Diajukan: {{ application.submittedAt }}</p>
                            <p>Status rekening: <span :class="bankStatusClass(application.bankStatus)" class="rounded-full px-2 py-1 text-xs font-semibold">{{ bankStatusLabel(application.bankStatus) }}</span></p>
                        </div>

                        <button @click="openApplicationDetail(application)" class="mt-4 w-full rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Periksa Pengajuan</button>
                    </div>

                    <p v-if="filteredApplications.length === 0" class="py-8 text-center text-sm text-[#111827]">Tidak ada pengajuan yang ditemukan.</p>
                </div>
            </div>
        </div>

<!-- MODAL EDIT TENANT -->
        <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-auto max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-[#111827]">Edit Tenant</h2>
                    <button type="button" :disabled="processing" @click="showForm = false" class="text-2xl text-[#111827] hover:text-[#111827] disabled:opacity-50">×</button>
                </div>

                <div v-if="displayError" role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ displayError }}</div>

                <form @submit.prevent="saveTenant" class="space-y-4">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-[#111827]">Nama Tenant</label>
                        <input v-model="form.name" type="text" placeholder="Masukkan nama tenant" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-[#111827]">Nama Pemilik</label>
                        <input v-model="form.owner" type="text" placeholder="Masukkan nama pemilik" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-[#111827]">Email Akun Tenant</label>
                        <input v-model="form.email" type="email" placeholder="tenant@email.com" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-[#111827]">Nomor Telepon</label>
                        <input v-model="form.phone" type="text" placeholder="Masukkan nomor telepon" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-[#111827]">Nomor Lapak</label>
                            <input v-model="form.stall" type="text" readonly class="w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-500 outline-none">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-[#111827]">Kategori</label>
                            <select v-model="form.category" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                                <option value="Makanan berat">Makanan berat</option>
                                <option value="Makanan ringan">Makanan ringan</option>
                                <option value="Minuman">Minuman</option>
                            </select>
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-4">
                        <h3 class="text-sm font-bold text-[#111827]">Rekening Pencairan</h3>
                        <p class="mt-1 text-xs leading-5 text-gray-500">Perubahan rekening akan memerlukan verifikasi ulang oleh Admin.</p>
                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-[#111827]">Nama Bank</label>
                                <select v-model="form.bankName" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                                    <option value="">Pilih bank</option>
                                    <option v-if="form.bankName && !bankOptions.includes(form.bankName)" :value="form.bankName">{{ form.bankName }}</option>
                                    <option v-for="bank in bankOptions" :key="bank" :value="bank">{{ bank }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-[#111827]">Nama Pemilik Rekening</label>
                                <input v-model="form.bankAccountName" type="text" placeholder="Sesuai nama pada rekening" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-sm font-semibold text-[#111827]">Nomor Rekening</label>
                                <input v-model="form.bankAccountNumber" type="text" inputmode="numeric" autocomplete="off" placeholder="Masukkan nomor rekening" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" :disabled="processing" @click="showForm = false" class="rounded-lg border border-gray-300 px-5 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50 disabled:opacity-50">Batal</button>
                        <button type="submit" :disabled="processing" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</button>
                    </div>
                </form>
            </div>
        </div>

<!-- MODAL DETAIL TENANT -->
        <div v-if="showDetail && selectedTenant" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-auto max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-[#111827]">Detail Tenant</h2>
                    <button @click="showDetail = false" class="text-2xl text-[#111827] hover:text-[#111827]">×</button>
                </div>

                <div v-if="displayError" role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ displayError }}</div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><p class="text-xs text-[#111827]">Nama Tenant</p><p class="mt-1 font-semibold text-[#111827]">{{ selectedTenant.name }}</p></div>
                    <div><p class="text-xs text-[#111827]">Pemilik</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.owner }}</p></div>
                    <div><p class="text-xs text-[#111827]">Nomor Lapak</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.stall }}</p></div>
                    <div><p class="text-xs text-[#111827]">Email</p><p class="mt-1 break-all text-sm text-[#111827]">{{ selectedTenant.email }}</p></div>
                    <div><p class="text-xs text-[#111827]">Nomor Telepon</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.phone || '-' }}</p></div>
                    <div><p class="text-xs text-[#111827]">Kategori</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.category }}</p></div>
                    <div><p class="text-xs text-[#111827]">Tanggal Terdaftar</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.createdAt }}</p></div>
                </div>

                <div class="mt-5 rounded-lg border border-gray-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-sm font-bold text-[#111827]">Rekening Pencairan</h3>
                        <span :class="bankStatusClass(selectedTenant.bankStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ bankStatusLabel(selectedTenant.bankStatus) }}</span>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><p class="text-xs text-gray-500">Nama Bank</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedTenant.bankName || '-' }}</p></div>
                        <div><p class="text-xs text-gray-500">Nama Pemilik Rekening</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedTenant.bankAccountName || '-' }}</p></div>
                        <div class="sm:col-span-2">
                            <p class="text-xs text-gray-500">Nomor Rekening</p>
                            <div class="mt-1 flex items-center gap-3">
                                <p class="text-sm font-semibold tracking-wide text-[#111827]">{{ showBankNumber ? (selectedTenant.bankAccountNumber || '-') : maskAccountNumber(selectedTenant.bankAccountNumber) }}</p>
                                <button v-if="selectedTenant.bankAccountNumber" @click="showBankNumber = !showBankNumber" class="text-xs font-semibold text-[#0b3c6f]">{{ showBankNumber ? 'Sembunyikan' : 'Tampilkan' }}</button>
                            </div>
                        </div>
                    </div>
                    <p v-if="selectedTenant.bankNote" class="mt-3 rounded-md bg-orange-50 p-3 text-xs leading-5 text-orange-700">Catatan: {{ selectedTenant.bankNote }}</p>
                    <p v-if="selectedTenant.bankVerifiedAt" class="mt-3 text-xs text-gray-500">Diverifikasi pada {{ formatVerifiedAt(selectedTenant.bankVerifiedAt) }}</p>
                    <div v-if="selectedTenant.bankStatus === 'menunggu'" class="mt-4 flex justify-end">
                        <button :disabled="processing" @click="verifyTenantBankAccount(selectedTenant)" class="rounded-lg bg-[#0b3c6f] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ processing ? 'Memproses...' : 'Verifikasi Rekening' }}</button>
                    </div>
                </div>

                <div class="mt-5">
                    <p class="mb-2 text-xs font-semibold text-[#111827]">Riwayat Aktivitas</p>
                    <div v-for="(activity, index) in selectedTenant.activities" :key="index" class="mb-2 flex gap-3 rounded-lg bg-gray-50 p-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#0b3c6f]"></span>
                        <p class="text-sm text-[#111827]">{{ activity }}</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap justify-between gap-3">
                    <button @click="openDeleteConfirm(selectedTenant)" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 hover:bg-rose-100">Hapus Tenant</button>
                    <div class="flex flex-wrap gap-3">
                        <button @click="openResetPassword(selectedTenant)" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50">Reset Password</button>
                        <button @click="openEditForm(selectedTenant)" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Edit Tenant</button>
                    </div>
                </div>
            </div>
        </div>

<!-- MODAL DETAIL PENGAJUAN -->
        <div v-if="showApplicationDetail && selectedApplication" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-auto max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Detail Pengajuan Tenant</h2>
                        <p class="mt-1 text-xs text-[#111827]">Periksa data calon tenant dan dokumen pendukung.</p>
                    </div>
                    <button @click="closeApplicationDetail" class="text-2xl text-[#111827] hover:text-[#111827]">×</button>
                </div>

                <div v-if="displayError" role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ displayError }}</div>

                <div class="mb-5 flex items-center justify-between rounded-lg bg-gray-50 p-4">
                    <div>
                        <p class="text-xs text-[#111827]">Status Pengajuan</p>
                        <span :class="applicationStatusClass(selectedApplication.status)" class="mt-2 inline-block rounded-full px-3 py-1 text-xs font-semibold">{{ applicationStatusLabel(selectedApplication.status) }}</span>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-[#111827]">Tanggal Pengajuan</p>
                        <p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedApplication.submittedAt }}</p>
                    </div>
                </div>

                <div class="space-y-5">
                    <div>
                        <h3 class="mb-3 text-sm font-bold text-[#111827]">Informasi Calon Tenant</h3>
                        <div class="grid grid-cols-1 gap-4 rounded-lg border border-gray-200 p-4 sm:grid-cols-2">
                            <div><p class="text-xs text-[#111827]">Nama Usaha</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedApplication.businessName }}</p></div>
                            <div><p class="text-xs text-[#111827]">Nama Pemilik</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedApplication.owner }}</p></div>
                            <div><p class="text-xs text-[#111827]">Email</p><p class="mt-1 break-all text-sm text-[#111827]">{{ selectedApplication.email }}</p></div>
                            <div><p class="text-xs text-[#111827]">Nomor Telepon</p><p class="mt-1 text-sm text-[#111827]">{{ selectedApplication.phone }}</p></div>
                            <div><p class="text-xs text-[#111827]">Kategori Usaha</p><p class="mt-1 text-sm text-[#111827]">{{ selectedApplication.category }}</p></div>
                        </div>
                    </div>

                    <div>
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-sm font-bold text-[#111827]">Rekening Pencairan</h3>
                            <span :class="bankStatusClass(selectedApplication.bankStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ bankStatusLabel(selectedApplication.bankStatus) }}</span>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-4">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div><p class="text-xs text-gray-500">Nama Bank</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedApplication.bankName || '-' }}</p></div>
                                <div><p class="text-xs text-gray-500">Nama Pemilik Rekening</p><p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedApplication.bankAccountName || '-' }}</p></div>
                                <div class="sm:col-span-2">
                                    <p class="text-xs text-gray-500">Nomor Rekening</p>
                                    <div class="mt-1 flex items-center gap-3">
                                        <p class="text-sm font-semibold tracking-wide text-[#111827]">{{ showBankNumber ? (selectedApplication.bankAccountNumber || '-') : maskAccountNumber(selectedApplication.bankAccountNumber) }}</p>
                                        <button v-if="selectedApplication.bankAccountNumber" @click="showBankNumber = !showBankNumber" class="text-xs font-semibold text-[#0b3c6f]">{{ showBankNumber ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                    </div>
                                </div>
                            </div>
                            <p v-if="selectedApplication.bankNote" class="mt-3 rounded-md bg-orange-50 p-3 text-xs leading-5 text-orange-700">Catatan rekening: {{ selectedApplication.bankNote }}</p>
                            <p v-if="selectedApplication.bankVerifiedAt" class="mt-3 text-xs text-gray-500">Diverifikasi pada {{ formatVerifiedAt(selectedApplication.bankVerifiedAt) }}</p>
                            <div v-if="selectedApplication.bankStatus === 'menunggu' && !['disetujui', 'ditolak'].includes(selectedApplication.status)" class="mt-4 flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-4">
                                <button :disabled="processing" @click="openDecision('revisi_rekening')" class="rounded-lg bg-orange-50 px-4 py-2.5 text-xs font-semibold text-orange-700 hover:bg-orange-100 disabled:opacity-50">Minta Perbaikan Rekening</button>
                                <button :disabled="processing" @click="verifyApplicationBankAccount(selectedApplication)" class="rounded-lg bg-[#0b3c6f] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ processing ? 'Memproses...' : 'Verifikasi Rekening' }}</button>
                            </div>
                            <p v-if="selectedApplication.bankStatus === 'belum_diisi'" class="mt-3 text-xs leading-5 text-red-600">Calon tenant belum mengisi rekening pencairan.</p>
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-3 text-sm font-bold text-[#111827]">Dokumen Pendukung</h3>
                        <div v-if="selectedApplication.documents?.length" class="space-y-2">
                            <div v-for="(document, index) in selectedApplication.documents" :key="document.id || document.key || index" class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 p-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-xs font-bold text-[#111827]">{{ documentType(document) }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-[#111827]">{{ document.name || 'Dokumen' }}</p>
                                        <p class="text-xs text-[#111827]">{{ documentType(document) }}</p>
                                    </div>
                                </div>
                                <button @click="openDocument(document)" class="shrink-0 rounded-md bg-gray-100 px-3 py-2 text-xs font-semibold text-[#111827] hover:bg-gray-200">Lihat</button>
                            </div>
                        </div>
                        <p v-else class="rounded-lg border border-gray-200 p-4 text-xs text-gray-500">Belum ada dokumen pendukung yang diunggah.</p>
                    </div>

                    <div v-if="selectedApplication.note" class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                        <p class="text-xs font-semibold text-orange-800">Catatan Pemeriksaan Sebelumnya</p>
                        <p class="mt-2 text-sm text-orange-700">{{ selectedApplication.note }}</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-5">
                    <button :disabled="processing" @click="closeApplicationDetail" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50 disabled:opacity-50">Tutup</button>
                    <template v-if="!['disetujui', 'ditolak'].includes(selectedApplication.status)">
                        <button :disabled="processing" @click="openDecision('revisi')" class="rounded-lg bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700 hover:bg-amber-100 disabled:opacity-50">Minta Revisi</button>
                        <button :disabled="processing" @click="openDecision('ditolak')" class="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-100 disabled:opacity-50">Tolak</button>
                        <button :disabled="processing" @click="approveApplication" class="rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ processing ? 'Memproses...' : 'Setujui Pengajuan' }}</button>
                    </template>
                </div>
            </div>
        </div>

<!-- MODAL LIHAT DOKUMEN -->
        <div v-if="showDocument && selectedDocument" class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-auto max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Dokumen Pendukung</h2>
                        <p class="mt-1 text-xs text-gray-500">{{ selectedDocument.name || 'Dokumen' }} ({{ documentType(selectedDocument) }})</p>
                    </div>
                    <button @click="showDocument = false" class="text-2xl text-[#111827] hover:text-gray-600">×</button>
                </div>

                <div class="mt-5 rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <template v-if="resolvedDocumentUrl && !documentLoadError">
                        <iframe
                            v-if="isPdfDocument"
                            :src="resolvedDocumentUrl"
                            class="h-[65vh] w-full rounded-lg border border-gray-200 bg-white"
                            title="Pratinjau Dokumen PDF"
                        />
                        <img
                            v-else
                            :src="resolvedDocumentUrl"
                            :alt="selectedDocument.name"
                            @error="documentLoadError = true"
                            class="mx-auto max-h-[65vh] w-full rounded-lg bg-white object-contain"
                        />

                        <div class="mt-3 flex justify-end">
                            <a
                                :href="resolvedDocumentUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-xs font-semibold text-[#0b3c6f] hover:underline"
                            >
                                Buka berkas di tab baru ↗
                            </a>
                        </div>
                    </template>

                    <p v-else-if="documentLoadError" class="text-xs leading-5 text-red-600">
                        Berkas gagal dimuat dari penyimpanan server. Pastikan perintah <code class="rounded bg-red-50 px-1 py-0.5 font-mono">php artisan storage:link</code> sudah dijalankan dan berkas tersedia.
                    </p>

                    <p v-else class="text-xs leading-5 text-[#111827]">
                        Pratinjau berkas tersedia setelah data unggahan dari formulir pendaftaran dihubungkan ke sistem.
                    </p>
                </div>

                <div class="mt-5 flex justify-end">
                    <button @click="showDocument = false" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Tutup</button>
                </div>
            </div>
        </div>

<!-- MODAL KEPUTUSAN PENGAJUAN -->
        <div v-if="showDecision" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#111827]">{{ decisionType === 'revisi_rekening' ? 'Minta Perbaikan Rekening' : decisionType === 'revisi' ? 'Minta Perbaikan Berkas' : 'Tolak Pengajuan' }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#111827]">{{ decisionType === 'revisi_rekening' ? 'Tuliskan data rekening yang perlu diperbaiki oleh calon tenant.' : decisionType === 'revisi' ? 'Tuliskan dokumen atau informasi yang perlu diperbaiki oleh calon tenant.' : 'Tuliskan alasan penolakan pengajuan calon tenant.' }}</p>
                <div v-if="displayError" role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ displayError }}</div>
                <textarea v-model="decisionNote" rows="4" class="mt-4 w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]" :placeholder="['revisi', 'revisi_rekening'].includes(decisionType) ? 'Tuliskan catatan perbaikan...' : 'Tuliskan alasan penolakan...'"></textarea>
                <div class="mt-5 flex justify-end gap-3">
                    <button :disabled="processing" @click="showDecision = false" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] disabled:opacity-50">Batal</button>
                    <button :disabled="processing" @click="decisionType === 'revisi_rekening' ? requestBankRevision() : saveDecision()" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ processing ? 'Menyimpan...' : 'Simpan Keputusan' }}</button>
                </div>
            </div>
        </div>

<!-- MODAL RESET PASSWORD -->
        <div v-if="showReset && selectedTenant" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#111827]">Reset Password Tenant</h2>
                <p class="mt-3 text-sm leading-6 text-[#111827]">Apakah Anda yakin ingin memproses reset password akun <span class="font-semibold text-[#111827]">{{ selectedTenant.name }}</span>?</p>
                <div v-if="displayError" role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ displayError }}</div>
                <div class="mt-6 flex justify-end gap-3">
                    <button :disabled="processing" @click="showReset = false" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] disabled:opacity-50">Batal</button>
                    <button :disabled="processing" @click="resetPassword" class="rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50">{{ processing ? 'Memproses...' : 'Ya, Reset' }}</button>
                </div>
            </div>
        </div>

<!-- MODAL HAPUS TENANT -->
        <div v-if="showDeleteConfirm && selectedTenant" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#111827]">Hapus Tenant</h2>
                <p class="mt-3 text-sm leading-6 text-[#111827]">Apakah Anda yakin ingin menghapus <span class="font-semibold text-[#111827]">{{ selectedTenant.name }}</span>? Data dapat dipulihkan kembali melalui menu Pemulihan.</p>
                <div v-if="displayError" role="alert" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ displayError }}</div>
                <div class="mt-6 flex justify-end gap-3">
                    <button :disabled="processing" @click="showDeleteConfirm = false" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] disabled:opacity-50">Batal</button>
                    <button :disabled="processing" @click="deleteTenant" class="rounded-lg bg-rose-600 px-4 py-3 text-sm font-semibold text-white hover:bg-rose-700 disabled:opacity-50">{{ processing ? 'Menghapus...' : 'Ya, Hapus' }}</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>