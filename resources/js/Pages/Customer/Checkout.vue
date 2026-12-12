<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import CustomerLayout from '../../Layouts/CustomerLayout.vue'
import CustomerIcon from '../../Components/Customer/CustomerIcon.vue'
import { customerStore, formatRupiah } from '../../Utils/customer'

defineOptions({ layout: CustomerLayout })
const page = usePage()
const cart = computed(() => customerStore.state.cart)
const orderType = ref('take-away')
const tableNumber = ref('')
const note = ref('')
const studentName = computed(() => page.props.auth?.user?.name || 'Mahasiswa UNESA')
const studentEmail = computed(() => page.props.auth?.user?.email || 'mahasiswa@unesa.ac.id')
const submitting = ref(false)
const tables = Array.from({ length: 12 }, (_, index) => index + 1)
const error = ref('')
const groups = computed(() => {
    const map = new Map()
    cart.value.forEach(item => {
        if (!map.has(item.tenantId)) map.set(item.tenantId, { id: item.tenantId, name: item.tenantName, items: [] })
        map.get(item.tenantId).items.push(item)
    })
    return [...map.values()]
})
function submitOrder() {
    if (!cart.value.length) return
    if (orderType.value === 'dine-in' && !tableNumber.value) {
        error.value = 'Pilih nomor meja untuk pesanan dine-in.'
        return
    }
    submitting.value = true
    error.value = ''
    const order = customerStore.createOrder({ orderType: orderType.value, tableNumber: orderType.value === 'dine-in' ? tableNumber.value : null, note: note.value, customerName: studentName.value })
    customerStore.clearCart()
    router.visit(`/customer/pembayaran?order=${encodeURIComponent(order.code)}`)
}
</script>

<template>
    <Head title="Checkout · Foodcourt UNESA"/>
    <div class="space-y-5">
        <div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-[#8a640e]">Satu langkah lagi</p><h1 class="mt-1 text-xl font-bold text-[#172033] sm:text-2xl">Checkout</h1><p class="mt-1 text-xs text-[#66758a] sm:text-sm">Pastikan informasi pesananmu sudah benar.</p></div>
        <div v-if="cart.length" class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-4">
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5"><h2 class="text-sm font-bold text-[#172033]">Informasi pemesan</h2><div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2"><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[11px] text-[#66758a]">Nama mahasiswa</p><p class="mt-1 text-sm font-semibold text-[#172033]">{{ studentName }}</p></div><div class="rounded-lg bg-[#f5f7fa] p-3"><p class="text-[11px] text-[#66758a]">Email</p><p class="mt-1 break-all text-sm font-semibold text-[#172033]">{{ studentEmail }}</p></div></div></section>
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5"><h2 class="text-sm font-bold text-[#172033]">Metode pemesanan</h2><div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2"><button type="button" class="rounded-xl border p-4 text-left transition" :class="orderType === 'take-away' ? 'border-[#0b3c6f] bg-[#edf3fa]' : 'border-[#dce4ee] hover:bg-[#fafbfd]'" @click="orderType = 'take-away'; tableNumber = ''"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-[#0b3c6f]"><CustomerIcon name="receipt"/></span><span class="mt-3 block text-sm font-bold text-[#172033]">Take-away</span><span class="mt-1 block text-xs text-[#66758a]">Ambil pesanan langsung di tenant.</span></button><button type="button" class="rounded-xl border p-4 text-left transition" :class="orderType === 'dine-in' ? 'border-[#0b3c6f] bg-[#edf3fa]' : 'border-[#dce4ee] hover:bg-[#fafbfd]'" @click="orderType = 'dine-in'"><span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-[#0b3c6f]"><CustomerIcon name="store"/></span><span class="mt-3 block text-sm font-bold text-[#172033]">Dine-in</span><span class="mt-1 block text-xs text-[#66758a]">Nikmati makanan di area foodcourt.</span></button></div><div v-if="orderType === 'dine-in'" class="mt-4"><label class="text-xs font-semibold text-[#475569]">Nomor meja</label><select v-model="tableNumber" class="mt-1.5 h-10 w-full rounded-lg border border-[#dce4ee] bg-white px-3 text-xs outline-none focus:border-[#0b3c6f]"><option value="">Pilih meja</option><option v-for="table in tables" :key="table" :value="`M-${String(table).padStart(2, '0')}`">Meja {{ String(table).padStart(2, '0') }}</option></select></div></section>
                <section class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5"><h2 class="text-sm font-bold text-[#172033]">Catatan pesanan</h2><textarea v-model="note" rows="3" maxlength="240" placeholder="Catatan untuk semua tenant (opsional)..." class="mt-3 w-full rounded-lg border border-[#dce4ee] px-3 py-2.5 text-xs outline-none focus:border-[#0b3c6f]"></textarea></section>
            </div>
            <aside class="rounded-xl border border-[#dce4ee] bg-white p-4 shadow-sm sm:p-5 xl:sticky xl:top-28"><h2 class="text-base font-bold text-[#172033]">Ringkasan pesanan</h2><div class="mt-3 space-y-3"><div v-for="group in groups" :key="group.id" class="border-b border-[#edf1f6] pb-3"><p class="text-xs font-bold text-[#0b3c6f]">{{ group.name }}</p><div v-for="item in group.items" :key="item.menuId" class="mt-2 flex justify-between gap-3 text-xs"><span class="min-w-0 text-[#66758a]">{{ item.quantity }}× {{ item.name }}</span><span class="shrink-0 font-semibold text-[#172033]">{{ formatRupiah(item.price * item.quantity) }}</span></div></div></div><div class="mt-4 flex justify-between text-xs text-[#66758a]"><span>Subtotal</span><span>{{ formatRupiah(customerStore.subtotal) }}</span></div><div class="my-3 h-px bg-[#edf1f6]"></div><div class="flex justify-between text-sm font-bold text-[#172033]"><span>Total pembayaran</span><span class="text-[#0b3c6f]">{{ formatRupiah(customerStore.subtotal) }}</span></div><p v-if="error" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ error }}</p><button type="button" class="mt-5 h-11 w-full rounded-lg bg-[#0b3c6f] text-xs font-semibold text-white hover:bg-[#164d80] disabled:bg-slate-300" :disabled="submitting" @click="submitOrder">{{ submitting ? 'Memproses...' : 'Buat pesanan' }}</button><Link href="/customer/cart" class="mt-3 block text-center text-xs font-semibold text-[#0b3c6f] hover:underline">Kembali ke keranjang</Link><p class="mt-3 text-[10px] leading-4 text-[#8b99aa]">Mode demo: pesanan disimpan sementara di browser, belum dikirim ke server.</p></aside>
        </div>
        <section v-else class="rounded-xl border border-dashed border-[#cbd5e1] bg-white px-4 py-14 text-center"><p class="text-sm font-semibold text-[#172033]">Belum ada item untuk checkout</p><Link href="/customer/menu" class="mt-3 inline-flex h-10 items-center rounded-lg bg-[#0b3c6f] px-4 text-xs font-semibold text-white">Jelajahi menu</Link></section>
    </div>
</template>
