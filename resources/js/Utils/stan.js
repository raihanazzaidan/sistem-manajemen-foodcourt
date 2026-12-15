let activeStanContext = {
    role: null,
    stanId: null,
}

export function setStanContext(context = {}) {
    activeStanContext = {
        role: context.role || null,
        stanId: context.stanId ?? null,
    }
}

export function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
}

function readCookie(name) {
    if (typeof document === 'undefined') return ''
    const match = document.cookie.match(new RegExp(`(?:^|;\\s*)${name}=([^;]+)`))
    return match ? decodeURIComponent(match[1]) : ''
}

function appendAdminStanId(url) {
    if (activeStanContext.role !== 'admin') return url

    let stanId = activeStanContext.stanId
    if (!stanId && typeof window !== 'undefined') {
        stanId = new URLSearchParams(window.location.search).get('id_stan')
    }
    if (!stanId) return url

    const target = String(url || '')
    if (!target.startsWith('/api/stan') && !target.startsWith('/api/menus') && !target.startsWith('/api/stans')) {
        return url
    }
    if (/[?&]id_stan=/.test(target)) {
        return url
    }

    const separator = target.includes('?') ? '&' : '?'
    return `${target}${separator}id_stan=${encodeURIComponent(String(stanId))}`
}

export async function stanRequest(url, options = {}) {
    const method = String(options.method || 'GET').toUpperCase()
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(options.headers || {}),
    }

    const requestOptions = {
        method,
        credentials: 'same-origin',
        headers,
    }

    if (!['GET', 'HEAD'].includes(method)) {
        const xsrf = readCookie('XSRF-TOKEN')
        if (xsrf) {
            headers['X-XSRF-TOKEN'] = xsrf
        } else {
            const token = csrfToken()
            if (token) headers['X-CSRF-TOKEN'] = token
        }
    }

    if (options.body !== undefined) {
        if (options.body instanceof FormData) {
            requestOptions.body = options.body
        } else {
            headers['Content-Type'] = 'application/json'
            requestOptions.body = JSON.stringify(options.body)
        }
    }

    const response = await fetch(appendAdminStanId(url), requestOptions)
    const payload = await response.json().catch(() => ({}))

    if (!response.ok) {
        const validationMessage = payload.errors
            ? Object.values(payload.errors).flat().find(Boolean)
            : null
        throw new Error(validationMessage || payload.message || `Permintaan gagal (${response.status}).`)
    }

    return payload
}

export function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0)
}

export function formatNumber(value) {
    return new Intl.NumberFormat('id-ID').format(Number(value) || 0)
}

export function formatDate(value, options = {}) {
    if (!value) return '-'
    const date = new Date(`${String(value).slice(0, 10)}T00:00:00`)
    if (Number.isNaN(date.getTime())) return '-'

    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...options,
    })
}

export function formatDateTime(value) {
    if (!value) return '-'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return '-'

    return date.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    })
}

export function localDate(value = new Date()) {
    if (!value) return ''
    const date = value instanceof Date ? value : new Date(value)
    if (Number.isNaN(date.getTime())) return ''
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
}

export function imageUrl(path) {
    if (!path) return ''
    const value = String(path)
    if (/^https?:\/\//i.test(value)) return value
    if (value.startsWith('/')) return value
    return `/storage/${value}`
}

export function orderStatusLabel(status) {
    return {
        'menunggu pembayaran': 'Menunggu pembayaran',
        'sedang diproses': 'Sedang diproses',
        'siap diambil': 'Siap diambil',
        'selesai': 'Selesai',
        'dibatalkan': 'Dibatalkan',
    }[status] || status || 'Tidak diketahui'
}

export function orderStatusClass(status) {
    return {
        'menunggu pembayaran': 'bg-amber-50 text-amber-700 ring-amber-200',
        'sedang diproses': 'bg-blue-50 text-blue-700 ring-blue-200',
        'siap diambil': 'bg-violet-50 text-violet-700 ring-violet-200',
        'selesai': 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'dibatalkan': 'bg-rose-50 text-rose-700 ring-rose-200',
    }[status] || 'bg-gray-100 text-gray-600 ring-gray-200'
}
