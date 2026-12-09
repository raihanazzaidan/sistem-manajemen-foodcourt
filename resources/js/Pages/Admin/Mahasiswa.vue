
<script setup>
import { computed, ref, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

const search = ref('')
const facultyFilter = ref('Semua')
const programStudyFilter = ref('Semua')
const showDetail = ref(false)
const showTransactionDetail = ref(false)
const showStatusConfirmation = ref(false)
const selectedStudent = ref(null)
const selectedTransaction = ref(null)
const studentTab = ref('profil')
const nextStatus = ref('')
const transactionStatusFilter = ref('Semua')
const dateFrom = ref('')
const dateTo = ref('')

const students = ref([
    {
        id: 1,
        name: 'Aulia Putri',
        nim: '2301001',
        email: 'aulia.2301001@mhs.unesa.ac.id',
        faculty: 'Fakultas Teknik',
        programStudy: 'S1 Teknik Informatika',
        status: 'Aktif',
        registeredAt: '01 Desember 2026',
        activities: [
            { title: 'Akun mahasiswa berhasil dibuat', date: '01 Desember 2026, 09.15 WIB' },
            { title: 'Mahasiswa login ke sistem', date: '08 Desember 2026, 10.20 WIB' },
            { title: 'Mahasiswa melakukan pemesanan', date: '09 Desember 2026, 12.30 WIB' }
        ],
        transactions: [
            {
                id: 1,
                code: 'ORD-2026-001',
                date: '09 Desember 2026',
                dateISO: '2026-12-09',
                time: '12.30 WIB',
                tenant: 'Kedai Nusantara',
                type: 'Dine-in',
                table: '05',
                total: 25000,
                paymentMethod: 'QRIS',
                paymentStatus: 'Lunas',
                paymentReference: 'QRIS-2026-001',
                orderStatus: 'Selesai',
                items: [
                    { name: 'Nasi Ayam Geprek', quantity: 1, price: 20000, addons: [{ name: 'Extra Sambal', price: 0 }] },
                    { name: 'Es Teh', quantity: 1, price: 5000, addons: [] }
                ],
                history: [
                    { status: 'Menunggu Pembayaran', time: '12.30 WIB' },
                    { status: 'Menunggu Konfirmasi', time: '12.32 WIB' },
                    { status: 'Dibayar', time: '12.33 WIB' },
                    { status: 'Diproses', time: '12.35 WIB' },
                    { status: 'Selesai', time: '12.50 WIB' }
                ]
            },
            {
                id: 2,
                code: 'ORD-2026-002',
                date: '08 Desember 2026',
                dateISO: '2026-12-08',
                time: '11.15 WIB',
                tenant: 'Chicken Corner',
                type: 'Takeaway',
                table: '-',
                total: 32000,
                paymentMethod: 'QRIS',
                paymentStatus: 'Lunas',
                paymentReference: 'QRIS-2026-002',
                orderStatus: 'Selesai',
                items: [
                    { name: 'Chicken Rice', quantity: 2, price: 16000, addons: [] }
                ],
                history: [
                    { status: 'Menunggu Pembayaran', time: '11.15 WIB' },
                    { status: 'Menunggu Konfirmasi', time: '11.17 WIB' },
                    { status: 'Dibayar', time: '11.20 WIB' },
                    { status: 'Diproses', time: '11.25 WIB' },
                    { status: 'Siap Diambil', time: '11.40 WIB' },
                    { status: 'Selesai', time: '11.50 WIB' }
                ]
            },
            {
                id: 3,
                code: 'ORD-2026-003',
                date: '07 Desember 2026',
                dateISO: '2026-12-07',
                time: '13.10 WIB',
                tenant: 'Fresh Drink',
                type: 'Dine-in',
                table: '03',
                total: 15000,
                paymentMethod: 'QRIS',
                paymentStatus: 'Menunggu',
                paymentReference: '-',
                orderStatus: 'Menunggu Pembayaran',
                items: [
                    { name: 'Jus Alpukat', quantity: 1, price: 15000, addons: [] }
                ],
                history: [
                    { status: 'Menunggu Pembayaran', time: '13.10 WIB' }
                ]
            }
        ]
    },
    {
        id: 2,
        name: 'Bima Pratama',
        nim: '2301002',
        email: 'bima.2301002@mhs.unesa.ac.id',
        faculty: 'Fakultas Ekonomika dan Bisnis',
        programStudy: 'S1 Manajemen',
        status: 'Suspend',
        registeredAt: '02 Desember 2026',
        activities: [
            { title: 'Akun mahasiswa berhasil dibuat', date: '02 Desember 2026, 08.30 WIB' },
            { title: 'Akun ditangguhkan oleh Admin', date: '08 Desember 2026, 14.00 WIB' }
        ],
        transactions: [
            {
                id: 4,
                code: 'ORD-2026-004',
                date: '08 Desember 2026',
                dateISO: '2026-12-08',
                time: '10.15 WIB',
                tenant: 'Kedai Nusantara',
                type: 'Takeaway',
                table: '-',
                total: 20000,
                paymentMethod: 'QRIS',
                paymentStatus: 'Lunas',
                paymentReference: 'QRIS-2026-004',
                orderStatus: 'Selesai',
                items: [
                    { name: 'Nasi Goreng', quantity: 1, price: 20000, addons: [] }
                ],
                history: [
                    { status: 'Menunggu Pembayaran', time: '10.15 WIB' },
                    { status: 'Dibayar', time: '10.20 WIB' },
                    { status: 'Diproses', time: '10.25 WIB' },
                    { status: 'Siap Diambil', time: '10.35 WIB' },
                    { status: 'Selesai', time: '10.45 WIB' }
                ]
            }
        ]
    },
    {
        id: 3,
        name: 'Citra Maharani',
        nim: '2301003',
        email: 'citra.2301003@mhs.unesa.ac.id',
        faculty: 'Fakultas Ilmu Pendidikan',
        programStudy: 'S1 Pendidikan Matematika',
        status: 'Aktif',
        registeredAt: '03 Desember 2026',
        activities: [
            { title: 'Akun mahasiswa berhasil dibuat', date: '03 Desember 2026, 10.00 WIB' }
        ],
        transactions: []
    },
    {
        id: 4,
        name: 'Dimas Saputra',
        nim: '2301004',
        email: 'dimas.2301004@mhs.unesa.ac.id',
        faculty: 'Fakultas Teknik',
        programStudy: 'S1 Teknik Informatika',
        status: 'Aktif',
        registeredAt: '04 Desember 2026',
        activities: [
            { title: 'Akun mahasiswa berhasil dibuat', date: '04 Desember 2026, 09.30 WIB' }
        ],
        transactions: []
    }
])

const totalStudents = computed(() => students.value.length)
const activeStudents = computed(() => students.value.filter(student => student.status === 'Aktif').length)
const suspendedStudents = computed(() => students.value.filter(student => student.status === 'Suspend').length)

const faculties = computed(() => [...new Set(students.value.map(student => student.faculty))])

const programStudies = computed(() => {
    const availableStudents = facultyFilter.value === 'Semua'
        ? students.value
        : students.value.filter(student => student.faculty === facultyFilter.value)

    return [...new Set(availableStudents.map(student => student.programStudy))]
})

watch(facultyFilter, () => {
    programStudyFilter.value = 'Semua'
})

const filteredStudents = computed(() => {
    return students.value.filter(student => {
        const keyword = search.value.toLowerCase()
        const matchesSearch = student.name.toLowerCase().includes(keyword) || student.nim.toLowerCase().includes(keyword) || student.email.toLowerCase().includes(keyword)
        const matchesFaculty = facultyFilter.value === 'Semua' || student.faculty === facultyFilter.value
        const matchesProgram = programStudyFilter.value === 'Semua' || student.programStudy === programStudyFilter.value

        return matchesSearch && matchesFaculty && matchesProgram
    })
})

const studentTransactions = computed(() => selectedStudent.value?.transactions || [])

const completedTransactions = computed(() => {
    return studentTransactions.value.filter(transaction => transaction.orderStatus === 'Selesai')
})

const pendingTransactions = computed(() => {
    return studentTransactions.value.filter(transaction => transaction.orderStatus !== 'Selesai')
})

const totalSpending = computed(() => {
    return completedTransactions.value.reduce((total, transaction) => total + transaction.total, 0)
})

const filteredTransactions = computed(() => {
    return studentTransactions.value.filter(transaction => {
        const matchesStatus = transactionStatusFilter.value === 'Semua' || transaction.orderStatus === transactionStatusFilter.value
        const matchesFrom = !dateFrom.value || transaction.dateISO >= dateFrom.value
        const matchesTo = !dateTo.value || transaction.dateISO <= dateTo.value

        return matchesStatus && matchesFrom && matchesTo
    })
})

const orderStatuses = [
    'Menunggu Pembayaran',
    'Menunggu Konfirmasi',
    'Dibayar',
    'Diproses',
    'Siap Diambil',
    'Selesai',
    'Tidak Diambil',
    'Kedaluwarsa',
    'Dibatalkan',
    'Ditolak',
    'Menunggu Refund',
    'Direfund'
]

const formatCurrency = value => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0
}).format(value)

