<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useEcho } from '@laravel/echo-vue';
import { AlertCircle, CheckCircle2, Eye, Image as ImageIcon } from 'lucide-vue-next';
import { useUrlParam } from '@/composables/useUrlParam';
import DudiLayout from '@/Layouts/DudiLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import IzinPreviewDialog from '@/Components/IzinPreviewDialog.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import { formatDateWib, formatTimeWib } from '@/lib/date';

const props = defineProps<{
    dudi: any;
    tanggal: string;
    plotings: any[];
    pendingIzin: any[];
    aspekNilai: any[];
}>();

const activeTab = useUrlParam<'monitoring' | 'evaluasi'>('tab', 'monitoring', ['monitoring', 'evaluasi']);
const selectedDate = ref(props.tanggal);
const selectedPlotingId = ref<number>(props.plotings[0]?.id ?? 0);
const previewJurnal = ref<any | null>(null);
const previewIzin = ref<any | null>(null);

if (import.meta.env.VITE_REVERB_APP_KEY) {
    useEcho(`dudi.${props.dudi.id}`, ['PresensiRecorded', 'IzinUpdated'], () => {
        router.reload({ only: ['plotings', 'pendingIzin'] });
    });
}

const filterDate = () => {
    router.get(route('dudi.monitoring'), { tanggal: selectedDate.value }, { preserveState: true });
};

const decideIzin = (id: number, decision: 'disetujui' | 'ditolak') => {
    router.post(route('dudi.izin.decide', id), { decision });
};

const selectedPloting = computed(() => props.plotings.find((p) => p.id === selectedPlotingId.value) ?? props.plotings[0]);

const buildInitialScores = () => {
    const map: Record<number, number> = {};
    const existing = selectedPloting.value?.nilai_pkl ?? [];
    for (const a of props.aspekNilai) {
        const found = existing.find((n: any) => n.aspek_nilai_id === a.id);
        map[a.id] = found ? Number(found.nilai_angka) : 85;
    }
    return map;
};

const nilaiForm = useForm({
    scores: buildInitialScores(),
    catatan_dudi: selectedPloting.value?.rekap_nilai_akhir?.catatan_dudi ?? '',
});

watch(selectedPlotingId, () => {
    nilaiForm.scores = buildInitialScores();
    nilaiForm.catatan_dudi = selectedPloting.value?.rekap_nilai_akhir?.catatan_dudi ?? '';
});

const avgScore = computed(() => {
    const vals = Object.values(nilaiForm.scores).map(Number);
    if (vals.length === 0) return '0.0';
    return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(1);
});

const submitNilai = () => {
    if (!selectedPloting.value) return;
    nilaiForm.post(route('dudi.nilai.store', selectedPloting.value.id));
};
</script>

