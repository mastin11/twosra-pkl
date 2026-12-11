<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useEcho } from '@laravel/echo-vue';
import {
    AlertCircle,
    AlertTriangle,
    Building2,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Eye,
    MapPin,
    PlusCircle,
    Search,
    Users,
} from 'lucide-vue-next';
import { useUrlParam } from '@/composables/useUrlParam';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import IzinPreviewDialog from '@/Components/IzinPreviewDialog.vue';
import ImageCompressor from '@/Components/ImageCompressor.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';
import { formatDateWib, formatTimeWib } from '@/lib/date';

const props = defineProps<{
    guru: any;
    plotings: any[];
    pendingIzin: any[];
    dudis: any[];
    visits: any[];
}>();

const activeMenu = useUrlParam<string>('menu', 'siswa', ['siswa', 'visit']);
const showVisitModal = ref(false);
const previewIzin = ref<any | null>(null);

if (import.meta.env.VITE_REVERB_APP_KEY) {
    useEcho(`guru.${props.guru.id}`, ['PresensiRecorded', 'IzinUpdated'], () => {
        router.reload({ only: ['plotings', 'pendingIzin'] });
    });
}

// Search, Filter & Pagination for Siswa Bimbingan
const siswaSearch = ref('');
const filterDudi = ref('ALL');
const siswaPage = ref(1);
const siswaPerPage = ref(10);

const filteredPlotings = computed(() => {
    const q = siswaSearch.value.toLowerCase();
    return props.plotings.filter((p) => {
        const matchQ =
            (p.siswa?.nama_lengkap ?? '').toLowerCase().includes(q) ||
            (p.siswa?.nisn ?? '').includes(q) ||
            (p.siswa?.kelas?.nama_kelas ?? '').toLowerCase().includes(q);
        const matchD = filterDudi.value === 'ALL' || String(p.dudi_id) === filterDudi.value;
        return matchQ && matchD;
    });
});
const siswaTotalPages = computed(() => Math.max(1, Math.ceil(filteredPlotings.value.length / siswaPerPage.value)));
const pagedPlotings = computed(() =>
    filteredPlotings.value.slice((siswaPage.value - 1) * siswaPerPage.value, siswaPage.value * siswaPerPage.value),
);
watch([siswaSearch, filterDudi, siswaPerPage], () => (siswaPage.value = 1));

// Confirmation alert for Dual-Approval Izin
const confirmIzin = ref<{ open: boolean; id: number; siswa: string; decision: 'disetujui' | 'ditolak' }>({
    open: false,
    id: 0,
    siswa: '',
    decision: 'disetujui',
});

const askDecideIzin = (izin: any, decision: 'disetujui' | 'ditolak') => {
    confirmIzin.value = {
        open: true,
        id: izin.id,
        siswa: izin.ploting_pkl?.siswa?.nama_lengkap ?? 'Siswa',
        decision,
    };
};

const executeDecideIzin = () => {
    router.post(
        route('guru.izin.decide', confirmIzin.value.id),
        { decision: confirmIzin.value.decision },
        { onSuccess: () => (confirmIzin.value.open = false) },
    );
};

const visitCountFor = (dudiId: number) => props.visits.filter((v) => v.dudi_id === dudiId).length;
const totalTargetMet = computed(() => props.dudis.filter((d) => visitCountFor(d.id) >= 3).length);

const visitForm = useForm<{
    dudi_id: number;
    tanggal_visit: string;
    tahap_visit: string;
    catatan_evaluasi: string;
    kendala: string;
    foto: File | null;
}>({
    dudi_id: props.dudis[0]?.id ?? 0,
    tanggal_visit: new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }),
    tahap_visit: 'tahap_2_monitoring',
    catatan_evaluasi: '',
    kendala: '',
    foto: null,
});

const submitVisit = () => {
    visitForm.post(route('guru.visit.store'), {
        forceFormData: true,
        onSuccess: () => {
            showVisitModal.value = false;
            visitForm.reset('catatan_evaluasi', 'kendala', 'foto');
        },
    });
};

const menuItems = computed(() => [
    { id: 'siswa', label: `Siswa Bimbingan (${props.plotings.length})`, title: 'Monitoring Siswa Bimbingan', icon: 'users' },
    { id: 'visit', label: `Kunjungan DUDI (${props.visits.length})`, title: 'Progres Kunjungan DUDI', icon: 'map-pin' },
]);
</script>