const orderStatusClass = status => {
    const classes = {
        'Selesai': 'bg-green-100 text-green-700',
        'Dibayar': 'bg-green-100 text-green-700',
        'Diproses': 'bg-blue-100 text-blue-700',
        'Siap Diambil': 'bg-blue-100 text-blue-700',
        'Menunggu Pembayaran': 'bg-amber-100 text-amber-700',
        'Menunggu Konfirmasi': 'bg-amber-100 text-amber-700',
        'Tidak Diambil': 'bg-red-100 text-red-600',
        'Kedaluwarsa': 'bg-red-100 text-red-600',
        'Dibatalkan': 'bg-red-100 text-red-600',
        'Ditolak': 'bg-red-100 text-red-600',
        'Menunggu Refund': 'bg-orange-100 text-orange-700',
        'Direfund': 'bg-purple-100 text-purple-700'
    }

    return classes[status] || 'bg-gray-100 text-gray-700'
}

const paymentStatusClass = status => ({
    Lunas: 'bg-green-100 text-green-700',
    Menunggu: 'bg-amber-100 text-amber-700',
    Gagal: 'bg-red-100 text-red-600',
    Direfund: 'bg-purple-100 text-purple-700'
}[status] || 'bg-gray-100 text-gray-700')

const resetFilter = () => {
    search.value = ''
    facultyFilter.value = 'Semua'
    programStudyFilter.value = 'Semua'
}

