<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, FileSpreadsheet, XCircle } from 'lucide-vue-next';
import Button from '@/Components/ui/Button.vue';

interface PreviewRow {
    row: number;
    key: string;
    label: string;
    status: 'valid' | 'error';
    message: string;
}

interface Props {
    templateUrl: string;
    previewUrl: string;
    importUrl: string;
    entityLabel: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    success: [];
    cancel: [];
}>();

const selectedFile = ref<File | null>(null);
const loading = ref(false);
const progress = ref(0);
const preview = ref<{ valid_count: number; error_count: number; rows: PreviewRow[] } | null>(null);
const previewError = ref<string | null>(null);

const getCsrf = () => {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const handleFileSelect = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    selectedFile.value = file;
    preview.value = null;
    previewError.value = null;
    if (!file) return;

    loading.value = true;
    progress.value = 10;

    const formData = new FormData();
    formData.append('file', file);

    const xhr = new XMLHttpRequest();
    xhr.open('POST', props.previewUrl, true);
    xhr.setRequestHeader('X-XSRF-TOKEN', getCsrf());
    xhr.setRequestHeader('Accept', 'application/json');

    xhr.upload.onprogress = (e) => {
        if (e.lengthComputable) {
            progress.value = Math.min(90, Math.round((e.loaded / e.total) * 90));
        }
    };

    xhr.onload = () => {
        progress.value = 100;
        setTimeout(() => {
            loading.value = false;
            if (xhr.status >= 200 && xhr.status < 300) {
                preview.value = JSON.parse(xhr.responseText);
            } else {
                previewError.value = 'Gagal membaca file Excel. Pastikan format kolom sesuai template.';
            }
        }, 200);
    };

    xhr.onerror = () => {
        loading.value = false;
        previewError.value = 'Koneksi gagal saat memeriksa file Excel.';
    };

    xhr.send(formData);
};

const commitImport = () => {
    if (!selectedFile.value || !preview.value || preview.value.error_count > 0 || preview.value.valid_count === 0) return;

    loading.value = true;
    progress.value = 20;

    router.post(
        props.importUrl,
        { file: selectedFile.value },
        {
            forceFormData: true,
            onProgress: (ev) => {
                if (ev?.percentage) progress.value = ev.percentage;
            },
            onSuccess: () => {
                progress.value = 100;
                loading.value = false;
                emit('success');
            },
            onError: () => {
                loading.value = false;
            },
        },
    );
};
</script>

<template>
    <div class="space-y-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/60">
            <span>Unduh template resmi {{ entityLabel }} sebelum mengunggah:</span>
            <a
                :href="templateUrl"
                class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 font-bold text-amber-800 transition-colors hover:bg-amber-100 dark:border-amber-800/60 dark:bg-amber-950/50 dark:text-amber-300"
            >
                <FileSpreadsheet class="h-3.5 w-3.5" />
                Unduh Template (.xlsx)
            </a>
        </div>

        <div>
            <label class="mb-1.5 block font-semibold">Pilih File Excel (.xlsx / .xls / .csv)</label>
            <input
                type="file"
                accept=".xlsx,.xls,.csv"
                @change="handleFileSelect"
                class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800"
            />
        </div>

        <!-- Animated Progress Bar -->
        <div v-if="loading" class="space-y-1.5">
            <div class="flex justify-between text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                <span>Memproses file Excel...</span>
                <span>{{ progress }}%</span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                <div
                    class="h-full rounded-full bg-emerald-600 transition-all duration-200"
                    :style="{ width: `${progress}%` }"
                />
            </div>
        </div>

        <div v-if="previewError" class="rounded-xl border border-rose-200 bg-rose-50 p-3 font-semibold text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
            {{ previewError }}
        </div>

        <!-- Preview Result -->
        <div v-if="preview" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold">Pratinjau Validasi Data ({{ preview.rows.length }} Baris)</span>
                <div class="flex gap-2">
                    <span class="rounded-md bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                        {{ preview.valid_count }} Valid
                    </span>
                    <span
                        v-if="preview.error_count > 0"
                        class="rounded-md bg-rose-100 px-2 py-0.5 font-semibold text-rose-800 dark:bg-rose-950/60 dark:text-rose-300"
                    >
                        {{ preview.error_count }} Duplikat / Error
                    </span>
                </div>
            </div>

            <div
                v-if="preview.error_count > 0"
                class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
            >
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                <span>
                    <strong>Upload ditolak:</strong> Terdapat {{ preview.error_count }} baris duplikat atau tidak valid. Perbaiki file Excel Anda dan unggah ulang.
                </span>
            </div>

            <div class="max-h-56 overflow-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="w-full border-collapse text-left text-[11px]">
                    <thead class="sticky top-0 bg-slate-100 dark:bg-slate-800">
                        <tr>
                            <th class="px-3 py-2">Baris</th>
                            <th class="px-3 py-2">Identitas</th>
                            <th class="px-3 py-2">Nama</th>
                            <th class="px-3 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        <tr
                            v-for="r in preview.rows"
                            :key="r.row"
                            :class="r.status === 'error' ? 'bg-rose-50/70 dark:bg-rose-950/30' : ''"
                        >
                            <td class="px-3 py-2 font-semibold">#{{ r.row }}</td>
                            <td class="px-3 py-2">{{ r.key }}</td>
                            <td class="px-3 py-2 font-semibold">{{ r.label }}</td>
                            <td class="px-3 py-2">
                                <span v-if="r.status === 'valid'" class="inline-flex items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                    <CheckCircle2 class="h-3.5 w-3.5" /> {{ r.message }}
                                </span>
                                <span v-else class="inline-flex items-center gap-1 font-semibold text-rose-700 dark:text-rose-400">
                                    <XCircle class="h-3.5 w-3.5" /> {{ r.message }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-1">
            <Button variant="secondary" @click="emit('cancel')">Batal</Button>
            <Button
                type="button"
                :disabled="loading || !preview || preview.error_count > 0 || preview.valid_count === 0"
                @click="commitImport"
            >
                Upload &amp; Simpan ({{ preview?.valid_count ?? 0 }} Data)
            </Button>
        </div>
    </div>
</template>
