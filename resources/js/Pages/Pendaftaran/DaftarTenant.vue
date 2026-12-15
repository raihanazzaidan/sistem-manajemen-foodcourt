
<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    categories: { type: Array, default: () => ['Makanan Berat', 'Makanan Ringan', 'Minuman'] },
})

const currentStep = ref(1)
const showPassword = ref(false)
const logoInput = ref(null)
const ktpInput = ref(null)
const nibInput = ref(null)
const logoPreview = ref('')
const submitMessage = ref('')
const submitError = ref(false)
const maxFileSize = 2 * 1024 * 1024

const steps = [
    { title: 'Data Pemilik', description: 'Identitas penanggung jawab usaha.' },
    { title: 'Data Usaha', description: 'Informasi tenant yang akan didaftarkan.' },
    { title: 'Rekening', description: 'Informasi rekening pencairan dana.' },
    { title: 'Dokumen', description: 'Unggah dokumen dan persetujuan.' },
]

const banks = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BTN', 'BSI', 'Bank lainnya']

const form = useForm({
    owner_name: '',
    email: '',
    phone: '',
    password: '',
    ktp_number: '',
    stand_name: '',
    category: props.categories[0] || 'Makanan Berat',
    description: '',
    logo: null,
    bank_name: '',
    bank_account_name: '',
    bank_account_number: '',
    ktp_file: null,
    nib_file: null,
    agree: false,
})

const progress = computed(() => (currentStep.value / steps.length) * 100)

const errorStepMap = {
    owner_name: 1,
    email: 1,
    phone: 1,
    password: 1,
    ktp_number: 1,
    stand_name: 2,
    category: 2,
    description: 2,
    logo: 2,
    bank_name: 3,
    bank_account_name: 3,
    bank_account_number: 3,
    ktp_file: 4,
    nib_file: 4,
    agree: 4,
}

watch(() => form.logo, file => {
    if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
    logoPreview.value = file ? URL.createObjectURL(file) : ''
})

onBeforeUnmount(() => {
    if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
})

function fileSizeLabel(file) {
    if (!file) return ''
    return file.size >= 1024 * 1024
        ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
        : `${Math.max(1, Math.round(file.size / 1024))} KB`
}

function onFileChange(field, event) {
    const file = event.target.files?.[0]
    if (!file) return

    const rules = {
        logo: {
            extensions: ['png', 'jpg', 'jpeg'],
            types: ['image/png', 'image/jpeg'],
            label: 'Logo',
        },
        ktp_file: {
            extensions: ['pdf', 'png', 'jpg', 'jpeg'],
            types: ['application/pdf', 'image/png', 'image/jpeg'],
            label: 'Dokumen KTP',
        },
        nib_file: {
            extensions: ['pdf', 'png', 'jpg', 'jpeg'],
            types: ['application/pdf', 'image/png', 'image/jpeg'],
            label: 'Dokumen NIB',
        },
    }

    const rule = rules[field]
    const extension = file.name.split('.').pop()?.toLowerCase()
    const validType = rule.types.includes(file.type) || (!file.type && rule.extensions.includes(extension))

    form.clearErrors(field)

    if (!validType || !rule.extensions.includes(extension)) {
        form[field] = null
        form.setError(field, `${rule.label} harus menggunakan format ${rule.extensions.join(', ').toUpperCase()}.`)
        event.target.value = ''
        return
    }

    if (file.size > maxFileSize) {
        form[field] = null
        form.setError(field, `${rule.label} maksimal berukuran 2 MB.`)
        event.target.value = ''
        return
    }

    form[field] = file
}

function removeFile(field) {
    form[field] = null

    const inputs = {
        logo: logoInput,
        ktp_file: ktpInput,
        nib_file: nibInput,
    }

    if (inputs[field]?.value) inputs[field].value.value = ''
    form.clearErrors(field)
}

