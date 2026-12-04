<script setup>
import { computed, reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    loans: {
        type: [Array, Object],
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({}),
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            status: '',
            start_date: '',
            end_date: '',
        }),
    },
});

const filterForm = reactive({
    search: props.filters?.search ?? '',
    status: props.filters?.status ?? '',
    start_date: props.filters?.start_date ?? '',
    end_date: props.filters?.end_date ?? '',
});

const loanRows = computed(() => {
    if (Array.isArray(props.loans)) return props.loans;
    return props.loans?.data ?? [];
});

const today = new Date().toISOString().split('T')[0];

const getOverdueDays = (loan) => {
    if (loan.status !== 'approved' || !loan.due_at) return 0;
    const dueStr = String(loan.due_at).slice(0, 10);
    const todayDate = new Date(`${today}T00:00:00Z`);
    const dueDate = new Date(`${dueStr}T00:00:00Z`);
    if (Number.isNaN(dueDate.getTime())) return 0;
    const diffDays = Math.floor((todayDate.getTime() - dueDate.getTime()) / 86400000);
    return diffDays > 0 ? diffDays : 0;
};

const stats = computed(() => {
    const rows = loanRows.value;
    const total = props.summary?.total ?? props.summary?.totalLoans ?? rows.length;
    const approved =
        props.summary?.approved ??
        props.summary?.activeLoans ??
        rows.filter((item) => item.status === 'approved').length;
    const returned =
        props.summary?.returned ??
        props.summary?.returnedLoans ??
        rows.filter((item) => item.status === 'returned').length;
    const overdue =
        props.summary?.overdue ??
        props.summary?.overdueLoans ??
        rows.filter((item) => getOverdueDays(item) > 0).length;

    return [
        {
            label: 'Total Transaksi',
            value: total,
            accent: 'text-foreground',
            icon: 'list',
        },
        {
            label: 'Sedang Dipinjam',
            value: approved,
            accent: 'text-blue-600 dark:text-blue-400',
            icon: 'clock',
        },
        {
            label: 'Sudah Dikembalikan',
            value: returned,
            accent: 'text-emerald-600 dark:text-emerald-400',
            icon: 'check',
        },
        {
            label: 'Terlambat',
            value: overdue,
            accent: 'text-destructive',
            icon: 'alert',
        },
    ];
});

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (filterForm.search) params.set('search', filterForm.search);
    if (filterForm.status) params.set('status', filterForm.status);
    if (filterForm.start_date) params.set('start_date', filterForm.start_date);
    if (filterForm.end_date) params.set('end_date', filterForm.end_date);
    const query = params.toString();
    return query ? `/reports/export?${query}` : '/reports/export';
});

