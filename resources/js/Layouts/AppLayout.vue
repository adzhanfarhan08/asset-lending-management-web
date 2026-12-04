<script setup>
import { computed, h, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const roles = computed(() => user.value?.roles ?? []);
const permissions = computed(() => user.value?.permissions ?? []);

const hasPermission = (permission) => !permission || permissions.value.includes(permission);

const displayRoleOrName = computed(() => {
    const primaryRole = roles.value[0];
    if (primaryRole) {
        return primaryRole.charAt(0).toUpperCase() + primaryRole.slice(1);
    }
    return user.value?.name || 'Pengguna';
});

const flashSuccessVisible = ref(false);
const flashErrorVisible = ref(false);

watch(
    () => page.props.flash?.success,
    (val) => {
        flashSuccessVisible.value = Boolean(val);
    },
    { immediate: true },
);

watch(
    () => page.props.flash?.error,
    (val) => {
        flashErrorVisible.value = Boolean(val);
    },
    { immediate: true },
);

const NavIcon = ({ name }) => {
    const svgProps = {
        class: 'h-4 w-4 shrink-0',
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        'stroke-width': '2',
        'stroke-linecap': 'round',
        'stroke-linejoin': 'round',
    };

    switch (name) {
        case 'dashboard':
            return h('svg', svgProps, [
                h('rect', { width: '7', height: '9', x: '3', y: '3', rx: '1' }),
                h('rect', { width: '7', height: '5', x: '14', y: '3', rx: '1' }),
                h('rect', { width: '7', height: '9', x: '14', y: '12', rx: '1' }),
                h('rect', { width: '7', height: '5', x: '3', y: '16', rx: '1' }),
            ]);
        case 'box':
            return h('svg', svgProps, [
                h('path', { d: 'M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z' }),
                h('path', { d: 'm3.3 7 8.7 5 8.7-5' }),
                h('path', { d: 'M12 22V12' }),
            ]);
        case 'clipboard':
            return h('svg', svgProps, [
                h('rect', { width: '8', height: '4', x: '8', y: '2', rx: '1', ry: '1' }),
                h('path', { d: 'M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2' }),
                h('path', { d: 'M12 11h4' }),
                h('path', { d: 'M12 16h4' }),
                h('path', { d: 'M8 11h.01' }),
                h('path', { d: 'M8 16h.01' }),
            ]);
        case 'check':
            return h('svg', svgProps, [
                h('path', { d: 'M22 11.08V12a10 10 0 1 1-5.93-9.14' }),
                h('path', { d: 'm9 11 3 3L22 4' }),
            ]);
        case 'users':
            return h('svg', svgProps, [
                h('path', { d: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2' }),
                h('circle', { cx: '9', cy: '7', r: '4' }),
                h('path', { d: 'M22 21v-2a4 4 0 0 0-3-3.87' }),
                h('path', { d: 'M16 3.13a4 4 0 0 1 0 7.75' }),
            ]);
        case 'chart':
            return h('svg', svgProps, [
                h('path', { d: 'M3 3v18h18' }),
                h('path', { d: 'M18 17V9' }),
                h('path', { d: 'M13 17V5' }),
                h('path', { d: 'M8 17v-3' }),
            ]);
        default:
            return h('svg', svgProps, [
                h('path', { d: 'M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z' }),
                h('circle', { cx: '12', cy: '12', r: '3' }),
            ]);
    }
};

const userInitials = computed(() => {
    const name = user.value?.name?.trim();
    if (!name) return 'U';
    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
});

const sidebarCollapsed = ref(false);
const mobileOpen = ref(false);
const isDark = ref(false);

onMounted(() => {
    isDark.value = document.documentElement.classList.contains('dark');
});

const toggleTheme = () => {
    isDark.value = !isDark.value;
    document.documentElement.classList.toggle('dark', isDark.value);
    localStorage.setItem('theme', isDark.value ? 'dark' : 'light');
};

const isActive = (href) => {
    if (!href) return false;
    return page.url.startsWith(href);
};

const menuGroups = computed(() => [
    {
        label: 'Ringkasan',
        items: [
            { label: 'Dashboard', href: '/dashboard', icon: 'dashboard', permission: null },
        ],
    },
    {
        label: 'Operasional',
        items: [
            { label: 'Aset', href: '/assets', icon: 'box', permission: 'assets.view' },
            { label: 'Peminjaman', href: '/loans', icon: 'clipboard', permission: 'loans.request' },
            { label: 'Persetujuan', href: '/approvals', icon: 'check', permission: 'loans.approve' },
        ],
    },
    {
        label: 'Administrasi',
        items: [
            { label: 'Laporan', href: '/reports', icon: 'chart', permission: 'reports.view' },
        ],
    },
]);

const pageTitle = computed(() => {
    for (const group of menuGroups.value) {
        const match = group.items.find((item) => item.href && isActive(item.href));
        if (match) return match.label;
    }
    return props.title;
});

const visibleGroups = computed(() =>
    menuGroups.value
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => hasPermission(item.permission)),
        }))
        .filter((group) => group.items.length > 0),
);

