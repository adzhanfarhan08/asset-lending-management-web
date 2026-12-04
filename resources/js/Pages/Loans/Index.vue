<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    loans: {
        type: Array,
        default: () => [],
    },
    availableAssets: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: '' }),
    },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const permissions = computed(() => currentUser.value?.permissions ?? []);
const hasPermission = (permission) => permissions.value.includes(permission);

const search = ref(props.filters?.search ?? '');
const statusFilter = ref(props.filters?.status ?? '');
const hasActiveFilters = computed(() => Boolean(search.value || statusFilter.value));

let searchTimeout = null;
const applyFilters = () => {
    router.get(
        '/loans',
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
});

watch(statusFilter, () => {
    applyFilters();
});

const resetFilters = () => {
    search.value = '';
    statusFilter.value = '';
};

const filteredLoans = computed(() => {
    const q = search.value.trim().toLowerCase();
    const status = statusFilter.value;
    return props.loans.filter((loan) => {
        if (status && loan.status !== status) return false;
        if (!q) return true;
        const borrower = (loan.borrower_name || loan.borrower?.name || '').toLowerCase();
        const division = (loan.division || '').toLowerCase();
        const assetName = (loan.asset?.name || '').toLowerCase();
        const assetCode = (loan.asset?.code || '').toLowerCase();
        return (
            borrower.includes(q) ||
            division.includes(q) ||
            assetName.includes(q) ||
            assetCode.includes(q)
        );
    });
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

const form = useForm({
    division: '',
    asset_id: '',
    quantity: 1,
    borrowed_at: '',
    due_at: '',
    notes: '',
});

const selectedAsset = computed(() =>
    props.availableAssets.find((asset) => asset.id === form.asset_id) ?? null
);

const submit = () => {
    form.post('/loans', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
};

const returningLoan = ref(null);

const remainingQuantity = (loan) => {
    if (!loan) return 1;
    const total = Number(loan.quantity ?? 1);
    const returned = Number(loan.returned_quantity ?? 0);
    return Math.max(1, total - returned);
};

const returnForm = useForm({
    return_quantity: 1,
    return_condition: 'good',
    return_notes: '',
});

const openReturnModal = (loan) => {
    returningLoan.value = loan;
    returnForm.reset();
    returnForm.return_quantity = remainingQuantity(loan);
    returnForm.return_condition = 'good';
    returnForm.return_notes = '';
    returnForm.clearErrors();
};

const closeReturnModal = () => {
    if (returnForm.processing) return;
    returningLoan.value = null;
    returnForm.clearErrors();
};

const submitReturn = () => {
    if (!returningLoan.value) return;
    returnForm.post(`/loans/${returningLoan.value.id}/return`, {
        preserveScroll: true,
        onSuccess: () => {
            returningLoan.value = null;
            returnForm.reset();
        },
    });
};

const extendingLoan = ref(null);

const extensionForm = useForm({
    requested_due_at: '',
    extension_reason: '',
});

const openExtensionModal = (loan) => {
    extendingLoan.value = loan;
    extensionForm.reset();
    extensionForm.requested_due_at = '';
    extensionForm.extension_reason = '';
    extensionForm.clearErrors();
};

const closeExtensionModal = () => {
    if (extensionForm.processing) return;
    extendingLoan.value = null;
    extensionForm.clearErrors();
};

const submitExtension = () => {
    if (!extendingLoan.value) return;
    extensionForm.post(`/loans/${extendingLoan.value.id}/extension`, {
        preserveScroll: true,
        onSuccess: () => {
            extendingLoan.value = null;
            extensionForm.reset();
        },
    });
};

const extensionBadgeClass = (status) => {
    switch (status) {
        case 'pending':
            return 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300';
        case 'approved':
            return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
        case 'rejected':
            return 'border-destructive/40 bg-destructive/10 text-destructive';
        default:
            return 'border-border bg-secondary text-secondary-foreground';
    }
};

const extensionStatusLabel = (status) => {
    switch (status) {
        case 'pending':
            return 'Perpanjangan Menunggu';
        case 'approved':
            return 'Diperpanjang';
        case 'rejected':
            return 'Perpanjangan Ditolak';
        default:
            return status;
    }
};

const cancellingLoan = ref(null);
const cancelling = ref(false);

const openCancelModal = (loan) => {
    cancellingLoan.value = loan;
};

const closeCancelModal = () => {
    if (cancelling.value) return;
    cancellingLoan.value = null;
};

const confirmCancelLoan = () => {
    if (!cancellingLoan.value || cancelling.value) return;
    cancelling.value = true;
    router.post(`/loans/${cancellingLoan.value.id}/cancel`, {}, {
        preserveScroll: true,
        onSuccess: () => {
            cancellingLoan.value = null;
        },
        onFinish: () => {
            cancelling.value = false;
        },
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
</script>

<template>
    <Head title="Peminjaman Barang" />

    <AppLayout title="Peminjaman">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">Peminjaman Barang</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Ajukan peminjaman aset dan pantau status pengembalian Anda.
                </p>
            </div>

            <!-- Request Loan Form -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-6">
                <h2 class="text-base font-semibold tracking-tight text-foreground">Ajukan Peminjaman</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pilih aset yang tersedia dan tentukan jadwal peminjaman. Peminjam otomatis tercatat sebagai <span class="font-medium text-foreground">{{ currentUser?.name }}</span>.
                </p>

                <form @submit.prevent="submit" novalidate class="mt-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="space-y-1.5">
                        <label for="division" class="text-sm font-medium text-foreground">Divisi</label>
                        <input
                            id="division"
                            v-model="form.division"
                            type="text"
                            required
                            placeholder="Contoh: IT / Operasional"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.division" class="text-xs text-destructive">{{ form.errors.division }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="borrowed_at" class="text-sm font-medium text-foreground">Tanggal Pinjam</label>
                        <input
                            id="borrowed_at"
                            v-model="form.borrowed_at"
                            type="date"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.borrowed_at" class="text-xs text-destructive">{{ form.errors.borrowed_at }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="asset_id" class="text-sm font-medium text-foreground">Aset (Tersedia)</label>
                        <select
                            id="asset_id"
                            v-model="form.asset_id"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="" disabled>Pilih aset tersedia...</option>
                            <option v-for="asset in availableAssets" :key="asset.id" :value="asset.id">
                                {{ asset.code }} — {{ asset.name }} (Tersedia: {{ asset.available_quantity }} unit)
                            </option>
                        </select>
                        <p v-if="form.errors.asset_id" class="text-xs text-destructive">{{ form.errors.asset_id }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="quantity" class="text-sm font-medium text-foreground">Jumlah Pinjam</label>
                        <input
                            id="quantity"
                            v-model.number="form.quantity"
                            type="number"
                            min="1"
                            :max="selectedAsset?.available_quantity || undefined"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.quantity" class="text-xs text-destructive">{{ form.errors.quantity }}</p>
                    </div>

                    <div v-if="hasPermission('loans.approve')" class="space-y-1.5">
                        <label for="due_at" class="text-sm font-medium text-foreground">Tanggal Jatuh Tempo</label>
                        <input
                            id="due_at"
                            v-model="form.due_at"
                            type="date"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.due_at" class="text-xs text-destructive">{{ form.errors.due_at }}</p>
                    </div>

                    <div class="md:col-span-2 lg:col-span-3 space-y-1.5">
                        <label for="notes" class="text-sm font-medium text-foreground">Catatan / Keperluan</label>
                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="2"
                            placeholder="Jelaskan keperluan peminjaman..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.notes" class="text-xs text-destructive">{{ form.errors.notes }}</p>
                    </div>

                    <div class="md:col-span-2 lg:col-span-3 flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing || availableAssets.length === 0"
                            class="w-full sm:w-auto rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 transition-colors cursor-pointer whitespace-nowrap"
                        >
                            {{ form.processing ? 'Mengajukan...' : 'Ajukan Peminjaman' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Search & Filter Toolbar -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="relative w-full sm:flex-1 sm:min-w-[220px]">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari peminjam, divisi, nama atau kode aset..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                    </div>
                    <div class="w-full sm:w-48">
                        <select
                            v-model="statusFilter"
                            aria-label="Filter Status"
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
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        @click="resetFilters"
                        class="w-full sm:w-auto rounded-lg border border-border bg-secondary px-3 py-2 text-sm font-medium text-secondary-foreground hover:bg-accent transition-colors cursor-pointer whitespace-nowrap"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <!-- Loans Table -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-border bg-muted/40 text-xs font-medium uppercase tracking-wider text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">Nama Peminjam</th>
                                <th class="px-4 py-3">Divisi</th>
                                <th class="px-4 py-3">Aset</th>
                                <th class="px-4 py-3">Jumlah</th>
                                <th class="px-4 py-3">Tanggal Pinjam</th>
                                <th class="px-4 py-3">Jatuh Tempo</th>
                                <th class="px-4 py-3">Catatan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-if="filteredLoans.length === 0">
                                <td colspan="9" class="px-4 py-10 text-center text-muted-foreground">
                                    {{ hasActiveFilters ? 'Tidak ada data peminjaman yang sesuai filter.' : 'Belum ada riwayat peminjaman.' }}
                                </td>
                            </tr>
                            <tr
                                v-for="loan in filteredLoans"
                                :key="loan.id"
                                class="hover:bg-muted/30 transition-colors"
                            >
                                <td class="px-4 py-3 font-medium text-foreground whitespace-nowrap">
                                    {{ loan.borrower_name || loan.borrower?.name || '-' }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">
                                    {{ loan.division || '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-foreground">{{ loan.asset?.name ?? '-' }}</p>
                                    <p class="text-xs font-mono text-muted-foreground">{{ loan.asset?.code ?? '' }}</p>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">
                                    <span>{{ loan.quantity ?? 1 }} unit</span>
                                    <p
                                        v-if="(loan.returned_quantity ?? 0) > 0 && (loan.returned_quantity ?? 0) < (loan.quantity ?? 1)"
                                        class="text-xs text-blue-600 dark:text-blue-400"
                                    >
                                        Kembali {{ loan.returned_quantity }} / {{ loan.quantity ?? 1 }} unit
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">{{ loan.borrowed_at }}</td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">{{ loan.due_at || '-' }}</td>
                                <td class="px-4 py-3 text-muted-foreground max-w-xs truncate">{{ loan.notes || '-' }}</td>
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
                                            v-if="loan.extension_status"
                                            :class="[
                                                'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium',
                                                extensionBadgeClass(loan.extension_status),
                                            ]"
                                        >
                                            {{ extensionStatusLabel(loan.extension_status) }}
                                        </span>
                                        <span
                                            v-if="getOverdueDays(loan) > 0"
                                            class="inline-flex items-center rounded-md border border-destructive/40 bg-destructive/10 px-2 py-0.5 text-xs font-medium text-destructive"
                                        >
                                            Terlambat ({{ getOverdueDays(loan) }} hari)
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button
                                            v-if="loan.status === 'approved' && hasPermission('loans.return')"
                                            type="button"
                                            @click="openReturnModal(loan)"
                                            class="inline-flex items-center rounded-md border border-border bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
                                        >
                                            Kembalikan
                                        </button>
                                        <button
                                            v-if="loan.status === 'approved' && loan.extension_status !== 'pending'"
                                            type="button"
                                            @click="openExtensionModal(loan)"
                                            class="inline-flex items-center rounded-md border border-border bg-background px-2.5 py-1 text-xs font-medium text-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
                                        >
                                            Perpanjang
                                        </button>
                                        <button
                                            v-if="loan.status === 'pending' && currentUser && loan.user_id === currentUser.id"
                                            type="button"
                                            @click="openCancelModal(loan)"
                                            class="inline-flex items-center rounded-md border border-destructive/40 bg-destructive/10 px-2.5 py-1 text-xs font-medium text-destructive hover:bg-destructive/20 transition-colors cursor-pointer"
                                        >
                                            Batalkan
                                        </button>
                                        <span
                                            v-if="
                                                !(loan.status === 'approved' && (hasPermission('loans.return') || loan.extension_status !== 'pending')) &&
                                                !(loan.status === 'pending' && currentUser && loan.user_id === currentUser.id)
                                            "
                                            class="text-xs text-muted-foreground"
                                        >
                                            -
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Return Inspection Modal -->
        <div
            v-if="returningLoan"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
            @click.self="closeReturnModal"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="return-modal-title"
                class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-xl border border-border bg-card text-card-foreground shadow-lg"
            >
                <div class="flex items-start justify-between gap-4 border-b border-border px-6 py-4">
                    <div>
                        <h3 id="return-modal-title" class="text-base font-semibold tracking-tight text-foreground">
                            Pengecekan Pengembalian Aset
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Periksa kondisi barang sebelum mengonfirmasi pengembalian.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeReturnModal"
                        :disabled="returnForm.processing"
                        class="rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer disabled:opacity-50"
                        aria-label="Tutup modal"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitReturn" class="p-6 space-y-4">
                    <div class="rounded-lg border border-border bg-muted/40 p-3.5 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-muted-foreground">Aset</span>
                            <span class="text-xs font-mono text-muted-foreground">{{ returningLoan.asset?.code ?? '-' }}</span>
                        </div>
                        <p class="text-sm font-medium text-foreground">{{ returningLoan.asset?.name ?? '-' }}</p>
                        <p class="text-xs text-muted-foreground">
                            Sisa belum dikembalikan: <span class="font-medium text-foreground">{{ remainingQuantity(returningLoan) }} unit</span>
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="return_quantity" class="block text-sm font-medium text-foreground">
                            Jumlah Dikembalikan
                        </label>
                        <input
                            id="return_quantity"
                            v-model.number="returnForm.return_quantity"
                            type="number"
                            min="1"
                            :max="remainingQuantity(returningLoan)"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="returnForm.errors.return_quantity" class="text-xs text-destructive">
                            {{ returnForm.errors.return_quantity }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="return_condition" class="block text-sm font-medium text-foreground">
                            Kondisi Barang
                        </label>
                        <select
                            id="return_condition"
                            v-model="returnForm.return_condition"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="good">Baik</option>
                            <option value="fair">Cukup</option>
                            <option value="damaged">Rusak</option>
                        </select>
                        <p v-if="returnForm.errors.return_condition" class="text-xs text-destructive">
                            {{ returnForm.errors.return_condition }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="return_notes" class="block text-sm font-medium text-foreground">
                            Catatan Pengecekan <span class="text-xs font-normal text-muted-foreground">(Opsional)</span>
                        </label>
                        <textarea
                            id="return_notes"
                            v-model="returnForm.return_notes"
                            rows="3"
                            placeholder="Catat kondisi fisik, kelengkapan aksesoris, atau temuan lainnya..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="returnForm.errors.return_notes" class="text-xs text-destructive">
                            {{ returnForm.errors.return_notes }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="closeReturnModal"
                            :disabled="returnForm.processing"
                            class="rounded-lg border border-border bg-background px-4 py-2 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground disabled:opacity-50 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="returnForm.processing"
                            class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 transition-colors cursor-pointer"
                        >
                            {{ returnForm.processing ? 'Menyimpan...' : 'Konfirmasi Pengembalian' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Extension Request Modal -->
        <div
            v-if="extendingLoan"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
            @click.self="closeExtensionModal"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="extension-modal-title"
                class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-xl border border-border bg-card text-card-foreground shadow-lg"
            >
                <div class="flex items-start justify-between gap-4 border-b border-border px-6 py-4">
                    <div>
                        <h3 id="extension-modal-title" class="text-base font-semibold tracking-tight text-foreground">
                            Ajukan Perpanjangan Jatuh Tempo
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Usulkan tanggal jatuh tempo baru beserta alasan perpanjangan.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeExtensionModal"
                        :disabled="extensionForm.processing"
                        class="rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer disabled:opacity-50"
                        aria-label="Tutup modal"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitExtension" class="p-6 space-y-4">
                    <div class="rounded-lg border border-border bg-muted/40 p-3.5 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-muted-foreground">Aset</span>
                            <span class="text-xs font-mono text-muted-foreground">{{ extendingLoan.asset?.code ?? '-' }}</span>
                        </div>
                        <p class="text-sm font-medium text-foreground">{{ extendingLoan.asset?.name ?? '-' }}</p>
                        <p class="text-xs text-muted-foreground">
                            Jatuh tempo saat ini: <span class="font-medium text-foreground">{{ extendingLoan.due_at || '-' }}</span>
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="requested_due_at" class="block text-sm font-medium text-foreground">
                            Tanggal Jatuh Tempo Baru
                        </label>
                        <input
                            id="requested_due_at"
                            v-model="extensionForm.requested_due_at"
                            type="date"
                            :min="extendingLoan.due_at || today"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="extensionForm.errors.requested_due_at" class="text-xs text-destructive">
                            {{ extensionForm.errors.requested_due_at }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="extension_reason" class="block text-sm font-medium text-foreground">
                            Alasan Perpanjangan
                        </label>
                        <textarea
                            id="extension_reason"
                            v-model="extensionForm.extension_reason"
                            rows="3"
                            required
                            placeholder="Jelaskan alasan pengajuan perpanjangan jatuh tempo..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="extensionForm.errors.extension_reason" class="text-xs text-destructive">
                            {{ extensionForm.errors.extension_reason }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="closeExtensionModal"
                            :disabled="extensionForm.processing"
                            class="rounded-lg border border-border bg-background px-4 py-2 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground disabled:opacity-50 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="extensionForm.processing"
                            class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 transition-colors cursor-pointer"
                        >
                            {{ extensionForm.processing ? 'Mengirim...' : 'Ajukan Perpanjangan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Cancel Confirmation Modal -->
        <div
            v-if="cancellingLoan"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
            @click.self="closeCancelModal"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="cancel-modal-title"
                class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-xl border border-border bg-card text-card-foreground shadow-lg"
            >
                <div class="flex items-start justify-between gap-4 border-b border-border px-6 py-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-destructive/30 bg-destructive/10 text-destructive">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                                <path d="M12 9v4" />
                                <path d="M12 17h.01" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="cancel-modal-title" class="text-base font-semibold tracking-tight text-foreground">
                                Batalkan Pengajuan Peminjaman
                            </h3>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Tindakan ini tidak dapat dibatalkan setelah dikonfirmasi.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="closeCancelModal"
                        :disabled="cancelling"
                        class="rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer disabled:opacity-50"
                        aria-label="Tutup modal"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="rounded-lg border border-border bg-muted/40 p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-muted-foreground">Aset</span>
                            <span class="text-xs font-mono text-muted-foreground">{{ cancellingLoan.asset?.code ?? '-' }}</span>
                        </div>
                        <p class="text-sm font-medium text-foreground">{{ cancellingLoan.asset?.name ?? '-' }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs text-muted-foreground">
                            <span>
                                Peminjam: <span class="font-medium text-foreground">{{ cancellingLoan.borrower_name || cancellingLoan.borrower?.name || '-' }}</span>
                            </span>
                            <span>
                                Jumlah: <span class="font-medium text-foreground">{{ cancellingLoan.quantity ?? 1 }} unit</span>
                            </span>
                        </div>
                    </div>

                    <p class="text-sm text-muted-foreground">
                        Apakah Anda yakin ingin membatalkan pengajuan peminjaman aset ini?
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="closeCancelModal"
                            :disabled="cancelling"
                            class="rounded-lg border border-border bg-background px-4 py-2 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground disabled:opacity-50 transition-colors cursor-pointer"
                        >
                            Kembali
                        </button>
                        <button
                            type="button"
                            @click="confirmCancelLoan"
                            :disabled="cancelling"
                            class="rounded-lg bg-destructive px-4 py-2 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-50 transition-colors cursor-pointer"
                        >
                            {{ cancelling ? 'Memproses...' : 'Ya, Batalkan' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
