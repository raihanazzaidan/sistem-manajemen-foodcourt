
<script setup>
import { Link } from '@inertiajs/vue3'
import AdminLayout from '../../Layouts/AdminLayout.vue'

defineOptions({ layout: AdminLayout })

// Data sementara
const statistics = [
    { label: 'Tenant Aktif', value: '12', description: 'Seluruh tenant' },
    { label: 'Pesanan Hari Ini', value: '512', description: 'Menu Terjual' },
    { label: 'Pembayaran Berhasil', value: 'Rp8.420.000', description: 'Total Transaksi Berhasil' },
    { label: 'Dana Belum Dicairkan', value: 'Rp5.920.000', description: 'Total dana tenant yang belum dicairkan' },
]

const orderStatusSummary = [
    { label: 'Menunggu Pembayaran', description: 'Menunggu pembayaran mahasiswa', count: 38, dotClass: 'bg-[#D97706]', badgeClass: 'bg-amber-50 text-[#D97706]' },
    { label: 'Menunggu Konfirmasi', description: 'Menunggu verifikasi pembayaran', count: 24, dotClass: 'bg-[#D97706]', badgeClass: 'bg-amber-50 text-[#D97706]' },
    { label: 'Dibayar', description: 'Pembayaran telah dikonfirmasi', count: 22, dotClass: 'bg-[#2563EB]', badgeClass: 'bg-blue-50 text-[#2563EB]' },
    { label: 'Diproses', description: 'Pesanan sedang disiapkan tenant', count: 112, dotClass: 'bg-[#2563EB]', badgeClass: 'bg-blue-50 text-[#2563EB]' },
    { label: 'Siap Diambil', description: 'Pesanan siap diserahkan', count: 24, dotClass: 'bg-[#16A34A]', badgeClass: 'bg-green-50 text-[#16A34A]' },
    { label: 'Selesai', description: 'Pesanan telah diselesaikan', count: 292, dotClass: 'bg-[#16A34A]', badgeClass: 'bg-green-50 text-[#16A34A]' },
]

const totalDailyOrders = orderStatusSummary.reduce((total, item) => total + item.count, 0)

const dailyTenantTransactions = [
    { name: 'Ayam Geprek Jaya', ordersToday: 86, completedRevenue: 'Rp1.820.000' },
    { name: 'Bakso Malang', ordersToday: 74, completedRevenue: 'Rp1.460.000' },
    { name: 'Es Teh Kampus', ordersToday: 61, completedRevenue: 'Rp645.000' },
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
                <p class="text-sm font-medium text-[#111827]">{{ item.label }}</p>
                <p class="break-words text-2xl font-bold tracking-tight text-[#111827] sm:text-[28px]">{{ item.value }}</p>
                <p class="text-xs text-[#111827]">{{ item.description }}</p>
            </article>
        </section>

<!-- RINGKASAN STATUS PESANAN DAN TRANSAKSI TENANT -->
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">Status Pesanan Hari Ini</h3>
                        <p class="mt-1 text-xs text-[#111827]">Ringkasan seluruh aktivitas pesanan foodcourt.</p>
                    </div>
                    <span class="rounded-full bg-[#edf3fa] px-3 py-1 text-xs font-semibold text-[#0b3c6f]">Hari Ini</span>
                </div>

                <div class="space-y-3">
                    <div v-for="item in orderStatusSummary" :key="item.label" class="flex items-center justify-between gap-3 rounded-lg bg-[#f5f7fa] p-3 sm:p-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="item.dotClass"></span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#111827]">{{ item.label }}</p>
                                <p class="mt-1 text-xs text-[#111827]">{{ item.description }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-md px-3 py-1.5 text-sm font-bold" :class="item.badgeClass">{{ item.count }}</span>
                    </div>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-[#edf1f6] pt-4">
                    <p class="text-sm font-semibold text-[#111827]">Total Pesanan Hari Ini</p>
                    <p class="text-lg font-bold text-[#111827]">{{ totalDailyOrders }} Pesanan</p>
                </div>

                <Link href="/admin/pesanan" class="mt-5 flex w-full items-center justify-center rounded-lg bg-[#0b3c6f] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#164d80]">
                    Lihat Pemantauan Pesanan
                </Link>
            </article>

<!-- TRANSAKSI HARIAN PER TENANT -->
            <article class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-[#111827]">Transaksi Harian per Tenant</h3>
                        <p class="mt-1 text-xs text-[#111827]">Jumlah pesanan dan penjualan pesanan selesai.</p>
                    </div>
                    <span class="rounded-full bg-[#edf3fa] px-3 py-1 text-xs font-semibold text-[#0b3c6f]">Hari Ini</span>
                </div>

                <div class="space-y-4">
                    <div v-for="tenant in dailyTenantTransactions" :key="tenant.name" class="flex items-center justify-between gap-3 rounded-lg border border-[#edf1f6] p-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#edf3fa] text-[#0b3c6f]">
                                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#111827]">{{ tenant.name }}</p>
                                <p class="mt-1 text-xs text-[#111827]">{{ tenant.ordersToday }} pesanan hari ini</p>
                            </div>
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="text-xs text-[#111827]">Penjualan Selesai</p>
                            <p class="mt-1 text-sm font-bold text-[#111827]">{{ tenant.completedRevenue }}</p>
                        </div>
                    </div>
                </div>

                <Link href="/admin/pesanan" class="mt-5 flex w-full items-center justify-center rounded-lg border border-[#dce4ee] px-4 py-3 text-sm font-semibold text-[#0b3c6f] transition hover:bg-[#f5f7fa]">
                    Lihat Pemantauan Pesanan
                </Link>
            </article>
        </section>

<!-- NOTIFIKASI UANG MASUK -->
        <section class="rounded-xl border border-[#dce4ee] bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-bold text-[#111827]">Transaksi Masuk</h3>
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
                            <p class="text-sm font-semibold text-[#111827]">Pembayaran berhasil · {{ payment.order }}</p>
                            <p class="mt-1 text-xs text-[#111827]">{{ payment.tenant }} · {{ payment.time }}</p>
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