<template>
    <Head title="Monitoring Pembimbing DUDI" />

    <DudiLayout :dudi-nama="dudi.nama_perusahaan" :jam-kerja="`${dudi.jam_masuk} – ${dudi.jam_pulang} WIB`">
        <div
            v-if="$page.props.flash?.success"
            class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $page.props.flash.success }}
        </div>

        <Card class="flex flex-col justify-between gap-3 rounded-2xl border-[#E2EBE5] p-4 sm:flex-row sm:items-center">
            <div class="inline-flex rounded-xl border border-[#E2EBE5] bg-[#EEF6F0] p-1 dark:border-slate-800 dark:bg-slate-900">
                <button
                    type="button"
                    @click="activeTab = 'monitoring'"
                    :class="activeTab === 'monitoring' ? 'bg-white text-[#12372A] shadow-sm dark:bg-slate-800 dark:text-slate-100' : 'text-slate-600'"
                    class="h-9 rounded-lg px-3.5 text-xs font-semibold"
                >
                    Monitoring Harian ({{ plotings.length }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'evaluasi'"
                    :class="activeTab === 'evaluasi' ? 'bg-[#12372A] text-white' : 'text-slate-600'"
                    class="h-9 rounded-lg px-3.5 text-xs font-semibold"
                >
                    Evaluasi Akhir (10 Aspek)
                </button>
            </div>

            <div v-if="activeTab === 'monitoring'" class="flex items-center gap-2">
                <input
                    v-model="selectedDate"
                    type="date"
                    @change="filterDate"
                    class="h-9 rounded-xl border border-[#E2EBE5] px-3 text-xs font-semibold dark:border-slate-700 dark:bg-slate-900"
                />
            </div>
        </Card>

        <!-- TAB MONITORING -->
        <template v-if="activeTab === 'monitoring'">
            <section class="space-y-3 rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
                <div class="flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-sm font-bold text-amber-900 dark:text-amber-300">
                        <AlertCircle class="h-4 w-4" />
                        Persetujuan Izin Tingkat 1 ({{ pendingIzin.length }})
                    </h2>
                    <span class="text-xs text-amber-800 dark:text-amber-400">Dual-Approval (DUDI & Sekolah)</span>
                </div>

                <div v-if="pendingIzin.length === 0" class="flex items-center gap-2 rounded-lg bg-white/80 p-3 text-xs text-slate-600 dark:bg-slate-900/80 dark:text-slate-300">
                    <CheckCircle2 class="h-4 w-4 text-emerald-600" />
                    Tidak ada pengajuan izin yang menunggu keputusan DUDI.
                </div>

                <div v-else class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <Card v-for="izin in pendingIzin" :key="izin.id" class="space-y-2.5 p-3.5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold">{{ izin.ploting_pkl?.siswa?.nama_lengkap }}</span>
                            <StatusBadge :status="izin.jenis_izin" />
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            <strong>{{ formatDateWib(izin.tanggal_mulai) }} s/d {{ formatDateWib(izin.tanggal_selesai) }}</strong>
                            <span v-if="izin.created_at" class="text-[11px] text-slate-400"> • Diajukan {{ formatDateWib(izin.created_at) }} {{ formatTimeWib(izin.created_at) }} WIB</span>
                        </p>
                        <p class="text-xs text-slate-600 dark:text-slate-400">{{ izin.keterangan }}</p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <Button variant="secondary" size="sm" @click="previewIzin = izin">
                                <Eye class="h-3.5 w-3.5" /> Bukti
                            </Button>
                            <Button variant="primary" size="sm" class="flex-1" @click="decideIzin(izin.id, 'disetujui')">Setujui</Button>
                            <Button variant="destructive" size="sm" @click="decideIzin(izin.id, 'ditolak')">Tolak</Button>
                        </div>
                    </Card>
                </div>
            </section>

            <Card class="overflow-hidden rounded-2xl border-[#E2EBE5]">
                <div class="max-h-[700px] overflow-auto">
                    <table class="w-full border-collapse text-left">
                        <thead class="sticky top-0 z-10 bg-[#EEF6F0] text-[11px] font-semibold uppercase tracking-wider text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                            <tr class="border-b border-[#E2EBE5] dark:border-slate-800">
                                <th class="px-4 py-3">Siswa</th>
                                <th class="px-4 py-3">Masuk</th>
                                <th class="px-4 py-3">Pulang</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Jurnal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm dark:divide-slate-800">
                            <tr v-for="p in plotings" :key="p.id" class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <p class="font-bold">{{ p.siswa?.nama_lengkap }}</p>
                                    <p class="text-xs text-slate-500">{{ p.siswa?.kelas?.nama_kelas }}</p>
                                </td>
                                <td class="px-4 py-3 font-medium">{{ p.presensi?.[0]?.jam_masuk ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium">{{ p.presensi?.[0]?.jam_pulang ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <StatusBadge v-if="p.presensi?.[0]" :status="p.presensi[0].status" />
                                    <span v-else class="text-xs text-slate-400">Belum Absen</span>
                                </td>
                                <td class="px-4 py-3">
                                    <Button
                                        v-if="p.jurnal_harian?.[0]"
                                        variant="secondary"
                                        size="sm"
                                        @click="previewJurnal = p.jurnal_harian[0]"
                                    >
                                        <ImageIcon class="h-3.5 w-3.5" />
                                        Lihat Jurnal
                                    </Button>
                                    <span v-else class="text-xs text-slate-400">Belum Isi</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>
        </template>

        <!-- TAB EVALUASI 10 ASPEK -->
        <Card v-else class="space-y-5 rounded-2xl border-[#E2EBE5] p-5">
            <div class="flex flex-col justify-between gap-3 border-b border-[#E2EBE5] pb-4 sm:flex-row sm:items-center dark:border-slate-800">
                <div>
                    <h3 class="text-base font-bold">Form Penilaian Akhir PKL (10 Aspek Seragam)</h3>
                    <p class="text-xs text-slate-500">100% Nilai Murni Industri • Skala 0–100</p>
                </div>
                <select
                    v-model="selectedPlotingId"
                    class="h-11 rounded-xl border border-[#E2EBE5] pl-3 pr-9 text-sm font-semibold dark:border-slate-700 dark:bg-slate-900"
                >
                    <option v-for="p in plotings" :key="p.id" :value="p.id">
                        {{ p.siswa?.nama_lengkap }} ({{ p.siswa?.kelas?.nama_kelas }})
                    </option>
                </select>
            </div>

            <form @submit.prevent="submitNilai" class="space-y-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div
                        v-for="aspek in aspekNilai"
                        :key="aspek.id"
                        class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50/50 p-3 dark:border-slate-800 dark:bg-slate-900/50"
                    >
                        <div class="min-w-0">
                            <p class="text-xs font-semibold sm:text-sm">{{ aspek.urutan }}. {{ aspek.nama_aspek }}</p>
                            <p class="text-[11px] text-slate-500">{{ aspek.kategori === 'non_teknis' ? 'Non-Teknis' : 'Teknis' }}</p>
                        </div>
                        <input
                            v-model.number="nilaiForm.scores[aspek.id]"
                            type="number"
                            min="0"
                            max="100"
                            required
                            class="h-11 w-20 rounded-xl border border-slate-300 text-center font-bold dark:border-slate-700 dark:bg-slate-950"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/15">
                    <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">Rata-Rata Nilai Akhir</span>
                    <span class="text-2xl font-extrabold text-emerald-900 dark:text-emerald-200">{{ avgScore }}</span>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Catatan Pembimbing DUDI</label>
                    <textarea
                        v-model="nilaiForm.catatan_dudi"
                        rows="2"
                        class="w-full rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700 dark:bg-slate-900"
                    />
                </div>

                <div class="flex justify-end">
                    <Button type="submit" :disabled="nilaiForm.processing">Simpan Evaluasi Akhir</Button>
                </div>
            </form>
        </Card>

        <Dialog :open="!!previewJurnal" title="Detail Jurnal Harian" @update:open="previewJurnal = null">
            <div v-if="previewJurnal" class="space-y-3 text-xs">
                <p class="text-slate-500">
                    {{ formatDateWib(previewJurnal.tanggal) }}<template v-if="previewJurnal.waktu_kirim"> • {{ formatTimeWib(previewJurnal.waktu_kirim) }}</template>
                </p>
                <h4 class="text-sm font-bold">{{ previewJurnal.judul_kegiatan }}</h4>
                <p class="leading-relaxed text-slate-600 dark:text-slate-300">{{ previewJurnal.deskripsi }}</p>
                <img
                    v-if="previewJurnal.foto_kegiatan"
                    :src="`/storage/${previewJurnal.foto_kegiatan}`"
                    alt="Foto kegiatan"
                    class="max-h-64 w-full rounded-lg object-cover"
                />
            </div>
        </Dialog>
        <IzinPreviewDialog :izin="previewIzin" @close="previewIzin = null" />
    </DudiLayout>
</template>