function validateStep() {
    form.clearErrors()
    submitMessage.value = ''
    submitError.value = false

    const errors = {}

    if (currentStep.value === 1) {
        if (!form.owner_name.trim()) errors.owner_name = 'Nama lengkap pemilik wajib diisi.'
        if (!form.email.trim()) errors.email = 'Email wajib diisi.'
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) errors.email = 'Format email tidak valid.'
        if (!form.phone.trim()) errors.phone = 'Nomor HP wajib diisi.'
        if (form.password.length < 8) errors.password = 'Password minimal 8 karakter.'
        if (!/^\d{16}$/.test(form.ktp_number)) errors.ktp_number = 'Nomor KTP harus terdiri dari 16 digit.'
    }

    if (currentStep.value === 2) {
        if (!form.stand_name.trim()) errors.stand_name = 'Nama usaha wajib diisi.'
        if (!props.categories.includes(form.category)) errors.category = 'Pilih kategori usaha yang valid.'
        if (form.description.length > 1000) errors.description = 'Deskripsi maksimal 1000 karakter.'
    }

    if (currentStep.value === 3) {
        if (!form.bank_name) errors.bank_name = 'Pilih bank tujuan.'
        if (!form.bank_account_name.trim()) errors.bank_account_name = 'Nama pemilik rekening wajib diisi.'
        if (!form.bank_account_number.trim()) errors.bank_account_number = 'Nomor rekening wajib diisi.'
    }

    if (currentStep.value === 4) {
        if (!form.ktp_file) errors.ktp_file = 'Dokumen KTP wajib diunggah.'
        if (!form.nib_file) errors.nib_file = 'Dokumen NIB atau izin usaha wajib diunggah.'
        if (!form.agree) errors.agree = 'Kamu harus menyetujui syarat dan tata tertib.'
    }

    Object.entries(errors).forEach(([field, message]) => form.setError(field, message))

    return Object.keys(errors).length === 0
}

function nextStep() {
    if (!validateStep()) return

    if (currentStep.value < steps.length) {
        currentStep.value++
        window.scrollTo({ top: 0, behavior: 'smooth' })
    }
}

function previousStep() {
    if (currentStep.value > 1) {
        form.clearErrors()
        submitMessage.value = ''
        submitError.value = false
        currentStep.value--
        window.scrollTo({ top: 0, behavior: 'smooth' })
    }
}

function getErrorStep(field) {
    return errorStepMap[field] || null
}

function submit() {
    if (form.processing) return

    submitMessage.value = ''
    submitError.value = false

    if (!validateStep()) return

    form.post('/daftar-stand', {
        forceFormData: true,
        preserveScroll: true,

        onStart: () => {
            submitMessage.value = 'Sedang mengirim pendaftaran...'
            submitError.value = false
        },

        onSuccess: () => {
            submitMessage.value = ''
            submitError.value = false
        },

        onError: errors => {
            const messages = Object.values(errors).flat().filter(Boolean)
            const firstField = Object.keys(errors)[0]
            const errorStep = getErrorStep(firstField)

            if (errorStep) currentStep.value = errorStep

            submitMessage.value = messages.length
                ? messages.join(' ')
                : 'Pendaftaran gagal. Periksa kembali data dan dokumen.'

            submitError.value = true
            window.scrollTo({ top: 0, behavior: 'smooth' })
        },

        onHttpException: response => {
            const messages = {
                413: 'Ukuran total dokumen terlalu besar. Periksa konfigurasi upload server.',
                419: 'Sesi pendaftaran telah berakhir. Silakan muat ulang halaman.',
                422: 'Data yang dikirim belum memenuhi ketentuan.',
                500: 'Terjadi kesalahan pada server. Periksa kembali atau hubungi administrator.',
            }

            submitMessage.value = messages[response.status]
                || `Server memberikan respons HTTP ${response.status}.`

            submitError.value = true
        },

        onNetworkError: () => {
            submitMessage.value = 'Tidak dapat terhubung ke server. Periksa koneksi internet dan coba kembali.'
            submitError.value = true
        },
    })
}
</script>

