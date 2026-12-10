<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, LogOut } from 'lucide-vue-next';

interface Props {
    dudiNama?: string;
    jamKerja?: string;
}

withDefaults(defineProps<Props>(), {
    dudiNama: 'Mitra Industri DUDI',
    jamKerja: '08:00 – 17:00 WIB',
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <div class="min-h-screen bg-[#F6FAF7] text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Sticky Top Bar (Stitch UI) -->
        <header class="sticky top-0 z-40 border-b border-[#E2EBE5] bg-[#F6FAF7]/95 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-2.5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#12372A] text-[#A3E635] shadow-sm dark:bg-emerald-600 dark:text-white">
                        <Building2 class="h-4 w-4" />
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-extrabold text-slate-900 sm:text-base dark:text-slate-100">
                            {{ dudiNama }}
                        </h1>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            Pembimbing DUDI: <strong class="text-slate-700 dark:text-slate-200">{{ user?.name }}</strong> • {{ jamKerja }}
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="inline-flex h-9 items-center gap-1.5 rounded-full border border-[#E2EBE5] bg-white px-3.5 text-xs font-bold text-slate-700 hover:bg-rose-50 hover:text-rose-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    >
                        <LogOut class="h-3.5 w-3.5" />
                        <span class="hidden sm:inline">Keluar</span>
                    </Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
            <slot />
        </main>
    </div>
</template>
