<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { formatDateTime, imageUrl, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const page = usePage()
const user = computed(() => page.props.auth?.user || {})
const stan = ref(props.stan ? { ...props.stan } : null)

const form = ref({
    nama_stan: props.stan?.nama_stan || '',
    phone: props.stan?.phone || '',
    deskripsi: props.stan?.deskripsi || '',
    kategori: props.stan?.kategori || 'makanan berat',
})

const bankForm = ref({
    bank_name: props.stan?.bank_name || '',
    bank_account_name: props.stan?.bank_account_name || '',
    bank_account_number: props.stan?.bank_account_number || '',
})

const selectedLogo = ref(null)
const fileInput = ref(null)
const saving = ref(false)
const savingBank = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const previewUrl = computed(() => selectedLogo.value ? URL.createObjectURL(selectedLogo.value) : '')

const categories = [
    { label: 'Makanan Berat', value: 'makanan berat' },
    { label: 'Makanan Ringan', value: 'makanan ringan' },
    { label: 'Minuman', value: 'minuman' },
]

const bankSuggestions = ['BRI', 'BNI', 'Mandiri', 'BCA', 'BSI', 'Bank Jatim', 'BTN', 'CIMB Niaga']

const bankStatusInfo = computed(() => {
    const status = stan.value?.bank_account_status || 'belum_diisi'
    return {
        terverifikasi: {
            label: 'Terverifikasi',
            badgeClass: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            description: 'Rekening sudah diverifikasi oleh administrator dan siap digunakan untuk pencairan dana.',
        },
        menunggu: {
            label: 'Menunggu Verifikasi',
            badgeClass: 'bg-amber-50 text-amber-700 ring-amber-200',
            description: 'Data rekening sedang ditinjau oleh administrator Foodcourt.',
        },
        revisi: {
            label: 'Perlu Revisi',
            badgeClass: 'bg-rose-50 text-rose-700 ring-rose-200',
            description: 'Administrator meminta perbaikan pada data rekening pencairan Anda.',
        },
        belum_diisi: {
            label: 'Belum Diisi',
            badgeClass: 'bg-gray-100 text-gray-600 ring-gray-200',
            description: 'Lengkapi data rekening bank agar saldo pendapatan online dapat dicairkan.',
        },
    }[status] || {
        label: status,
        badgeClass: 'bg-gray-100 text-gray-600 ring-gray-200',
        description: '',
    }
})

function syncFromStan(updated) {
    if (!updated) return
    stan.value = updated
    form.value.nama_stan = updated.nama_stan || form.value.nama_stan
    form.value.phone = updated.phone || ''
    form.value.deskripsi = updated.deskripsi || ''
    form.value.kategori = updated.kategori || form.value.kategori
    bankForm.value.bank_name = updated.bank_name || ''
    bankForm.value.bank_account_name = updated.bank_account_name || ''
    bankForm.value.bank_account_number = updated.bank_account_number || ''
}

function onLogoChange(event) {
    selectedLogo.value = event.target.files?.[0] || null
}

async function saveProfile() {
    errorMessage.value = ''
    successMessage.value = ''

    if (!stan.value?.id) {
        errorMessage.value = 'Data stan belum tersedia untuk akun ini.'
        return
    }
    if (!form.value.nama_stan.trim()) {
        errorMessage.value = 'Nama stan wajib diisi.'
        return
    }
    if (!categories.some(category => category.value === form.value.kategori)) {
        errorMessage.value = 'Kategori stan tidak valid.'
        return
    }
    if (selectedLogo.value && selectedLogo.value.size > 2 * 1024 * 1024) {
        errorMessage.value = 'Ukuran logo maksimal 2 MB.'
        return
    }

    saving.value = true
    try {
        const body = new FormData()
        body.append('_method', 'PUT')
        body.append('nama_stan', form.value.nama_stan.trim())
        body.append('phone', form.value.phone.trim())
        body.append('deskripsi', form.value.deskripsi.trim())
        body.append('kategori', form.value.kategori)
        if (selectedLogo.value) body.append('logo', selectedLogo.value)

        const payload = await tenantRequest(`/api/stan/${stan.value.id}`, { method: 'POST', body })
        syncFromStan(payload.data || stan.value)
        selectedLogo.value = null
        if (fileInput.value) fileInput.value.value = ''
        successMessage.value = payload.message || 'Profil stan berhasil diperbarui.'
    } catch (error) {
        errorMessage.value = error.message || 'Profil stan gagal diperbarui.'
    } finally {
        saving.value = false
    }
}

async function saveBankAccount() {
    errorMessage.value = ''
    successMessage.value = ''

    if (!stan.value?.id) {
        errorMessage.value = 'Data stan belum tersedia untuk akun ini.'
        return
    }

    const bankName = bankForm.value.bank_name.trim()
    const accountName = bankForm.value.bank_account_name.trim()
    const accountNumber = bankForm.value.bank_account_number.trim()

    if (!bankName || !accountName || !accountNumber) {
        errorMessage.value = 'Lengkapi nama bank, nama pemilik rekening, dan nomor rekening.'
        return
    }

    if (!/^[0-9\s-]{5,50}$/.test(accountNumber)) {
        errorMessage.value = 'Nomor rekening hanya boleh berisi angka (minimal 5 digit).'
        return
    }

    savingBank.value = true
    try {
        const payload = await tenantRequest(`/api/stan/${stan.value.id}`, {
            method: 'PUT',
            body: {
                bank_name: bankName,
                bank_account_name: accountName,
                bank_account_number: accountNumber.replace(/\s+/g, ''),
            },
        })
        syncFromStan(payload.data || stan.value)
        successMessage.value = 'Data rekening pencairan berhasil disimpan dan menunggu verifikasi admin.'
    } catch (error) {
        errorMessage.value = error.message || 'Data rekening gagal disimpan.'
    } finally {
        savingBank.value = false
    }
}
</script>

<template>
    <Head title="Profil Stan Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section>
            <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PENGATURAN TOKO</h2>
            <p class="mt-1 text-sm text-[#111827]">Perbarui informasi publik stan, nomor kontak, dan rekening pencairan dana.</p>
        </section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Akun ini belum memiliki stan yang terhubung. Hubungi administrator untuk memeriksa status pendaftaran tenant.
        </div>
        <div v-if="successMessage" class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <p>{{ successMessage }}</p>
            <button type="button" class="font-semibold" @click="successMessage = ''">×</button>
        </div>
        <div v-if="errorMessage" class="flex items-start justify-between gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p>{{ errorMessage }}</p>
            <button type="button" class="font-semibold" @click="errorMessage = ''">×</button>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.35fr)_minmax(280px,0.8fr)] xl:gap-5">
            <div class="space-y-5">
                <!-- INFORMASI PUBLIK STAN -->
                <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                    <div class="border-b border-[#edf1f6] px-4 py-4 sm:px-6">
                        <h3 class="text-base font-bold text-[#111827] sm:text-lg">Informasi Stan</h3>
                        <p class="mt-1 text-xs text-[#66758a]">Data ini digunakan untuk mengenali stan di katalog Foodcourt.</p>
                    </div>
                    <form class="space-y-5 p-4 sm:p-6" @submit.prevent="saveProfile">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-xl border border-[#dce4ee] bg-[#f5f7fa] text-2xl font-bold text-[#0b3c6f]">
                                <img v-if="previewUrl" :src="previewUrl" alt="Pratinjau logo stan" class="h-full w-full object-cover">
                                <img v-else-if="stan?.logo" :src="imageUrl(stan.logo)" alt="Logo stan" class="h-full w-full object-cover">
                                <span v-else>{{ (form.nama_stan || 'S').trim().slice(0, 1).toUpperCase() }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-[#111827]">Logo Stan</p>
                                <p class="mt-1 text-xs leading-5 text-[#66758a]">Gunakan gambar JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</p>
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="mt-3 block w-full min-w-0 text-xs text-[#475569] file:mr-2 file:rounded-md file:border-0 file:bg-[#edf3fa] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0b3c6f]"
                                    @change="onLogoChange"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Nama stan</label>
                                <input
                                    v-model="form.nama_stan"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Nama stan"
                                    class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"
                                >
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Nomor telepon / WhatsApp</label>
                                <input
                                    v-model="form.phone"
                                    type="tel"
                                    maxlength="30"
                                    placeholder="Contoh: 081234567890"
                                    class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Deskripsi</label>
                            <textarea
                                v-model="form.deskripsi"
                                rows="3"
                                maxlength="255"
                                placeholder="Ceritakan menu atau keunggulan stan secara singkat..."
                                class="w-full resize-y rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"
                            ></textarea>
                            <p class="mt-1 text-right text-[10px] text-[#66758a]">{{ form.deskripsi.length }}/255 karakter</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Kategori stan</label>
                            <select
                                v-model="form.kategori"
                                class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"
                            >
                                <option v-for="category in categories" :key="category.value" :value="category.value">
                                    {{ category.label }}
                                </option>
                            </select>
                        </div>

                        <div class="flex flex-col gap-3 border-t border-[#edf1f6] pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[11px] leading-5 text-[#66758a]">Status aktif atau nonaktif dikelola oleh administrator.</p>
                            <button
                                type="submit"
                                :disabled="saving || !stan"
                                class="min-h-11 w-full rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50 sm:w-auto"
                            >
                                {{ saving ? 'Menyimpan...' : 'Simpan profil stan' }}
                            </button>
                        </div>
                    </form>
                </section>

                <!-- REKENING PENCAIRAN DANA -->
                <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#edf1f6] px-4 py-4 sm:px-6">
                        <div>
                            <h3 class="text-base font-bold text-[#111827] sm:text-lg">Rekening Pencairan Dana</h3>
                            <p class="mt-1 text-xs text-[#66758a]">Rekening bank tujuan untuk pencairan saldo transaksi online QRIS.</p>
                        </div>
                        <span
                            class="inline-flex rounded-full px-3 py-1 text-[11px] font-semibold ring-1 ring-inset"
                            :class="bankStatusInfo.badgeClass"
                        >
                            {{ bankStatusInfo.label }}
                        </span>
                    </div>

                    <form class="space-y-4 p-4 sm:p-6" @submit.prevent="saveBankAccount">
                        <div class="rounded-lg bg-[#f5f7fa] px-3.5 py-3 text-xs leading-5 text-[#475569]">
                            <p>{{ bankStatusInfo.description }}</p>
                            <p v-if="stan?.bank_account_verified_at && stan?.bank_account_status === 'terverifikasi'" class="mt-1 font-medium text-emerald-700">
                                Diverifikasi pada {{ formatDateTime(stan.bank_account_verified_at) }}
                            </p>
                        </div>

                        <div
                            v-if="stan?.bank_account_note"
                            class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs leading-5 text-rose-800"
                        >
                            <strong class="font-bold">Catatan verifikasi admin:</strong> {{ stan.bank_account_note }}
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Nama bank</label>
                                <input
                                    v-model="bankForm.bank_name"
                                    type="text"
                                    list="daftar-bank-umum"
                                    maxlength="100"
                                    placeholder="Contoh: BRI / BNI / Mandiri / BCA"
                                    class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"
                                >
                                <datalist id="daftar-bank-umum">
                                    <option v-for="bank in bankSuggestions" :key="bank" :value="bank" />
                                </datalist>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Nomor rekening</label>
                                <input
                                    v-model="bankForm.bank_account_number"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="50"
                                    placeholder="Masukkan nomor rekening"
                                    class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#111827]">Nama pemilik rekening</label>
                            <input
                                v-model="bankForm.bank_account_name"
                                type="text"
                                maxlength="255"
                                placeholder="Sesuai buku tabungan / rekening bank"
                                class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"
                            >
                        </div>

                        <div class="flex flex-col gap-3 border-t border-[#edf1f6] pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-[11px] leading-5 text-[#66758a]">
                                Setiap perubahan data rekening akan memerlukan verifikasi ulang oleh administrator.
                            </p>
                            <button
                                type="submit"
                                :disabled="savingBank || !stan"
                                class="min-h-11 w-full rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50 sm:w-auto"
                            >
                                {{ savingBank ? 'Menyimpan...' : 'Simpan rekening' }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>

            <!-- SIDEBAR INFORMASI AKUN & RINGKASAN STAN -->
            <div class="space-y-4">
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-base font-bold text-[#111827]">Informasi Akun</h3>
                    <p class="mt-1 text-xs text-[#66758a]">Identitas akun yang masuk ke portal tenant.</p>
                    <div class="mt-5 space-y-4">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Nama pengelola</p>
                            <p class="mt-1 break-words text-sm font-semibold text-[#111827]">{{ user.name || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Email</p>
                            <p class="mt-1 break-all text-sm font-semibold text-[#111827]">{{ user.email || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Peran akun</p>
                            <p class="mt-1 text-sm font-semibold capitalize text-[#111827]">{{ user.role || 'penjual' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Status stan</p>
                            <span
                                class="mt-2 inline-flex rounded-full px-3 py-1 text-[11px] font-semibold"
                                :class="stan?.status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                            >
                                {{ stan?.status === 'aktif' ? 'Aktif' : 'Nonaktif / Menunggu Aktivasi' }}
                            </span>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-base font-bold text-[#111827]">Data Stan</h3>
                    <div class="mt-4 space-y-3 text-xs">
                        <div class="flex justify-between gap-3">
                            <span class="text-[#66758a]">ID Stan</span>
                            <strong class="text-[#111827]">{{ stan?.id || '-' }}</strong>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#66758a]">Telepon</span>
                            <strong class="text-[#111827]">{{ stan?.phone || '-' }}</strong>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#66758a]">Kategori</span>
                            <strong class="capitalize text-[#111827]">{{ stan?.kategori || '-' }}</strong>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#66758a]">Rekening</span>
                            <strong class="text-right text-[#111827]">
                                {{ stan?.bank_name ? `${stan.bank_name} · ${stan.bank_account_number}` : 'Belum diisi' }}
                            </strong>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#66758a]">Status Rekening</span>
                            <strong class="text-[#111827]">{{ bankStatusInfo.label }}</strong>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-[#66758a]">Dibuat</span>
                            <strong class="text-[#111827]">{{ stan?.created_at ? new Date(stan.created_at).toLocaleDateString('id-ID') : '-' }}</strong>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
