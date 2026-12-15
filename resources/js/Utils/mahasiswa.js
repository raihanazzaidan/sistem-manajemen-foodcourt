import { reactive } from 'vue'

const MENU_PLACEHOLDER =
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 240"><rect width="400" height="240" fill="#edf3fa"/><circle cx="200" cy="108" r="34" fill="#c7d8ec"/><path d="M135 178c18-26 42-38 65-38s47 12 65 38" fill="#c7d8ec"/></svg>'
    )

const STAN_PLACEHOLDER =
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><rect width="240" height="240" fill="#0b3c6f"/><path d="M52 96h136l-10-32H62L52 96zm12 16v68h112v-68H64zm36 22h40v46h-40v-46z" fill="#ffffff" fill-opacity="0.9"/></svg>'
    )

export const menuCategories = [
    { id: 'Semua', label: 'Semua', icon: 'grid' },
    { id: 'Makanan', label: 'Makanan', icon: 'utensils' },
    { id: 'Minuman', label: 'Minuman', icon: 'coffee' },
]

function readCookie(name) {
    if (typeof document === 'undefined') return ''
    const match = document.cookie
        .split('; ')
        .find(row => row.startsWith(`${name}=`))
    return match ? decodeURIComponent(match.split('=').slice(1).join('=')) : ''
}

function readCsrfToken() {
    if (typeof document === 'undefined') return ''
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
}

export async function apiRequest(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase()
    const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData

    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(options.headers || {}),
    }

    const xsrfToken = readCookie('XSRF-TOKEN')
    if (xsrfToken) {
        headers['X-XSRF-TOKEN'] = xsrfToken
    } else {
        const csrfToken = readCsrfToken()
        if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken
    }

    let body = options.body
    if (body !== undefined && body !== null && !isFormData && typeof body !== 'string') {
        headers['Content-Type'] = 'application/json'
        body = JSON.stringify(body)
    }

    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
        ...(body !== undefined && body !== null ? { body } : {}),
    })

    const contentType = response.headers.get('content-type') || ''
    const payload = contentType.includes('application/json') ? await response.json() : {}

    if (!response.ok) {
        const validationErrors = payload?.errors ? Object.values(payload.errors).flat() : []
        const message = validationErrors[0] || payload?.message || `Permintaan gagal (${response.status}).`
        const error = new Error(message)
        error.status = response.status
        error.payload = payload
        throw error
    }

    return payload
}

export function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0)
}

export function imageUrl(path, kind = 'menu') {
    if (!path) return kind === 'stan' ? STAN_PLACEHOLDER : MENU_PLACEHOLDER
    const value = String(path).trim()
    if (!value) return kind === 'stan' ? STAN_PLACEHOLDER : MENU_PLACEHOLDER
    if (value.startsWith('http://') || value.startsWith('https://') || value.startsWith('data:') || value.startsWith('/')) {
        return value
    }
    return `/storage/${value.replace(/^\/+/, '')}`
}

export function normalizeCategory(value) {
    const lower = String(value || '').trim().toLowerCase()
    if (lower === 'makanan') return 'Makanan'
    if (lower === 'minuman') return 'Minuman'
    if (lower === 'add on' || lower === 'add-on' || lower === 'addon') return 'Add On'
    return lower ? lower.charAt(0).toUpperCase() + lower.slice(1) : 'Makanan'
}

function mapCartItems(items) {
    if (!Array.isArray(items)) return []
    return items.map(item => {
        const addons = Array.isArray(item.addons) ? item.addons : []
        const addonTotal = addons.reduce((sum, addon) => sum + Number(addon.harga_tambahan || 0), 0)
        const basePrice = Number(item.menu?.harga || 0)

        return {
            id: item.id,
            menuId: item.id_menu,
            tenantId: item.menu?.id_stan ?? item.menu?.stan?.id ?? null,
            name: item.menu?.nama_menu || 'Menu',
            basePrice,
            addonTotal,
            addons,
            addonGroups: Array.isArray(item.menu?.addon_groups) ? item.menu.addon_groups : [],
            price: basePrice + addonTotal,
            image: imageUrl(item.menu?.foto, 'menu'),
            tenantName: item.menu?.stan?.nama_stan || 'Tenant',
            quantity: Number(item.jumlah || 1),
            note: item.catatan || '',
            stok: Number(item.menu?.stok ?? 0),
            layananTakeaway: item.menu?.stan?.pengaturan_operasional?.layanan_takeaway ?? true,
            layananDinein: item.menu?.stan?.pengaturan_operasional?.layanan_dinein ?? true,
            stanNote: item.menu?.stan?.pengaturan_operasional?.catatan_pembeli || '',
            eta: item.menu?.stan?.pengaturan_operasional?.estimasi_siap || '10-15 mnt',
        }
    })
}

const state = reactive({
    cart: [],
    cartStanMenus: {},
    loadingCart: false,
    cartLoaded: false,
    cartError: '',
    orders: [],
    activeOrder: null,
    favoriteMenuIds: [],
    favoriteStanIds: [],
    favoritesLoaded: false,
})

