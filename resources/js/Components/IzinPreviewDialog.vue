<script setup lang="ts">
import Dialog from '@/Components/ui/Dialog.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateWib, formatTimeWib } from '@/lib/date';

defineProps<{
    izin: any | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const isPdf = (path?: string | null) => Boolean(path && path.toLowerCase().endsWith('.pdf'));
</script>

<template>
    <Dialog :open="!!izin" title="Detail & Bukti Pengajuan Izin" max-width-class="max-w-lg" @update:open="emit('close')">
        <div v-if="izin" class="space-y-3 text-xs">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-sm font-bold">{{ izin.ploting_pkl?.siswa?.nama_lengkap }}</p>
                    <p class="text-[11px] text-slate-500">
                        {{ izin.ploting_pkl?.siswa?.kelas?.nama_kelas }} • {{ izin.ploting_pkl?.dudi?.nama_perusahaan }}
                    </p>
                </div>
                <StatusBadge :status="izin.jenis_izin" />
            </div>

            <div class="grid grid-cols-2 gap-2 rounded-xl border border-[#E2EBE5] bg-[#EEF6F0] p-3 dark:border-slate-700 dark:bg-slate-800">
                <div>
                    <p class="text-[10px] font-semibold uppercase text-slate-500">Tanggal Izin</p>
                    <p class="font-bold">{{ formatDateWib(izin.tanggal_mulai) }} s/d {{ formatDateWib(izin.tanggal_selesai) }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase text-slate-500">Waktu Pengajuan (WIB)</p>
                    <p class="font-bold">
                        {{ formatDateWib(izin.created_at) }}
                        <template v-if="izin.created_at"> • {{ formatTimeWib(izin.created_at) }} WIB</template>
                    </p>
                </div>
            </div>

            <div>
                <p class="mb-1 text-[11px] font-semibold text-slate-500">Keterangan / Alasan</p>
                <p class="rounded-xl border border-slate-200 bg-slate-50 p-3 leading-relaxed dark:border-slate-700 dark:bg-slate-800/60">
                    {{ izin.keterangan }}
                </p>
            </div>

            <div v-if="izin.berkas_bukti" class="space-y-2">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-semibold text-slate-500">Lampiran Bukti Surat</p>
                    <a :href="`/storage/${izin.berkas_bukti}`" target="_blank" class="text-[11px] font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                        Buka di Tab Baru →
                    </a>
                </div>
                <iframe
                    v-if="isPdf(izin.berkas_bukti)"
                    :src="`/storage/${izin.berkas_bukti}`"
                    class="h-80 w-full rounded-xl border border-slate-200 dark:border-slate-700"
                />
                <img
                    v-else
                    :src="`/storage/${izin.berkas_bukti}`"
                    alt="Bukti pengajuan izin"
                    class="max-h-80 w-full rounded-xl border border-slate-200 bg-slate-50 object-contain dark:border-slate-700 dark:bg-slate-900"
                />
            </div>
            <p v-else class="text-slate-400">Tidak ada lampiran berkas.</p>
        </div>
    </Dialog>
</template>
