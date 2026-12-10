<script setup lang="ts">
import { ref } from 'vue';
import imageCompression from 'browser-image-compression';
import { Camera, CheckCircle2, Loader2 } from 'lucide-vue-next';

interface Props {
    label?: string;
    maxSizeKb?: number;
    capture?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    label: 'Ambil / Pilih Foto (Maks. 200 KB)',
    maxSizeKb: 200,
    capture: true,
});

const emit = defineEmits<{
    compressed: [file: File];
    error: [message: string];
}>();

const processing = ref(false);
const previewUrl = ref<string | null>(null);
const sizeInfo = ref<string | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);

const handleFileChange = async (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) return;

    processing.value = true;
    try {
        const originalKb = (file.size / 1024).toFixed(0);
        const compressed = await imageCompression(file, {
            maxSizeMB: props.maxSizeKb / 1024,
            maxWidthOrHeight: 1280,
            useWebWorker: true,
            initialQuality: 0.8,
        });

        const finalFile = new File([compressed], file.name.replace(/\.[^.]+$/, '.jpg'), {
            type: compressed.type || 'image/jpeg',
        });

        if (finalFile.size > props.maxSizeKb * 1024) {
            emit('error', `Ukuran gambar masih ${(finalFile.size / 1024).toFixed(0)} KB (melebihi ${props.maxSizeKb} KB).`);
            return;
        }

        if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = URL.createObjectURL(finalFile);
        sizeInfo.value = `${originalKb} KB → ${(finalFile.size / 1024).toFixed(0)} KB`;
        emit('compressed', finalFile);
    } catch {
        emit('error', 'Gagal mengompresi gambar. Coba pilih foto lain.');
    } finally {
        processing.value = false;
    }
};
</script>

<template>
    <div class="space-y-2">
        <input
            ref="inputRef"
            type="file"
            accept="image/*"
            :capture="capture ? 'environment' : undefined"
            class="hidden"
            @change="handleFileChange"
        />

        <div
            v-if="!previewUrl"
            class="space-y-2 rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-center dark:border-slate-700 dark:bg-slate-900/60"
        >
            <p class="text-xs text-slate-600 dark:text-slate-400">
                {{ label }}
            </p>
            <button
                type="button"
                :disabled="processing"
                @click="inputRef?.click()"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-800 hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
            >
                <Loader2 v-if="processing" class="h-4 w-4 animate-spin text-emerald-600" />
                <Camera v-else class="h-4 w-4 text-emerald-600" />
                <span>{{ processing ? 'Mengompresi...' : 'Buka Kamera / Galeri' }}</span>
            </button>
        </div>

        <div
            v-else
            class="flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200"
        >
            <div class="flex min-w-0 items-center gap-2.5">
                <img :src="previewUrl" alt="Pratinjau foto" class="h-11 w-11 shrink-0 rounded-md object-cover" />
                <div class="min-w-0">
                    <p class="flex items-center gap-1 font-bold">
                        <CheckCircle2 class="h-3.5 w-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span>Siap Dikirim</span>
                    </p>
                    <p class="truncate text-[11px] opacity-85">{{ sizeInfo }}</p>
                </div>
            </div>
            <button
                type="button"
                @click="inputRef?.click()"
                class="h-9 shrink-0 rounded-md border border-emerald-300 bg-white px-2.5 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-700 dark:bg-slate-900 dark:text-emerald-300"
            >
                Ganti
            </button>
        </div>
    </div>
</template>