<template>
    <Head title="Pendaftaran Tenant · Foodcourt UNESA"/>

    <main class="register-page relative min-h-dvh w-full bg-white text-[#172033] lg:h-dvh lg:min-h-0 lg:overflow-hidden" style="font-family: Inter, Arial, sans-serif;">

        <!-- SVG CLIP PATH: KURVA S DESKTOP DAN MOBILE -->
        <svg class="pointer-events-none absolute h-0 w-0" aria-hidden="true">
            <defs>
                <clipPath id="foodcourt-desktop-clip" clipPathUnits="objectBoundingBox">
                    <path d="M0 0 H.88 C.94 .035 .91 .13 .90 .24 C.89 .35 .94 .44 .92 .55 C.90 .65 .82 .72 .80 .82 C.78 .91 .84 .97 .90 1 H0 Z"/>
                </clipPath>

                <clipPath id="foodcourt-mobile-clip" clipPathUnits="objectBoundingBox">
                    <path d="M0 0 H1 V.87 C.86 .91 .76 .87 .64 .91 C.49 .97 .34 .91 .20 .94 C.11 .97 .04 .94 0 .95 Z"/>
                </clipPath>
            </defs>
        </svg>

        <!-- HEADER -->
        <header class="relative z-30 flex h-[76px] w-full shrink-0 items-center border-b border-[#e5eaf1] bg-white">
            <div class="flex w-full items-center justify-between gap-2 px-3 sm:gap-3 sm:px-7 lg:px-10">
            <Link href="/masuk" class="flex min-w-0 items-center gap-2 sm:gap-3">
                <img src="/images/unesa.webp" alt="Logo UNESA" class="h-9 w-9 shrink-0 object-contain sm:h-14 sm:w-14">
                    <div class="min-w-0">
        <p class="truncate text-[13px] font-extrabold tracking-wide text-[#0b3c6f] sm:text-lg">FOODCOURT UNESA</p>
        <p class="mt-0.5 text-[10px] font-semibold tracking-[0.12em] text-[#8a640e] sm:mt-1 sm:text-xs sm:tracking-[0.16em]">PORTAL TENANT</p>
    </div>
