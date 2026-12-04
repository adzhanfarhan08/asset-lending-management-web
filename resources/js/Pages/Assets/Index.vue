<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    assets: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: '', sort: 'latest' }),
    },
});

const page = usePage();
const permissions = computed(() => page.props.auth?.user?.permissions ?? []);
const hasPermission = (permission) => permissions.value.includes(permission);

const search = ref(props.filters?.search ?? '');
const statusFilter = ref(props.filters?.status ?? '');
const sortBy = ref(props.filters?.sort || 'latest');
const hasActiveFilters = computed(() =>
    Boolean(search.value || statusFilter.value || (sortBy.value && sortBy.value !== 'latest'))
);

let searchTimeout = null;
const applyFilters = () => {
    router.get(
        '/assets',
        {
            search: search.value || undefined,
            status: statusFilter.value || undefined,
            sort: sortBy.value || undefined,
        },
        {
            preserveState: true,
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

watch(sortBy, () => {
    applyFilters();
});

const resetFilters = () => {
    search.value = '';
    statusFilter.value = '';
    sortBy.value = 'latest';
};

const showForm = ref(false);
const editingAsset = ref(null);

const form = useForm({
    name: '',
    category: '',
    code: '',
    quantity: 1,
    status: 'available',
    description: '',
});

const openAddForm = () => {
    if (showForm.value && !editingAsset.value) {
        showForm.value = false;
        return;
    }
    editingAsset.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
};

const openEditForm = (asset) => {
    editingAsset.value = asset;
    form.clearErrors();
    form.name = asset.name ?? '';
    form.category = asset.category ?? '';
    form.code = asset.code ?? '';
    form.quantity = asset.quantity ?? 1;
    form.status = asset.status ?? 'available';
    form.description = asset.description ?? '';
    showForm.value = true;
};

const closeForm = () => {
    showForm.value = false;
    editingAsset.value = null;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            closeForm();
        },
    };

    if (editingAsset.value) {
        form.put(`/assets/${editingAsset.value.id}`, options);
    } else {
        form.post('/assets', options);
    }
};

const deleteAsset = (asset) => {
    if (!confirm(`Hapus aset "${asset.name}" (${asset.code})?`)) return;
    router.delete(`/assets/${asset.id}`, {
        preserveScroll: true,
    });
};

const statusBadgeClass = (status) => {
    switch (status) {
        case 'available':
            return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
        case 'borrowed':
            return 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300';
        case 'damaged':
            return 'border-destructive/40 bg-destructive/10 text-destructive';
        default:
            return 'border-border bg-secondary text-secondary-foreground';
    }
};

const statusLabel = (status) => {
    switch (status) {
        case 'available':
            return 'Tersedia';
        case 'borrowed':
            return 'Dipinjam';
        case 'damaged':
            return 'Rusak';
        default:
            return status;
    }
};
</script>

<template>
    <Head title="Daftar Aset" />

    <AppLayout title="Aset">
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight text-foreground">Daftar Aset</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola inventaris aset, kondisi, dan status ketersediaan.
                    </p>
                </div>

                <button
                    v-if="hasPermission('assets.manage')"
                    type="button"
                    @click="openAddForm"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-xs hover:bg-primary/90 transition-colors cursor-pointer whitespace-nowrap"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path v-if="!showForm || editingAsset" d="M5 12h14" />
                        <path v-if="!showForm || editingAsset" d="M12 5v14" />
                        <path v-if="showForm && !editingAsset" d="M18 6 6 18" />
                        <path v-if="showForm && !editingAsset" d="m6 6 12 12" />
                    </svg>
                    <span>{{ showForm && !editingAsset ? 'Tutup Form' : 'Tambah Aset' }}</span>
                </button>
            </div>

            <!-- Search & Filter Toolbar -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="relative w-full sm:flex-1 sm:min-w-[220px]">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama barang atau kode aset..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                    </div>
                    <div class="w-full sm:w-44">
                        <select
                            v-model="statusFilter"
                            aria-label="Filter Status"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="">Semua Status</option>
                            <option value="available">Tersedia</option>
                            <option value="borrowed">Dipinjam</option>
                            <option value="damaged">Rusak</option>
                        </select>
                    </div>
                    <div class="w-full sm:w-44">
                        <select
                            v-model="sortBy"
                            aria-label="Urutkan"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="latest">Terbaru</option>
                            <option value="code_asc">Kode A-Z</option>
                            <option value="code_desc">Kode Z-A</option>
                            <option value="name_asc">Nama A-Z</option>
                            <option value="name_desc">Nama Z-A</option>
                            <option value="stock_desc">Stok Terbanyak</option>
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

            <!-- Add / Edit Asset Form -->
            <div
                v-if="showForm && hasPermission('assets.manage')"
                class="bg-card text-card-foreground border border-border rounded-xl shadow-xs p-6"
            >
                <h2 class="text-base font-semibold tracking-tight text-foreground">
                    {{ editingAsset ? 'Edit Aset' : 'Tambah Aset Baru' }}
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{
                        editingAsset
                            ? 'Perbarui informasi aset yang dipilih.'
                            : 'Lengkapi informasi aset untuk ditambahkan ke master inventaris.'
                    }}
                </p>

                <form @submit.prevent="submit" novalidate class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="name" class="text-sm font-medium text-foreground">Nama Barang</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                            placeholder="Laptop ThinkPad X1"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="category" class="text-sm font-medium text-foreground">Kategori</label>
                        <input
                            id="category"
                            v-model="form.category"
                            type="text"
                            required
                            placeholder="Elektronik"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.category" class="text-xs text-destructive">{{ form.errors.category }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="code" class="text-sm font-medium text-foreground">Kode Aset</label>
                        <input
                            id="code"
                            v-model="form.code"
                            type="text"
                            required
                            placeholder="AST-001"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.code" class="text-xs text-destructive">{{ form.errors.code }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="quantity" class="text-sm font-medium text-foreground">Jumlah Aset</label>
                        <input
                            id="quantity"
                            v-model.number="form.quantity"
                            type="number"
                            min="1"
                            required
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.quantity" class="text-xs text-destructive">{{ form.errors.quantity }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label for="status" class="text-sm font-medium text-foreground">Status</label>
                        <select
                            id="status"
                            v-model="form.status"
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        >
                            <option value="available">Tersedia</option>
                            <option value="borrowed">Dipinjam</option>
                            <option value="damaged">Rusak</option>
                        </select>
                        <p v-if="form.errors.status" class="text-xs text-destructive">{{ form.errors.status }}</p>
                    </div>

                    <div class="sm:col-span-2 space-y-1.5">
                        <label for="description" class="text-sm font-medium text-foreground">Keterangan (Opsional)</label>
                        <textarea
                            id="description"
                            v-model="form.description"
                            rows="3"
                            placeholder="Spesifikasi atau catatan tambahan aset..."
                            class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                        <p v-if="form.errors.description" class="text-xs text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="closeForm"
                            class="rounded-lg border border-border bg-secondary px-4 py-2 text-sm font-medium text-secondary-foreground hover:bg-accent transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 transition-colors cursor-pointer"
                        >
                            {{ form.processing ? 'Menyimpan...' : editingAsset ? 'Simpan Perubahan' : 'Simpan Aset' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Assets Table -->
            <div class="bg-card text-card-foreground border border-border rounded-xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-border bg-muted/40 text-xs font-medium uppercase tracking-wider text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">Kode Aset</th>
                                <th class="px-4 py-3">Nama Barang</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Jumlah</th>
                                <th class="px-4 py-3">Status</th>
                                <th v-if="hasPermission('assets.manage')" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-if="assets.length === 0">
                                <td :colspan="hasPermission('assets.manage') ? 6 : 5" class="px-4 py-10 text-center text-muted-foreground">
                                    Belum ada data aset yang terdaftar.
                                </td>
                            </tr>
                            <tr
                                v-for="asset in assets"
                                :key="asset.id"
                                class="hover:bg-muted/30 transition-colors"
                            >
                                <td class="px-4 py-3 font-mono text-xs font-medium text-foreground whitespace-nowrap">
                                    {{ asset.code }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-foreground">{{ asset.name }}</p>
                                    <p v-if="asset.description" class="text-xs text-muted-foreground line-clamp-1">
                                        {{ asset.description }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">{{ asset.category }}</td>
                                <td class="px-4 py-3 text-muted-foreground whitespace-nowrap">
                                    {{ asset.available_quantity ?? 1 }} / {{ asset.quantity ?? 1 }} unit
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium',
                                            statusBadgeClass(asset.status),
                                        ]"
                                    >
                                        {{ statusLabel(asset.status) }}
                                    </span>
                                </td>
                                <td v-if="hasPermission('assets.manage')" class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            @click="openEditForm(asset)"
                                            class="inline-flex items-center rounded-md border border-border bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground hover:bg-accent transition-colors cursor-pointer whitespace-nowrap"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            v-if="asset.status !== 'borrowed'"
                                            type="button"
                                            @click="deleteAsset(asset)"
                                            class="inline-flex items-center rounded-md border border-destructive/30 bg-destructive/10 px-2.5 py-1 text-xs font-medium text-destructive hover:bg-destructive hover:text-destructive-foreground transition-colors cursor-pointer whitespace-nowrap"
                                        >
                                            Hapus
                                        </button>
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
