import { reactive } from 'vue'

export const dummyTenants = [
    {
        id: 1,
        nama_stan: 'Warung Bu Siti',
        kategori: 'Makanan Berat',
        deskripsi: 'Masakan rumahan hangat dan mengenyangkan untuk teman kuliah.',
        logo: 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=240&h=240&fit=crop',
        cover: 'https://images.unsplash.com/photo-1552566626-52f8b828add9?w=1000&h=480&fit=crop',
        status: 'aktif',
        rating: '4,8',
        menuCount: 3,
        eta: '10–15 mnt',
        menus: [
            { id: 101, nama_menu: 'Nasi Ayam Sambal', deskripsi: 'Nasi hangat, ayam berbumbu, sambal, dan lalapan segar.', harga: 15000, foto: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=600&h=420&fit=crop', kategori: 'Makanan', stok: 18, rating: 4.9, terjual: 521, harga_normal: 18000, tag: 'Favorit' },
            { id: 102, nama_menu: 'Mie Ayam Pangsit', deskripsi: 'Mie kenyal dengan ayam gurih dan pangsit renyah.', harga: 12000, foto: 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=420&fit=crop', kategori: 'Makanan', stok: 12, rating: 4.8, terjual: 362 },
            { id: 103, nama_menu: 'Ayam Geprek', deskripsi: 'Ayam renyah dengan sambal pilihan.', harga: 16000, foto: 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&h=420&fit=crop', kategori: 'Makanan', stok: 9, rating: 4.9, terjual: 153, tag: 'Pedas' },
        ],
    },
    {
        id: 2,
        nama_stan: 'Kedai Minuman',
        kategori: 'Minuman',
        deskripsi: 'Pilihan minuman segar dan kopi untuk menemani aktivitas kampus.',
        logo: 'https://images.unsplash.com/photo-1511920170033-f8396924c348?w=240&h=240&fit=crop',
        cover: 'https://images.unsplash.com/photo-1559925393-8be0ec4767c8?w=1000&h=480&fit=crop',
        status: 'aktif',
        rating: '4,7',
        menuCount: 3,
        eta: '5–10 mnt',
        menus: [
            { id: 201, nama_menu: 'Es Teh Lemon', deskripsi: 'Teh dingin dengan lemon segar.', harga: 7000, foto: 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=600&h=420&fit=crop', kategori: 'Minuman', stok: 25, rating: 4.8, terjual: 320 },
            { id: 202, nama_menu: 'Kopi Susu Gula Aren', deskripsi: 'Espresso, susu, dan gula aren.', harga: 12000, foto: 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=600&h=420&fit=crop', kategori: 'Minuman', stok: 16, rating: 4.9, terjual: 180, harga_normal: 15000, tag: 'Favorit' },
            { id: 203, nama_menu: 'Matcha Latte', deskripsi: 'Matcha lembut dengan susu segar.', harga: 14000, foto: 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?w=600&h=420&fit=crop', kategori: 'Minuman', stok: 11, rating: 4.7, terjual: 98 },
        ],
    },
    {
        id: 3,
        nama_stan: 'Dapoer Kampus',
        kategori: 'Aneka Olahan',
        deskripsi: 'Menu nusantara dan camilan yang dibuat setiap hari.',
        logo: 'https://images.unsplash.com/photo-1555992336-03a23c7b20ee?w=240&h=240&fit=crop',
        cover: 'https://images.unsplash.com/photo-1559339352-11d035aa65de?w=1000&h=480&fit=crop',
        status: 'aktif',
        rating: '4,9',
        menuCount: 3,
        eta: '10–20 mnt',
        menus: [
            { id: 301, nama_menu: 'Nasi Goreng Kampung', deskripsi: 'Nasi goreng dengan telur dan sayuran.', harga: 14000, foto: 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=600&h=420&fit=crop', kategori: 'Makanan', stok: 14, rating: 4.8, terjual: 245, tag: 'Rekomendasi' },
            { id: 302, nama_menu: 'Mie Goreng Spesial', deskripsi: 'Mie goreng dengan topping sayuran dan telur.', harga: 13000, foto: 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=600&h=420&fit=crop', kategori: 'Makanan', stok: 10, rating: 4.7, terjual: 120 },
            { id: 303, nama_menu: 'Capcay Kuah', deskripsi: 'Sayuran segar dalam kuah gurih.', harga: 12000, foto: 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=600&h=420&fit=crop', kategori: 'Makanan', stok: 7, rating: 4.4, terjual: 38 },
        ],
    },
    {
        id: 4,
        nama_stan: 'Jajanan Sudut',
        kategori: 'Makanan Ringan',
        deskripsi: 'Camilan ringan untuk jeda di antara kelas.',
        logo: 'https://images.unsplash.com/photo-1571091718767-18b5b1457add?w=240&h=240&fit=crop',
        cover: 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=1000&h=480&fit=crop',
        status: 'aktif',
        rating: '4,6',
        menuCount: 2,
        eta: '5–10 mnt',
        menus: [
            { id: 401, nama_menu: 'Kentang Goreng', deskripsi: 'Kentang goreng renyah dengan saus.', harga: 10000, foto: 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=600&h=420&fit=crop', kategori: 'Camilan', stok: 20, rating: 4.8, terjual: 202 },
            { id: 402, nama_menu: 'Roti Panggang Cokelat', deskripsi: 'Roti panggang dengan cokelat leleh.', harga: 9000, foto: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=420&fit=crop', kategori: 'Camilan', stok: 13, rating: 4.4, terjual: 42 },
        ],
    },
]

export const dummyCategories = [
    { id: 'Semua', label: 'Semua', icon: 'grid' },
    { id: 'Makanan', label: 'Makanan', icon: 'utensils' },
    { id: 'Minuman', label: 'Minuman', icon: 'coffee' },
    { id: 'Camilan', label: 'Camilan', icon: 'cookie' },
    { id: 'Favorit', label: 'Favorit', icon: 'heart' },
]

function readStorage(key, fallback) {
    if (typeof window === 'undefined') return fallback
    try {
        const value = window.localStorage.getItem(key)
        return value ? JSON.parse(value) : fallback
    } catch {
        return fallback
    }
}

const state = reactive({
    cart: readStorage('unesa-customer-cart', []),
    orders: readStorage('unesa-customer-orders', []),
    activeOrder: readStorage('unesa-customer-active-order', null),
})

function persist() {
    if (typeof window === 'undefined') return
    try {
        window.localStorage.setItem('unesa-customer-cart', JSON.stringify(state.cart))
        window.localStorage.setItem('unesa-customer-orders', JSON.stringify(state.orders))
        window.localStorage.setItem('unesa-customer-active-order', JSON.stringify(state.activeOrder))
    } catch {
        // Penyimpanan lokal dapat dinonaktifkan oleh browser.
    }
}

export function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value) || 0)
}

export function findMenu(menuId) {
    for (const tenant of dummyTenants) {
        const menu = tenant.menus.find(item => String(item.id) === String(menuId))
        if (menu) return { ...menu, tenant }
    }
    return null
}

export function findTenant(tenantId) {
    return dummyTenants.find(tenant => String(tenant.id) === String(tenantId)) || null
}

export const customerStore = {
    state,
    addToCart(menu, tenant, quantity = 1, note = '') {
        const existing = state.cart.find(item => item.menuId === menu.id)
        if (existing) {
            existing.quantity += quantity
            if (note) existing.note = note
        } else state.cart.push({ menuId: menu.id, tenantId: tenant.id, name: menu.nama_menu, price: menu.harga, image: menu.foto, tenantName: tenant.nama_stan, quantity, note })
        persist()
    },
    setQuantity(menuId, quantity) {
        const item = state.cart.find(entry => entry.menuId === menuId)
        if (!item) return
        if (quantity <= 0) state.cart = state.cart.filter(entry => entry.menuId !== menuId)
        else item.quantity = Math.min(quantity, 99)
        persist()
    },
    removeItem(menuId) {
        state.cart = state.cart.filter(item => item.menuId !== menuId)
        persist()
    },
    clearCart() {
        state.cart = []
        persist()
    },
    get itemCount() {
        return state.cart.reduce((total, item) => total + item.quantity, 0)
    },
    get subtotal() {
        return state.cart.reduce((total, item) => total + item.price * item.quantity, 0)
    },
    createOrder(details) {
        const code = `FCU-${Date.now().toString().slice(-7)}`
        const order = {
            code,
            createdAt: new Date().toISOString(),
            status: 'menunggu pembayaran',
            paymentStatus: 'Menunggu pembayaran',
            items: state.cart.map(item => ({ ...item })),
            subtotal: this.subtotal,
            serviceFee: 0,
            total: this.subtotal,
            ...details,
        }
        state.orders.unshift(order)
        state.activeOrder = order
        persist()
        return order
    },
    markPaid(code) {
        const order = state.orders.find(item => item.code === code) || state.activeOrder
        if (!order) return
        order.paymentStatus = 'Berhasil (simulasi)'
        order.status = 'sedang diproses'
        state.activeOrder = order
        persist()
    },
}
