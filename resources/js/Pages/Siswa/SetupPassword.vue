<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { KeyRound, LogOut } from 'lucide-vue-next';
import Button from '@/Components/ui/Button.vue';

const form = useForm({
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('siswa.password.store'));
};
</script>

<template>
    <Head title="Buat Kata Sandi Baru" />

    <div class="flex min-h-screen items-center justify-center bg-[#F6FAF7] px-4 py-8 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <div class="w-full max-w-md space-y-5 rounded-2xl border border-[#E2EBE5] bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#12372A] text-[#A3E635]">
                    <KeyRound class="h-5 w-5" />
                </div>
                <div>
                    <h1 class="text-base font-extrabold">Buat Kata Sandi Baru</h1>
                    <p class="text-xs text-slate-500">Demi keamanan akun, ganti password bawaan (NISN) sebelum melanjutkan.</p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-4 text-xs">
                <div>
                    <label class="mb-1.5 block font-semibold">Kata Sandi Baru (Minimal 8 karakter)</label>
                    <input
                        v-model="form.password"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                    />
                    <p v-if="form.errors.password" class="mt-1 text-[11px] font-medium text-rose-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold">Konfirmasi Kata Sandi Baru</label>
                    <input
                        v-model="form.password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                    />
                </div>

                <Button type="submit" size="lg" class="h-11 w-full" :disabled="form.processing">
                    Simpan Kata Sandi &amp; Masuk
                </Button>
            </form>

            <div class="border-t border-[#E2EBE5] pt-3 text-center dark:border-slate-800">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-rose-600"
                >
                    <LogOut class="h-3.5 w-3.5" /> Keluar dari Akun
                </Link>
            </div>
        </div>
    </div>
</template>
