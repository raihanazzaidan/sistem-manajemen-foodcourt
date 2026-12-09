<script setup>
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

const activeTab = ref('tenant')
const search = ref('')
const statusFilter = ref('Semua')
const showForm = ref(false)
const showDetail = ref(false)
const showApplicationDetail = ref(false)
const showDecision = ref(false)
const showDocument = ref(false)
const showReset = ref(false)
const selectedTenant = ref(null)
const selectedApplication = ref(null)
const selectedDocument = ref(null)
const decisionType = ref('')
const decisionNote = ref('')

const tenants = ref([
    { id: 1, name: 'Kedai Nusantara', owner: 'Ahmad Fauzi', email: 'kedainusantara@email.com', phone: '081234567890', stall: 'A01', category: 'Makanan', status: 'Aktif', createdAt: '01 Desember 2026', activities: ['Akun tenant dibuat oleh Admin', 'Informasi tenant diperbarui'] },
    { id: 2, name: 'Chicken Corner', owner: 'Siti Rahma', email: 'chickencorner@email.com', phone: '081234567891', stall: 'A02', category: 'Makanan', status: 'Aktif', createdAt: '02 Desember 2026', activities: ['Akun tenant dibuat oleh Admin'] },
    { id: 3, name: 'Fresh Drink', owner: 'Dimas Pratama', email: 'freshdrink@email.com', phone: '081234567892', stall: 'B01', category: 'Minuman', status: 'Nonaktif', createdAt: '03 Desember 2026', activities: ['Akun tenant dibuat oleh Admin', 'Tenant dinonaktifkan oleh Admin'] }
])

const applications = ref([
    { id: 1, businessName: 'Bakso Kampus', owner: 'Budi Santoso', email: 'bakso.kampus@email.com', phone: '081234567899', category: 'Makanan', submittedAt: '09 Desember 2026', status: 'terkirim', note: '', documents: [{ id: 1, name: 'Dokumen pendukung 1.pdf', type: 'PDF' }, { id: 2, name: 'Dokumen pendukung 2.pdf', type: 'PDF' }, { id: 3, name: 'Foto usaha.jpg', type: 'Gambar' }] },
    { id: 2, businessName: 'Fresh Juice', owner: 'Nadia Putri', email: 'freshjuice@email.com', phone: '081234567898', category: 'Minuman', submittedAt: '08 Desember 2026', status: 'menunggu', note: '', documents: [{ id: 1, name: 'Dokumen pendukung 1.pdf', type: 'PDF' }, { id: 2, name: 'Foto usaha.jpg', type: 'Gambar' }] },
    { id: 3, businessName: 'Rice Bowl UNESA', owner: 'Rizky Pratama', email: 'ricebowl@email.com', phone: '081234567897', category: 'Makanan', submittedAt: '07 Desember 2026', status: 'revisi', note: 'Mohon lengkapi kembali dokumen pendukung.', documents: [{ id: 1, name: 'Dokumen pendukung 1.pdf', type: 'PDF' }] }
])

const form = ref({ name: '', owner: '', email: '', phone: '', stall: '', category: 'Makanan' })

const totalTenants = computed(() => tenants.value.length)
const activeTenants = computed(() => tenants.value.filter(tenant => tenant.status === 'Aktif').length)
const pendingApplications = computed(() => applications.value.filter(application => ['terkirim', 'menunggu', 'revisi'].includes(application.status)).length)

const inactiveTenants = computed(() => tenants.value.filter(tenant => tenant.status === 'Nonaktif').length)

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

const openEditForm = tenant => {
    selectedTenant.value = tenant
    form.value = { name: tenant.name, owner: tenant.owner, email: tenant.email, phone: tenant.phone, stall: tenant.stall, category: tenant.category }
    showDetail.value = false
    showForm.value = true
}

