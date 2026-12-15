
<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'

const props = defineProps({
    email: { type: String, default: '' },
})

const otp = ref(['', '', '', '', '', ''])
const otpInputs = ref([])
const secondsLeft = ref(60)
const resendMessage = ref('')
const resendError = ref(false)
let countdownInterval = null

const form = useForm({
    email: props.email,
    otp: '',
})

const otpValue = computed(() => otp.value.join(''))
const canResend = computed(() => secondsLeft.value <= 0)
const formattedTime = computed(() => {
    const minutes = Math.floor(secondsLeft.value / 60)
    const seconds = secondsLeft.value % 60

    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
})

const maskedEmail = computed(() => {
    const email = props.email
    if (!email || !email.includes('@')) return 'email kampus kamu'

    const [name, domain] = email.split('@')
    const visibleName = name.length > 3
        ? `${name.slice(0, 3)}${'•'.repeat(Math.min(name.length - 3, 5))}`
        : `${name.slice(0, 1)}${'•'.repeat(Math.max(name.length - 1, 2))}`

    return `${visibleName}@${domain}`
})

function setInputRef(element, index) {
    if (element) otpInputs.value[index] = element
}

function focusInput(index) {
    otpInputs.value[index]?.focus()
}

function handleInput(index, event) {
    const value = event.target.value.replace(/\D/g, '')
    const digit = value.slice(-1)

    otp.value[index] = digit
    event.target.value = digit
    form.clearErrors('otp')

    if (digit && index < 5) {
        focusInput(index + 1)
    }
}

function handleKeydown(index, event) {
    if (event.key === 'Backspace' && !otp.value[index] && index > 0) {
        otp.value[index - 1] = ''
        focusInput(index - 1)
    }

    if (event.key === 'ArrowLeft' && index > 0) {
        focusInput(index - 1)
    }

    if (event.key === 'ArrowRight' && index < 5) {
        focusInput(index + 1)
    }
}

function handlePaste(event) {
    event.preventDefault()

    const pastedCode = event.clipboardData
        ?.getData('text')
        .replace(/\D/g, '')
        .slice(0, 6)

    if (!pastedCode) return

    otp.value = Array(6).fill('').map((_, index) => pastedCode[index] || '')
    form.clearErrors('otp')

    focusInput(Math.min(pastedCode.length, 5))
}

function startCountdown() {
    clearInterval(countdownInterval)
    secondsLeft.value = 60

    countdownInterval = setInterval(() => {
        if (secondsLeft.value > 0) {
            secondsLeft.value--
        } else {
            clearInterval(countdownInterval)
        }
    }, 1000)
}

function submitOtp() {
    form.clearErrors()

    if (!/^\d{6}$/.test(otpValue.value)) {
        form.setError('otp', 'Masukkan seluruh 6 digit kode OTP.')
        focusInput(otp.value.findIndex(value => !value))
        return
    }

    form.otp = otpValue.value

    form.post('/verifikasi-email', {
        preserveScroll: true,
        onSuccess: () => {
            otp.value = ['', '', '', '', '', '']
        },
    })
}

function resendOtp() {
    if (!canResend.value || !props.email) return

    resendMessage.value = ''
    resendError.value = false

    router.post('/verifikasi-email/kirim-ulang', {
        email: props.email,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            otp.value = ['', '', '', '', '', '']
            form.clearErrors()
            resendMessage.value = 'Kode OTP baru berhasil dikirim ke email kampus kamu.'
            resendError.value = false
            startCountdown()
            focusInput(0)
        },
        onError: errors => {
            resendMessage.value = errors.email || errors.otp || 'Kode OTP gagal dikirim. Silakan coba kembali.'
            resendError.value = true
        },
    })
}

onMounted(() => {
    startCountdown()
    focusInput(0)
})

onBeforeUnmount(() => {
    clearInterval(countdownInterval)
})
</script>