let cartFetchPromise = null
let favoritesFetchPromise = null

function findCartItem(itemIdOrMenuId) {
    return (
        state.cart.find(entry => String(entry.id) === String(itemIdOrMenuId))
        || state.cart.find(entry => String(entry.menuId) === String(itemIdOrMenuId))
    )
}

export const mahasiswaStore = {
    state,

    reset() {
        state.cart = []
        state.cartStanMenus = {}
        state.loadingCart = false
        state.cartLoaded = false
        state.cartError = ''
        state.orders = []
        state.activeOrder = null
        state.favoriteMenuIds = []
        state.favoriteStanIds = []
        state.favoritesLoaded = false
        cartFetchPromise = null
        favoritesFetchPromise = null
    },

    async fetchCart(force = false) {
        if (cartFetchPromise && !force) return cartFetchPromise
        state.loadingCart = true
        state.cartError = ''
        cartFetchPromise = apiRequest('/api/keranjang')
            .then(payload => {
                state.cart = mapCartItems(payload.data?.items)
                state.cartStanMenus = payload.data?.stan_menus && typeof payload.data.stan_menus === 'object'
                    ? payload.data.stan_menus
                    : {}
                state.cartLoaded = true
                return state.cart
            })
            .catch(error => {
                state.cartError = error?.message || 'Gagal memuat keranjang belanja.'
                return state.cart
            })
            .finally(() => {
                state.loadingCart = false
                cartFetchPromise = null
            })
        return cartFetchPromise
    },

    async addToCart(menu, _tenant = null, quantity = 1, note = '', addons = []) {
        const selection = menu?._addonSelection || null
        const resolvedQuantity = selection ? selection.quantity : quantity
        const resolvedNote = selection ? selection.note : note
        const resolvedAddons = selection ? selection.addons : addons
        const trimmedNote = resolvedNote !== undefined && resolvedNote !== null ? String(resolvedNote).trim() : ''
        const body = {
            id_menu: menu.id,
            jumlah: Math.max(1, Number(resolvedQuantity) || 1),
        }
        if (trimmedNote !== '') {
            body.catatan = trimmedNote
        }
        if (Array.isArray(resolvedAddons) && resolvedAddons.length > 0) {
            body.addons = resolvedAddons.map(id => Number(id))
        }
        await apiRequest('/api/keranjang/items', {
            method: 'POST',
            body,
        })
        await this.fetchCart(true)
    },

    async setQuantity(itemIdOrMenuId, quantity) {
        const item = findCartItem(itemIdOrMenuId)
        if (!item) return

        const requestedQty = Number(quantity) || 0
        if (requestedQty <= 0) {
            await this.removeItem(item.id)
            return
        }

        if (item.stok <= 0 && requestedQty > item.quantity) {
            return
        }

        const maxQty = item.stok > 0 ? item.stok : requestedQty
        const nextQty = Math.min(requestedQty, maxQty)
        if (nextQty <= 0) {
            await this.removeItem(item.id)
            return
        }

        await apiRequest(`/api/keranjang/items/${item.id}`, {
            method: 'PUT',
            body: { jumlah: nextQty },
        })
        await this.fetchCart(true)
    },

    async updateItemNote(itemIdOrMenuId, note) {
        const item = findCartItem(itemIdOrMenuId)
        if (!item) return

        const trimmedNote = note !== undefined && note !== null ? String(note).trim() : ''
        await apiRequest(`/api/keranjang/items/${item.id}`, {
            method: 'PUT',
            body: { catatan: trimmedNote || null },
        })
        await this.fetchCart(true)
    },

    async updateItemAddons(itemId, addons = []) {
        await apiRequest(`/api/keranjang/items/${itemId}`, {
            method: 'PUT',
            body: {
                addons: Array.isArray(addons) ? addons.map(id => Number(id)) : [],
            },
        })
        await this.fetchCart(true)
    },

    async removeItem(itemIdOrMenuId) {
        const item = findCartItem(itemIdOrMenuId)
        if (!item) return

        await apiRequest(`/api/keranjang/items/${item.id}`, { method: 'DELETE' })
        await this.fetchCart(true)
    },

    async clearCart() {
        await apiRequest('/api/keranjang', { method: 'DELETE' })
        state.cart = []
    },

    async checkout({ tipe_order, id_meja = null }) {
        const payload = await apiRequest('/api/checkout', {
            method: 'POST',
            body: {
                tipe_order,
                id_meja: tipe_order === 'dine-in' ? Number(id_meja) : null,
            },
        })
        state.cart = []
        state.activeOrder = payload.data || null
        return payload.data
    },

    async fetchTransactions() {
        const payload = await apiRequest('/api/transaksi')
        state.orders = Array.isArray(payload.data) ? payload.data : []
        return state.orders
    },

    async fetchTransaction(kodeTransaksi) {
        const payload = await apiRequest(`/api/transaksi/${encodeURIComponent(kodeTransaksi)}`)
        state.activeOrder = payload.data || null
        return payload.data
    },

    async checkPaymentStatus(kodeTransaksi) {
        const payload = await apiRequest(`/api/transaksi/${encodeURIComponent(kodeTransaksi)}/status`)
        if (payload.data?.transaksi) {
            state.activeOrder = payload.data.transaksi
        }
        return payload.data
    },

    async cancelTransaction(kodeTransaksi) {
        const payload = await apiRequest(`/api/transaksi/${encodeURIComponent(kodeTransaksi)}/batal`, {
            method: 'POST',
        })
        if (payload.data) {
            state.activeOrder = payload.data
        }
        return payload.data
    },

    async requestRefund(kodeTransaksi, alasan, idStan = null) {
        const body = { alasan }
        if (idStan !== null && idStan !== undefined && idStan !== '') {
            body.id_stan = Number(idStan)
        }
        return apiRequest(`/api/transaksi/${encodeURIComponent(kodeTransaksi)}/refund`, {
            method: 'POST',
            body,
        })
    },

    async reorderTransaction(kodeTransaksi) {
        const payload = await apiRequest(`/api/transaksi/${encodeURIComponent(kodeTransaksi)}/pesan-ulang`, {
            method: 'POST',
        })
        await this.fetchCart(true)
        return payload
    },

    async submitReview(pesananId, { rating, komentar = '' }) {
        return apiRequest(`/api/pesanan/${Number(pesananId)}/ulasan`, {
            method: 'POST',
            body: {
                rating: Number(rating),
                komentar: komentar ? String(komentar).trim() : null,
            },
        })
    },

    async fetchFavorites(force = false) {
        if (state.favoritesLoaded && !force) {
            return {
                menu_ids: state.favoriteMenuIds,
                stan_ids: state.favoriteStanIds,
            }
        }
        if (favoritesFetchPromise && !force) return favoritesFetchPromise
        favoritesFetchPromise = apiRequest('/api/favorit')
            .then(payload => {
                state.favoriteMenuIds = Array.isArray(payload.data?.menu_ids) ? payload.data.menu_ids.map(Number) : []
                state.favoriteStanIds = Array.isArray(payload.data?.stan_ids) ? payload.data.stan_ids.map(Number) : []
                state.favoritesLoaded = true
                return payload.data
            })
            .catch(() => ({
                menu_ids: state.favoriteMenuIds,
                stan_ids: state.favoriteStanIds,
            }))
            .finally(() => {
                favoritesFetchPromise = null
            })
        return favoritesFetchPromise
    },

    async toggleFavoriteMenu(menuId) {
        const id = Number(menuId)
        const previous = [...state.favoriteMenuIds]
        const exists = previous.includes(id)
        state.favoriteMenuIds = exists ? previous.filter(item => item !== id) : [...previous, id]

        try {
            const payload = await apiRequest(`/api/favorit/menu/${id}`, { method: 'POST' })
            if (Array.isArray(payload.data?.menu_ids)) {
                state.favoriteMenuIds = payload.data.menu_ids.map(Number)
            }
            return payload
        } catch (error) {
            state.favoriteMenuIds = previous
            throw error
        }
    },

    async toggleFavoriteStan(stanId) {
        const id = Number(stanId)
        const previous = [...state.favoriteStanIds]
        const exists = previous.includes(id)
        state.favoriteStanIds = exists ? previous.filter(item => item !== id) : [...previous, id]

        try {
            const payload = await apiRequest(`/api/favorit/stan/${id}`, { method: 'POST' })
            if (Array.isArray(payload.data?.stan_ids)) {
                state.favoriteStanIds = payload.data.stan_ids.map(Number)
            }
            return payload
        } catch (error) {
            state.favoriteStanIds = previous
            throw error
        }
    },

    isMenuFavorite(menuId) {
        return state.favoriteMenuIds.includes(Number(menuId))
    },

    isStanFavorite(stanId) {
        return state.favoriteStanIds.includes(Number(stanId))
    },

    async updateProfile(data) {
        return apiRequest('/api/mahasiswa/profil', {
            method: 'PUT',
            body: data,
        })
    },

    async updatePassword(data) {
        return apiRequest('/api/mahasiswa/password', {
            method: 'PUT',
            body: data,
        })
    },

    async updateNotificationPreferences(data) {
        return apiRequest('/api/mahasiswa/preferensi', {
            method: 'PUT',
            body: data,
        })
    },

    async fetchAnnouncements() {
        const payload = await apiRequest('/api/pengumuman')
        return Array.isArray(payload.data) ? payload.data : []
    },

    get itemCount() {
        return state.cart.reduce((total, item) => total + Number(item.quantity || 0), 0)
    },

    get subtotal() {
        return state.cart.reduce((total, item) => total + Number(item.price || 0) * Number(item.quantity || 0), 0)
    },

    getCartQuantity(menuId) {
        return state.cart
            .filter(item => String(item.menuId) === String(menuId))
            .reduce((sum, item) => sum + Number(item.quantity || 0), 0)
    },
}
