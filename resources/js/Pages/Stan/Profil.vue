<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import StanLayout from '../../Layouts/StanLayout.vue'
import SelectMenu from '../../Components/Stan/SelectMenu.vue'
import { imageUrl, localDate, stanRequest } from '../../Utils/stan'

defineOptions({ layout: StanLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const page = usePage()
const user = computed(() => page.props.auth?.user || {})
const stan = ref(props.stan ? { ...props.stan } : null)
const activeTab = ref('profil')
const savingProfile = ref(false)
const savingBank = ref(false)
const savingOps = ref(false)
const loadingOps = ref(false)
const securityOpen = ref(false)
const savingPassword = ref(false)
const passwordError = ref('')
const passwordSuccess = ref('')
const passwordForm = ref({
    current_password: '',
    password: '',
    password_confirmation: '',
})
const errorMessage = ref('')
const successMessage = ref('')
const selectedLogo = ref(null)
const fileInput = ref(null)
const previewUrl = ref('')
const ops = ref(defaultOperations())
const specialForm = ref(defaultSpecialSchedule())
const showSpecialForm = ref(false)

function defaultOperations() {
    const days = [
        ['sen', 'Senin'], ['sel', 'Selasa'], ['rab', 'Rabu'], ['kam', 'Kamis'],
        ['jum', 'Jumat'], ['sab', 'Sabtu'], ['min', 'Minggu'],
    ]
    return {
        is_open: true,
        jam_operasional: days.map(([hari, label], index) => ({
            hari, label, aktif: index < 6, buka_24_jam: false, jam_buka: '07:00', jam_tutup: '17:00',
        })),
        jadwal_khusus: [],
        estimasi_siap: '10-15 mnt',
        layanan_takeaway: true,
        layanan_dinein: true,
        suara_notif: true,
        catatan_pembeli: '',
    }
}

function defaultSpecialSchedule() {
    const today = localDate()
    return { judul: '', tanggal_mulai: today, tanggal_selesai: today, jenis: 'tutup', jam_buka: '08:00', jam_tutup: '17:00' }
}

const form = ref({
    nama_stan: props.stan?.nama_stan || '',
    deskripsi: props.stan?.deskripsi || '',
    kategori: props.stan?.kategori || 'makanan berat',
    phone: props.stan?.phone || '',
    alamat: props.stan?.alamat || '',
})
const bankForm = ref({
    bank_name: props.stan?.bank_name || '',
    bank_account_name: props.stan?.bank_account_name || '',
    bank_account_number: props.stan?.bank_account_number || '',
})

const tabs = [
    { id: 'profil', label: 'Profil Outlet', icon: 'store' },
    { id: 'rekening', label: 'Rekening', icon: 'wallet' },
    { id: 'operasional', label: 'Jam Operasional', icon: 'clock' },
    { id: 'layanan', label: 'Layanan', icon: 'utensils' },
    { id: 'notifikasi', label: 'Notifikasi', icon: 'bell' },
    { id: 'akun', label: 'Akun Pengelola', icon: 'user' },
]

const categories = [
    { label: 'Makanan Berat', value: 'makanan berat' },
    { label: 'Makanan Ringan', value: 'makanan ringan' },
    { label: 'Minuman', value: 'minuman' },
]
const prepOptions = [
    { label: '5–10 menit', value: '5-10 mnt' },
    { label: '10–15 menit', value: '10-15 mnt' },
    { label: '15–20 menit', value: '15-20 mnt' },
    { label: '20–30 menit', value: '20-30 mnt' },
]
const bankStatus = computed(() => stan.value?.bank_account_status || 'belum_diisi')
const bankStatusLabel = computed(() => ({
    belum_diisi: 'Belum diisi', menunggu: 'Menunggu verifikasi', terverifikasi: 'Terverifikasi', revisi: 'Perlu diperbaiki',
}[bankStatus.value] || 'Belum diisi'))
const openDaysCount = computed(() => ops.value.jam_operasional.filter(day => day.aktif).length)
const specialScheduleCount = computed(() => ops.value.jadwal_khusus.length)
const isProfileComplete = computed(() => Boolean(form.value.nama_stan.trim() && form.value.phone.trim() && form.value.alamat.trim()))

watch(selectedLogo, file => {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
    previewUrl.value = file ? URL.createObjectURL(file) : ''
})
onBeforeUnmount(() => { if (previewUrl.value) URL.revokeObjectURL(previewUrl.value) })

function applyStan(updated) {
    if (!updated) return
    stan.value = updated
    form.value.nama_stan = updated.nama_stan || ''
    form.value.deskripsi = updated.deskripsi || ''
    form.value.kategori = updated.kategori || 'makanan berat'
    form.value.phone = updated.phone || ''
    form.value.alamat = updated.alamat || ''
    bankForm.value.bank_name = updated.bank_name || ''
    bankForm.value.bank_account_name = updated.bank_account_name || ''
    bankForm.value.bank_account_number = updated.bank_account_number || ''
}

async function loadOperations() {
    if (!stan.value?.id) return
    loadingOps.value = true
    try {
        const payload = await stanRequest('/api/penjual/operasional')
        const saved = payload.data?.pengaturan || {}
        const defaults = defaultOperations()
        ops.value = {
            ...defaults,
            ...saved,
            jam_operasional: Array.isArray(saved.jam_operasional) && saved.jam_operasional.length === 7
                ? saved.jam_operasional.map((day, index) => ({ ...defaults.jam_operasional[index], ...day }))
                : defaults.jam_operasional,
            jadwal_khusus: Array.isArray(saved.jadwal_khusus) ? saved.jadwal_khusus : [],
        }
        if (payload.data?.stan) stan.value = payload.data.stan
    } catch (error) {
        errorMessage.value = error.message || 'Pengaturan operasional gagal dimuat.'
    } finally {
        loadingOps.value = false
    }
}

function onLogoChange(event) {
    const file = event.target.files?.[0]
    if (!file) return

    errorMessage.value = ''
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        errorMessage.value = 'Gunakan foto logo JPG, PNG, atau WEBP.'
        event.target.value = ''
        selectedLogo.value = null
        return
    }
    if (file.size > 2 * 1024 * 1024) {
        errorMessage.value = 'Ukuran logo maksimal 2 MB.'
        event.target.value = ''
        selectedLogo.value = null
        return
    }
    selectedLogo.value = file
}

function clearSelectedLogo() {
    selectedLogo.value = null
    if (fileInput.value) fileInput.value.value = ''
}

async function saveProfile() {
    errorMessage.value = ''
    successMessage.value = ''
    if (!stan.value?.id) { errorMessage.value = 'Data stan belum tersedia.'; return }
    if (!form.value.nama_stan.trim()) { errorMessage.value = 'Nama outlet wajib diisi.'; return }
    if (selectedLogo.value && !['image/jpeg', 'image/png', 'image/webp'].includes(selectedLogo.value.type)) { errorMessage.value = 'Gunakan foto logo JPG, PNG, atau WEBP.'; return }
    if (selectedLogo.value && selectedLogo.value.size > 2 * 1024 * 1024) { errorMessage.value = 'Ukuran logo maksimal 2 MB.'; return }

    savingProfile.value = true
    try {
        const body = new FormData()
        body.append('_method', 'PUT')
        body.append('nama_stan', form.value.nama_stan.trim())
        body.append('deskripsi', form.value.deskripsi.trim())
        body.append('kategori', form.value.kategori)
        body.append('phone', form.value.phone.trim())
        body.append('alamat', form.value.alamat.trim())
        if (selectedLogo.value) body.append('logo', selectedLogo.value)
        const payload = await stanRequest(`/api/stan/${stan.value.id}`, { method: 'POST', body })
        applyStan(payload.data)
        clearSelectedLogo()
        router.reload({ only: ['auth', 'stan'] })
        successMessage.value = payload.message || 'Profil outlet berhasil diperbarui.'
    } catch (error) {
        errorMessage.value = error.message || 'Profil outlet gagal disimpan.'
    } finally {
        savingProfile.value = false
    }
}

async function saveBank() {
    errorMessage.value = ''
    successMessage.value = ''
    if (!stan.value?.id) { errorMessage.value = 'Data stan belum tersedia.'; return }
    const values = Object.values(bankForm.value).map(value => String(value || '').trim())
    if (values.some(Boolean) && values.some(value => !value)) {
        errorMessage.value = 'Lengkapi nama bank, nama pemilik, dan nomor rekening.'
        return
    }
    if (!values.some(Boolean)) {
        errorMessage.value = 'Isi seluruh data rekening sebelum menyimpan.'
        return
    }

    savingBank.value = true
    try {
        const payload = await stanRequest(`/api/stan/${stan.value.id}`, {
            method: 'PUT',
            body: {
                bank_name: values[0],
                bank_account_name: values[1],
                bank_account_number: values[2],
            },
        })
        applyStan(payload.data)
        router.reload({ only: ['auth', 'stan'] })
        successMessage.value = payload.message || 'Rekening dikirim untuk verifikasi administrator.'
    } catch (error) {
        errorMessage.value = error.message || 'Rekening gagal disimpan.'
    } finally {
        savingBank.value = false
    }
}

async function saveOperations() {
    errorMessage.value = ''
    successMessage.value = ''
    if (!ops.value.layanan_takeaway && !ops.value.layanan_dinein) {
        errorMessage.value = 'Aktifkan setidaknya satu jenis layanan.'
        activeTab.value = 'layanan'
        return
    }
    if (!ops.value.jam_operasional.some(day => day.aktif) && !ops.value.jadwal_khusus.length) {
        errorMessage.value = 'Pilih minimal satu hari operasional atau tambahkan jadwal khusus.'
        activeTab.value = 'operasional'
        return
    }
    savingOps.value = true
    try {
        const payload = await stanRequest('/api/penjual/operasional', { method: 'PUT', body: ops.value })
        ops.value = { ...ops.value, ...(payload.data?.pengaturan || {}) }
        successMessage.value = payload.message || 'Pengaturan operasional berhasil disimpan.'
    } catch (error) {
        errorMessage.value = error.message || 'Pengaturan operasional gagal disimpan.'
    } finally {
        savingOps.value = false
    }
}

async function toggleOutletOpen() {
    const previous = ops.value.is_open
    ops.value.is_open = !previous
    await saveOperations()
    if (errorMessage.value) ops.value.is_open = previous
}

function addSpecialSchedule() {
    errorMessage.value = ''
    if (ops.value.jadwal_khusus.length >= 10) {
        errorMessage.value = 'Maksimal 10 jadwal khusus dapat dibuat.'
        return
    }
    if (!specialForm.value.judul.trim() || !specialForm.value.tanggal_mulai || !specialForm.value.tanggal_selesai) {
        errorMessage.value = 'Isi nama jadwal dan rentang tanggal terlebih dahulu.'
        return
    }
    if (specialForm.value.tanggal_selesai < specialForm.value.tanggal_mulai) {
        errorMessage.value = 'Tanggal selesai tidak boleh sebelum tanggal mulai.'
        return
    }
    if (specialForm.value.jenis === 'jam_khusus' && (!specialForm.value.jam_buka || !specialForm.value.jam_tutup || specialForm.value.jam_buka === specialForm.value.jam_tutup)) {
        errorMessage.value = 'Jadwal dengan jam khusus harus memiliki jam buka dan tutup yang berbeda.'
        return
    }
    ops.value.jadwal_khusus.push({ ...specialForm.value })
    specialForm.value = defaultSpecialSchedule()
    showSpecialForm.value = false
}

function removeSpecialSchedule(index) {
    ops.value.jadwal_khusus.splice(index, 1)
}

async function savePassword() {
    if (savingPassword.value) return
    passwordError.value = ''
    passwordSuccess.value = ''

    if (!passwordForm.value.current_password || !passwordForm.value.password) {
        passwordError.value = 'Lengkapi kata sandi saat ini dan kata sandi baru.'
        return
    }
    if (passwordForm.value.password.length < 8) {
        passwordError.value = 'Kata sandi baru minimal 8 karakter.'
        return
    }
    if (passwordForm.value.password !== passwordForm.value.password_confirmation) {
        passwordError.value = 'Konfirmasi kata sandi baru tidak cocok.'
        return
    }

    savingPassword.value = true
    try {
        const payload = await stanRequest('/api/penjual/password', {
            method: 'PUT',
            body: { ...passwordForm.value },
        })
        passwordSuccess.value = payload.message || 'Kata sandi akun berhasil diperbarui.'
        passwordForm.value = { current_password: '', password: '', password_confirmation: '' }
    } catch (error) {
        passwordError.value = error.message || 'Gagal memperbarui kata sandi.'
    } finally {
        savingPassword.value = false
    }
}

function testNotificationSound() {
    try {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext
        if (!AudioContextClass) return
        const context = new AudioContextClass()
        const start = context.currentTime
        ;[880, 1174.66].forEach((frequency, index) => {
            const oscillator = context.createOscillator()
            const gain = context.createGain()
            const at = start + index * 0.14
            oscillator.type = 'sine'
            oscillator.frequency.setValueAtTime(frequency, at)
            gain.gain.setValueAtTime(0.075, at)
            gain.gain.exponentialRampToValueAtTime(0.001, at + 0.27)
            oscillator.connect(gain)
            gain.connect(context.destination)
            oscillator.start(at)
            oscillator.stop(at + 0.27)
        })
    } catch {
        errorMessage.value = 'Browser tidak dapat memutar suara uji.'
    }
}

onMounted(loadOperations)
</script>

<template>
    <Head title="Pengaturan Toko" />

    <div class="w-full min-w-0 space-y-4 sm:space-y-6">
        <header class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-[#111827] sm:text-2xl">Pengaturan Toko</h2>
                <p class="mt-1 text-xs text-[#64748b] sm:text-sm">Kelola informasi outlet, rekening, jam buka, layanan, dan notifikasi.</p>
            </div>
            <span class="text-[11px] text-[#94a3b8]">Pengaturan tersimpan pada akun outlet</span>
        </header>

        <div v-if="successMessage" role="status" class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800 sm:text-sm"><span>{{ successMessage }}</span><button type="button" class="shrink-0 font-bold" aria-label="Tutup pesan" @click="successMessage = ''">×</button></div>
        <div v-if="errorMessage" role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 sm:text-sm">{{ errorMessage }}</div>
        <div v-if="!stan" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 sm:text-sm">Akun ini belum memiliki outlet yang terhubung. Hubungi administrator.</div>

        <!-- OUTLET OVERVIEW, INSPIRED BY GOFOOD MERCHANT OUTLET PROFILE -->
        <section class="rounded-2xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-[#edf3fa] sm:h-16 sm:w-16">
                        <img v-if="previewUrl || stan?.logo" :src="previewUrl || imageUrl(stan.logo)" :alt="form.nama_stan" class="h-full w-full object-cover">
                        <div v-else class="flex h-full items-center justify-center text-xl font-bold text-[#0b3c6f]">{{ (form.nama_stan || 'S').slice(0, 1).toUpperCase() }}</div>
                    </div>
                    <div class="min-w-0">
                        <h3 class="break-words text-base font-bold text-[#111827] sm:text-lg">{{ form.nama_stan || 'Nama outlet' }}</h3>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-semibold" :class="stan?.status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"><span class="h-1.5 w-1.5 rounded-full" :class="stan?.status === 'aktif' ? 'bg-emerald-500' : 'bg-amber-500'"></span>{{ stan?.status === 'aktif' ? 'Outlet aktif' : 'Menunggu aktivasi admin' }}</span>
                            <span class="text-[11px] text-[#64748b]">{{ openDaysCount }} hari operasional · {{ specialScheduleCount }} jadwal khusus</span>
                        </div>
                        <p class="mt-1 text-xs text-[#64748b]">{{ ops.is_open ? 'Sedang menerima pesanan' : 'Pesanan sedang dijeda' }}</p>
                    </div>
                </div>
                <div class="flex w-full items-center justify-between gap-3 rounded-xl bg-[#f5f7fa] px-4 py-3 sm:w-auto sm:min-w-[220px]">
                    <div><p class="text-sm font-bold text-[#111827]">{{ ops.is_open ? 'Outlet buka' : 'Outlet tutup' }}</p><p class="mt-0.5 text-[11px] text-[#64748b]">{{ ops.is_open ? 'Menerima pesanan baru' : 'Tidak menerima pesanan baru' }}</p></div>
                    <button type="button" role="switch" :aria-checked="ops.is_open" :disabled="savingOps || !stan" class="relative h-7 w-12 shrink-0 rounded-full transition-colors disabled:opacity-50" :class="ops.is_open ? 'bg-emerald-600' : 'bg-slate-300'" @click="toggleOutletOpen"><span class="absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow transition-transform" :class="ops.is_open ? 'translate-x-5' : 'translate-x-0'"></span></button>
                </div>
            </div>
        </section>

        <!-- TAB GRID ON MOBILE, HORIZONTAL ON DESKTOP -->
        <nav aria-label="Bagian pengaturan outlet" class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
            <button v-for="tab in tabs" :key="tab.id" type="button" class="flex min-h-10 min-w-0 items-center justify-center gap-2 rounded-lg border px-3 text-xs font-semibold transition sm:min-h-10 sm:px-4 sm:text-sm" :class="activeTab === tab.id ? 'border-[#0b3c6f] bg-[#0b3c6f] text-white shadow-sm' : 'border-[#dce4ee] bg-white text-[#475569] hover:bg-[#f8fafc]'" @click="activeTab = tab.id"><span class="truncate">{{ tab.label }}</span></button>
        </nav>

        <!-- PROFILE -->
        <section v-if="activeTab === 'profil'" class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <form class="space-y-5" @submit.prevent="saveProfile">
                <div class="flex flex-col gap-3 border-b border-[#edf1f6] pb-4 sm:flex-row sm:items-start sm:justify-between">
                    <div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Informasi outlet</h3><p class="mt-1 text-xs text-[#64748b] sm:text-sm">Informasi dasar yang membantu pelanggan mengenali dan menghubungi outlet.</p></div>
                    <label class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg bg-[#edf3fa] px-4 text-xs font-semibold text-[#0b3c6f] hover:bg-[#dce8f6] sm:shrink-0 sm:text-sm">Ubah logo<input ref="fileInput" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="onLogoChange"></label>
                </div>
                <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="block min-w-0 text-xs font-semibold text-[#334155] sm:col-span-2 sm:text-sm">Nama outlet<input v-model="form.nama_stan" type="text" maxlength="255" required placeholder="Nama stan atau outlet" class="mt-1.5 h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label>
                    <label class="block min-w-0 text-xs font-semibold text-[#334155] sm:text-sm">Nomor kontak<input v-model="form.phone" type="tel" maxlength="30" placeholder="08xxxxxxxxxx" class="mt-1.5 h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label>
                    <div class="min-w-0"><span class="mb-1.5 block text-xs font-semibold text-[#334155] sm:text-sm">Kategori outlet</span><div class="grid grid-cols-1 gap-2 min-[420px]:grid-cols-3"><button v-for="category in categories" :key="category.value" type="button" class="min-h-10 rounded-lg border px-2 text-xs font-semibold transition" :class="form.kategori === category.value ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] bg-white text-[#475569]'" @click="form.kategori = category.value">{{ category.label }}</button></div></div>
                    <label class="block min-w-0 text-xs font-semibold text-[#334155] sm:col-span-2 sm:text-sm">Alamat outlet<textarea v-model="form.alamat" rows="2" maxlength="1000" placeholder="Gedung, lantai, nomor stan, atau petunjuk lokasi di area Foodcourt UNESA" class="mt-1.5 w-full min-w-0 resize-y rounded-lg border border-[#dce4ee] px-3.5 py-2.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></textarea><span class="mt-1 block text-[10px] font-normal text-[#94a3b8]">Cantumkan lokasi yang mudah ditemukan pelanggan.</span></label>
                    <label class="block min-w-0 text-xs font-semibold text-[#334155] sm:col-span-2 sm:text-sm"><span class="flex justify-between gap-2"><span>Deskripsi outlet</span><span class="text-[10px] font-normal text-[#94a3b8]">{{ form.deskripsi.length }}/255</span></span><textarea v-model="form.deskripsi" rows="3" maxlength="255" placeholder="Ceritakan menu andalan atau keunggulan outlet..." class="mt-1.5 w-full min-w-0 resize-y rounded-lg border border-[#dce4ee] px-3.5 py-2.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></textarea></label>
                </div>
                <div v-if="selectedLogo" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#edf3fa] px-3 py-2 text-xs text-[#0b3c6f]">
                    <span>Logo baru dipilih: {{ selectedLogo.name }} · {{ Math.ceil(selectedLogo.size / 1024) }} KB</span>
                    <button type="button" class="font-semibold underline hover:text-[#164d80]" @click="clearSelectedLogo">Batal pilih</button>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-[#edf1f6] pt-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-[11px] text-[#64748b]">Status aktivasi outlet dikelola administrator.</p><button type="submit" :disabled="savingProfile || !stan" class="h-11 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50 sm:w-auto">{{ savingProfile ? 'Menyimpan...' : 'Simpan informasi outlet' }}</button></div>
            </form>
        </section>

        <!-- BANK ACCOUNT -->
        <section v-if="activeTab === 'rekening'" class="space-y-5 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-col gap-3 border-b border-[#edf1f6] pb-4 sm:flex-row sm:items-start sm:justify-between"><div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Rekening pencairan</h3><p class="mt-1 text-xs text-[#64748b] sm:text-sm">Rekening tujuan pencairan saldo transaksi online yang sudah lunas.</p></div><span class="w-fit rounded-full px-3 py-1.5 text-[11px] font-semibold" :class="bankStatus === 'terverifikasi' ? 'bg-emerald-50 text-emerald-700' : bankStatus === 'menunggu' ? 'bg-amber-50 text-amber-700' : bankStatus === 'revisi' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-700'">{{ bankStatusLabel }}</span></div>
            <div v-if="stan?.bank_account_note" class="rounded-lg border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs leading-5 text-rose-700"><strong>Catatan administrator:</strong> {{ stan.bank_account_note }}</div>
            <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="block min-w-0 text-xs font-semibold text-[#334155] sm:text-sm">Bank / penyedia rekening<input v-model="bankForm.bank_name" type="text" maxlength="100" placeholder="Contoh: BRI, BCA, Mandiri" class="mt-1.5 h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label>
                <label class="block min-w-0 text-xs font-semibold text-[#334155] sm:text-sm">Nama pemilik rekening<input v-model="bankForm.bank_account_name" type="text" maxlength="255" placeholder="Sesuai buku rekening" class="mt-1.5 h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label>
                <label class="block min-w-0 text-xs font-semibold text-[#334155] sm:col-span-2 sm:text-sm">Nomor rekening<input v-model="bankForm.bank_account_number" type="text" inputmode="numeric" maxlength="50" placeholder="Masukkan nomor rekening" class="mt-1.5 h-11 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3.5 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label>
            </div>
            <div class="rounded-lg bg-[#f5f7fa] px-3.5 py-3 text-xs leading-5 text-[#64748b]">Setiap perubahan rekening akan dikirim ke administrator untuk diverifikasi. Pastikan data sesuai dengan rekening milik pengelola outlet.</div>
            <div class="flex justify-end border-t border-[#edf1f6] pt-4"><button type="button" :disabled="savingBank || !stan" class="h-11 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:w-auto" @click="saveBank">{{ savingBank ? 'Menyimpan...' : 'Simpan rekening' }}</button></div>
        </section>

        <!-- OPERATING HOURS -->
        <section v-if="activeTab === 'operasional'" class="space-y-5 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between"><div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Jam operasional mingguan</h3><p class="mt-1 text-xs text-[#64748b] sm:text-sm">Tentukan hari dan jam ketika outlet dapat menerima pesanan.</p></div><span v-if="loadingOps" class="text-xs text-[#64748b]">Memuat jadwal...</span></div>
            <div class="space-y-2.5">
                <article v-for="day in ops.jam_operasional" :key="day.hari" class="rounded-xl border border-[#e5eaf1] p-3 sm:p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="flex items-center gap-2.5 text-sm font-semibold text-[#1e293b]"><input v-model="day.aktif" type="checkbox" class="h-4 w-4 accent-[#0b3c6f]">{{ day.label }}</label>
                        <label v-if="day.aktif" class="flex items-center gap-2 text-[11px] font-medium text-[#64748b]"><input v-model="day.buka_24_jam" type="checkbox" class="h-4 w-4 accent-[#0b3c6f]">Buka 24 jam</label>
                        <span v-if="!day.aktif" class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500">Tutup</span>
                    </div>
                    <div v-if="day.aktif && !day.buka_24_jam" class="mt-3 grid grid-cols-2 gap-2 sm:max-w-md"><label class="block text-[11px] font-semibold text-[#64748b]">Jam buka<input v-model="day.jam_buka" type="time" class="mt-1 h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm font-normal text-[#334155] outline-none focus:border-[#0b3c6f]"></label><label class="block text-[11px] font-semibold text-[#64748b]">Jam tutup<input v-model="day.jam_tutup" type="time" class="mt-1 h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] px-3 text-sm font-normal text-[#334155] outline-none focus:border-[#0b3c6f]"></label></div>
                    <p v-else-if="day.aktif" class="mt-2 text-xs font-medium text-emerald-700">Outlet menerima pesanan sepanjang hari.</p>
                </article>
            </div>

            <div class="border-t border-[#edf1f6] pt-5">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h4 class="text-sm font-bold text-[#111827]">Jadwal khusus</h4><p class="mt-1 text-xs text-[#64748b]">Atur hari libur, tanggal merah, atau perubahan jam sementara. Maksimal 10 jadwal.</p></div><button type="button" :disabled="ops.jadwal_khusus.length >= 10" class="h-9 rounded-lg border border-[#dce4ee] px-3 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f8fafc] disabled:opacity-40" @click="showSpecialForm = !showSpecialForm">{{ showSpecialForm ? 'Tutup form' : '+ Tambah jadwal' }}</button></div>
                <form v-if="showSpecialForm" class="mt-3 space-y-3 rounded-xl bg-[#f8fafc] p-3 sm:p-4" @submit.prevent="addSpecialSchedule">
                    <label class="block text-xs font-semibold text-[#334155]">Nama jadwal<input v-model="specialForm.judul" type="text" maxlength="100" placeholder="Contoh: Libur Tahun Baru" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm font-normal outline-none focus:border-[#0b3c6f]"></label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2"><label class="block text-xs font-semibold text-[#64748b]">Tanggal mulai<input v-model="specialForm.tanggal_mulai" type="date" class="mt-1.5 h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] bg-white px-3 text-xs font-normal"></label><label class="block text-xs font-semibold text-[#64748b]">Tanggal selesai<input v-model="specialForm.tanggal_selesai" type="date" :min="specialForm.tanggal_mulai" class="mt-1.5 h-10 w-full min-w-0 rounded-lg border border-[#dce4ee] bg-white px-3 text-xs font-normal"></label></div>
                    <div><span class="mb-1.5 block text-xs font-semibold text-[#64748b]">Jenis jadwal</span><div class="grid grid-cols-2 gap-2"><button type="button" class="h-10 rounded-lg border text-xs font-semibold" :class="specialForm.jenis === 'tutup' ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] bg-white text-[#475569]'" @click="specialForm.jenis = 'tutup'">Tutup outlet</button><button type="button" class="h-10 rounded-lg border text-xs font-semibold" :class="specialForm.jenis === 'jam_khusus' ? 'border-[#0b3c6f] bg-[#edf3fa] text-[#0b3c6f]' : 'border-[#dce4ee] bg-white text-[#475569]'" @click="specialForm.jenis = 'jam_khusus'">Jam khusus</button></div></div>
                    <div v-if="specialForm.jenis === 'jam_khusus'" class="grid grid-cols-2 gap-2"><label class="text-xs font-semibold text-[#64748b]">Jam buka<input v-model="specialForm.jam_buka" type="time" class="mt-1 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm font-normal"></label><label class="text-xs font-semibold text-[#64748b]">Jam tutup<input v-model="specialForm.jam_tutup" type="time" class="mt-1 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm font-normal"></label></div>
                    <button type="submit" class="h-10 w-full rounded-lg bg-[#0b3c6f] text-xs font-semibold text-white">Tambahkan jadwal</button>
                </form>
                <div v-if="ops.jadwal_khusus.length" class="mt-3 space-y-2"><article v-for="(special, index) in ops.jadwal_khusus" :key="`${special.judul}-${special.tanggal_mulai}-${index}`" class="flex items-start justify-between gap-3 rounded-lg border border-[#e5eaf1] p-3"><div class="min-w-0"><p class="break-words text-xs font-semibold text-[#1e293b]">{{ special.judul }}</p><p class="mt-1 text-[11px] text-[#64748b]">{{ special.tanggal_mulai }} – {{ special.tanggal_selesai }}</p><p class="mt-1 text-[11px] font-medium" :class="special.jenis === 'tutup' ? 'text-rose-700' : 'text-emerald-700'">{{ special.jenis === 'tutup' ? 'Outlet tutup' : `Jam ${special.jam_buka}–${special.jam_tutup}` }}</p></div><button type="button" class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50" @click="removeSpecialSchedule(index)">Hapus</button></article></div>
                <p v-else class="mt-3 rounded-lg bg-[#f8fafc] px-3 py-4 text-center text-xs text-[#94a3b8]">Belum ada jadwal khusus.</p>
            </div>
            <div class="flex justify-end border-t border-[#edf1f6] pt-4"><button type="button" :disabled="savingOps || !stan" class="h-11 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:w-auto" @click="saveOperations">{{ savingOps ? 'Menyimpan...' : 'Simpan jam operasional' }}</button></div>
        </section>

        <!-- SERVICES -->
        <section v-if="activeTab === 'layanan'" class="space-y-5 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Layanan pemesanan</h3><p class="mt-1 text-xs text-[#64748b] sm:text-sm">Pilih cara pelanggan dapat menerima pesanan dari outlet.</p></div>
            <label class="flex min-w-0 items-start justify-between gap-4 rounded-xl border border-[#dce4ee] p-4"><span class="min-w-0"><span class="block text-sm font-semibold text-[#111827]">Take-Away</span><span class="mt-1 block text-xs leading-5 text-[#64748b]">Pelanggan mengambil pesanan langsung di konter outlet.</span></span><input v-model="ops.layanan_takeaway" type="checkbox" class="mt-1 h-5 w-5 shrink-0 accent-[#0b3c6f]"></label>
            <label class="flex min-w-0 items-start justify-between gap-4 rounded-xl border border-[#dce4ee] p-4"><span class="min-w-0"><span class="block text-sm font-semibold text-[#111827]">Dine-In</span><span class="mt-1 block text-xs leading-5 text-[#64748b]">Pelanggan makan di area foodcourt menggunakan nomor meja.</span></span><input v-model="ops.layanan_dinein" type="checkbox" class="mt-1 h-5 w-5 shrink-0 accent-[#0b3c6f]"></label>
            <div class="border-t border-[#edf1f6] pt-4"><label class="mb-1.5 block text-xs font-semibold text-[#64748b]">Estimasi waktu persiapan</label><SelectMenu v-model="ops.estimasi_siap" :options="prepOptions" placeholder="Pilih estimasi" /><p class="mt-1.5 text-[11px] text-[#94a3b8]">Estimasi ditampilkan sebagai informasi bagi pelanggan.</p></div>
            <div class="flex justify-end border-t border-[#edf1f6] pt-4"><button type="button" :disabled="savingOps" class="h-11 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:w-auto" @click="saveOperations">{{ savingOps ? 'Menyimpan...' : 'Simpan layanan' }}</button></div>
        </section>

        <!-- NOTIFICATIONS -->
        <section v-if="activeTab === 'notifikasi'" class="space-y-5 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Notifikasi pesanan</h3><p class="mt-1 text-xs text-[#64748b] sm:text-sm">Atur pengingat saat ada pesanan baru yang masuk.</p></div>
            <div class="flex min-w-0 items-start justify-between gap-3 rounded-xl border border-[#dce4ee] p-4"><div class="min-w-0"><p class="text-sm font-semibold text-[#111827]">Suara pesanan baru</p><p class="mt-1 text-xs leading-5 text-[#64748b]">Putar nada ketika antrean baru diterima. Pastikan browser mengizinkan suara.</p></div><input v-model="ops.suara_notif" type="checkbox" class="mt-1 h-5 w-5 shrink-0 accent-[#0b3c6f]"></div>
            <button type="button" class="h-10 rounded-lg border border-[#dce4ee] px-4 text-xs font-semibold text-[#0b3c6f] hover:bg-[#f8fafc]" @click="testNotificationSound">▶ Tes suara</button>
            <label class="block text-xs font-semibold text-[#334155]">Catatan standar untuk pelanggan<textarea v-model="ops.catatan_pembeli" rows="3" maxlength="500" placeholder="Contoh: Untuk tingkat kepedasan atau permintaan khusus, tulis catatan pada pesanan." class="mt-1.5 w-full resize-y rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm font-normal outline-none focus:border-[#0b3c6f]"></textarea><span class="mt-1 block text-right text-[10px] font-normal text-[#94a3b8]">{{ ops.catatan_pembeli.length }}/500</span></label>
            <div class="flex justify-end border-t border-[#edf1f6] pt-4"><button type="button" :disabled="savingOps" class="h-11 w-full rounded-lg bg-[#0b3c6f] px-6 text-sm font-semibold text-white hover:bg-[#164d80] disabled:opacity-50 sm:w-auto" @click="saveOperations">{{ savingOps ? 'Menyimpan...' : 'Simpan preferensi' }}</button></div>
        </section>

        <!-- MANAGER ACCOUNT -->
        <section v-if="activeTab === 'akun'" class="space-y-4 rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-6">
            <div><h3 class="text-base font-bold text-[#111827] sm:text-lg">Akun pengelola</h3><p class="mt-1 text-xs text-[#64748b] sm:text-sm">Informasi akun yang memiliki akses ke pengelolaan outlet.</p></div>
            <dl class="divide-y divide-[#eef2f6] rounded-xl border border-[#e5eaf1] px-4">
                <div class="flex flex-wrap items-center justify-between gap-2 py-3"><dt class="text-xs text-[#64748b]">Nama pengelola</dt><dd class="break-all text-right text-sm font-semibold text-[#111827]">{{ user.name || '—' }}</dd></div>
                <div class="flex flex-wrap items-center justify-between gap-2 py-3"><dt class="text-xs text-[#64748b]">Email akun</dt><dd class="break-all text-right text-sm font-semibold text-[#111827]">{{ user.email || '—' }}</dd></div>
                <div class="flex flex-wrap items-center justify-between gap-2 py-3"><dt class="text-xs text-[#64748b]">Peran</dt><dd class="text-sm font-semibold capitalize text-[#111827]">{{ user.role || 'penjual' }}</dd></div>
                <div class="flex flex-wrap items-center justify-between gap-2 py-3"><dt class="text-xs text-[#64748b]">Status outlet</dt><dd class="text-sm font-semibold" :class="stan?.status === 'aktif' ? 'text-emerald-700' : 'text-amber-700'">{{ stan?.status === 'aktif' ? 'Aktif' : 'Menunggu aktivasi' }}</dd></div>
            </dl>
            <div class="border-t border-[#edf1f6] pt-4">
                <button type="button" class="flex w-full items-center justify-between gap-3 rounded-xl border border-[#dce4ee] px-4 py-3 text-left transition hover:bg-[#f8fafc]" @click="securityOpen = !securityOpen">
                    <div>
                        <p class="text-sm font-semibold text-[#111827]">Ubah kata sandi</p>
                        <p class="mt-0.5 text-xs text-[#64748b]">Perbarui kata sandi akun pengelola outlet.</p>
                    </div>
                    <span class="text-xs font-semibold text-[#0b3c6f]">{{ securityOpen ? 'Tutup' : 'Buka' }}</span>
                </button>

                <form v-if="securityOpen" class="mt-3 space-y-3 rounded-xl bg-[#f8fafc] p-4" @submit.prevent="savePassword">
                    <label class="block text-xs font-semibold text-[#334155]">
                        Kata sandi saat ini
                        <input v-model="passwordForm.current_password" type="password" autocomplete="current-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm font-normal outline-none focus:border-[#0b3c6f]" placeholder="Masukkan kata sandi saat ini">
                    </label>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="block text-xs font-semibold text-[#334155]">
                            Kata sandi baru
                            <input v-model="passwordForm.password" type="password" autocomplete="new-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm font-normal outline-none focus:border-[#0b3c6f]" placeholder="Minimal 8 karakter">
                        </label>
                        <label class="block text-xs font-semibold text-[#334155]">
                            Konfirmasi kata sandi baru
                            <input v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-sm font-normal outline-none focus:border-[#0b3c6f]" placeholder="Ulangi kata sandi baru">
                        </label>
                    </div>
                    <p v-if="passwordError" class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ passwordError }}</p>
                    <p v-if="passwordSuccess" class="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">{{ passwordSuccess }}</p>
                    <div class="flex justify-end">
                        <button type="submit" :disabled="savingPassword" class="h-10 rounded-lg bg-[#0b3c6f] px-5 text-xs font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50">
                            {{ savingPassword ? 'Menyimpan...' : 'Perbarui kata sandi' }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</template>
