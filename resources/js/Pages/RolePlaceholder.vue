<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';

defineProps<{
    roleLabel: string;
    jurusanId?: number | null;
}>();
</script>

<template>
    <Head :title="`Dashboard ${roleLabel}`" />

    <div class="flex min-h-screen items-center justify-center bg-slate-50 p-4 dark:bg-[#0b0f19]">
        <Card class="w-full max-w-md space-y-4 p-6">
            <div class="space-y-1">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                    Jurnal PKL SMKN 2 Sragen
                </p>
                <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                    Selamat Datang, {{ $page.props.auth.user?.name }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Role aktif: <strong>{{ roleLabel }}</strong>
                    <span v-if="jurusanId"> • Jurusan ID: {{ jurusanId }}</span>
                </p>
            </div>

            <div class="flex justify-end">
                <Link :href="route('logout')" method="post" as="button">
                    <Button variant="secondary" size="sm">Keluar</Button>
                </Link>
            </div>
        </Card>
    </div>
</template>