<template>
    <Head title="Dashboard Pembimbing Sekolah" />

    <AppLayout
        role-title="Pembimbing Sekolah"
        section-label="Guru Pembimbing"
        :menu-items="menuItems"
        :active-menu="activeMenu"
        @select-menu="activeMenu = $event"
    >
        <!-- TAB SISWA & DUAL APPROVAL LV.2 -->
        <template v-if="activeMenu === 'siswa'">
            <!-- Bento KPI Row -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="flex flex-col justify-between gap-4 rounded-2xl border border-emerald-900/60 bg-forest-900 p-5 text-white shadow-sm md:col-span-5 dark:bg-emerald-950">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-400/20 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                            Pembimbing Sekolah
                        </span>
                        <h3 class="mt-2.5 text-xl font-bold">{{ guru.nama_lengkap }}</h3>
                        <p class="mt-0.5 text-xs text-emerald-200/80">NIP: {{ guru.nip ?? '-' }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="activeMenu = 'visit'"
                            class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-[#A3E635] px-3.5 text-xs font-semibold text-[#12372A] hover:bg-lime-300"
                        >
                            <MapPin class="h-3.5 w-3.5" /> Laporan Visit DUDI
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 md:col-span-7">
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <Users class="h-5 w-5 text-emerald-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ plotings.length }}</p>
                            <p class="text-xs text-slate-500">Siswa Bimbingan</p>
                        </div>
                    </div>
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <Building2 class="h-5 w-5 text-sky-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ dudis.length }}</p>
                            <p class="text-xs text-slate-500">DUDI Binaan ({{ totalTargetMet }} tuntas 3x)</p>
                        </div>
                    </div>
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <AlertCircle class="h-5 w-5 text-amber-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ pendingIzin.length }}</p>
                            <p class="text-xs text-slate-500">Izin Menunggu Approval</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dual-Approval Level 2 -->
            <section
                v-if="pendingIzin.length > 0"
                class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-500/30 dark:bg-amber-500/10"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-amber-900 dark:text-amber-300">
                        Persetujuan Izin Tingkat 2 ({{ pendingIzin.length }})
                    </h3>
                    <span class="text-xs text-amber-800 dark:text-amber-400">Dual-Approval DUDI &amp; Sekolah</span>
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div
                        v-for="izin in pendingIzin"
                        :key="izin.id"
                        class="space-y-2.5 rounded-xl border border-amber-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold">{{ izin.ploting_pkl?.siswa?.nama_lengkap }}</span>
                            <StatusBadge :status="izin.jenis_izin" />
                        </div>
                        <p class="text-xs text-slate-500">
                            {{ izin.ploting_pkl?.dudi?.nama_perusahaan }} • Approval DUDI: <strong>{{ izin.approval_dudi }}</strong>
                        </p>
                        <p class="text-xs">
                            <strong>{{ formatDateWib(izin.tanggal_mulai) }} s/d {{ formatDateWib(izin.tanggal_selesai) }}</strong>
                            <span v-if="izin.created_at" class="text-[11px] text-slate-400"> • Diajukan {{ formatDateWib(izin.created_at) }} {{ formatTimeWib(izin.created_at) }} WIB</span>
                        </p>
                        <p class="text-xs text-slate-600 dark:text-slate-300">{{ izin.keterangan }}</p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <Button variant="secondary" size="sm" @click="previewIzin = izin">
                                <Eye class="h-3.5 w-3.5" /> Bukti
                            </Button>
                            <Button size="sm" class="flex-1" @click="askDecideIzin(izin, 'disetujui')">Setujui (Sah)</Button>
                            <Button variant="destructive" size="sm" @click="askDecideIzin(izin, 'ditolak')">Tolak</Button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Search & Filter -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative min-w-[240px] max-w-md flex-1">
                    <Search class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="siswaSearch"
                        type="text"
                        placeholder="Cari NISN, nama siswa, atau kelas..."
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs focus:border-emerald-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900"
                    />
                </div>
                <select
                    v-model="filterDudi"
                    class="h-10 min-w-[180px] rounded-xl border border-slate-200 bg-white pl-3 pr-9 text-xs font-semibold dark:border-slate-800 dark:bg-slate-900"
                >
                    <option value="ALL">Semua DUDI</option>
                    <option v-for="d in dudis" :key="d.id" :value="String(d.id)">{{ d.nama_perusahaan }}</option>
                </select>
            </div>

            <!-- Table with Sticky Header & Pagination -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="max-h-[700px] overflow-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead class="sticky top-0 z-10 bg-[#EEF6F0] text-[11px] uppercase text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3.5 font-semibold">NISN</th>
                                <th class="px-4 py-3.5 font-semibold">Nama Siswa &amp; Kelas</th>
                                <th class="px-4 py-3.5 font-semibold">DUDI Penempatan</th>
                                <th class="px-4 py-3.5 font-semibold">Status Hari Ini</th>
                                <th class="px-4 py-3.5 font-semibold">Jurnal Hari Ini</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            <tr v-for="p in pagedPlotings" :key="p.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-semibold">{{ p.siswa?.nisn }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-bold">{{ p.siswa?.nama_lengkap }}</p>
                                    <p class="text-[11px] text-slate-500">{{ p.siswa?.kelas?.nama_kelas }}</p>
                                </td>
                                <td class="px-4 py-3">{{ p.dudi?.nama_perusahaan }}</td>
                                <td class="px-4 py-3">
                                    <StatusBadge v-if="p.presensi?.[0]" :status="p.presensi[0].status" />
                                    <span v-else class="text-slate-400">Belum Absen</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span v-if="p.jurnal_harian?.[0]" class="inline-flex items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                        <CheckCircle2 class="h-3.5 w-3.5" /> Sudah Isi
                                    </span>
                                    <span v-else class="text-slate-400">Belum Isi</span>
                                </td>
                            </tr>
                            <tr v-if="pagedPlotings.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada siswa yang sesuai filter.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-2 text-slate-500">
                        <span>Tampilkan</span>
                        <select v-model.number="siswaPerPage" class="h-8 w-20 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                        <span>dari {{ filteredPlotings.length }} Siswa</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" :disabled="siswaPage <= 1" @click="siswaPage--" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                            <ChevronLeft class="h-4 w-4" />
                        </button>
                        <span class="px-2 font-semibold">{{ siswaPage }} / {{ siswaTotalPages }}</span>
                        <button type="button" :disabled="siswaPage >= siswaTotalPages" @click="siswaPage++" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                            <ChevronRight class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- TAB VISIT DUDI -->
        <template v-else>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold">Progres Target Kunjungan (Minimal 3x / DUDI)</h3>
                    <p class="text-xs text-slate-500">Pengantaran, Monitoring, &amp; Penjemputan</p>
                </div>
                <Button @click="showVisitModal = true">
                    <PlusCircle class="h-4 w-4" /> Lapor Visit DUDI
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div
                    v-for="d in dudis"
                    :key="d.id"
                    class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-bold">{{ d.nama_perusahaan }}</h4>
                            <p class="text-xs text-slate-500">{{ d.alamat }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <MapPin class="h-3.5 w-3.5" /> {{ visitCountFor(d.id) }}/3x
                        </span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-emerald-100 dark:bg-slate-800">
                        <div
                            class="h-full rounded-full bg-forest-900 dark:bg-emerald-500"
                            :style="{ width: `${Math.min(100, Math.round((visitCountFor(d.id) / 3) * 100))}%` }"
                        />
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Lapor Visit -->
        <Dialog v-model:open="showVisitModal" title="Laporan Kunjungan DUDI" description="Target minimal 3x per DUDI selama periode PKL">
            <form @submit.prevent="submitVisit" class="space-y-3.5 text-xs">
                <div>
                    <label class="mb-1 block font-semibold">DUDI Tujuan</label>
                    <select v-model="visitForm.dudi_id" class="h-10 w-full rounded-xl border border-slate-200 pl-3 pr-9 dark:border-slate-700 dark:bg-slate-800">
                        <option v-for="d in dudis" :key="d.id" :value="d.id">{{ d.nama_perusahaan }}</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold">Tanggal Visit</label>
                        <input v-model="visitForm.tanggal_visit" type="date" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Tahap Kunjungan</label>
                        <select v-model="visitForm.tahap_visit" class="h-10 w-full rounded-xl border border-slate-200 pl-3 pr-9 dark:border-slate-700 dark:bg-slate-800">
                            <option value="tahap_1_pengantaran">Tahap 1: Pengantaran</option>
                            <option value="tahap_2_monitoring">Tahap 2: Monitoring</option>
                            <option value="tahap_3_penjemputan">Tahap 3: Penjemputan</option>
                            <option value="insidental">Insidental</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Catatan Evaluasi</label>
                    <textarea v-model="visitForm.catatan_evaluasi" rows="2" required class="w-full rounded-xl border border-slate-200 p-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <ImageCompressor label="Foto Bukti Kunjungan (Maks. 200 KB)" @compressed="visitForm.foto = $event" />
                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="secondary" @click="showVisitModal = false">Batal</Button>
                    <Button type="submit" :disabled="visitForm.processing || !visitForm.foto">Simpan Laporan</Button>
                </div>
            </form>
        </Dialog>

        <!-- Alert Konfirmasi Approval Izin -->
        <Dialog v-model:open="confirmIzin.open" title="Konfirmasi Keputusan Izin" max-width-class="max-w-md">
            <div class="space-y-4 text-xs">
                <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        Konfirmasi untuk <strong>{{ confirmIzin.decision === 'disetujui' ? 'menyetujui' : 'menolak' }}</strong> pengajuan izin atas nama <strong>{{ confirmIzin.siswa }}</strong>?
                    </p>
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" @click="confirmIzin.open = false">Batal</Button>
                    <Button :variant="confirmIzin.decision === 'ditolak' ? 'destructive' : 'primary'" @click="executeDecideIzin">
                        Ya, Lanjutkan
                    </Button>
                </div>
            </div>
        </Dialog>
        <IzinPreviewDialog :izin="previewIzin" @close="previewIzin = null" />
    </AppLayout>
</template>