const applyFilters = () => {
    const query = {};
    if (filterForm.search) query.search = filterForm.search;
    if (filterForm.status) query.status = filterForm.status;
    if (filterForm.start_date) query.start_date = filterForm.start_date;
    if (filterForm.end_date) query.end_date = filterForm.end_date;

    router.get('/reports', query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilters = () => {
    filterForm.search = '';
    filterForm.status = '';
    filterForm.start_date = '';
    filterForm.end_date = '';
    router.get('/reports', {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'pending':
            return 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300';
        case 'approved':
            return 'border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300';
        case 'rejected':
            return 'border-destructive/40 bg-destructive/10 text-destructive';
        case 'returned':
            return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
        case 'cancelled':
            return 'border-border bg-muted text-muted-foreground';
        default:
            return 'border-border bg-secondary text-secondary-foreground';
    }
};

const statusLabel = (status) => {
    switch (status) {
        case 'pending':
            return 'Menunggu';
        case 'approved':
            return 'Disetujui';
        case 'rejected':
            return 'Ditolak';
        case 'returned':
            return 'Dikembalikan';
        case 'cancelled':
            return 'Dibatalkan';
        default:
            return status;
    }
};

const conditionLabel = (condition) => {
    switch (condition) {
        case 'good':
            return 'Baik';
        case 'fair':
            return 'Cukup';
        case 'damaged':
            return 'Rusak';
        default:
            return '-';
    }
};

const formatDate = (value) => {
    if (!value) return '-';
    return String(value).slice(0, 10);
};
</script>

<template>
    <Head title="Laporan Peminjaman" />

    <AppLayout title="Laporan">
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-foreground">Laporan Peminjaman</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Rekap transaksi peminjaman aset, status pengembalian, dan ekspor data CSV.
                    </p>
                </div>

                <a
                    :href="exportUrl"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 transition-colors shrink-0"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" x2="12" y1="15" y2="3" />
                    </svg>
                    <span>Unduh CSV</span>
                </a>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="card in stats"
                    :key="card.label"
                    class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-5"
                >
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-muted-foreground">{{ card.label }}</p>
                        <svg v-if="card.icon === 'list'" class="h-4 w-4 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="8" x2="21" y1="6" y2="6" />
                            <line x1="8" x2="21" y1="12" y2="12" />
                            <line x1="8" x2="21" y1="18" y2="18" />
                            <line x1="3" x2="3.01" y1="6" y2="6" />
                            <line x1="3" x2="3.01" y1="12" y2="12" />
                            <line x1="3" x2="3.01" y1="18" y2="18" />
                        </svg>
                        <svg v-else-if="card.icon === 'clock'" class="h-4 w-4 text-blue-600 dark:text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                        <svg v-else-if="card.icon === 'check'" class="h-4 w-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <path d="m9 11 3 3L22 4" />
                        </svg>
                        <svg v-else class="h-4 w-4 text-destructive" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" x2="12" y1="8" y2="12" />
                            <line x1="12" x2="12.01" y1="16" y2="16" />
                        </svg>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums" :class="card.accent">
                        {{ card.value }}
                    </p>
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-5">
                <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <div class="space-y-1.5">
                        <label for="filter_search" class="block text-sm font-medium text-foreground">Pencarian</label>
                        <input
                            id="filter_search"
                            v-model="filterForm.search"
                            type="text"
                            placeholder="Cari peminjam, divisi, aset..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label for="filter_status" class="block text-sm font-medium text-foreground">Status</label>
                        <select
                            id="filter_status"
                            v-model="filterForm.status"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="">Semua Status</option>
                            <option value="pending">Menunggu</option>
                            <option value="approved">Disetujui</option>
                            <option value="returned">Dikembalikan</option>
                            <option value="rejected">Ditolak</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="start_date" class="block text-sm font-medium text-foreground">Tanggal Mulai</label>
                        <input
                            id="start_date"
                            v-model="filterForm.start_date"
                            type="date"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label for="end_date" class="block text-sm font-medium text-foreground">Tanggal Akhir</label>
                        <input
                            id="end_date"
                            v-model="filterForm.end_date"
                            type="date"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="flex-1 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer"
                        >
                            Terapkan
                        </button>
                        <button
                            type="button"
                            @click="resetFilters"
                            class="rounded-lg border border-border bg-background px-3.5 py-2 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
                        >
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            <!-- Transactions Table -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-border bg-muted/40 text-xs font-medium uppercase tracking-wider text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">Aset</th>
                                <th class="px-4 py-3">Peminjam</th>
                                <th class="px-4 py-3">Divisi</th>
                                <th class="px-4 py-3">Jumlah</th>
                                <th class="px-4 py-3">Tanggal Pinjam</th>
                                <th class="px-4 py-3">Jatuh Tempo</th>
                                <th class="px-4 py-3">Tanggal Kembali</th>
                                <th class="px-4 py-3">Kondisi Kembali</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-if="loanRows.length === 0">
                                <td colspan="9" class="px-4 py-10 text-center text-muted-foreground">
                                    Tidak ada data transaksi yang sesuai dengan filter.
                                </td>
                            </tr>
                            <tr
                                v-for="loan in loanRows"
                                :key="loan.id"
                                class="hover:bg-muted/30 transition-colors"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-medium text-foreground">{{ loan.asset?.name ?? '-' }}</p>
                                    <p class="text-xs font-mono text-muted-foreground">{{ loan.asset?.code ?? '' }}</p>
                                </td>
                                <td class="px-4 py-3 font-medium text-foreground whitespace-nowrap">
                                    {{ loan.borrower_name || loan.borrower?.name || '-' }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">
                                    {{ loan.division || '-' }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap tabular-nums">
                                    {{ loan.quantity ?? 1 }} unit
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap tabular-nums">
                                    {{ formatDate(loan.borrowed_at) }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap tabular-nums">
                                    {{ formatDate(loan.due_at) }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap tabular-nums">
                                    {{ formatDate(loan.returned_at) }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">
                                    {{ conditionLabel(loan.return_condition) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium',
                                                statusBadgeClass(loan.status),
                                            ]"
                                        >
                                            {{ statusLabel(loan.status) }}
                                        </span>
                                        <span
                                            v-if="getOverdueDays(loan) > 0"
                                            class="inline-flex items-center rounded-md border border-destructive/40 bg-destructive/10 px-2 py-0.5 text-xs font-medium text-destructive"
                                        >
                                            Terlambat ({{ getOverdueDays(loan) }} hari)
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