const saveTenant = () => {
    if (!form.value.name || !form.value.owner || !form.value.email || !form.value.stall) {
        alert('Lengkapi seluruh data tenant terlebih dahulu.')
        return
    }

    const index = tenants.value.findIndex(tenant => tenant.id === selectedTenant.value?.id)

    if (index === -1) return

    tenants.value[index] = { ...tenants.value[index], ...form.value }
    tenants.value[index].activities.unshift('Informasi tenant diperbarui')
    showForm.value = false
    selectedTenant.value = null
}

const openDetail = tenant => {
    selectedTenant.value = tenant
    showDetail.value = true
}

const toggleStatus = tenant => {
    tenant.status = tenant.status === 'Aktif' ? 'Nonaktif' : 'Aktif'
    tenant.activities.unshift(`Status tenant diubah menjadi ${tenant.status}`)
}

const openResetPassword = tenant => {
    selectedTenant.value = tenant
    showReset.value = true
}

const resetPassword = () => {
    alert(`Simulasi reset password untuk ${selectedTenant.value.name}.`)
    selectedTenant.value.activities.unshift('Permintaan reset password dilakukan oleh Admin')
    showReset.value = false
}

const openApplicationDetail = application => {
    selectedApplication.value = application
    if (application.status === 'terkirim') application.status = 'menunggu'
    showApplicationDetail.value = true
}

const openDocument = document => {
    selectedDocument.value = document
    showDocument.value = true
}

const openDecision = type => {
    decisionType.value = type
    decisionNote.value = ''
    showDecision.value = true
}

const approveApplication = () => {
    if (!selectedApplication.value) return

    const application = selectedApplication.value
    application.status = 'disetujui'
    application.note = ''

    tenants.value.push({
        id: Date.now(),
        name: application.businessName,
        owner: application.owner,
        email: application.email,
        phone: application.phone,
        stall: '-',
        category: application.category,
        status: 'Aktif',
        createdAt: new Date().toLocaleDateString('id-ID'),
        activities: ['Pengajuan tenant disetujui oleh Admin', 'Profil tenant dibuat dari pengajuan']
    })

    showApplicationDetail.value = false
    selectedApplication.value = null
    activeTab.value = 'tenant'
    search.value = ''
    statusFilter.value = 'Semua'
    alert('Pengajuan disetujui. Profil tenant ditambahkan ke daftar tenant.')
}

