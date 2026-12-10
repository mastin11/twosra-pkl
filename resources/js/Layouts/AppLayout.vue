<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Archive,
    Award,
    BarChart2,
    BookOpenCheck,
    Building2,
    CalendarRange,
    CalendarX,
    CheckCircle2,
    ChevronRight,
    ClipboardCheck,
    Database,
    GitFork,
    LayoutDashboard,
    LogOut,
    MapPin,
    Menu,
    Moon,
    Sun,
    Users,
    X,
    XCircle,
} from 'lucide-vue-next';
import { useTheme } from '@/composables/useTheme';

export interface SidebarItem {
    id: string;
    label: string;
    title?: string;
    href?: string;
    icon?: string;
    separatorLabel?: string;
}

interface Props {
    roleTitle?: string;
    sectionLabel?: string;
    periodeLabel?: string;
    menuItems?: SidebarItem[];
    activeMenu?: string;
}

const props = withDefaults(defineProps<Props>(), {
    roleTitle: 'Jurnal PKL SMKN 2 Sragen',
    sectionLabel: 'Menu Utama',
    periodeLabel: '',
    menuItems: () => [],
    activeMenu: '',
});

const emit = defineEmits<{
    selectMenu: [id: string];
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const { isDark, toggleTheme } = useTheme();
const mobileSidebarOpen = ref(false);

const iconMap: Record<string, unknown> = {
    'layout-dashboard': LayoutDashboard,
    'clipboard-check': ClipboardCheck,
    'git-fork': GitFork,
    'map-pin': MapPin,
    award: Award,
    'bar-chart-2': BarChart2,
    'calendar-range': CalendarRange,
    'building-2': Building2,
    users: Users,
    'calendar-x': CalendarX,
    archive: Archive,
    database: Database,
};

const resolvedMenus = computed<SidebarItem[]>(() => {
    if (props.menuItems.length > 0) return props.menuItems;

    const roles = user.value?.roles ?? [];
    if (roles.includes('koordinator')) {
        return [
            { id: 'dashboard', label: 'Dashboard', title: 'Dashboard Koordinator', icon: 'layout-dashboard' },
            { id: 'monitoring', label: 'Monitoring & Nilai', title: 'Monitoring Presensi & Nilai', icon: 'clipboard-check' },
            { id: 'ploting', label: 'Ploting Siswa & Guru', title: 'Ploting Penempatan PKL', icon: 'git-fork' },
            { id: 'visit', label: 'Progres Visit Guru', title: 'Progres Kunjungan Guru', icon: 'map-pin' },
            { id: 'sertifikat', label: 'Sertifikat Digital', title: 'Penerbitan Sertifikat PKL', icon: 'award' },
            { id: 'bimbingan', label: 'Bimbingan Saya', title: 'Siswa Bimbingan & Approval Izin', icon: 'users', separatorLabel: 'Pembimbing Sekolah' },
            { id: 'visit-saya', label: 'Visit DUDI Saya', title: 'Laporan Kunjungan DUDI Saya', icon: 'map-pin' },
        ];
    }
    return [
        { id: 'siswa', label: 'Siswa Bimbingan', title: 'Monitoring Siswa Bimbingan', icon: 'users' },
        { id: 'visit', label: 'Kunjungan DUDI', title: 'Progres Kunjungan DUDI', icon: 'map-pin' },
    ];
});

const activeMenuObj = computed(() => resolvedMenus.value.find((m) => m.id === props.activeMenu) ?? resolvedMenus.value[0]);

const initials = computed(() => {
    const name = user.value?.name ?? 'PKL';
    return name
        .split(' ')
        .slice(0, 2)
        .map((w) => w[0])
        .join('')
        .toUpperCase();
});

interface ToastItem {
    id: number;
    title: string;
    desc?: string;
    type: 'success' | 'error';
}
const toasts = ref<ToastItem[]>([]);
const pushToast = (title: string, desc = '', type: 'success' | 'error' = 'success') => {
    const id = Date.now() + Math.random();
    toasts.value.push({ id, title, desc, type });
    setTimeout(() => {
        toasts.value = toasts.value.filter((t) => t.id !== id);
    }, 4200);
};

watch(
    () => page.props.flash?.success,
    (msg) => {
        if (msg) pushToast('Berhasil', String(msg), 'success');
    },
);

watch(
    () => page.props.errors,
    (errs) => {
        const first = errs ? Object.values(errs)[0] : null;
        if (first) pushToast('Gagal Memproses', String(first), 'error');
    },
    { deep: true },
);
</script>

<template>
    <div class="flex min-h-screen overflow-x-clip bg-[#F6FAF7] text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Mobile Sidebar Backdrop -->
        <div
            v-if="mobileSidebarOpen"
            class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
            @click="mobileSidebarOpen = false"
        />

        <!-- LEFT SIDEBAR (STITCH SAGE #EEF6F0) -->
        <aside
            :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed left-0 top-0 z-50 flex h-screen w-64 shrink-0 flex-col justify-between border-r border-[#E2EBE5] bg-[#EEF6F0] transition-transform duration-200 lg:sticky dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="flex flex-1 flex-col overflow-y-auto px-4 py-5">
                <div class="mb-6 flex items-center justify-between px-1.5">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#12372A] text-[#A3E635] shadow-sm dark:bg-emerald-600 dark:text-white">
                            <BookOpenCheck class="h-5 w-5" />
                        </div>
                        <div>
                            <h1 class="text-sm font-extrabold leading-none tracking-tight">JURNAL PKL</h1>
                            <p class="mt-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">SMKN 2 Sragen</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-200/70 lg:hidden dark:hover:bg-slate-800"
                        @click="mobileSidebarOpen = false"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <nav class="space-y-1">
                    <template v-for="item in resolvedMenus" :key="item.id">
                        <div v-if="item.separatorLabel" class="pb-1 pt-3">
                            <div class="mb-2 border-t border-[#E2EBE5] dark:border-slate-800" />
                            <p class="px-3.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                {{ item.separatorLabel }}
                            </p>
                        </div>
                        <Link
                            v-if="item.href"
                            :href="item.href"
                            @click="mobileSidebarOpen = false"
                            :class="
                                activeMenu === item.id
                                    ? 'bg-[#A3E635]/85 text-[#12372A] shadow-sm dark:bg-emerald-600 dark:text-white'
                                    : 'text-slate-600 hover:bg-emerald-100/70 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white'
                            "
                            class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-xs font-bold transition-colors"
                        >
                            <component :is="iconMap[item.icon ?? 'layout-dashboard'] ?? LayoutDashboard" class="h-4 w-4 shrink-0" />
                            <span class="truncate">{{ item.label }}</span>
                        </Link>
                        <button
                            v-else
                            type="button"
                            @click="emit('selectMenu', item.id); mobileSidebarOpen = false"
                            :class="
                                activeMenu === item.id
                                    ? 'bg-[#A3E635]/85 text-[#12372A] shadow-sm dark:bg-emerald-600 dark:text-white'
                                    : 'text-slate-600 hover:bg-emerald-100/70 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white'
                            "
                            class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-xs font-bold transition-colors"
                        >
                            <component :is="iconMap[item.icon ?? 'layout-dashboard'] ?? LayoutDashboard" class="h-4 w-4 shrink-0" />
                            <span class="truncate">{{ item.label }}</span>
                        </button>
                    </template>
                </nav>
            </div>

            <!-- Bottom Forest Card (#12372A) -->
            <div class="p-4">
                <div class="space-y-2.5 rounded-2xl border border-emerald-900/50 bg-[#12372A] p-3.5 text-white shadow-sm dark:border-slate-700 dark:bg-slate-800/95">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-emerald-400/30 bg-emerald-500/20 text-xs font-bold text-[#A3E635]">
                            {{ initials }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold">{{ user?.name }}</p>
                            <p class="truncate text-[10px] text-emerald-200/80">{{ sectionLabel }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            @click="toggleTheme"
                            class="flex h-8 flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#A3E635] text-[11px] font-extrabold text-[#12372A] transition-colors hover:bg-lime-300"
                        >
                            <Sun v-if="isDark" class="h-3.5 w-3.5" />
                            <Moon v-else class="h-3.5 w-3.5" />
                            <span>{{ isDark ? 'Terang' : 'Gelap' }}</span>
                        </button>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="flex h-8 items-center justify-center gap-1 rounded-xl bg-white/10 px-2.5 text-[11px] font-semibold text-white hover:bg-rose-500/40"
                        >
                            <LogOut class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-[#E2EBE5] bg-[#F6FAF7]/95 px-4 py-3 backdrop-blur sm:px-6 lg:px-8 dark:border-slate-800 dark:bg-slate-900/95">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            class="rounded-xl border border-[#E2EBE5] bg-white p-2 text-slate-700 lg:hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                            @click="mobileSidebarOpen = true"
                        >
                            <Menu class="h-5 w-5" />
                        </button>
                        <div>
                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ roleTitle }}</span>
                                <ChevronRight class="h-3 w-3" />
                                <span class="font-semibold">{{ activeMenuObj?.label }}</span>
                            </div>
                            <h2 class="text-base font-extrabold leading-tight sm:text-lg">{{ activeMenuObj?.title ?? activeMenuObj?.label }}</h2>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <div
                            v-if="periodeLabel"
                            class="hidden items-center gap-1.5 rounded-full border border-[#E2EBE5] bg-[#EEF6F0] px-3 py-1.5 text-xs font-bold text-[#12372A] sm:inline-flex dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-300"
                        >
                            <span class="h-2 w-2 rounded-full bg-emerald-500" />
                            <span>{{ periodeLabel }}</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1440px] flex-1 space-y-6 p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>

    <!-- SONNER-STYLE TOASTS -->
    <div class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-2">
        <div
            v-for="t in toasts"
            :key="t.id"
            class="pointer-events-auto flex items-start gap-2.5 rounded-xl border border-[#E2EBE5] bg-white p-3.5 text-slate-900 shadow-lg dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
        >
            <CheckCircle2 v-if="t.type === 'success'" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
            <XCircle v-else class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
            <div class="min-w-0 flex-1">
                <p class="text-xs font-bold">{{ t.title }}</p>
                <p v-if="t.desc" class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ t.desc }}</p>
            </div>
        </div>
    </div>
</template>
