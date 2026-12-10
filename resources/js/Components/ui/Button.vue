<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

interface Props {
    variant?: 'primary' | 'secondary' | 'outline' | 'destructive' | 'ghost';
    size?: 'sm' | 'md' | 'lg';
    type?: 'button' | 'submit' | 'reset';
    disabled?: boolean;
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    size: 'md',
    type: 'button',
    disabled: false,
});

const classes = computed(() =>
    cn(
        'inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold transition-colors focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed',
        {
            'bg-emerald-600 text-white hover:bg-emerald-700': props.variant === 'primary',
            'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800':
                props.variant === 'secondary',
            'border border-emerald-600 text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950/40':
                props.variant === 'outline',
            'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-400':
                props.variant === 'destructive',
            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100':
                props.variant === 'ghost',
        },
        {
            'h-9 px-3 text-xs': props.size === 'sm',
            'h-10 px-4 text-xs sm:text-sm': props.size === 'md',
            'h-11 px-5 text-sm': props.size === 'lg',
        },
        props.class,
    ),
);
</script>

<template>
    <button :type="type" :disabled="disabled" :class="classes">
        <slot />
    </button>
</template>
