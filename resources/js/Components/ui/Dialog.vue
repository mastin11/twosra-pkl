<script setup lang="ts">
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'radix-vue';
import { X } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

interface Props {
    open: boolean;
    title?: string;
    description?: string;
    maxWidthClass?: string;
}

withDefaults(defineProps<Props>(), {
    maxWidthClass: 'max-w-lg',
});

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();
</script>

<template>
    <DialogRoot :open="open" @update:open="emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px]" />
            <DialogContent
                :class="
                    cn(
                        'fixed left-1/2 top-1/2 z-50 flex max-h-[90vh] w-[calc(100%-2rem)] -translate-x-1/2 -translate-y-1/2 flex-col overflow-hidden rounded-lg border border-slate-200 bg-white shadow-md focus:outline-none dark:border-slate-800 dark:bg-gray-900',
                        maxWidthClass,
                    )
                "
            >
                <div
                    v-if="title || $slots.header"
                    class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800"
                >
                    <slot name="header">
                        <div>
                            <DialogTitle class="text-base font-bold text-slate-900 dark:text-slate-100">
                                {{ title }}
                            </DialogTitle>
                            <DialogDescription
                                v-if="description"
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ description }}
                            </DialogDescription>
                        </div>
                    </slot>
                    <DialogClose
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        aria-label="Tutup"
                    >
                        <X class="h-4 w-4" />
                    </DialogClose>
                </div>

                <div class="overflow-y-auto p-5">
                    <slot />
                </div>

                <div
                    v-if="$slots.footer"
                    class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3.5 dark:border-slate-800 dark:bg-slate-900/60"
                >
                    <slot name="footer" />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