const resetTransactionFilter = () => {
    transactionStatusFilter.value = 'Semua'
    dateFrom.value = ''
    dateTo.value = ''
}

const openDetail = student => {
    selectedStudent.value = student
    studentTab.value = 'profil'
    resetTransactionFilter()
    showDetail.value = true
}

const openTransactionDetail = transaction => {
    selectedTransaction.value = transaction
    showTransactionDetail.value = true
}

const closeTransactionDetail = () => {
    showTransactionDetail.value = false
    selectedTransaction.value = null
}

const openStatusConfirmation = student => {
    selectedStudent.value = student
    nextStatus.value = student.status === 'Aktif' ? 'Suspend' : 'Aktif'
    showStatusConfirmation.value = true
}

const confirmStatusChange = () => {
    if (!selectedStudent.value) return

    selectedStudent.value.status = nextStatus.value
    selectedStudent.value.activities.unshift({
        title: nextStatus.value === 'Suspend' ? 'Akun mahasiswa disuspend oleh Admin' : 'Akun mahasiswa diaktifkan kembali oleh Admin',
        date: new Date().toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' }) + ' WIB'
    })

    showStatusConfirmation.value = false
    selectedStudent.value = null
    nextStatus.value = ''
}
</script>

<template>
    <Head title="Manajemen Mahasiswa" />

    <AdminLayout>
        <div class="space-y-6">

<!-- HEADER HALAMAN -->
            <div>
                <h1 class="text-2xl font-bold text-[#111827]">PENGELOLAAN DATA MAHASISWA</h1>
            </div>

