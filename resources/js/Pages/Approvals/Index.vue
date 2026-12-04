<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    pendingLoans: {
        type: Array,
        default: () => [],
    },
    pendingExtensions: {
        type: Array,
        default: () => [],
    },
    historyLoans: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '' }),
    },
});

const search = ref(props.filters?.search ?? '');

let searchTimeout = null;
const applySearch = () => {
    router.get(
        '/approvals',
        { search: search.value || undefined },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applySearch, 300);
});

const matchesSearch = (loan) => {
    const q = search.value.trim().toLowerCase();
    if (!q) return true;
    const borrower = (loan.borrower?.name || loan.borrower_name || '').toLowerCase();
    const division = (loan.division || '').toLowerCase();
    const assetName = (loan.asset?.name || '').toLowerCase();
    const assetCode = (loan.asset?.code || '').toLowerCase();
    return (
        borrower.includes(q) ||
        division.includes(q) ||
        assetName.includes(q) ||
        assetCode.includes(q)
    );
};

const filteredPendingLoans = computed(() => props.pendingLoans.filter(matchesSearch));
const filteredPendingExtensions = computed(() => props.pendingExtensions.filter(matchesSearch));
const filteredHistoryLoans = computed(() => props.historyLoans.filter(matchesSearch));

const dueDates = reactive({});
const approveErrors = reactive({});

const extensionDueDates = reactive({});
const extensionApproveErrors = reactive({});

const rejectModal = ref({
    open: false,
    type: 'loan',
    loan: null,
});
const rejectReason = ref('');
const rejectError = ref('');
const rejecting = ref(false);

watch(
    () => props.pendingLoans,
    (loans) => {
        loans.forEach((loan) => {
            if (!(loan.id in dueDates)) {
                dueDates[loan.id] = '';
            }
        });
    },
    { immediate: true },
);

watch(
    () => props.pendingExtensions,
    (loans) => {
        loans.forEach((loan) => {
            if (!(loan.id in extensionDueDates)) {
                extensionDueDates[loan.id] = loan.requested_due_at || '';
            }
        });
    },
    { immediate: true },
);

const approveLoan = (loan) => {
    delete approveErrors[loan.id];
    router.post(
        `/approvals/${loan.id}/approve`,
        { due_at: dueDates[loan.id] || '' },
        {
            preserveScroll: true,
            onSuccess: () => {
                delete dueDates[loan.id];
                delete approveErrors[loan.id];
            },
            onError: (errors) => {
                approveErrors[loan.id] = errors.due_at;
            },
        },
    );
};

const openRejectModal = (type, loan) => {
    rejectModal.value = {
        open: true,
        type,
        loan,
    };
    rejectReason.value = '';
    rejectError.value = '';
};

const closeRejectModal = () => {
    if (rejecting.value) return;
    rejectModal.value = {
        open: false,
        type: 'loan',
        loan: null,
    };
    rejectReason.value = '';
    rejectError.value = '';
};

const submitReject = () => {
    if (!rejectModal.value.loan || rejecting.value) return;

    const { type, loan } = rejectModal.value;
    const url =
        type === 'extension'
            ? `/approvals/${loan.id}/extension/reject`
            : `/approvals/${loan.id}/reject`;
    const payload =
        type === 'extension'
            ? { reason: rejectReason.value }
            : { rejection_reason: rejectReason.value };

    rejectError.value = '';
    rejecting.value = true;

    router.post(url, payload, {
        preserveScroll: true,
        onSuccess: () => {
            rejecting.value = false;
            closeRejectModal();
        },
        onError: (errors) => {
            rejecting.value = false;
            rejectError.value =
                errors.rejection_reason ||
                errors.reason ||
                Object.values(errors)[0] ||
                'Gagal memproses penolakan.';
        },
        onFinish: () => {
            rejecting.value = false;
        },
    });
};