<template>
    <Head title="Verifikasi Email · Foodcourt UNESA"/>

    <main class="otp-page relative min-h-screen overflow-hidden bg-[#082f56] lg:flex">

        <!-- CLIP PATH GAMBAR -->
        <svg class="absolute h-0 w-0" aria-hidden="true">
            <defs>
                <clipPath id="otp-desktop-clip" clipPathUnits="objectBoundingBox">
                    <path d="M0 0 H.88 C.97 0 .90 .12 .91 .25 C.92 .38 .99 .50 .93 .62 C.88 .74 .82 .85 .87 .95 C.89 .98 .92 1 .90 1 H0 Z"/>
                </clipPath>

                <clipPath id="otp-mobile-clip" clipPathUnits="objectBoundingBox">
                    <path d="M0 0 H1 V.89 C.83 .94 .68 .87 .50 .92 C.32 .98 .16 .89 0 .94 Z"/>
                </clipPath>
            </defs>
        </svg>

        <!-- GAMBAR FOODCOURT -->
        <section class="foodcourt-image relative z-20 h-[230px] w-full overflow-hidden sm:h-[260px] lg:absolute lg:inset-y-0 lg:left-0 lg:h-full lg:w-[64%] lg:overflow-visible">
            <img
                src="/images/eatery-unesa.webp"
                alt="Ilustrasi Foodcourt UNESA"
                class="foodcourt-image-content h-full w-full"
            >

            <svg class="absolute inset-0 h-full w-full lg:hidden" viewBox="0 0 1000 260" preserveAspectRatio="none" aria-hidden="true">
                <path d="M1000 231 C830 244 680 226 500 239 C320 255 160 231 0 244" fill="none" stroke="#f5b800" stroke-width="3" vector-effect="non-scaling-stroke"/>
            </svg>

            <svg class="absolute inset-0 hidden h-full w-full lg:block" viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-hidden="true">
                <path d="M880 0 C970 0 900 120 910 250 C920 380 990 500 930 620 C880 740 820 850 870 950 C890 980 920 1000 900 1000" fill="none" stroke="#f5b800" stroke-width="3" vector-effect="non-scaling-stroke"/>
            </svg>
        </section>

        <!-- PANEL OTP -->
        <section class="relative z-10 flex min-h-[calc(100vh-230px)] w-full items-center justify-center bg-[#082f56] px-5 py-10 sm:min-h-[calc(100vh-260px)] sm:px-8 lg:ml-auto lg:min-h-screen lg:w-[42%] lg:px-10 lg:py-8">
            <div class="relative z-10 w-full max-w-[390px]">

                <!-- HEADER -->
                <div class="mb-8">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#f5b800]">
                        FOODCOURT UNESA
                    </p>

                    <div class="mt-5 flex h-12 w-12 items-center justify-center rounded-2xl border border-[#f5b800]/20 bg-[#f5b800]/10 text-[#f5b800]">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-6 w-6" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2.5"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6"/>
                            <path stroke-linecap="round" d="M8 16h3"/>
                        </svg>
                    </div>

                    <h1 class="mt-5 text-[28px] font-extrabold tracking-tight text-white sm:text-[32px]">
                        VERIFIKASI EMAIL
                    </h1>

                    <p class="mt-2 text-[13px] leading-6 text-[#c6d5e5]">
                        Satu langkah lagi untuk mengaktifkan akun mahasiswa Foodcourt UNESA.
                    </p>
                </div>

                <!-- INFORMASI EMAIL -->
                <div class="mb-7 rounded-xl border border-white/10 bg-white/[0.07] p-4">
                    <p class="text-[11px] text-[#bdcddd]">
                        Kode verifikasi dikirim ke alamat email kampus:
                    </p>

                    <p class="mt-1.5 break-all text-sm font-bold text-white">
                        {{ maskedEmail }}
                    </p>

                    <p class="mt-2 text-[10px] leading-5 text-[#9fb2c8]">
                        Periksa kotak masuk atau folder spam email kampus kamu.
                    </p>
                </div>

                <!-- FORM OTP -->
                <form class="space-y-6" @submit.prevent="submitOtp">

                    <div>
                        <label class="mb-3 block text-[13px] font-semibold text-white">
                            Masukkan 6 digit kode OTP
                        </label>

                        <div class="grid grid-cols-6 gap-2 sm:gap-3">
                            <input
                                v-for="(_, index) in otp"
                                :key="index"
                                :ref="element => setInputRef(element, index)"
                                v-model="otp[index]"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="1"
                                autocomplete="one-time-code"
                                :aria-label="`Digit OTP ${index + 1}`"
                                class="otp-input h-[54px] min-w-0 rounded-xl border border-white/15 bg-[#e8f0fe] text-center text-xl font-extrabold text-[#0b3c6f] outline-none transition focus:border-[#f5b800] focus:ring-4 focus:ring-[#f5b800]/15 sm:h-[58px]"
                                @input="handleInput(index, $event)"
                                @keydown="handleKeydown(index, $event)"
                                @paste="handlePaste"
                            >
                        </div>

                        <p v-if="form.errors.otp" class="mt-2 text-xs font-medium text-rose-200">
                            {{ form.errors.otp }}
                        </p>

                        <p v-else-if="form.errors.email" class="mt-2 text-xs font-medium text-rose-200">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- SUBMIT -->
                    <button
                        type="submit"
                        :disabled="form.processing || otpValue.length !== 6"
                        class="flex h-[49px] w-full items-center justify-center gap-2 rounded-xl bg-[#f5b800] text-[13px] font-extrabold text-[#082f56] shadow-sm transition hover:bg-[#ffca2c] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span v-if="form.processing" class="h-4 w-4 animate-spin rounded-full border-2 border-[#082f56]/30 border-t-[#082f56]"></span>
                        {{ form.processing ? 'MEMERIKSA KODE...' : 'VERIFIKASI EMAIL' }}
                    </button>
                </form>

                <!-- RESEND OTP -->
                <div class="mt-6 text-center">
                    <p class="text-[12px] text-[#c6d5e5]">
                        Belum menerima kode?
                    </p>

                    <div class="mt-2">
                        <button
                            v-if="canResend"
                            type="button"
                            class="text-[12px] font-bold text-[#f5b800] hover:underline disabled:opacity-50"
                            @click="resendOtp"
                        >
                            Kirim ulang kode OTP
                        </button>

                        <p v-else class="text-[12px] text-[#9fb2c8]">
                            Kirim ulang kode dalam
                            <span class="font-bold text-[#f5b800]">{{ formattedTime }}</span>
                        </p>
                    </div>

                    <div
                        v-if="resendMessage"
                        class="mt-4 rounded-xl border px-3 py-3 text-left text-xs leading-5"
                        :class="resendError
                            ? 'border-rose-300/20 bg-rose-400/10 text-rose-200'
                            : 'border-emerald-300/20 bg-emerald-400/10 text-emerald-200'"
                        role="status"
                    >
                        {{ resendMessage }}
                    </div>
                </div>

                <!-- KEMBALI LOGIN -->
                <div class="mt-8 border-t border-white/10 pt-5 text-center">
                    <Link href="/masuk" class="inline-flex items-center gap-2 text-[12px] font-semibold text-[#c6d5e5] transition hover:text-[#f5b800]">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14 18-6-6 6-6M8 12h12"/>
                        </svg>
                        Kembali ke halaman login
                    </Link>
                </div>

                <p class="mt-6 text-center text-[10px] leading-5 text-[#8298b1]">
                    Jangan bagikan kode OTP kepada siapa pun, termasuk pihak yang mengaku sebagai administrator.
                </p>
            </div>
        </section>
    </main>
</template>

<style scoped>
.otp-page {
    font-family: Inter, Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.otp-page input,
.otp-page button,
.otp-page a {
    font-family: inherit;
}

.foodcourt-image-content {
    display: block;
    object-fit: cover;
    object-position: left top;
    clip-path: url(#otp-mobile-clip);
}

@media (min-width: 1024px) {
    .foodcourt-image-content {
        object-position: left top;
        clip-path: url(#otp-desktop-clip);
    }
}
</style>