<!-- STATISTIK -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <p class="text-sm text-[#111827]">Total Mahasiswa</p>
                    <p class="mt-2 text-2xl font-bold text-[#111827]">{{ totalStudents }}</p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <p class="text-sm text-[#111827]">Akun Aktif</p>
                    <p class="mt-2 text-2xl font-bold text-green-600">{{ activeStudents }}</p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <p class="text-sm text-[#111827]">Akun Suspend</p>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ suspendedStudents }}</p>
                </div>
            </div>

<!-- DAFTAR MAHASISWA -->
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <div class="mb-5">
                    <h2 class="text-base font-bold text-[#111827]">Daftar Mahasiswa</h2>
                </div>

<!-- PENCARIAN DAN FILTER -->
                <div class="mb-5 grid grid-cols-1 gap-3 lg:grid-cols-3">
                    <input v-model="search" type="text" placeholder="Cari nama, NIM, atau email mahasiswa..." class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f] focus:ring-1 focus:ring-[#0b3c6f]">
                    <select v-model="facultyFilter" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]">
                        <option value="Semua">Semua Fakultas</option>
                        <option v-for="faculty in faculties" :key="faculty" :value="faculty">{{ faculty }}</option>
                    </select>
                    <select v-model="programStudyFilter" class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]">
                        <option value="Semua">Semua Program Studi</option>
                        <option v-for="program in programStudies" :key="program" :value="program">{{ program }}</option>
                    </select>
                </div>

                <div class="mb-5 flex justify-end">
                    <button @click="resetFilter" class="text-sm font-semibold text-[#0b3c6f] hover:underline">Reset Filter</button>
                </div>