const approveExtension = (loan) => {
    delete extensionApproveErrors[loan.id];
    router.post(
        `/approvals/${loan.id}/extension/approve`,
        { due_at: extensionDueDates[loan.id] || '' },
        {
            preserveScroll: true,
            onSuccess: () => {
                delete extensionDueDates[loan.id];
                delete extensionApproveErrors[loan.id];
            },
            onError: (errors) => {
                extensionApproveErrors[loan.id] = errors.due_at || errors.requested_due_at;
            },
        },
    );
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'approved':
            return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
        case 'rejected':
            return 'border-destructive/40 bg-destructive/10 text-destructive';
        case 'returned':
            return 'border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300';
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
    <Head title="Persetujuan Peminjaman" />

    <AppLayout title="Persetujuan">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">Persetujuan Peminjaman</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Verifikasi pengajuan peminjaman aset yang menunggu persetujuan.
                </p>
            </div>

            <!-- Search Toolbar -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari peminjam, divisi, nama atau kode aset..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                    </div>
                    <button
                        v-if="search"
                        type="button"
                        @click="search = ''"
                        class="w-full sm:w-auto rounded-lg border border-border bg-secondary px-3 py-2 text-sm font-medium text-secondary-foreground hover:bg-accent transition-colors cursor-pointer whitespace-nowrap"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <!-- Pending Approvals -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold tracking-tight text-foreground">Menunggu Persetujuan</h2>
                    <span class="inline-flex items-center rounded-md bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground">
                        {{ filteredPendingLoans.length }} pengajuan
                    </span>
                </div>

                <div v-if="filteredPendingLoans.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    {{ search ? 'Tidak ada pengajuan yang sesuai pencarian.' : 'Tidak ada pengajuan peminjaman yang menunggu persetujuan.' }}
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="loan in filteredPendingLoans"
                        :key="loan.id"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-background p-4 lg:flex-row lg:items-center lg:justify-between"
                    >
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-foreground">{{ loan.asset?.name ?? '-' }}</span>
                                <span class="font-mono text-xs text-muted-foreground">({{ loan.asset?.code ?? '-' }})</span>
                                <span class="inline-flex items-center rounded-md border border-border bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground">
                                    {{ loan.quantity ?? 1 }} unit
                                </span>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Peminjam: <span class="font-medium text-foreground">{{ loan.borrower?.name ?? '-' }}</span>
                                · {{ loan.borrowed_at }} s/d {{ loan.due_at || '-' }}
                            </p>
                            <p v-if="loan.notes" class="text-xs text-muted-foreground">
                                Catatan: {{ loan.notes }}
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-start gap-2.5 lg:shrink-0">
                            <div class="flex flex-col gap-1 sm:w-48 shrink-0">
                                <label :for="`due-at-${loan.id}`" class="text-[11px] font-medium text-muted-foreground">
                                    Tanggal Jatuh Tempo
                                </label>
                                <input
                                    :id="`due-at-${loan.id}`"
                                    v-model="dueDates[loan.id]"
                                    type="date"
                                    :min="loan.borrowed_at"
                                    :class="[
                                        'w-full rounded-lg border bg-background px-3 py-1.5 text-xs text-foreground focus:outline-none focus:ring-2 focus:ring-ring',
                                        approveErrors[loan.id] ? 'border-destructive' : 'border-input',
                                    ]"
                                />
                                <p v-if="approveErrors[loan.id]" class="text-xs leading-snug text-destructive">
                                    {{ approveErrors[loan.id] }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2 w-full sm:w-auto sm:pt-5">
                                <button
                                    type="button"
                                    @click="approveLoan(loan)"
                                    class="flex-1 sm:flex-none rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer whitespace-nowrap"
                                >
                                    Setujui
                                </button>
                                <button
                                    type="button"
                                    @click="openRejectModal('loan', loan)"
                                    class="flex-1 sm:flex-none rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-1.5 text-xs font-medium text-destructive hover:bg-destructive hover:text-destructive-foreground transition-colors cursor-pointer whitespace-nowrap"
                                >
                                    Tolak
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Extensions -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold tracking-tight text-foreground">Pengajuan Perpanjangan Jatuh Tempo</h2>
                    <span class="inline-flex items-center rounded-md bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground">
                        {{ filteredPendingExtensions.length }} pengajuan
                    </span>
                </div>

                <div v-if="filteredPendingExtensions.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    {{ search ? 'Tidak ada pengajuan perpanjangan yang sesuai pencarian.' : 'Tidak ada pengajuan perpanjangan jatuh tempo yang menunggu persetujuan.' }}
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="loan in filteredPendingExtensions"
                        :key="`ext-${loan.id}`"
                        class="flex flex-col gap-4 rounded-lg border border-border bg-background p-4 lg:flex-row lg:items-center lg:justify-between"
                    >
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-foreground">{{ loan.asset?.name ?? '-' }}</span>
                                <span class="font-mono text-xs text-muted-foreground">({{ loan.asset?.code ?? '-' }})</span>
                                <span class="inline-flex items-center rounded-md border border-border bg-secondary px-2 py-0.5 text-xs font-medium text-secondary-foreground">
                                    {{ loan.quantity ?? 1 }} unit
                                </span>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Peminjam: <span class="font-medium text-foreground">{{ loan.borrower?.name ?? loan.borrower_name ?? '-' }}</span>
                                · Jatuh tempo saat ini: <span class="font-medium text-foreground">{{ loan.due_at || '-' }}</span>
                                · Diajukan hingga: <span class="font-medium text-foreground">{{ loan.requested_due_at || '-' }}</span>
                            </p>
                            <p v-if="loan.extension_reason" class="text-xs text-muted-foreground">
                                Alasan: {{ loan.extension_reason }}
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-start gap-2.5 lg:shrink-0">
                            <div class="flex flex-col gap-1 sm:w-48 shrink-0">
                                <label :for="`ext-due-at-${loan.id}`" class="text-[11px] font-medium text-muted-foreground">
                                    Jatuh Tempo Disetujui
                                </label>
                                <input
                                    :id="`ext-due-at-${loan.id}`"
                                    v-model="extensionDueDates[loan.id]"
                                    type="date"
                                    :min="loan.due_at || loan.borrowed_at"
                                    :class="[
                                        'w-full rounded-lg border bg-background px-3 py-1.5 text-xs text-foreground focus:outline-none focus:ring-2 focus:ring-ring',
                                        extensionApproveErrors[loan.id] ? 'border-destructive' : 'border-input',
                                    ]"
                                />
                                <p v-if="extensionApproveErrors[loan.id]" class="text-xs leading-snug text-destructive">
                                    {{ extensionApproveErrors[loan.id] }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2 w-full sm:w-auto sm:pt-5">
                                <button
                                    type="button"
                                    @click="approveExtension(loan)"
                                    class="flex-1 sm:flex-none rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground hover:bg-primary/90 transition-colors cursor-pointer whitespace-nowrap"
                                >
                                    Setujui Perpanjangan
                                </button>
                                <button
                                    type="button"
                                    @click="openRejectModal('extension', loan)"
                                    class="flex-1 sm:flex-none rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-1.5 text-xs font-medium text-destructive hover:bg-destructive hover:text-destructive-foreground transition-colors cursor-pointer whitespace-nowrap"
                                >
                                    Tolak
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Decision History -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-border">
                    <h2 class="text-base font-semibold tracking-tight text-foreground">Riwayat Keputusan</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-border bg-muted/40 text-xs font-medium uppercase tracking-wider text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">Aset</th>
                                <th class="px-4 py-3">Jumlah</th>
                                <th class="px-4 py-3">Peminjam</th>
                                <th class="px-4 py-3">Jadwal</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-if="filteredHistoryLoans.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">
                                    {{ search ? 'Tidak ada riwayat keputusan yang sesuai pencarian.' : 'Belum ada riwayat keputusan persetujuan.' }}
                                </td>
                            </tr>
                            <tr
                                v-for="loan in filteredHistoryLoans"
                                :key="loan.id"
                                class="hover:bg-muted/30 transition-colors"
                            >
                                <td class="px-4 py-3">
                                    <p class="font-medium text-foreground">{{ loan.asset?.name ?? '-' }}</p>
                                    <p class="text-xs font-mono text-muted-foreground">{{ loan.asset?.code ?? '' }}</p>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">
                                    {{ loan.quantity ?? 1 }} unit
                                </td>
                                <td class="px-4 py-3 text-foreground">{{ loan.borrower?.name ?? '-' }}</td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">
                                    {{ loan.borrowed_at }} — {{ loan.due_at }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium',
                                            statusBadgeClass(loan.status),
                                        ]"
                                    >
                                        {{ statusLabel(loan.status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground max-w-xs truncate">
                                    {{ loan.rejection_reason || loan.notes || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Reject Confirmation Modal -->
        <div
            v-if="rejectModal.open && rejectModal.loan"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
            @click.self="closeRejectModal"
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="reject-modal-title"
                class="w-full max-w-md max-h-[90vh] overflow-y-auto bg-card text-card-foreground border border-border rounded-xl shadow-lg"
            >
                <div class="flex items-start justify-between gap-4 border-b border-border px-6 py-4">
                    <div>
                        <h3 id="reject-modal-title" class="text-base font-semibold tracking-tight text-foreground">
                            {{
                                rejectModal.type === 'extension'
                                    ? 'Tolak Perpanjangan Jatuh Tempo'
                                    : 'Tolak Pengajuan Peminjaman'
                            }}
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Konfirmasikan penolakan dan berikan alasan jika diperlukan.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeRejectModal"
                        :disabled="rejecting"
                        class="rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer disabled:opacity-50"
                        aria-label="Tutup modal"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitReject" class="p-6 space-y-4">
                    <div class="rounded-lg border border-border bg-muted/40 p-3.5 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-muted-foreground">Aset</span>
                            <span class="text-xs font-mono text-muted-foreground">{{ rejectModal.loan.asset?.code ?? '-' }}</span>
                        </div>
                        <p class="text-sm font-medium text-foreground">{{ rejectModal.loan.asset?.name ?? '-' }}</p>
                        <p class="text-xs text-muted-foreground">
                            Peminjam:
                            <span class="font-medium text-foreground">
                                {{ rejectModal.loan.borrower?.name ?? rejectModal.loan.borrower_name ?? '-' }}
                            </span>
                            · Jumlah:
                            <span class="font-medium text-foreground">{{ rejectModal.loan.quantity ?? 1 }} unit</span>
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="reject-reason-textarea" class="block text-sm font-medium text-foreground">
                            Alasan Penolakan (Opsional)
                        </label>
                        <textarea
                            id="reject-reason-textarea"
                            v-model="rejectReason"
                            rows="3"
                            placeholder="Tuliskan alasan penolakan jika diperlukan (opsional)..."
                            :class="[
                                'w-full rounded-lg border bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring',
                                rejectError ? 'border-destructive' : 'border-input',
                            ]"
                        ></textarea>
                        <p v-if="rejectError" class="text-xs text-destructive">
                            {{ rejectError }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="closeRejectModal"
                            :disabled="rejecting"
                            class="rounded-lg border border-border bg-secondary px-4 py-2 text-sm font-medium text-secondary-foreground hover:bg-accent transition-colors cursor-pointer disabled:opacity-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="rejecting"
                            class="rounded-lg bg-destructive px-4 py-2 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 transition-colors cursor-pointer disabled:opacity-50"
                        >
                            {{ rejecting ? 'Memproses...' : 'Konfirmasi Tolak' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