const saveDecision = () => {
    if (!selectedApplication.value || !decisionNote.value.trim()) {
        alert('Tuliskan alasan atau catatan terlebih dahulu.')
        return
    }

    selectedApplication.value.status = decisionType.value
    selectedApplication.value.note = decisionNote.value.trim()
    showDecision.value = false
    showApplicationDetail.value = false
    selectedApplication.value = null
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

<!-- STATISTIK -->
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-xl border border-gray-200 bg-white p-5">
        <p class="text-sm text-[#111827]">Total Tenant</p>
        <p class="mt-2 text-2xl font-bold text-[#111827]">{{ totalTenants }}</p>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-5">
        <p class="text-sm text-[#111827]">Tenant Aktif</p>
        <p class="mt-2 text-2xl font-bold text-green-600">{{ activeTenants }}</p>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-5">
        <p class="text-sm text-[#111827]">Pengajuan Belum Selesai</p>
        <p class="mt-2 text-2xl font-bold text-amber-600">{{ pendingApplications }}</p>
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
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <button @click="openDetail(tenant)" class="rounded-md bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">Detail</button>
                                        <button @click="openEditForm(tenant)" class="rounded-md bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-100">Edit</button>
                                        <button @click="toggleStatus(tenant)" class="rounded-md bg-gray-100 px-3 py-2 text-xs font-semibold text-[#111827] hover:bg-gray-200">{{ tenant.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredTenants.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-[#111827]">Data tenant tidak ditemukan.</td>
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
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <button @click="openDetail(tenant)" class="rounded-md bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700">Detail</button>
                            <button @click="openEditForm(tenant)" class="rounded-md bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">Edit</button>
                            <button @click="toggleStatus(tenant)" class="rounded-md bg-gray-100 px-3 py-2 text-xs font-semibold text-[#111827]">{{ tenant.status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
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
                                <td class="px-4 py-4">
                                    <span :class="applicationStatusClass(application.status)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ applicationStatusLabel(application.status) }}</span>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <button @click="openApplicationDetail(application)" class="rounded-md bg-[#0b3c6f] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#164d80]">Periksa</button>
                                </td>
                            </tr>
                            <tr v-if="filteredApplications.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-[#111827]">Tidak ada pengajuan yang ditemukan.</td>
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
                        </div>

                        <button @click="openApplicationDetail(application)" class="mt-4 w-full rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Periksa Pengajuan</button>
                    </div>

                    <p v-if="filteredApplications.length === 0" class="py-8 text-center text-sm text-[#111827]">Tidak ada pengajuan yang ditemukan.</p>
                </div>
            </div>
        </div>

<!-- MODAL EDIT TENANT -->
        <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-8 w-full max-w-xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-[#111827]">Edit Tenant</h2>
                    <button @click="showForm = false" class="text-2xl text-[#111827] hover:text-[#111827]">&times;</button>
                </div>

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
                            <input v-model="form.stall" type="text" placeholder="Contoh: A01" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-[#111827]">Kategori</label>
                            <select v-model="form.category" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]">
                                <option value="Makanan">Makanan</option>
                                <option value="Minuman">Minuman</option>
                                <option value="Camilan & Snack">Camilan & Snack</option>   
                                <option value="Makanan&Minuman">Makanan & Minuman</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" @click="showForm = false" class="rounded-lg border border-gray-300 px-5 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

<!-- MODAL DETAIL TENANT -->
        <div v-if="showDetail && selectedTenant" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-8 w-full max-w-xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-[#111827]">Detail Tenant</h2>
                    <button @click="showDetail = false" class="text-2xl text-[#111827] hover:text-[#111827]">&times;</button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><p class="text-xs text-[#111827]">Nama Tenant</p><p class="mt-1 font-semibold text-[#111827]">{{ selectedTenant.name }}</p></div>
                    <div><p class="text-xs text-[#111827]">Pemilik</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.owner }}</p></div>
                    <div><p class="text-xs text-[#111827]">Nomor Lapak</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.stall }}</p></div>
                    <div><p class="text-xs text-[#111827]">Email</p><p class="mt-1 break-all text-sm text-[#111827]">{{ selectedTenant.email }}</p></div>
                    <div><p class="text-xs text-[#111827]">Nomor Telepon</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.phone || '-' }}</p></div>
                    <div><p class="text-xs text-[#111827]">Kategori</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.category }}</p></div>
                    <div><p class="text-xs text-[#111827]">Tanggal Terdaftar</p><p class="mt-1 text-sm text-[#111827]">{{ selectedTenant.createdAt }}</p></div>
                </div>

                <div class="mt-5">
                    <p class="mb-2 text-xs font-semibold text-[#111827]">Riwayat Aktivitas</p>
                    <div v-for="(activity, index) in selectedTenant.activities" :key="index" class="mb-2 flex gap-3 rounded-lg bg-gray-50 p-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#0b3c6f]"></span>
                        <p class="text-sm text-[#111827]">{{ activity }}</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <button @click="openResetPassword(selectedTenant)" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50">Reset Password</button>
                    <button @click="openEditForm(selectedTenant)" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Edit Tenant</button>
                </div>
            </div>
        </div>

<!-- MODAL DETAIL PENGAJUAN -->
        <div v-if="showApplicationDetail && selectedApplication" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-8 w-full max-w-2xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Detail Pengajuan Tenant</h2>
                        <p class="mt-1 text-xs text-[#111827]">Periksa data calon tenant dan dokumen pendukung.</p>
                    </div>
                    <button @click="closeApplicationDetail" class="text-2xl text-[#111827] hover:text-[#111827]">&times;</button>
                </div>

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
                        <h3 class="mb-3 text-sm font-bold text-[#111827]">Dokumen Pendukung</h3>
                        <div class="space-y-2">
                            <div v-for="document in selectedApplication.documents" :key="document.id" class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 p-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-xs font-bold text-[#111827]">{{ document.type }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-[#111827]">{{ document.name }}</p>
                                        <p class="text-xs text-[#111827]">{{ document.type }}</p>
                                    </div>
                                </div>
                                <button @click="openDocument(document)" class="shrink-0 rounded-md bg-gray-100 px-3 py-2 text-xs font-semibold text-[#111827] hover:bg-gray-200">Lihat</button>
                            </div>
                        </div>
                    </div>

                    <div v-if="selectedApplication.note" class="rounded-lg border border-orange-200 bg-orange-50 p-4">
                        <p class="text-xs font-semibold text-orange-800">Catatan Pemeriksaan Sebelumnya</p>
                        <p class="mt-2 text-sm text-orange-700">{{ selectedApplication.note }}</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-5">
                    <button @click="closeApplicationDetail" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50">Tutup</button>
                    <template v-if="!['disetujui', 'ditolak'].includes(selectedApplication.status)">
                        <button @click="openDecision('revisi')" class="rounded-lg bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700 hover:bg-amber-100">Minta Revisi</button>
                        <button @click="openDecision('ditolak')" class="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-600 hover:bg-red-100">Tolak</button>
                        <button @click="approveApplication" class="rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Setujui Pengajuan</button>
                    </template>
                </div>
            </div>
        </div>

<!-- MODAL LIHAT DOKUMEN -->
        <div v-if="showDocument && selectedDocument" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#111827]">Dokumen Pendukung</h2>
                <div class="mt-5 rounded-lg border border-gray-200 p-4">
                    <p class="text-sm font-semibold text-[#111827]">{{ selectedDocument.name }}</p>
                    <p class="mt-1 text-xs text-[#111827]">{{ selectedDocument.type }}</p>
                    <p class="mt-4 text-xs leading-5 text-[#111827]">Pratinjau berkas tersedia setelah data unggahan dari formulir pendaftaran dihubungkan ke sistem.</p>
                </div>
                <div class="mt-5 flex justify-end">
                    <button @click="showDocument = false" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Tutup</button>
                </div>
            </div>
        </div>

<!-- MODAL KEPUTUSAN PENGAJUAN -->
        <div v-if="showDecision" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#111827]">{{ decisionType === 'revisi' ? 'Minta Perbaikan Berkas' : 'Tolak Pengajuan' }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#111827]">{{ decisionType === 'revisi' ? 'Tuliskan dokumen atau informasi yang perlu diperbaiki oleh calon tenant.' : 'Tuliskan alasan penolakan pengajuan calon tenant.' }}</p>
                <textarea v-model="decisionNote" rows="4" class="mt-4 w-full rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#0b3c6f]" :placeholder="decisionType === 'revisi' ? 'Tuliskan catatan perbaikan...' : 'Tuliskan alasan penolakan...'"></textarea>
                <div class="mt-5 flex justify-end gap-3">
                    <button @click="showDecision = false" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827]">Batal</button>
                    <button @click="saveDecision" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Simpan Keputusan</button>
                </div>
            </div>
        </div>

<!-- MODAL RESET PASSWORD -->
        <div v-if="showReset && selectedTenant" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#111827]">Reset Password Tenant</h2>
                <p class="mt-3 text-sm leading-6 text-[#111827]">Apakah kamu yakin ingin memproses reset password akun <span class="font-semibold text-[#111827]">{{ selectedTenant.name }}</span>?</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button @click="showReset = false" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827]">Batal</button>
                    <button @click="resetPassword" class="rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Ya, Reset</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>