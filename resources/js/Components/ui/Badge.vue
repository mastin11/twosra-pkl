<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

interface Props {
    variant?: 'emerald' | 'amber' | 'sky' | 'rose' | 'slate';
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'slate',
});

const classes = computed(() =>
    cn(
        'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold',
        {
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300':
                props.variant === 'emerald',
            'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300':
                props.variant === 'amber',
            'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300':
                props.variant === 'sky',
            'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300':
                props.variant === 'rose',
            'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300':
                props.variant === 'slate',
        },
        props.class,
    ),
);
</script>

<template>
    <span :class="classes">
        <slot />
    </span>
</template>
