<script setup lang="ts">
import { cn } from '@/lib/utils';

defineProps<{ class?: string }>();
</script>

<template>
    <div
        :class="
            cn(
                'rounded-lg border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-gray-900',
                $props.class,
            )
        "
    >
        <slot />
    </div>
</template>