</Link>

                <!-- NAVIGASI CEK PENDAFTARAN DAN LOGIN -->
                <div class="flex shrink-0 items-center gap-1.5 text-xs sm:gap-3 sm:text-sm">
                    <Link
                        href="/status-pendaftaran"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-[#dce4ee] bg-[#f8fafc] px-2.5 text-[11px] font-bold text-[#0b3c6f] transition hover:border-[#0b3c6f] hover:bg-[#edf3fa] sm:px-3 sm:text-xs"
                        aria-label="Cek status pendaftaran"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 4.5h8A2.5 2.5 0 0 1 18.5 7v13H5.5V7A2.5 2.5 0 0 1 8 4.5Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5V3h6v1.5M8.5 10h7m-7 4h7m-7 4h4"/>
                        </svg>
                        <span>Cek Status</span>
                    </Link>

                    <span class="hidden text-[#66758a] lg:inline">Sudah memiliki akun?</span>
                    <Link href="/masuk" class="inline-flex h-9 items-center justify-center rounded-lg border border-[#dce4ee] px-3 text-[11px] font-bold text-[#0b3c6f] transition hover:bg-[#edf3fa] sm:text-xs">
                        Masuk
                    </Link>
                </div>
            </div>
        </header>

        <!-- FULL VIEWPORT CONTENT -->
        <div class="relative w-full lg:h-[calc(100dvh-76px)] lg:min-h-0 lg:overflow-hidden">

            <!-- GAMBAR FOODCOURT -->
            <aside class="foodcourt-image relative z-20 h-[230px] w-full bg-transparent sm:h-[270px] lg:absolute lg:inset-y-0 lg:left-0 lg:h-full lg:w-[64%] lg:min-h-0 lg:overflow-visible">
                <img
                    src="/images/eatery-unesa.webp"
                    alt="Ilustrasi Foodcourt UNESA"
                    fetchpriority="high"
                    class="foodcourt-image-content absolute inset-0 h-full w-full"
                >

                <!-- AKSEN EMAS MOBILE -->
                <svg
                    class="pointer-events-none absolute inset-0 h-full w-full lg:hidden"
                    viewBox="0 0 1000 270"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path
                        d="M1000 235 C860 246 760 235 640 246 C490 262 340 246 200 254 C110 262 40 254 0 257"
                        fill="none"
                        stroke="#f5b800"
                        stroke-width="3.5"
                        stroke-linecap="round"
                        vector-effect="non-scaling-stroke"
                    />
                </svg>

                <!-- AKSEN EMAS DESKTOP -->
                <svg
                    class="pointer-events-none absolute inset-0 hidden h-full w-full overflow-visible lg:block"
                    viewBox="0 0 1000 1000"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path
                        d="M880 0 C940 35 910 130 900 240 C890 350 940 440 920 550 C900 650 820 720 800 820 C780 910 840 970 900 1000"
                        fill="none"
                        stroke="#f5b800"
                        stroke-width="4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        vector-effect="non-scaling-stroke"
                    />
                </svg>
            </aside>

            <!-- FORM REGISTER -->
            <section class="register-form relative z-10 min-w-0 w-full bg-white px-4 py-6 sm:px-7 sm:py-7 lg:absolute lg:inset-y-0 lg:right-0 lg:flex lg:h-full lg:w-[42%] lg:min-h-0 lg:items-start lg:overflow-y-auto lg:px-8 lg:py-3 xl:px-10">
                <div class="my-auto w-full">

                    <!-- HEADER FORM -->
                    <div class="mb-4 lg:mb-3">
                        <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-[#172033] sm:text-[28px]">PENDAFTARAN AKUN STAN</h1>
                        <p class="mt-2 text-xs leading-5 text-[#66758a] sm:text-sm">
                            Lengkapi formulir berikut untuk mengajukan pendaftaran stan Foodcourt UNESA.
                        </p>
                    </div>

                    <!-- STEPPER -->
                    <div class="mb-4 lg:mb-3">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#0b3c6f]">Tahap {{ currentStep }} dari {{ steps.length }}</p>
                            <p class="text-[11px] font-semibold text-[#66758a]">{{ steps[currentStep - 1].title }}</p>
                        </div>

                        <div class="h-1.5 overflow-hidden rounded-full bg-[#edf1f6]">
                            <div class="h-full rounded-full bg-[#0b3c6f] transition-all duration-300" :style="{ width: `${progress}%` }"></div>
                        </div>

                        <div class="mt-3 grid grid-cols-4 gap-2">
                            <div v-for="(step, index) in steps" :key="step.title" class="min-w-0">
                                <div class="mb-1.5 flex h-7 w-7 items-center justify-center rounded-full text-[11px] font-extrabold" :class="currentStep >= index + 1 ? 'bg-[#0b3c6f] text-white' : 'bg-[#edf1f6] text-[#94a3b8]'">
                                    <span v-if="currentStep > index + 1">✓</span>
                                    <span v-else>{{ index + 1 }}</span>
                                </div>
                                <p class="truncate text-[9px] font-semibold sm:text-[11px]" :class="currentStep >= index + 1 ? 'text-[#0b3c6f]' : 'text-[#94a3b8]'">{{ step.title }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- STEP DESCRIPTION -->
                    <div class="mb-4 lg:mb-3">
                        <h2 class="text-lg font-bold text-[#172033]">{{ steps[currentStep - 1].title }}</h2>
                        <p class="mt-1 text-xs text-[#66758a]">{{ steps[currentStep - 1].description }}</p>
                    </div>

                    <form class="space-y-3 lg:space-y-2.5" @submit.prevent="submit">

                        <!-- STEP 1: DATA PEMILIK -->
                        <div v-if="currentStep === 1" class="space-y-3 lg:space-y-2.5">
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nama lengkap pemilik <span class="text-rose-500">*</span></span>
                                <input v-model="form.owner_name" type="text" maxlength="255" autocomplete="name" placeholder="Masukkan nama sesuai identitas" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10">
                                <span v-if="form.errors.owner_name" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.owner_name }}</span>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Email aktif <span class="text-rose-500">*</span></span>
                                <input v-model="form.email" type="email" maxlength="255" autocomplete="email" placeholder="nama@email.com" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none transition focus:border-[#0b3c6f] focus:ring-2 focus:ring-[#0b3c6f]/10">
                                <span v-if="form.errors.email" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.email }}</span>
                            </label>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="block">
                                    <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nomor HP <span class="text-rose-500">*</span></span>
                                    <input v-model="form.phone" type="tel" maxlength="30" autocomplete="tel" placeholder="08xxxxxxxxxx" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none transition focus:border-[#0b3c6f]">
                                    <span v-if="form.errors.phone" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.phone }}</span>
                                </label>

                                <label class="block">
                                    <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nomor KTP <span class="text-rose-500">*</span></span>
                                    <input v-model="form.ktp_number" type="text" inputmode="numeric" maxlength="16" placeholder="16 digit NIK" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none transition focus:border-[#0b3c6f]">
                                    <span v-if="form.errors.ktp_number" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.ktp_number }}</span>
                                </label>
                            </div>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Password akun tenant <span class="text-rose-500">*</span></span>
                                <div class="relative">
                                    <input v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Minimal 8 karakter" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 pr-24 text-sm outline-none transition focus:border-[#0b3c6f]">
                                    <button type="button" class="absolute inset-y-0 right-3 text-[11px] font-bold text-[#0b3c6f]" @click="showPassword = !showPassword">
                                        {{ showPassword ? 'Sembunyikan' : 'Tampilkan' }}
                                    </button>
                                </div>
                                <span v-if="form.errors.password" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.password }}</span>
                                <span class="mt-1 block text-[10px] text-[#94a3b8]">Password digunakan untuk masuk setelah pendaftaran disetujui.</span>
                            </label>
                        </div>

                        <!-- STEP 2: DATA USAHA -->
                        <div v-else-if="currentStep === 2" class="space-y-3 lg:space-y-2.5">
                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nama tenant / usaha <span class="text-rose-500">*</span></span>
                                <input v-model="form.stand_name" type="text" maxlength="255" placeholder="Contoh: Dapur Bu Siti" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none transition focus:border-[#0b3c6f]">
                                <span v-if="form.errors.stand_name" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.stand_name }}</span>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Kategori usaha <span class="text-rose-500">*</span></span>
                                <select v-model="form.category" class="h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm outline-none transition focus:border-[#0b3c6f]">
                                    <option v-for="item in categories" :key="item" :value="item">{{ item }}</option>
                                </select>
                                <span v-if="form.errors.category" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.category }}</span>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Deskripsi usaha</span>
                                <textarea v-model="form.description" rows="3" maxlength="1000" placeholder="Ceritakan produk atau makanan yang dijual oleh tenant..." class="w-full resize-y rounded-lg border border-[#dce4ee] px-3.5 py-2.5 text-sm leading-6 outline-none transition focus:border-[#0b3c6f]"></textarea>
                                <div class="mt-1 flex justify-between gap-2">
                                    <span v-if="form.errors.description" class="text-[11px] text-rose-600">{{ form.errors.description }}</span>
                                    <span class="ml-auto text-[10px] text-[#94a3b8]">{{ form.description.length }}/1000</span>
                                </div>
                            </label>

                            <div>
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Logo tenant <span class="font-normal text-[#94a3b8]">(opsional)</span></span>
                                <div class="flex flex-col gap-3 rounded-xl border border-dashed border-[#c3d0df] bg-[#f8fafc] p-3 sm:flex-row sm:items-center">
                                    <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-[#e1e7ef] bg-white">
                                        <img v-if="logoPreview" :src="logoPreview" alt="Preview logo tenant" class="h-full w-full object-contain">
                                        <span v-else class="text-2xl font-bold text-[#94a3b8]">+</span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <input ref="logoInput" type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg" class="block w-full text-xs text-[#475569] file:mr-3 file:rounded-lg file:border-0 file:bg-[#edf3fa] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0b3c6f]" @change="onFileChange('logo', $event)">
                                        <p class="mt-1 text-[10px] leading-5 text-[#94a3b8]">PNG atau JPG, maksimal 2 MB.</p>
                                        <button v-if="form.logo" type="button" class="mt-1 text-[11px] font-semibold text-rose-600 hover:underline" @click="removeFile('logo')">Hapus logo</button>
                                        <p v-if="form.errors.logo" class="mt-1 text-[11px] text-rose-600">{{ form.errors.logo }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 3: REKENING -->
                        <div v-else-if="currentStep === 3" class="space-y-3 lg:space-y-2.5">
                            <div class="rounded-xl border border-blue-100 bg-blue-50 p-3">
                                <p class="text-xs font-bold text-[#0b3c6f]">Rekening pencairan dana</p>
                                <p class="mt-1 text-[11px] leading-5 text-[#475569]">
                                    Informasi ini digunakan untuk pencairan pendapatan tenant. Pastikan nama pemilik rekening sesuai dengan rekening bank.
                                </p>
                            </div>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nama bank <span class="text-rose-500">*</span></span>
                                <select v-model="form.bank_name" class="h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3.5 text-sm outline-none focus:border-[#0b3c6f]">
                                    <option value="">Pilih bank</option>
                                    <option v-for="bank in banks" :key="bank" :value="bank">{{ bank }}</option>
                                </select>
                                <span v-if="form.errors.bank_name" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.bank_name }}</span>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nama pemilik rekening <span class="text-rose-500">*</span></span>
                                <input v-model="form.bank_account_name" type="text" maxlength="255" autocomplete="name" placeholder="Sesuai nama pada rekening" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none focus:border-[#0b3c6f]">
                                <span v-if="form.errors.bank_account_name" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.bank_account_name }}</span>
                            </label>

                            <label class="block">
                                <span class="mb-1.5 block text-xs font-semibold text-[#334155]">Nomor rekening <span class="text-rose-500">*</span></span>
                                <input v-model="form.bank_account_number" type="text" inputmode="numeric" maxlength="50" autocomplete="off" placeholder="Masukkan nomor rekening" class="h-10 w-full rounded-lg border border-[#dce4ee] px-3.5 text-sm outline-none focus:border-[#0b3c6f]">
                                <span v-if="form.errors.bank_account_number" class="mt-1 block text-[11px] text-rose-600">{{ form.errors.bank_account_number }}</span>
                            </label>
                        </div>

                        <!-- STEP 4: DOKUMEN -->
                        <div v-else class="space-y-3 lg:space-y-2.5">
                            <div class="rounded-xl border border-amber-100 bg-amber-50 p-3">
                                <p class="text-xs font-bold text-amber-800">Dokumen untuk pemeriksaan Admin</p>
                                <p class="mt-1 text-[11px] leading-5 text-amber-800/80">
                                    Pastikan dokumen dapat dibaca dengan jelas. Setiap file maksimal 2 MB.
                                </p>
                            </div>

                            <div>
                                <span class="mb-2 block text-xs font-semibold text-[#334155]">KTP pemilik <span class="text-rose-500">*</span></span>
                                <div class="rounded-xl border border-dashed border-[#c3d0df] bg-[#f8fafc] p-3">
                                    <input ref="ktpInput" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" class="block w-full text-xs text-[#475569] file:mr-3 file:rounded-lg file:border-0 file:bg-[#edf3fa] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0b3c6f]" @change="onFileChange('ktp_file', $event)">
                                    <p class="mt-1 text-[10px] text-[#94a3b8]">PDF, PNG, JPG atau JPEG.</p>
                                    <div v-if="form.ktp_file" class="mt-2 flex items-center justify-between gap-3 rounded-lg bg-white p-2.5">
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span class="rounded-md bg-[#edf3fa] px-2 py-1 text-[10px] font-bold text-[#0b3c6f]">FILE</span>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-semibold text-[#172033]">{{ form.ktp_file.name }}</p>
                                                <p class="text-[10px] text-[#94a3b8]">{{ fileSizeLabel(form.ktp_file) }}</p>
                                            </div>
                                        </div>
                                        <button type="button" class="shrink-0 text-[11px] font-semibold text-rose-600" @click="removeFile('ktp_file')">Hapus</button>
                                    </div>
                                    <p v-if="form.errors.ktp_file" class="mt-1 text-[11px] text-rose-600">{{ form.errors.ktp_file }}</p>
                                </div>
                            </div>

                            <div>
                                <span class="mb-2 block text-xs font-semibold text-[#334155]">NIB / izin usaha <span class="text-rose-500">*</span></span>
                                <div class="rounded-xl border border-dashed border-[#c3d0df] bg-[#f8fafc] p-3">
                                    <input ref="nibInput" type="file" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg" class="block w-full text-xs text-[#475569] file:mr-3 file:rounded-lg file:border-0 file:bg-[#edf3fa] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0b3c6f]" @change="onFileChange('nib_file', $event)">
                                    <p class="mt-1 text-[10px] text-[#94a3b8]">PDF, PNG, JPG atau JPEG.</p>
                                    <div v-if="form.nib_file" class="mt-2 flex items-center justify-between gap-3 rounded-lg bg-white p-2.5">
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span class="rounded-md bg-[#edf3fa] px-2 py-1 text-[10px] font-bold text-[#0b3c6f]">FILE</span>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-semibold text-[#172033]">{{ form.nib_file.name }}</p>
                                                <p class="text-[10px] text-[#94a3b8]">{{ fileSizeLabel(form.nib_file) }}</p>
                                            </div>
                                        </div>
                                        <button type="button" class="shrink-0 text-[11px] font-semibold text-rose-600" @click="removeFile('nib_file')">Hapus</button>
                                    </div>
                                    <p v-if="form.errors.nib_file" class="mt-1 text-[11px] text-rose-600">{{ form.errors.nib_file }}</p>
                                </div>
                            </div>

                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[#e1e7ef] bg-[#fafbfd] p-3">
                                <input v-model="form.agree" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 accent-[#0b3c6f]">
                                <span class="text-[11px] leading-5 text-[#475569]">
                                    Saya menyatakan bahwa seluruh informasi dan dokumen yang diberikan adalah benar serta bersedia mematuhi syarat dan tata tertib pengelolaan Foodcourt UNESA.
                                </span>
                            </label>
                            <p v-if="form.errors.agree" class="-mt-2 text-[11px] text-rose-600">{{ form.errors.agree }}</p>
                        </div>

                        <!-- SUBMISSION FEEDBACK -->
                        <div
                            v-if="submitMessage"
                            role="alert"
                            aria-live="polite"
                            class="flex items-start gap-2.5 rounded-lg border px-3.5 py-2.5 text-xs leading-5"
                            :class="submitError
                                ? 'border-rose-200 bg-rose-50 text-rose-700'
                                : 'border-blue-200 bg-blue-50 text-[#0b3c6f]'"
                        >
                            <span class="mt-0.5 shrink-0">
                                <svg v-if="submitError" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" d="M12 8v5m0 3h.01"/>
                                </svg>
                                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 animate-spin">
                                    <circle cx="12" cy="12" r="9" stroke-opacity=".25"/>
                                    <path stroke-linecap="round" d="M21 12a9 9 0 0 0-9-9"/>
                                </svg>
                            </span>
                            <p>{{ submitMessage }}</p>
                        </div>

                        <!-- NAVIGATION -->
                        <div class="flex flex-col-reverse gap-2 border-t border-[#edf1f6] pt-3 sm:flex-row sm:items-center sm:justify-between">
                            <button v-if="currentStep > 1" type="button" class="h-10 rounded-lg border border-[#dce4ee] px-5 text-xs font-bold text-[#475569] transition hover:bg-[#f8fafc]" @click="previousStep">
                                Kembali
                            </button>

                            <Link v-else href="/masuk" class="inline-flex h-10 items-center justify-center rounded-lg border border-[#dce4ee] px-5 text-xs font-bold text-[#475569] transition hover:bg-[#f8fafc]">
                                Kembali ke login
                            </Link>

                            <button v-if="currentStep < steps.length" type="button" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-6 text-xs font-bold text-white shadow-sm transition hover:bg-[#164d80]" @click="nextStep">
                                Lanjutkan <span aria-hidden="true">→</span>
                            </button>

                            <button v-else type="submit" :disabled="form.processing" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#0b3c6f] px-6 text-xs font-bold text-white shadow-sm transition hover:bg-[#164d80] disabled:cursor-not-allowed disabled:opacity-60">
                                <span v-if="form.processing" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                {{ form.processing ? 'Mengirim pendaftaran...' : 'Kirim pendaftaran' }}
                                <span v-if="!form.processing" aria-hidden="true">→</span>
                            </button>
                        </div>
                    </form>

                    <p class="mt-3 text-center text-[10px] leading-5 text-[#94a3b8]">
                        Dengan mengirim pendaftaran, data akan diteruskan kepada administrator untuk diperiksa.
                    </p>
                </div>
            </section>
        </div>
    </main>
</template>

<style scoped>
.foodcourt-image {
    background: transparent;
}

.foodcourt-image-content {
    display: block;
    object-fit: cover;
    object-position: left top;
    clip-path: url(#foodcourt-mobile-clip);
}

@media (min-width: 1024px) {
    .foodcourt-image-content {
        object-position: left top;
        clip-path: url(#foodcourt-desktop-clip);
    }
}
</style>
