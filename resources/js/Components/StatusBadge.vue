<script setup lang="ts">
import { computed } from 'vue';
import Badge from '@/Components/ui/Badge.vue';

export type PresensiStatus = 'H' | 'T' | 'P' | 'TP' | 'TAM' | 'TAP' | 'I' | 'S' | 'A' | 'L' | 'MENUNGGU_APPROVAL';

interface Props {
    status: PresensiStatus | string;
    compact?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    compact: false,
});

const config = computed<{ label: string; short: string; variant: 'emerald' | 'amber' | 'sky' | 'rose' | 'slate' }>(() => {
    switch (props.status) {
        case 'H':
            return { label: 'H • Hadir', short: 'H', variant: 'emerald' };
        case 'T':
            return { label: 'T • Terlambat', short: 'T', variant: 'amber' };
        case 'P':
            return { label: 'P • Pulang Cepat', short: 'P', variant: 'amber' };
        case 'TP':
            return { label: 'TP • Telat & Pulang Cepat', short: 'TP', variant: 'amber' };
        case 'TAM':
            return { label: 'TAM • Tdk Absen Masuk', short: 'TAM', variant: 'amber' };
        case 'TAP':
            return { label: 'TAP • Tdk Absen Pulang', short: 'TAP', variant: 'amber' };
        case 'I':
            return { label: 'I • Izin Sah', short: 'I', variant: 'sky' };
        case 'S':
            return { label: 'S • Sakit Sah', short: 'S', variant: 'sky' };
        case 'A':
            return { label: 'A • Alpa', short: 'A', variant: 'rose' };
        case 'L':
            return { label: 'L • Libur', short: 'L', variant: 'slate' };
        case 'MENUNGGU_APPROVAL':
            return { label: 'Menunggu Approval Izin', short: '...', variant: 'slate' };
        default:
            return { label: String(props.status), short: String(props.status), variant: 'slate' };
    }
});
</script>

<template>
    <Badge :variant="config.variant">
        {{ compact ? config.short : config.label }}
    </Badge>
</template>
