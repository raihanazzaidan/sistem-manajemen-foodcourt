
<script setup>
import { Link } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

// Data sementara
const statistics = [
    { label: 'Tenant Aktif', value: '12', description: 'Seluruh tenant' },
    { label: 'Pesanan Hari Ini', value: '512', description: 'Menu Terjual' },
    { label: 'Pembayaran Berhasil', value: 'Rp8.420.000', description: 'Total Transaksi Berhasil ' },
    { label: 'Dana Belum Dicairkan', value: 'Rp5.920.000', description: 'Total dana tenant yang belum dicairkan' },
]

const financialSummary = [
    { label: 'Total Pembayaran Berhasil', value: 'Rp8.420.000' },
    { label: 'Total Pencairan Berhasil', value: 'Rp2.500.000' },
    { label: 'Dana Belum Dicairkan', value: 'Rp5.920.000' },
]

const topTenants = [
    { name: 'Ayam Geprek Jaya', orders: 86, revenue: 'Rp1.820.000' },
    { name: 'Bakso Malang', orders: 74, revenue: 'Rp1.460.000' },
    { name: 'Es Teh Kampus', orders: 61, revenue: 'Rp645.000' },
]

const incomingPayments = [
    { order: 'FC-0124', tenant: 'Ayam Geprek Jaya', amount: 'Rp45.000', time: '10.32 WIB' },
    { order: 'FC-0123', tenant: 'Bakso Malang', amount: 'Rp32.000', time: '10.18 WIB' },
    { order: 'FC-0122', tenant: 'Es Teh Kampus', amount: 'Rp18.000', time: '09.56 WIB' },
    { order: 'FC-0121', tenant: 'Mie Ayam Pakde', amount: 'Rp28.000', time: '09.42 WIB' },
]
</script>

<template>
    <div class="w-full space-y-7">
<!-- JUDUL -->
        <section>
            <h2 class="text-2xl font-bold tracking-tight text-[#111827] sm:text-3xl">DASHBOARD</h2>
        </section>

<!-- STATISTIK -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            <article v-for="item in statistics" :key="item.label" class="flex min-h-[140px] flex-col justify-between rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-[#64748b]">{{ item.label }}</p>
                <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ item.value }}</p>
                <p class="text-xs text-[#8795a7]">{{ item.description }}</p>
            </article>
        </section>

<!-- KEUANGAN DAN TENANT -->
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-6">
                    <h3 class="text-lg font-bold text-[#10233f]">Ringkasan Keuangan Tenant</h3>
                </div>

                <div class="space-y-3">
                    <div v-for="item in financialSummary" :key="item.label" class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#f5f7fa] p-4">
                        <p class="text-sm font-medium text-[#40516a]">{{ item.label }}</p>
                        <p class="text-base font-bold text-[#111827]">{{ item.value }}</p>
                    </div>
                </div>

                <Link href="/admin/pembayaran" class="mt-5 flex w-full items-center justify-center rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#124d87]">
                    Manajemen Pembayaran
                </Link>
            </article>

<!-- TENANT TERLARIS -->
            <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-6">
                    <h3 class="text-lg font-bold text-[#10233f]">Tenant Terlaris</h3>
                </div>

                <div class="space-y-4">
                    <div v-for="(tenant, index) in topTenants" :key="tenant.name" class="flex items-center justify-between gap-3 rounded-lg border border-[#edf1f6] p-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-sm font-bold text-[#0b3c6f]">{{ index + 1 }}</div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#10233f]">{{ tenant.name }}</p>
                                <p class="mt-1 text-xs text-[#8795a7]">{{ tenant.orders }} pesanan</p>
                            </div>
                        </div>
                        <p class="shrink-0 text-sm font-bold text-[#111827]">{{ tenant.revenue }}</p>
                    </div>
                </div>
            </article>
        </section>

    
<!-- NOTIFIKASI UANG MASUK -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-[#10233f]">Notifikasi Uang Masuk</h3>
                    <p class="mt-1 text-sm text-[#8795a7]">Pembayaran QRIS yang berhasil dikonfirmasi</p>
                </div>
                <Link href="/admin/pembayaran" class="text-sm font-semibold text-[#0b3c6f] hover:underline">
                    Lihat Semua
                </Link>
            </div>

            <div class="divide-y divide-[#edf1f6]">
                <div v-for="payment in incomingPayments" :key="payment.order" class="flex flex-wrap items-center justify-between gap-4 py-4 first:pt-0 last:pb-0">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12.5L10 17L19 7" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#10233f]">Pembayaran berhasil · {{ payment.order }}</p>
                            <p class="mt-1 text-xs text-[#64748b]">{{ payment.tenant }} · {{ payment.time }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-sm font-bold text-[#111827]">{{ payment.amount }}</p>
                            <span class="text-xs font-medium text-emerald-600">Berhasil</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
