<script setup>
import { computed, ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import TenantLayout from '../../Layouts/TenantLayout.vue'
import { imageUrl, tenantRequest } from '../../Utils/tenant'

defineOptions({ layout: TenantLayout })

const props = defineProps({ stan: { type: Object, default: null } })
const page = usePage()
const user = computed(() => page.props.auth?.user || {})
const stan = ref(props.stan ? { ...props.stan } : null)
const form = ref({
    nama_stan: props.stan?.nama_stan || '',
    deskripsi: props.stan?.deskripsi || '',
    kategori: props.stan?.kategori || 'makanan berat',
})
const selectedLogo = ref(null)
const fileInput = ref(null)
const saving = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const previewUrl = computed(() => selectedLogo.value ? URL.createObjectURL(selectedLogo.value) : '')

const categories = [
    { label: 'Makanan Berat', value: 'makanan berat' },
    { label: 'Makanan Ringan', value: 'makanan ringan' },
    { label: 'Minuman', value: 'minuman' },
]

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
        body.append('deskripsi', form.value.deskripsi.trim())
        body.append('kategori', form.value.kategori)
        if (selectedLogo.value) body.append('logo', selectedLogo.value)

        const payload = await tenantRequest(`/api/stan/${stan.value.id}`, { method: 'POST', body })
        stan.value = payload.data || stan.value
        form.value.nama_stan = stan.value.nama_stan || form.value.nama_stan
        form.value.deskripsi = stan.value.deskripsi || ''
        form.value.kategori = stan.value.kategori || form.value.kategori
        selectedLogo.value = null
        if (fileInput.value) fileInput.value.value = ''
        successMessage.value = payload.message || 'Profil stan berhasil diperbarui.'
    } catch (error) {
        errorMessage.value = error.message || 'Profil stan gagal diperbarui.'
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <Head title="Profil Stan Tenant" />

    <div class="w-full space-y-5 sm:space-y-7">
        <section><h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">PENGATURAN TOKO</h2><p class="mt-1 text-sm text-[#111827]">Perbarui informasi publik stan dan lihat data akun pengelola.</p></section>

        <div v-if="!stan" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Akun ini belum memiliki stan yang terhubung. Hubungi administrator untuk memeriksa status pendaftaran tenant.</div>
        <div v-if="successMessage" class="flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><p>{{ successMessage }}</p><button type="button" @click="successMessage = ''" class="font-semibold">×</button></div>
        <div v-if="errorMessage" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ errorMessage }}</div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.35fr)_minmax(280px,0.8fr)] xl:gap-5">
            <section class="overflow-hidden rounded-xl border border-[#dce4ee] bg-white shadow-sm">
                <div class="border-b border-[#edf1f6] px-4 py-4 sm:px-6"><h3 class="text-base font-bold text-[#111827] sm:text-lg">Informasi Stan</h3><p class="mt-1 text-xs text-[#66758a]">Data ini digunakan untuk mengenali stan di katalog Foodcourt.</p></div>
                <form class="space-y-5 p-4 sm:p-6" @submit.prevent="saveProfile">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-xl border border-[#dce4ee] bg-[#f5f7fa] text-2xl font-bold text-[#0b3c6f]">
                            <img v-if="previewUrl" :src="previewUrl" alt="Pratinjau logo stan" class="h-full w-full object-cover">
                            <img v-else-if="stan?.logo" :src="imageUrl(stan.logo)" alt="Logo stan" class="h-full w-full object-cover">
                            <span v-else>{{ (form.nama_stan || 'S').trim().slice(0, 1).toUpperCase() }}</span>
                        </div>
                        <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-[#111827]">Logo Stan</p><p class="mt-1 text-xs leading-5 text-[#66758a]">Gunakan gambar JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</p><input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" @change="onLogoChange" class="mt-3 block w-full min-w-0 text-xs text-[#475569] file:mr-2 file:rounded-md file:border-0 file:bg-[#edf3fa] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0b3c6f]"></div>
                    </div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Nama stan</label><input v-model="form.nama_stan" type="text" maxlength="255" placeholder="Nama stan" class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Deskripsi</label><textarea v-model="form.deskripsi" rows="4" maxlength="255" placeholder="Ceritakan menu atau keunggulan stan secara singkat..." class="w-full resize-y rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"></textarea><p class="mt-1 text-right text-[10px] text-[#66758a]">{{ form.deskripsi.length }}/255 karakter</p></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[#111827]">Kategori stan</label><select v-model="form.kategori" class="w-full rounded-lg border border-[#dce4ee] px-3.5 py-3 text-sm outline-none focus:border-[#0b3c6f]"><option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option></select></div>
                    <div class="flex flex-col gap-3 border-t border-[#edf1f6] pt-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-[11px] leading-5 text-[#66758a]">Status aktif atau nonaktif dikelola oleh administrator.</p><button type="submit" :disabled="saving || !stan" class="min-h-11 w-full rounded-lg bg-[#0b3c6f] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80] disabled:opacity-50 sm:w-auto">{{ saving ? 'Menyimpan...' : 'Simpan perubahan' }}</button></div>
                </form>
            </section>

            <div class="space-y-4">
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5">
                    <h3 class="text-base font-bold text-[#111827]">Informasi Akun</h3><p class="mt-1 text-xs text-[#66758a]">Identitas akun yang masuk ke portal tenant.</p>
                    <div class="mt-5 space-y-4">
                        <div><p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Nama pengelola</p><p class="mt-1 break-words text-sm font-semibold text-[#111827]">{{ user.name || '-' }}</p></div>
                        <div><p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Email</p><p class="mt-1 break-all text-sm font-semibold text-[#111827]">{{ user.email || '-' }}</p></div>
                        <div><p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Peran akun</p><p class="mt-1 text-sm font-semibold capitalize text-[#111827]">{{ user.role || 'penjual' }}</p></div>
                        <div><p class="text-[10px] font-bold uppercase tracking-wide text-[#66758a]">Status stan</p><span class="mt-2 inline-flex rounded-full px-3 py-1 text-[11px] font-semibold" :class="stan?.status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ stan?.status === 'aktif' ? 'Aktif' : 'Nonaktif / Menunggu Aktivasi' }}</span></div>
                    </div>
                </section>

                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5"><h3 class="text-base font-bold text-[#111827]">Data Stan</h3><div class="mt-4 space-y-3 text-xs"><div class="flex justify-between gap-3"><span class="text-[#66758a]">ID Stan</span><strong class="text-[#111827]">{{ stan?.id || '-' }}</strong></div><div class="flex justify-between gap-3"><span class="text-[#66758a]">Kategori</span><strong class="capitalize text-[#111827]">{{ stan?.kategori || '-' }}</strong></div><div class="flex justify-between gap-3"><span class="text-[#66758a]">Dibuat</span><strong class="text-[#111827]">{{ stan?.created_at ? new Date(stan.created_at).toLocaleDateString('id-ID') : '-' }}</strong></div></div></section>

                <section class="rounded-xl border border-amber-200 bg-amber-50 p-4"><h3 class="text-sm font-semibold text-amber-900">Informasi pencairan</h3><p class="mt-1 text-xs leading-5 text-amber-900">Pengajuan pencairan dan pengaturan rekening belum terhubung dengan backend pada versi proyek ini. Halaman ini tidak menyimpan data rekening.</p></section>
            </div>
        </div>
    </div>
</template>