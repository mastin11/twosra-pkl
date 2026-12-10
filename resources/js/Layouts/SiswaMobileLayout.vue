<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { CalendarCheck, FileText, Home, LogOut, User as UserIcon } from 'lucide-vue-next';

interface Props {
    activeTab?: 'home' | 'presensi' | 'jurnal' | 'profil';
    kelas?: string;
    dudiNama?: string;
    isAlumni?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    activeTab: 'home',
    kelas: 'Peserta PKL',
    dudiNama: 'Lokasi DUDI',
    isAlumni: false,
});

const emit = defineEmits<{
    'update:activeTab': [tab: 'home' | 'presensi' | 'jurnal' | 'profil'];
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const initials = computed(() => {
    const name = user.value?.name ?? 'SW';
    return name
        .split(' ')
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase();
});

const tabs = [
    { id: 'home' as const, label: 'Home', icon: Home },
    { id: 'presensi' as const, label: 'Presensi', icon: CalendarCheck },
    { id: 'jurnal' as const, label: 'Jurnal', icon: FileText },
    { id: 'profil' as const, label: 'Profil', icon: UserIcon },
];
</script>

<template>
    <div class="min-h-screen bg-slate-100 px-0 py-0 sm:px-4 sm:py-6 dark:bg-[#0b0f19]">
        <div
            class="mx-auto flex min-h-screen w-full max-w-[420px] flex-col overflow-hidden bg-slate-50 sm:min-h-[740px] sm:rounded-[28px] sm:border sm:border-slate-300 sm:shadow-md dark:bg-slate-950 dark:sm:border-slate-800"
        >
            <!-- Mobile Status Header -->
            <header class="border-b border-slate-200 bg-white px-4 pb-3.5 pt-4 dark:border-slate-800 dark:bg-gray-900">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white"
                        >
                            {{ initials }}
                        </div>
                        <div class="min-w-0">
                            <h2 class="truncate text-base font-bold text-slate-900 dark:text-slate-100">
                                {{ user?.name }}
                            </h2>
                            <p class="truncate text-xs text-slate-600 dark:text-slate-400">
                                {{ props.kelas }} • {{ props.dudiNama }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        <span
                            :class="
                                props.isAlumni
                                    ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                                    : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'
                            "
                            class="rounded-md px-2 py-1 text-[11px] font-semibold"
                        >
                            {{ props.isAlumni ? 'Alumni' : 'Aktif' }}
                        </span>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            aria-label="Keluar"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-rose-50 hover:text-rose-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                        >
                            <LogOut class="h-4 w-4" />
                        </Link>
                    </div>
                </div>
            </header>

            <!-- Scrollable Mobile Body -->
            <main class="flex-1 space-y-4 overflow-y-auto p-4">
                <slot />
            </main>

            <!-- Bottom Navigation -->
            <nav
                v-if="!props.isAlumni"
                class="grid grid-cols-4 border-t border-slate-200 bg-white px-1 py-1.5 dark:border-slate-800 dark:bg-gray-900"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    @click="emit('update:activeTab', tab.id)"
                    :class="
                        props.activeTab === tab.id
                            ? 'bg-emerald-50/70 font-bold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                            : 'font-medium text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100'
                    "
                    class="flex min-h-[48px] flex-col items-center justify-center gap-1 rounded-lg transition-colors"
                >
                    <component :is="tab.icon" class="h-4 w-4" />
                    <span class="text-[11px]">{{ tab.label }}</span>
                </button>
            </nav>
            <div
                v-else
                class="border-t border-slate-200 bg-white px-4 py-3 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-gray-900 dark:text-slate-400"
            >
                Mode Alumni (Arsip Terkunci • Hanya Lihat & Unduh Sertifikat)
            </div>
        </div>
    </div>
</template>