const logout = () => {
    router.post('/logout');
};
</script>

<template>
    <div class="min-h-screen bg-background text-foreground flex">
        <!-- Mobile backdrop -->
        <div
            v-if="mobileOpen"
            class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs lg:hidden"
            @click="mobileOpen = false"
        />

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col bg-sidebar text-sidebar-foreground border-r border-sidebar-border transition-all duration-200 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0',
                sidebarCollapsed ? 'lg:w-16' : 'lg:w-64',
                mobileOpen ? 'w-64 translate-x-0' : 'w-64 -translate-x-full',
            ]"
        >
            <!-- Brand -->
            <div class="h-14 flex items-center justify-between px-3 border-b border-sidebar-border shrink-0">
                <Link
                    href="/dashboard"
                    class="flex items-center gap-2.5 overflow-hidden"
                    @click="mobileOpen = false"
                >
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                            <path d="m3.3 7 8.7 5 8.7-5" />
                            <path d="M12 22V12" />
                        </svg>
                    </div>
                    <div v-if="!sidebarCollapsed" class="flex flex-col leading-tight truncate">
                        <span class="text-sm font-semibold tracking-tight">Asset Lending</span>
                        <span class="text-[11px] text-muted-foreground">Manajemen Aset</span>
                    </div>
                </Link>

                <button
                    type="button"
                    class="rounded-md p-1.5 text-muted-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground lg:hidden"
                    @click="mobileOpen = false"
                    aria-label="Tutup menu"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto px-2.5 py-4 space-y-5">
                <div v-for="group in visibleGroups" :key="group.label" class="space-y-1">
                    <p
                        v-if="!sidebarCollapsed"
                        class="px-2.5 text-[11px] font-medium uppercase tracking-wider text-muted-foreground"
                    >
                        {{ group.label }}
                    </p>

                    <div class="space-y-0.5">
                        <template v-for="item in group.items" :key="item.label">
                            <Link
                                v-if="item.href"
                                :href="item.href"
                                @click="mobileOpen = false"
                                :class="[
                                    'flex items-center gap-2.5 rounded-md px-2.5 py-2 text-sm font-medium transition-colors',
                                    isActive(item.href)
                                        ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                        : 'text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                                    sidebarCollapsed ? 'justify-center' : '',
                                ]"
                                :title="sidebarCollapsed ? item.label : undefined"
                            >
                                <NavIcon :name="item.icon" />
                                <span v-if="!sidebarCollapsed" class="truncate">{{ item.label }}</span>
                            </Link>

                            <div
                                v-else
                                :class="[
                                    'flex items-center justify-between gap-2 rounded-md px-2.5 py-2 text-sm font-medium text-muted-foreground/80 cursor-default select-none',
                                    sidebarCollapsed ? 'justify-center' : '',
                                ]"
                                :title="sidebarCollapsed ? `${item.label} (Segera)` : undefined"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <NavIcon :name="item.icon" />
                                    <span v-if="!sidebarCollapsed" class="truncate">{{ item.label }}</span>
                                </div>

                                <span
                                    v-if="!sidebarCollapsed"
                                    class="shrink-0 rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground"
                                >
                                    Segera
                                </span>
                            </div>
                        </template>
                    </div>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="border-t border-sidebar-border p-3 space-y-2.5 shrink-0">
                <div :class="['flex items-center gap-2.5', sidebarCollapsed ? 'justify-center' : '']">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-secondary text-secondary-foreground text-xs font-semibold">
                        {{ userInitials }}
                    </div>
                    <div v-if="!sidebarCollapsed" class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium leading-none">{{ displayRoleOrName }}</p>
                        <p class="mt-1 truncate text-xs text-muted-foreground">{{ user?.email }}</p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="logout"
                    :class="[
                        'w-full flex items-center gap-2 rounded-md border border-sidebar-border bg-background px-2.5 py-1.5 text-xs font-medium text-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer',
                        sidebarCollapsed ? 'justify-center px-0' : 'justify-center',
                    ]"
                    :title="sidebarCollapsed ? 'Keluar' : undefined"
                >
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" x2="9" y1="12" y2="12" />
                    </svg>
                    <span v-if="!sidebarCollapsed">Keluar</span>
                </button>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Topbar -->
            <header class="sticky top-0 z-30 h-14 border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80 flex items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <!-- Mobile toggle -->
                    <button
                        type="button"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-accent-foreground lg:hidden"
                        @click="mobileOpen = true"
                        aria-label="Buka menu"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="18" x="3" y="3" rx="2" />
                            <path d="M9 3v18" />
                        </svg>
                    </button>

                    <!-- Desktop collapse toggle -->
                    <button
                        type="button"
                        class="hidden lg:inline-flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-accent-foreground cursor-pointer"
                        @click="sidebarCollapsed = !sidebarCollapsed"
                        aria-label="Toggle sidebar"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="18" x="3" y="3" rx="2" />
                            <path d="M9 3v18" />
                        </svg>
                    </button>

                    <div class="h-4 w-px bg-border" />

                    <span class="text-sm font-medium text-foreground">{{ pageTitle }}</span>
                </div>

                <button
                    type="button"
                    @click="toggleTheme"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-border bg-background text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
                    :aria-label="isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                    :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
                >
                    <!-- Sun icon (shown in dark mode) -->
                    <svg v-if="isDark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2" />
                        <path d="M12 20v2" />
                        <path d="m4.93 4.93 1.41 1.41" />
                        <path d="m17.66 17.66 1.41 1.41" />
                        <path d="M2 12h2" />
                        <path d="M20 12h2" />
                        <path d="m6.34 17.66-1.41 1.41" />
                        <path d="m19.07 4.93-1.41 1.41" />
                    </svg>
                    <!-- Moon icon (shown in light mode) -->
                    <svg v-else class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                    </svg>
                </button>
            </header>

            <!-- Toast Notifications -->
            <div
                v-if="(flashSuccessVisible && page.props.flash?.success) || (flashErrorVisible && page.props.flash?.error)"
                class="fixed top-16 right-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2 pointer-events-none"
                aria-live="polite"
            >
                <div
                    v-if="flashSuccessVisible && page.props.flash?.success"
                    role="alert"
                    class="pointer-events-auto flex items-start gap-3 rounded-xl border border-emerald-500/40 bg-card text-card-foreground p-4 shadow-lg"
                >
                    <div class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 mt-0.5">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6 9 17l-5-5" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-foreground">Berhasil</p>
                        <p class="mt-0.5 text-xs text-muted-foreground leading-relaxed">{{ page.props.flash.success }}</p>
                    </div>
                    <button
                        type="button"
                        @click="flashSuccessVisible = false"
                        class="shrink-0 rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
                        aria-label="Tutup notifikasi"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <div
                    v-if="flashErrorVisible && page.props.flash?.error"
                    role="alert"
                    class="pointer-events-auto flex items-start gap-3 rounded-xl border border-destructive/40 bg-card text-card-foreground p-4 shadow-lg"
                >
                    <div class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-destructive/15 text-destructive mt-0.5">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" x2="12" y1="8" y2="12" />
                            <line x1="12" x2="12.01" y1="16" y2="16" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-destructive">Terjadi Kesalahan</p>
                        <p class="mt-0.5 text-xs text-muted-foreground leading-relaxed">{{ page.props.flash.error }}</p>
                    </div>
                    <button
                        type="button"
                        @click="flashErrorVisible = false"
                        class="shrink-0 rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors cursor-pointer"
                        aria-label="Tutup notifikasi"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                <slot />
            </main>
        </div>
    </div>
</template>
