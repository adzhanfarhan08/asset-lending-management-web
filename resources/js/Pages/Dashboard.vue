<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    summary: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const permissions = computed(() => user.value?.permissions ?? []);
const hasPermission = (permission) => permissions.value.includes(permission);

const availabilityPercentage = computed(() => {
    const total = Number(props.summary.totalAssets || 0);
    const available = Number(props.summary.availableAssets || 0);

    if (total <= 0) {
        return 0;
    }

    return Math.min(100, Math.round((available / total) * 100));
});

const cards = computed(() => [
    {
        label: 'Total Aset',
        value: props.summary.totalAssets,
        icon: 'box',
        accent: 'text-foreground',
        badgeClass: 'border-border bg-muted text-foreground',
        iconClass: 'text-foreground',
    },
    {
        label: 'Sedang Dipinjam',
        value: props.summary.borrowedAssets,
        icon: 'arrow',
        accent: 'text-amber-600 dark:text-amber-400',
        badgeClass: 'border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-400',
        iconClass: 'text-amber-600 dark:text-amber-400',
    },
    {
        label: 'Tersedia',
        value: props.summary.availableAssets,
        icon: 'check',
        accent: 'text-emerald-600 dark:text-emerald-400',
        badgeClass: 'border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        iconClass: 'text-emerald-600 dark:text-emerald-400',
        showProgress: true,
    },
    {
        label: 'Jatuh Tempo',
        value: props.summary.overdueAssets,
        icon: 'alert',
        accent: 'text-destructive',
        badgeClass: 'border-destructive/20 bg-destructive/10 text-destructive',
        iconClass: 'text-destructive',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout title="Dashboard">
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-foreground">Dashboard</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Ringkasan status peminjaman dan ketersediaan aset.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="card in cards"
                    :key="card.label"
                    class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-5"
                >
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-medium text-muted-foreground">{{ card.label }}</p>
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border"
                            :class="card.badgeClass"
                        >
                            <svg v-if="card.icon === 'box'" class="h-4 w-4" :class="card.iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                <path d="m3.3 7 8.7 5 8.7-5" />
                                <path d="M12 22V12" />
                            </svg>
                            <svg v-else-if="card.icon === 'arrow'" class="h-4 w-4" :class="card.iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 7h10v10" />
                                <path d="M7 17 17 7" />
                            </svg>
                            <svg v-else-if="card.icon === 'check'" class="h-4 w-4" :class="card.iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <path d="m9 11 3 3L22 4" />
                            </svg>
                            <svg v-else class="h-4 w-4" :class="card.iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="12" x2="12" y1="8" y2="12" />
                                <line x1="12" x2="12.01" y1="16" y2="16" />
                            </svg>
                        </div>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums" :class="card.accent">
                        {{ card.value }}
                    </p>
                    <div v-if="card.showProgress" class="mt-3 space-y-1.5">
                        <div class="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Ketersediaan</span>
                            <span class="font-medium tabular-nums text-foreground">{{ availabilityPercentage }}%</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-emerald-500 dark:bg-emerald-400 transition-all duration-500"
                                :style="{ width: `${availabilityPercentage}%` }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-6">
                <h2 class="text-base font-semibold tracking-tight text-foreground">Aksi Cepat</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Pintasan fitur operasional sesuai hak akses akun Anda.
                </p>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <Link
                        v-if="hasPermission('loans.request')"
                        href="/loans"
                        class="group flex items-start justify-between gap-3 rounded-xl border border-border bg-background p-4 hover:border-primary/40 hover:bg-accent/50 transition-all"
                    >
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border bg-primary/10 text-primary">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 3h5v5" />
                                    <path d="M8 3H3v5" />
                                    <path d="M12 22v-8.3a4 4 0 0 0-1.172-2.872L3 3" />
                                    <path d="m15 9 6-6" />
                                </svg>
                            </div>
                            <div class="space-y-0.5">
                                <p class="text-sm font-medium text-foreground">Ajukan Peminjaman</p>
                                <p class="text-xs text-muted-foreground">Buat permohonan pinjam aset dan pantau status pengembalian.</p>
                            </div>
                        </div>
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:translate-x-0.5 group-hover:text-foreground transition-all" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </Link>

                    <Link
                        v-if="hasPermission('loans.approve')"
                        href="/approvals"
                        class="group flex items-start justify-between gap-3 rounded-xl border border-border bg-background p-4 hover:border-primary/40 hover:bg-accent/50 transition-all"
                    >
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 11l3 3L22 4" />
                                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                </svg>
                            </div>
                            <div class="space-y-0.5">
                                <p class="text-sm font-medium text-foreground">Verifikasi Permintaan</p>
                                <p class="text-xs text-muted-foreground">Tinjau pengajuan peminjaman serta perpanjangan jatuh tempo.</p>
                            </div>
                        </div>
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:translate-x-0.5 group-hover:text-foreground transition-all" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </Link>

                    <Link
                        v-if="hasPermission('assets.manage')"
                        href="/assets"
                        class="group flex items-start justify-between gap-3 rounded-xl border border-border bg-background p-4 hover:border-primary/40 hover:bg-accent/50 transition-all"
                    >
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border bg-muted text-foreground">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                    <path d="m3.3 7 8.7 5 8.7-5" />
                                    <path d="M12 22V12" />
                                </svg>
                            </div>
                            <div class="space-y-0.5">
                                <p class="text-sm font-medium text-foreground">Kelola Master Aset</p>
                                <p class="text-xs text-muted-foreground">Tambah, perbarui stok, dan pantau kondisi inventaris aset.</p>
                            </div>
                        </div>
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:translate-x-0.5 group-hover:text-foreground transition-all" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
