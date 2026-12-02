<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const roles = computed(() => user.value?.roles ?? []);
const permissions = computed(() => user.value?.permissions ?? []);

const hasPermission = (permission) => permissions.value.includes(permission);

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="min-h-screen bg-slate-100 flex flex-col">
        <header class="bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center gap-6">
                    <Link href="/dashboard" class="text-lg font-bold text-slate-900">
                        Asset Lending
                    </Link>

                    <nav class="hidden md:flex items-center gap-4 text-sm font-medium text-slate-600">
                        <Link href="/dashboard" class="text-indigo-600 font-semibold">
                            Dashboard
                        </Link>
                        <span v-if="hasPermission('assets.view')" class="text-slate-500">
                            Aset
                        </span>
                        <span v-if="hasPermission('loans.request')" class="text-slate-500">
                            Peminjaman
                        </span>
                        <span v-if="hasPermission('loans.approve')" class="text-slate-500">
                            Persetujuan
                        </span>
                        <span v-if="hasPermission('users.manage')" class="text-slate-500">
                            Pengguna
                        </span>
                        <span v-if="hasPermission('reports.view')" class="text-slate-500">
                            Laporan
                        </span>
                    </nav>
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <div class="text-sm font-medium text-slate-900">
                            {{ user?.name }}
                        </div>
                        <div class="flex items-center justify-end gap-1 mt-0.5">
                            <span
                                v-for="role in roles"
                                :key="role"
                                class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 capitalize"
                            >
                                {{ role }}
                            </span>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="logout"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition"
                    >
                        Keluar
                    </button>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <slot />
        </main>
    </div>
</template>