<!-- TABEL MAHASISWA DESKTOP -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 bg-gray-50 text-[#111827]">
                            <tr>
                                <th class="px-4 py-4 font-semibold">Mahasiswa</th>
                                <th class="px-4 py-4 font-semibold">NIM</th>
                                <th class="px-4 py-4 font-semibold">Fakultas</th>
                                <th class="px-4 py-4 font-semibold">Program Studi</th>
                                <th class="px-4 py-4 font-semibold">Status</th>
                                <th class="px-4 py-4 text-center font-semibold">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="student in filteredStudents" :key="student.id" class="border-b border-gray-100 transition hover:bg-gray-50">
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-[#111827]">{{ student.name }}</p>
                                    <p class="mt-1 text-xs text-[#111827]">{{ student.email }}</p>
                                </td>
                                <td class="px-4 py-4 text-[#111827]">{{ student.nim }}</td>
                                <td class="px-4 py-4 text-[#111827]">{{ student.faculty }}</td>
                                <td class="px-4 py-4 text-[#111827]">{{ student.programStudy }}</td>
                                <td class="px-4 py-4">
                                    <span :class="student.status === 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'" class="rounded-full px-3 py-1 text-xs font-semibold">{{ student.status }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <button @click="openDetail(student)" class="rounded-md bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">Detail</button>
                                        <button @click="openStatusConfirmation(student)" :class="student.status === 'Aktif' ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100'" class="rounded-md px-3 py-2 text-xs font-semibold">{{ student.status === 'Aktif' ? 'Suspend' : 'Aktifkan' }}</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredStudents.length === 0">
                                <td colspan="6" class="px-4 py-10 text-center text-[#111827]">Data mahasiswa tidak ditemukan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

<!-- KARTU MAHASISWA MOBILE -->
                <div class="space-y-4 md:hidden">
                    <div v-for="student in filteredStudents" :key="student.id" class="rounded-lg border border-gray-200 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-[#111827]">{{ student.name }}</h3>
                                <p class="mt-1 text-xs text-[#111827]">{{ student.nim }}</p>
                            </div>
                            <span :class="student.status === 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'" class="rounded-full px-3 py-1 text-xs font-semibold">{{ student.status }}</span>
                        </div>
                        <div class="mt-3 space-y-1 text-sm text-[#111827]">
                            <p>{{ student.email }}</p>
                            <p>{{ student.faculty }}</p>
                            <p>{{ student.programStudy }}</p>
                        </div>
                        <div class="mt-4 flex gap-2">
                            <button @click="openDetail(student)" class="flex-1 rounded-md bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700">Detail</button>
                            <button @click="openStatusConfirmation(student)" :class="student.status === 'Aktif' ? 'bg-red-50 text-red-600' : 'bg-green-50 text-green-700'" class="flex-1 rounded-md px-3 py-2 text-xs font-semibold">{{ student.status === 'Aktif' ? 'Suspend' : 'Aktifkan' }}</button>
                        </div>
                    </div>
                    <p v-if="filteredStudents.length === 0" class="py-8 text-center text-sm text-[#111827]">Data mahasiswa tidak ditemukan.</p>
                </div>
            </div>
        </div>

<!-- MODAL DETAIL MAHASISWA -->
        <div v-if="showDetail && selectedStudent" class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-8 w-full max-w-5xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Detail Mahasiswa</h2>
                        <p class="mt-1 text-xs text-[#111827]">Informasi identitas dan transaksi mahasiswa.</p>
                    </div>
                    <button @click="showDetail = false" class="text-2xl text-[#111827] hover:text-gray-500">&times;</button>
                </div>

                <div class="mb-5 flex flex-col gap-4 rounded-xl border border-gray-200 p-4 sm:flex-row sm:items-center">
                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-[#0b3c6f] text-lg font-bold text-white">
                        {{ selectedStudent.name.split(' ').map(word => word[0]).slice(0, 2).join('').toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-bold text-[#111827]">{{ selectedStudent.name }}</h3>
                        <p class="mt-1 text-sm text-[#111827]">{{ selectedStudent.nim }} · {{ selectedStudent.programStudy }}</p>
                        <p class="mt-1 break-all text-xs text-[#111827]">{{ selectedStudent.email }}</p>
                    </div>
                    <span :class="selectedStudent.status === 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'" class="w-fit rounded-full px-3 py-1 text-xs font-semibold">{{ selectedStudent.status }}</span>
                </div>

                <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="text-sm text-[#111827]">Total Pesanan</p>
                        <p class="mt-2 text-2xl font-bold text-[#111827]">{{ studentTransactions.length }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="text-sm text-[#111827]">Pesanan Selesai</p>
                        <p class="mt-2 text-2xl font-bold text-green-600">{{ completedTransactions.length }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="text-sm text-[#111827]">Belum Selesai</p>
                        <p class="mt-2 text-2xl font-bold text-amber-600">{{ pendingTransactions.length }}</p>
                    </div>
                </div>

<!-- TAB DETAIL MAHASISWA -->
                <div class="border-b border-gray-200">
                    <div class="flex gap-6">
                        <button @click="studentTab = 'profil'" class="relative pb-3 text-sm font-semibold" :class="studentTab === 'profil' ? 'text-[#0b3c6f]' : 'text-[#111827]'">
                            Informasi Mahasiswa
                            <span v-if="studentTab === 'profil'" class="absolute bottom-0 left-0 h-[3px] w-full rounded-full bg-[#0b3c6f]"></span>
                        </button>
                        <button @click="studentTab = 'transaksi'" class="relative pb-3 text-sm font-semibold" :class="studentTab === 'transaksi' ? 'text-[#0b3c6f]' : 'text-[#111827]'">
                            Riwayat Transaksi
                            <span class="ml-1 rounded-full bg-[#e5e7eb] px-2 py-0.5 text-xs text-[#111827]">{{ studentTransactions.length }}</span>
                            <span v-if="studentTab === 'transaksi'" class="absolute bottom-0 left-0 h-[3px] w-full rounded-full bg-[#0b3c6f]"></span>
                        </button>
                    </div>
                </div>

<!-- TAB INFORMASI MAHASISWA -->
                <div v-if="studentTab === 'profil'" class="space-y-5 pt-5">
                    <div class="grid grid-cols-1 gap-4 rounded-lg border border-gray-200 p-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-[#111827]">Nama Lengkap</p>
                            <p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedStudent.name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#111827]">NIM</p>
                            <p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedStudent.nim }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#111827]">Email Kampus</p>
                            <p class="mt-1 break-all text-sm text-[#111827]">{{ selectedStudent.email }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#111827]">Fakultas</p>
                            <p class="mt-1 text-sm text-[#111827]">{{ selectedStudent.faculty }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#111827]">Program Studi</p>
                            <p class="mt-1 text-sm text-[#111827]">{{ selectedStudent.programStudy }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#111827]">Tanggal Registrasi</p>
                            <p class="mt-1 text-sm text-[#111827]">{{ selectedStudent.registeredAt }}</p>
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-3 text-sm font-bold text-[#111827]">Riwayat Aktivitas Mahasiswa</h3>
                        <div v-for="(activity, index) in selectedStudent.activities" :key="index" class="mb-2 flex gap-3 rounded-lg bg-gray-50 p-3">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#0b3c6f]"></span>
                            <div>
                                <p class="text-sm font-semibold text-[#111827]">{{ activity.title }}</p>
                                <p class="mt-1 text-xs text-[#111827]">{{ activity.date }}</p>
                            </div>
                        </div>
                    </div>
                </div>

<!-- TAB RIWAYAT TRANSAKSI -->
                <div v-else class="space-y-5 pt-5">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-lg border border-gray-200 p-4">
                            <p class="text-sm text-[#111827]">Total Belanja Pesanan Selesai</p>
                            <p class="mt-2 text-xl font-bold text-[#111827]">{{ formatCurrency(totalSpending) }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-200 p-4">
                            <p class="text-sm text-[#111827]">Rata-rata Pesanan Selesai</p>
                            <p class="mt-2 text-xl font-bold text-[#111827]">{{ formatCurrency(completedTransactions.length ? totalSpending / completedTransactions.length : 0) }}</p>
                        </div>
                    </div>

<!-- FILTER TRANSAKSI -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <select v-model="transactionStatusFilter" class="rounded-lg border border-gray-300 px-3 py-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]">
                            <option value="Semua">Semua Status</option>
                            <option v-for="status in orderStatuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                        <input v-model="dateFrom" type="date" class="rounded-lg border border-gray-300 px-3 py-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]">
                        <input v-model="dateTo" type="date" class="rounded-lg border border-gray-300 px-3 py-3 text-sm text-[#111827] outline-none focus:border-[#0b3c6f]">
                        <button @click="resetTransactionFilter" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50">Reset Filter</button>
                    </div>

<!-- TABEL TRANSAKSI DESKTOP -->
                    <div class="hidden overflow-x-auto rounded-lg border border-gray-200 md:block">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-[#111827]">
                                <tr>
                                    <th class="px-4 py-4 font-semibold">Kode Pesanan</th>
                                    <th class="px-4 py-4 font-semibold">Tenant</th>
                                    <th class="px-4 py-4 font-semibold">Tanggal</th>
                                    <th class="px-4 py-4 font-semibold">Total</th>
                                    <th class="px-4 py-4 font-semibold">Pembayaran</th>
                                    <th class="px-4 py-4 font-semibold">Status Pesanan</th>
                                    <th class="px-4 py-4 text-center font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="transaction in filteredTransactions" :key="transaction.id" class="border-t border-gray-100 hover:bg-gray-50">
                                    <td class="px-4 py-4 font-semibold text-[#111827]">{{ transaction.code }}</td>
                                    <td class="px-4 py-4 text-[#111827]">{{ transaction.tenant }}</td>
                                    <td class="px-4 py-4 text-[#111827]">{{ transaction.date }}</td>
                                    <td class="px-4 py-4 font-semibold text-[#111827]">{{ formatCurrency(transaction.total) }}</td>
                                    <td class="px-4 py-4">
                                        <span :class="paymentStatusClass(transaction.paymentStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ transaction.paymentStatus }}</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span :class="orderStatusClass(transaction.orderStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ transaction.orderStatus }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <button @click="openTransactionDetail(transaction)" class="rounded-md bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">Detail</button>
                                    </td>
                                </tr>
                                <tr v-if="filteredTransactions.length === 0">
                                    <td colspan="7" class="px-4 py-10 text-center text-[#111827]">Tidak ada transaksi yang ditemukan.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

<!-- KARTU TRANSAKSI MOBILE -->
                    <div class="space-y-3 md:hidden">
                        <div v-for="transaction in filteredTransactions" :key="transaction.id" class="rounded-lg border border-gray-200 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-[#111827]">{{ transaction.code }}</p>
                                    <p class="mt-1 text-xs text-[#111827]">{{ transaction.tenant }}</p>
                                    <p class="mt-1 text-xs text-[#111827]">{{ transaction.date }} · {{ transaction.time }}</p>
                                </div>
                                <span :class="orderStatusClass(transaction.orderStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ transaction.orderStatus }}</span>
                            </div>
                            <div class="mt-3 flex items-center justify-between">
                                <p class="font-bold text-[#111827]">{{ formatCurrency(transaction.total) }}</p>
                                <span :class="paymentStatusClass(transaction.paymentStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ transaction.paymentStatus }}</span>
                            </div>
                            <button @click="openTransactionDetail(transaction)" class="mt-3 w-full rounded-lg bg-[#0b3c6f] px-4 py-2 text-sm font-semibold text-white hover:bg-[#164d80]">Lihat Detail Transaksi</button>
                        </div>
                        <p v-if="filteredTransactions.length === 0" class="py-8 text-center text-sm text-[#111827]">Tidak ada transaksi yang ditemukan.</p>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-3 border-t border-gray-100 pt-5">
                    <button @click="showDetail = false" class="rounded-lg border border-gray-300 px-5 py-3 text-sm font-semibold text-[#111827] hover:bg-gray-50">Tutup</button>
                    <button @click="openStatusConfirmation(selectedStudent)" :class="selectedStudent.status === 'Aktif' ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'" class="rounded-lg px-5 py-3 text-sm font-semibold text-white">{{ selectedStudent.status === 'Aktif' ? 'Suspend Akun' : 'Aktifkan Akun' }}</button>
                </div>
            </div>
        </div>

<!-- MODAL DETAIL TRANSAKSI -->
        <div v-if="showTransactionDetail && selectedTransaction" class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-black/50 p-4">
            <div class="my-8 w-full max-w-3xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-6 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-[#111827]">Detail Transaksi</h2>
                        <p class="mt-1 text-xs text-[#111827]">{{ selectedTransaction.code }}</p>
                    </div>
                    <button @click="closeTransactionDetail" class="text-2xl text-[#111827] hover:text-gray-500">&times;</button>
                </div>

                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-gray-50 p-4">
                    <div>
                        <p class="text-xs text-[#111827]">Tanggal Pemesanan</p>
                        <p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedTransaction.date }} · {{ selectedTransaction.time }}</p>
                    </div>
                    <span :class="orderStatusClass(selectedTransaction.orderStatus)" class="rounded-full px-3 py-1 text-xs font-semibold">{{ selectedTransaction.orderStatus }}</span>
                </div>

                <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="mb-3 text-sm font-bold text-[#111827]">Informasi Mahasiswa</p>
                        <p class="text-sm font-semibold text-[#111827]">{{ selectedStudent.name }}</p>
                        <p class="mt-1 text-xs text-[#111827]">{{ selectedStudent.nim }}</p>
                        <p class="mt-1 break-all text-xs text-[#111827]">{{ selectedStudent.email }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-4">
                        <p class="mb-3 text-sm font-bold text-[#111827]">Informasi Pemesanan</p>
                        <p class="text-sm text-[#111827]">Tenant: <span class="font-semibold">{{ selectedTransaction.tenant }}</span></p>
                        <p class="mt-1 text-sm text-[#111827]">Jenis: {{ selectedTransaction.type }}</p>
                        <p class="mt-1 text-sm text-[#111827]">Nomor Meja: {{ selectedTransaction.table }}</p>
                    </div>
                </div>

<!-- RINCIAN MENU -->
                <div class="mb-5">
                    <h3 class="mb-3 text-sm font-bold text-[#111827]">Rincian Menu</h3>
                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-[#111827]">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Menu</th>
                                    <th class="px-4 py-3 text-center font-semibold">Jumlah</th>
                                    <th class="px-4 py-3 text-right font-semibold">Harga</th>
                                    <th class="px-4 py-3 text-right font-semibold">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-for="(item, index) in selectedTransaction.items" :key="index">
                                    <tr class="border-t border-gray-100">
                                        <td class="px-4 py-3 font-medium text-[#111827]">{{ item.name }}</td>
                                        <td class="px-4 py-3 text-center text-[#111827]">{{ item.quantity }}</td>
                                        <td class="px-4 py-3 text-right text-[#111827]">{{ formatCurrency(item.price) }}</td>
                                        <td class="px-4 py-3 text-right font-semibold text-[#111827]">{{ formatCurrency(item.price * item.quantity) }}</td>
                                    </tr>
                                    <tr v-for="(addon, addonIndex) in item.addons" :key="`${index}-${addonIndex}`" class="border-t border-gray-100 bg-gray-50">
                                        <td colspan="3" class="px-4 py-2 text-xs text-[#111827]">Add-on: {{ addon.name }}</td>
                                        <td class="px-4 py-2 text-right text-xs text-[#111827]">{{ formatCurrency(addon.price) }}</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <div class="w-full max-w-xs rounded-lg bg-gray-50 p-4">
                            <div class="flex justify-between gap-3">
                                <span class="text-sm text-[#111827]">Total Pembayaran</span>
                                <span class="text-lg font-bold text-[#111827]">{{ formatCurrency(selectedTransaction.total) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

<!-- INFORMASI PEMBAYARAN -->
                <div class="mb-5 rounded-lg border border-gray-200 p-4">
                    <h3 class="mb-3 text-sm font-bold text-[#111827]">Informasi Pembayaran</h3>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-[#111827]">Metode Pembayaran</p>
                            <p class="mt-1 text-sm font-semibold text-[#111827]">{{ selectedTransaction.paymentMethod }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#111827]">Status Pembayaran</p>
                            <span :class="paymentStatusClass(selectedTransaction.paymentStatus)" class="mt-1 inline-block rounded-full px-3 py-1 text-xs font-semibold">{{ selectedTransaction.paymentStatus }}</span>
                        </div>
                        <div>
                            <p class="text-xs text-[#111827]">Nomor Referensi</p>
                            <p class="mt-1 text-sm text-[#111827]">{{ selectedTransaction.paymentReference }}</p>
                        </div>
                    </div>
                </div>

<!-- RIWAYAT STATUS TRANSAKSI -->
                <div>
                    <h3 class="mb-4 text-sm font-bold text-[#111827]">Riwayat Status Pesanan</h3>
                    <div class="space-y-3">
                        <div v-for="(history, index) in selectedTransaction.history" :key="index" class="flex gap-3">
                            <div class="flex flex-col items-center">
                                <span class="mt-1 h-3 w-3 rounded-full" :class="index === selectedTransaction.history.length - 1 ? 'bg-[#16A34A]' : 'bg-[#0b3c6f]'"></span>
                                <span v-if="index !== selectedTransaction.history.length - 1" class="mt-1 min-h-6 w-px bg-gray-300"></span>
                            </div>
                            <div class="pb-3">
                                <p class="text-sm font-semibold text-[#111827]">{{ history.status }}</p>
                                <p class="mt-1 text-xs text-[#111827]">{{ history.time }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end border-t border-gray-100 pt-5">
                    <button @click="closeTransactionDetail" class="rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white hover:bg-[#164d80]">Tutup Detail</button>
                </div>
            </div>
        </div>

<!-- MODAL KONFIRMASI STATUS AKUN -->
        <div v-if="showStatusConfirmation && selectedStudent" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#111827]">{{ nextStatus === 'Suspend' ? 'Suspend Akun Mahasiswa' : 'Aktifkan Akun Mahasiswa' }}</h2>
                <p class="mt-3 text-sm leading-6 text-[#111827]">
                    {{ nextStatus === 'Suspend' ? 'Apakah kamu yakin ingin menangguhkan akses akun mahasiswa' : 'Apakah kamu yakin ingin mengaktifkan kembali akun mahasiswa' }}
                    <span class="font-semibold">{{ selectedStudent.name }}</span>?
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button @click="showStatusConfirmation = false" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold text-[#111827]">Batal</button>
                    <button @click="confirmStatusChange" :class="nextStatus === 'Suspend' ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'" class="rounded-lg px-5 py-3 text-sm font-semibold text-white">{{ nextStatus === 'Suspend' ? 'Ya, Suspend' : 'Ya, Aktifkan' }}</button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
