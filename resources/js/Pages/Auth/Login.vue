<script setup lang="ts">
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import Button from '@/Components/ui/Button.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();

const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk — Jurnal PKL SMKN 2 Sragen" />

        <div v-if="status" class="mb-4 text-sm font-medium text-emerald-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="login" value="NISN / NIP / No. WA / Email" />

                <TextInput
                    id="login"
                    type="text"
                    class="mt-1 block w-full border-slate-200 focus:border-emerald-600 focus:ring-emerald-600"
                    v-model="form.login"
                    placeholder="Masukkan NISN, NIP, No. WA, atau Email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.login" />
            </div>

            <div>
                <InputLabel for="password" value="Kata Sandi" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1 block w-full border-slate-200 focus:border-emerald-600 focus:ring-emerald-600"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="block">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-slate-600 dark:text-slate-400">
                        Ingat saya
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-between pt-1">
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="rounded-md text-xs text-slate-600 underline hover:text-slate-900 focus:outline-none dark:text-slate-400 dark:hover:text-slate-100"
                >
                    Lupa kata sandi?
                </Link>

                <Button
                    type="submit"
                    variant="primary"
                    class="ms-auto"
                    :disabled="form.processing"
                >
                    Masuk
                </Button>
            </div>
        </form>
    </GuestLayout>
</template>
