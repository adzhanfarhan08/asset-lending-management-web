<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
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

const cards = computed(() => [
    { label: 'Total Aset', value: props.summary.totalAssets, accent: 'text-slate-900' },
    { label: 'Sedang Dipinjam', value: props.summary.borrowedAssets, accent: 'text-indigo-600' },
    { label: 'Tersedia', value: props.summary.availableAssets, accent: 'text-emerald-600' },
    { label: 'Jatuh Tempo', value: props.summary.overdueAssets, accent: 'text-rose-600' },
]);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <div class="space-y-8">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Ringkasan status peminjaman dan ketersediaan aset.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div
                    v-for="card in cards"
                    :key="card.label"
                    class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm"
                >
                    <p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
                    <p class="mt-2 text-3xl font-bold" :class="card.accent">
                        {{ card.value }}
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Aksi Cepat</h2>
                <div class="mt-4 flex flex-wrap gap-3">
                    <span
                        v-if="hasPermission('loans.request')"
                        class="inline-flex items-center rounded-lg bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-700"
                    >
                        Ajukan Peminjaman
                    </span>
                    <span
                        v-if="hasPermission('loans.approve')"
                        class="inline-flex items-center rounded-lg bg-amber-50 px-3.5 py-2 text-sm font-medium text-amber-700"
                    >
                        Verifikasi Permintaan
                    </span>
                    <span
                        v-if="hasPermission('assets.manage')"
                        class="inline-flex items-center rounded-lg bg-emerald-50 px-3.5 py-2 text-sm font-medium text-emerald-700"
                    >
                        Kelola Master Aset
                    </span>
                    <span
                        v-if="hasPermission('users.manage')"
                        class="inline-flex items-center rounded-lg bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-700"
                    >
                        Kelola Pengguna & Role
                    </span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
