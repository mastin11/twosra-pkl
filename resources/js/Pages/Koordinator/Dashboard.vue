<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    Award,
    Building2,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Eye,
    FileCheck,
    FileSpreadsheet,
    FileText,
    GripVertical,
    MapPin,
    Pencil,
    PlusCircle,
    Search,
    Users,
    X,
} from 'lucide-vue-next';
import { useUrlParam } from '@/composables/useUrlParam';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import IzinPreviewDialog from '@/Components/IzinPreviewDialog.vue';
import CertificateModal, { type CertificateData } from '@/Components/CertificateModal.vue';
import ImageCompressor from '@/Components/ImageCompressor.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';
import { formatDateWib, formatTimeWib } from '@/lib/date';

const props = defineProps<{
    jurusan: any;
    periode: any;
    bulan: string;
    daysInMonth: number;
    hariLibur?: Array<{ tanggal: string; keterangan: string; dudi_id: number | null }>;
    plotings: any[];
    unplottedSiswa: any[];
    todayCounts: Record<string, number>;
    visitProgress: any[];
    weeklyTrends: Array<{ label: string; hadir_pct: number; tam_izin_pct: number; hadir_count: number; tam_izin_count: number }>;
    dudiList: any[];
    guruList: any[];
    aspekNilai: any[];
    myPlotings: any[];
    myPendingIzin: any[];
    myDudis: any[];
    myVisits: any[];
}>();

const activeMenu = useUrlParam<string>('menu', 'dashboard', ['dashboard', 'monitoring', 'ploting', 'visit', 'bimbingan', 'visit-saya', 'sertifikat']);
const monitoringTab = ref<'presensi' | 'nilai'>('presensi');
const selectedMonth = ref(props.bulan);
const selectedPlotingId = ref<number>(props.plotings[0]?.id ?? 0);
const certPreviewPloting = ref<any | null>(null);
const previewIzin = ref<any | null>(null);

// Search, Filter & Pagination for Monitoring Presensi
const monSearch = ref('');
const monFilterKelas = ref('ALL');
const monPage = ref(1);
const monPerPage = ref(10);

const kelasOptions = computed(() => {
    const names = new Set(props.plotings.map((p) => p.siswa?.kelas?.nama_kelas).filter(Boolean));
    return Array.from(names).sort();
});

const filteredMonPlotings = computed(() => {
    const q = monSearch.value.toLowerCase();
    return props.plotings.filter((p) => {
        const matchQ =
            (p.siswa?.nama_lengkap ?? '').toLowerCase().includes(q) ||
            (p.siswa?.nisn ?? '').includes(q) ||
            (p.dudi?.nama_perusahaan ?? '').toLowerCase().includes(q);
        const matchK = monFilterKelas.value === 'ALL' || p.siswa?.kelas?.nama_kelas === monFilterKelas.value;
        return matchQ && matchK;
    });
});
const monTotalPages = computed(() => Math.max(1, Math.ceil(filteredMonPlotings.value.length / monPerPage.value)));
const pagedMonPlotings = computed(() =>
    filteredMonPlotings.value.slice((monPage.value - 1) * monPerPage.value, monPage.value * monPerPage.value),
);
watch([monSearch, monFilterKelas, monPerPage], () => (monPage.value = 1));

// Search & Pagination for Sertifikat
const certSearch = ref('');
const certPage = ref(1);
const certPerPage = ref(10);

const filteredCertPlotings = computed(() => {
    const q = certSearch.value.toLowerCase();
    return props.plotings.filter(
        (p) =>
            (p.siswa?.nama_lengkap ?? '').toLowerCase().includes(q) ||
            (p.siswa?.nisn ?? '').includes(q) ||
            (p.dudi?.nama_perusahaan ?? '').toLowerCase().includes(q),
    );
});
const certTotalPages = computed(() => Math.max(1, Math.ceil(filteredCertPlotings.value.length / certPerPage.value)));
const pagedCertPlotings = computed(() =>
    filteredCertPlotings.value.slice((certPage.value - 1) * certPerPage.value, certPage.value * certPerPage.value),
);
watch([certSearch, certPerPage], () => (certPage.value = 1));

const reloadMonth = () => {
    router.get(route('koordinator.dashboard'), { bulan: selectedMonth.value }, { preserveState: true });
};

const dayNamesShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as const;

const calendarDays = computed(() => {
    const [yearStr, monthStr] = props.bulan.split('-');
    const year = Number(yearStr);
    const month = Number(monthStr);
    const holidays = props.hariLibur ?? [];

    return Array.from({ length: props.daysInMonth }, (_, i) => {
        const day = i + 1;
        const dd = String(day).padStart(2, '0');
        const iso = `${props.bulan}-${dd}`;
        const dow = new Date(Date.UTC(year, month - 1, day)).getUTCDay(); // 0=Min .. 6=Sab
        const globalHoliday = holidays.find((h) => h.tanggal === iso && h.dudi_id === null);

        return {
            day,
            iso,
            dayShort: dayNamesShort[dow],
            isSunday: dow === 0,
            isSaturday: dow === 6,
            holidayName: globalHoliday?.keterangan ?? null,
        };
    });
});

const isOffDayForPloting = (ploting: any, d: (typeof calendarDays.value)[number]) => {
    if (d.isSunday || d.holidayName) return true;
    if (d.isSaturday && Number(ploting.dudi?.hari_kerja ?? 5) <= 5) return true;
    return (props.hariLibur ?? []).some((h) => h.tanggal === d.iso && h.dudi_id === ploting.dudi_id);
};

const offDayTitle = (ploting: any, d: (typeof calendarDays.value)[number]) => {
    if (d.holidayName) return d.holidayName;
    if (d.isSunday) return 'Hari Minggu (Libur Wajib)';
    if (d.isSaturday && Number(ploting.dudi?.hari_kerja ?? 5) <= 5) return 'Sabtu Libur (DUDI 5 Hari Kerja)';
    return 'Hari Libur DUDI';
};

const toWibIsoDate = (val: string) => new Date(val).toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });

const statusForDay = (ploting: any, day: number) => {
    const dd = String(day).padStart(2, '0');
    const target = `${props.bulan}-${dd}`;
    const found = (ploting.presensi ?? []).find((p: any) => p.tanggal && toWibIsoDate(p.tanggal) === target);
    return found?.status ?? null;
};

const pdfScope = ref<'bulan' | 'semua'>('bulan');
const HADIR_STATUSES = new Set(['H', 'T', 'P', 'TP', 'TAM', 'TAP']);

const countHadir = (ploting: any) =>
    (ploting.presensi ?? []).filter((p: any) => HADIR_STATUSES.has(p.status)).length;

const countStatus = (ploting: any, status: string) =>
    (ploting.presensi ?? []).filter((p: any) => p.status === status).length;

const selectedPloting = computed(() => props.plotings.find((p) => p.id === selectedPlotingId.value) ?? props.plotings[0]);

const buildScores = () => {
    const map: Record<number, number> = {};
    const existing = selectedPloting.value?.nilai_pkl ?? [];
    for (const a of props.aspekNilai) {
        const found = existing.find((n: any) => n.aspek_nilai_id === a.id);
        map[a.id] = found ? Number(found.nilai_angka) : 85;
    }
    return map;
};

const overrideForm = useForm({
    scores: buildScores(),
    catatan_dudi: selectedPloting.value?.rekap_nilai_akhir?.catatan_dudi ?? '',
});

watch(selectedPlotingId, () => {
    overrideForm.scores = buildScores();
    overrideForm.catatan_dudi = selectedPloting.value?.rekap_nilai_akhir?.catatan_dudi ?? '';
});

const avgOverride = computed(() => {
    const vals = Object.values(overrideForm.scores).map(Number);
    return vals.length ? (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(1) : '0.0';
});

const showOverrideConfirm = ref(false);
const submitOverride = () => {
    if (!selectedPloting.value) return;
    overrideForm.post(route('koordinator.nilai.override', selectedPloting.value.id), {
        onSuccess: () => (showOverrideConfirm.value = false),
    });
};

const formatGuruName = (g: any): string => {
    if (!g) return '-';
    const depan = g.gelar_depan ? `${g.gelar_depan} ` : '';
    const nama = g.nama_lengkap ?? g.user?.name ?? '';
    const belakang = g.gelar_belakang ? `, ${g.gelar_belakang}` : '';
    return `${depan}${nama}${belakang}`.trim() || '-';
};

// Kanban DUDI Ploting State (staged until Simpan Ploting)
const dudiCardSearch = ref('');
const filteredDudiCards = computed(() => {
    const q = dudiCardSearch.value.trim().toLowerCase();
    if (!q) return props.dudiList;
    return props.dudiList.filter(
        (d: any) =>
            (d.nama_perusahaan ?? '').toLowerCase().includes(q) ||
            (d.bidang_usaha ?? '').toLowerCase().includes(q) ||
            (d.alamat ?? '').toLowerCase().includes(q),
    );
});

const plotingsByDudi = computed(() => {
    const map = new Map<number, any[]>();
    for (const p of props.plotings) {
        const list = map.get(p.dudi_id) ?? [];
        list.push(p);
        map.set(p.dudi_id, list);
    }
    return map;
});

const kanbanDudi = ref<any | null>(null);
const kanbanStudentSearch = ref('');
const draftAssignedIds = ref<number[]>([]);
const draftGuruId = ref<number | null>(null);
const guruSearchQuery = ref('');
const showGuruDropdown = ref(false);
const guruWarning = ref('');
const guruSearchInputRef = ref<HTMLInputElement | null>(null);
const draggedSiswaId = ref<number | null>(null);
const isDropActive = ref(false);

const kanbanSaveForm = useForm<{ siswa_ids: number[]; guru_id: number | null }>({
    siswa_ids: [],
    guru_id: null,
});

// Gabungkan siswa belum terploting + siswa yang awalnya di DUDI ini agar bisa bolak-balik di draft modal
const kanbanPoolSiswa = computed(() => {
    if (!kanbanDudi.value) return [];
    const currentDudiSiswa = (plotingsByDudi.value.get(kanbanDudi.value.id) ?? [])
        .map((p: any) => p.siswa)
        .filter(Boolean);
    const byId = new Map<number, any>();
    for (const s of [...props.unplottedSiswa, ...currentDudiSiswa]) {
        byId.set(s.id, s);
    }
    return Array.from(byId.values()).sort((a, b) =>
        (a.nama_lengkap ?? '').localeCompare(b.nama_lengkap ?? ''),
    );
});

const kanbanLeftSiswa = computed(() => {
    const assigned = new Set(draftAssignedIds.value);
    const q = kanbanStudentSearch.value.trim().toLowerCase();
    return kanbanPoolSiswa.value.filter((s: any) => {
        if (assigned.has(s.id)) return false;
        if (!q) return true;
        return (
            (s.nama_lengkap ?? '').toLowerCase().includes(q) ||
            (s.nisn ?? '').toLowerCase().includes(q) ||
            (s.kelas?.nama_kelas ?? '').toLowerCase().includes(q)
        );
    });
});

const kanbanRightSiswa = computed(() => {
    const assigned = new Set(draftAssignedIds.value);
    return kanbanPoolSiswa.value.filter((s: any) => assigned.has(s.id));
});

const selectedKanbanGuru = computed(() =>
    props.guruList.find((g: any) => g.id === draftGuruId.value) ?? null,
);

const filteredKanbanGurus = computed(() => {
    const q = guruSearchQuery.value.trim().toLowerCase();
    if (!q) return props.guruList;
    return props.guruList.filter(
        (g: any) =>
            formatGuruName(g).toLowerCase().includes(q) ||
            (g.nip ?? '').toLowerCase().includes(q),
    );
});

const openKanbanPloting = (dudi: any) => {
    const existing = plotingsByDudi.value.get(dudi.id) ?? [];
    kanbanDudi.value = dudi;
    draftAssignedIds.value = existing.map((p: any) => p.siswa_id);
    draftGuruId.value = existing[0]?.guru_id ?? null;
    kanbanStudentSearch.value = '';
    guruSearchQuery.value = '';
    showGuruDropdown.value = false;
    guruWarning.value = '';
    kanbanSaveForm.clearErrors();
};

const closeKanbanPloting = () => {
    kanbanDudi.value = null;
    showGuruDropdown.value = false;
    guruWarning.value = '';
};

const stagePlotSiswa = (siswaId: number) => {
    if (!draftAssignedIds.value.includes(siswaId)) {
        draftAssignedIds.value = [...draftAssignedIds.value, siswaId];
    }
};

const unstagePlotSiswa = (siswaId: number) => {
    draftAssignedIds.value = draftAssignedIds.value.filter((id) => id !== siswaId);
};

const onDropToAssigned = () => {
    isDropActive.value = false;
    if (draggedSiswaId.value !== null) {
        stagePlotSiswa(draggedSiswaId.value);
        draggedSiswaId.value = null;
    }
};

const selectKanbanGuru = (guru: any) => {
    draftGuruId.value = guru.id;
    guruSearchQuery.value = '';
    showGuruDropdown.value = false;
    guruWarning.value = '';
};

const saveKanbanPloting = () => {
    if (!kanbanDudi.value) return;
    if (draftAssignedIds.value.length > 0 && !draftGuruId.value) {
        guruWarning.value = 'Pilih Guru Pembimbing Sekolah di bagian bawah terlebih dahulu.';
        showGuruDropdown.value = true;
        nextTick(() => guruSearchInputRef.value?.focus());
        return;
    }

    kanbanSaveForm.siswa_ids = [...draftAssignedIds.value];
    kanbanSaveForm.guru_id = draftGuruId.value;
    kanbanSaveForm.post(route('koordinator.ploting.sync-dudi', kanbanDudi.value.id), {
        preserveScroll: true,
        onSuccess: () => closeKanbanPloting(),
    });
};

// Search, Filter & Pagination for Data Terploting
const plotSearch = ref('');
const plotFilterKelas = ref('ALL');
const plotFilterDudi = ref('ALL');
const plotPage = ref(1);
const plotPerPage = ref(10);

const plottedDudiOptions = computed(() => {
    const names = new Set(props.plotings.map((p) => p.dudi?.nama_perusahaan).filter(Boolean));
    return Array.from(names).sort();
});

const filteredPlotedList = computed(() => {
    const q = plotSearch.value.toLowerCase();
    return props.plotings.filter((p) => {
        const matchQ =
            (p.siswa?.nama_lengkap ?? '').toLowerCase().includes(q) ||
            (p.siswa?.nisn ?? '').toLowerCase().includes(q) ||
            (p.dudi?.nama_perusahaan ?? '').toLowerCase().includes(q) ||
            (p.guru?.nama_lengkap ?? '').toLowerCase().includes(q);
        const matchK = plotFilterKelas.value === 'ALL' || p.siswa?.kelas?.nama_kelas === plotFilterKelas.value;
        const matchD = plotFilterDudi.value === 'ALL' || p.dudi?.nama_perusahaan === plotFilterDudi.value;
        return matchQ && matchK && matchD;
    });
});

const plotTotalPages = computed(() => Math.max(1, Math.ceil(filteredPlotedList.value.length / plotPerPage.value)));
const pagedPlotedList = computed(() =>
    filteredPlotedList.value.slice((plotPage.value - 1) * plotPerPage.value, plotPage.value * plotPerPage.value),
);
watch([plotSearch, plotFilterKelas, plotFilterDudi, plotPerPage], () => (plotPage.value = 1));

// Modal Ubah Ploting
const editingPloting = ref<any | null>(null);
const editPlotingForm = useForm({
    siswa_id: 0,
    dudi_id: 0,
    guru_id: 0,
});

const openEditPloting = (p: any) => {
    editingPloting.value = p;
    editPlotingForm.siswa_id = p.siswa_id;
    editPlotingForm.dudi_id = p.dudi_id;
    editPlotingForm.guru_id = p.guru_id;
};

const submitEditPloting = () => {
    editPlotingForm.post(route('koordinator.ploting.store'), {
        preserveScroll: true,
        onSuccess: () => {
            editingPloting.value = null;
        },
    });
};

const issueCert = (plotingId: number) => {
    router.post(route('koordinator.sertifikat.issue', plotingId));
};

const certModalData = computed<CertificateData>(() => {
    const p = certPreviewPloting.value;
    if (!p) {
        return {
            nomorSertifikat: '-',
            namaSiswa: '-',
            nisn: '-',
            ttl: '-',
            jurusan: props.jurusan.nama_jurusan,
            periode: props.periode.nama_periode,
            dudiNama: '-',
            dudiAlamat: '-',
            dudiPic: '-',
            predikatKompetensi: '-',
        };
    }
    const kepribadian = (p.nilai_pkl ?? [])
        .filter((n: any) => props.aspekNilai.find((a) => a.id === n.aspek_nilai_id)?.kategori === 'non_teknis')
        .map((n: any) => ({
            nama: props.aspekNilai.find((a) => a.id === n.aspek_nilai_id)?.nama_aspek ?? '-',
            nilai: Number(n.nilai_angka),
            predikat: Number(n.nilai_angka) >= 90 ? 'A' : Number(n.nilai_angka) >= 80 ? 'B' : 'C',
        }));

    return {
        nomorSertifikat: p.sertifikat_pkl?.nomor_sertifikat ?? 'Belum Diterbitkan',
        namaSiswa: p.siswa?.nama_lengkap ?? '-',
        nisn: p.siswa?.nisn ?? '-',
        ttl: `${p.siswa?.tempat_lahir ?? 'Sragen'}, ${p.siswa?.tanggal_lahir ? String(p.siswa.tanggal_lahir).slice(0, 10) : '-'}`,
        jurusan: props.jurusan.nama_jurusan,
        periode: props.periode.nama_periode,
        dudiNama: p.dudi?.nama_perusahaan ?? '-',
        dudiAlamat: p.dudi?.alamat ?? '-',
        dudiPic: p.dudi?.nama_pic ?? '-',
        predikatKompetensi: p.rekap_nilai_akhir?.predikat ?? 'Belum Dinilai',
        nilaiKompetensi: p.rekap_nilai_akhir?.nilai_rata_rata,
        kepribadian,
        downloadUrl: p.sertifikat_pkl ? route('sertifikat.pdf', p.id) : undefined,
    };
});

const nilaiLengkapCount = computed(() => props.plotings.filter((p) => p.rekap_nilai_akhir).length);
const belumDinilaiCount = computed(() => Math.max(0, props.plotings.length - nilaiLengkapCount.value));
const nilaiPct = computed(() => (props.plotings.length > 0 ? Math.round((nilaiLengkapCount.value / props.plotings.length) * 100) : 0));
const certIssuedCount = computed(() => props.plotings.filter((p) => p.sertifikat_pkl).length);

const visitCards = computed(() => {
    const map = new Map<string, { dudiNama: string; guruNama: string; total: number }>();
    for (const p of props.plotings) {
        if (!p.dudi_id || !p.guru_id) continue;
        const key = `${p.guru_id}-${p.dudi_id}`;
        if (!map.has(key)) {
            map.set(key, {
                dudiNama: p.dudi?.nama_perusahaan ?? '-',
                guruNama: p.guru?.user?.name ?? p.guru?.nama_lengkap ?? '-',
                total: 0,
            });
        }
    }
    for (const v of props.visitProgress) {
        const key = `${v.guru_id}-${v.dudi_id}`;
        if (map.has(key)) {
            map.get(key)!.total = Number(v.total ?? 0);
        }
    }
    return Array.from(map.values()).slice(0, 4);
});

const goToOverride = (plotingId: number) => {
    selectedPlotingId.value = plotingId;
    monitoringTab.value = 'nilai';
    activeMenu.value = 'monitoring';
};

const openOrIssueCert = (p: any) => {
    if (p.sertifikat_pkl) {
        certPreviewPloting.value = p;
    } else {
        activeMenu.value = 'sertifikat';
    }
};

// Bimbingan Pribadi (Rangkap Pembimbing Sekolah)
const mySearch = ref('');
const myFilterDudi = ref('ALL');
const myPage = ref(1);
const myPerPage = ref(10);

const filteredMyPlotings = computed(() => {
    const q = mySearch.value.toLowerCase();
    return props.myPlotings.filter((p) => {
        const matchQ =
            (p.siswa?.nama_lengkap ?? '').toLowerCase().includes(q) ||
            (p.siswa?.nisn ?? '').includes(q) ||
            (p.siswa?.kelas?.nama_kelas ?? '').toLowerCase().includes(q);
        const matchD = myFilterDudi.value === 'ALL' || String(p.dudi_id) === myFilterDudi.value;
        return matchQ && matchD;
    });
});
const myTotalPages = computed(() => Math.max(1, Math.ceil(filteredMyPlotings.value.length / myPerPage.value)));
const pagedMyPlotings = computed(() =>
    filteredMyPlotings.value.slice((myPage.value - 1) * myPerPage.value, myPage.value * myPerPage.value),
);
watch([mySearch, myFilterDudi, myPerPage], () => (myPage.value = 1));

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
        route('koordinator.izin.decide', confirmIzin.value.id),
        { decision: confirmIzin.value.decision },
        { preserveScroll: true, onSuccess: () => (confirmIzin.value.open = false) },
    );
};

// Visit DUDI Pribadi
const showMyVisitModal = ref(false);
const myVisitCountFor = (dudiId: number) => props.myVisits.filter((v) => v.dudi_id === dudiId).length;
const myVisitForm = useForm<{
    dudi_id: number;
    tanggal_visit: string;
    tahap_visit: string;
    catatan_evaluasi: string;
    kendala: string;
    foto: File | null;
}>({
    dudi_id: props.myDudis[0]?.id ?? 0,
    tanggal_visit: new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }),
    tahap_visit: 'tahap_2_monitoring',
    catatan_evaluasi: '',
    kendala: '',
    foto: null,
});

const submitMyVisit = () => {
    myVisitForm.post(route('koordinator.visit.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showMyVisitModal.value = false;
            myVisitForm.reset('catatan_evaluasi', 'kendala', 'foto');
        },
    });
};
</script>

<template>
    <Head :title="`Koordinator ${jurusan.kode_jurusan}`" />

    <AppLayout
        :role-title="`Koordinator ${jurusan.kode_jurusan}`"
        :section-label="`Jurusan ${jurusan.kode_jurusan}`"
        :periode-label="`${periode.nama_periode} • AKTIF`"
        :active-menu="activeMenu"
        @select-menu="activeMenu = $event"
    >
        <!-- 1. DASHBOARD BENTO -->
        <template v-if="activeMenu === 'dashboard'">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="flex flex-col justify-between gap-4 rounded-2xl border border-emerald-900/60 bg-forest-900 p-5 text-white shadow-sm md:col-span-5 dark:bg-emerald-950">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-400/20 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                            {{ jurusan.nama_jurusan }}
                        </span>
                        <h3 class="mt-2.5 text-xl font-bold">{{ periode.nama_periode }}</h3>
                        <p class="mt-0.5 font-mono text-xs text-emerald-200/80">
                            {{ String(periode.tanggal_mulai).slice(0, 10) }} s/d {{ String(periode.tanggal_selesai).slice(0, 10) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="activeMenu = 'monitoring'"
                            class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-[#A3E635] px-3.5 text-xs font-semibold text-[#12372A] hover:bg-lime-300"
                        >
                            Monitoring &amp; Nilai
                        </button>
                        <button
                            type="button"
                            @click="activeMenu = 'sertifikat'"
                            class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white hover:bg-white/20"
                        >
                            Sertifikat ({{ certIssuedCount }}/{{ plotings.length }})
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 md:col-span-7">
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <Users class="h-5 w-5 text-emerald-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ plotings.length }}</p>
                            <p class="text-xs text-slate-500">Siswa Terploting</p>
                        </div>
                    </div>
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <Building2 class="h-5 w-5 text-sky-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ new Set(plotings.map((p) => p.dudi_id)).size }}</p>
                            <p class="text-xs text-slate-500">DUDI Mitra ({{ todayCounts['H'] ?? 0 }} Hadir)</p>
                        </div>
                    </div>
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <FileCheck class="h-5 w-5 text-amber-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ nilaiLengkapCount }}/{{ plotings.length }}</p>
                            <p class="text-xs text-slate-500">Kelengkapan Nilai Akhir</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Infografis Koordinator: Tren Mingguan + Kelengkapan Nilai -->
            <div class="mt-5 grid grid-cols-1 gap-6 xl:grid-cols-12">
                <div class="flex flex-col justify-between rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-8 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold">Tren Kehadiran &amp; Jurnal Mingguan (Jurusan {{ jurusan.kode_jurusan }})</h3>
                            <p class="text-xs text-slate-500">{{ plotings.length }} Siswa {{ jurusan.kode_jurusan }} • 6 Minggu Terakhir</p>
                        </div>
                        <div class="flex items-center gap-4 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-sm bg-[#12372A] dark:bg-emerald-500" /> Hadir (H)
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-sm bg-[#A3E635]" /> TAM/Izin
                            </span>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-3 gap-4 sm:grid-cols-6">
                        <div v-for="w in weeklyTrends" :key="w.label" class="flex flex-col items-center">
                            <div class="flex h-36 flex-col justify-end gap-1">
                                <div
                                    class="w-7 rounded-t-md bg-[#12372A] transition-all dark:bg-emerald-500"
                                    :style="{ height: `${Math.max(6, Math.round((w.hadir_pct / 100) * 108))}px` }"
                                    :title="`Hadir: ${w.hadir_count} (${w.hadir_pct}%)`"
                                />
                                <div
                                    class="w-7 rounded-b-md bg-[#A3E635] transition-all"
                                    :style="{ height: `${Math.max(4, Math.round((w.tam_izin_pct / 100) * 40))}px` }"
                                    :title="`TAM/Izin: ${w.tam_izin_count} (${w.tam_izin_pct}%)`"
                                />
                            </div>
                            <p class="mt-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ w.label }}</p>
                        </div>
                    </div>
                </div>

                <!-- Kelengkapan Nilai & Sertifikat -->
                <div class="flex flex-col justify-between rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-4 dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h3 class="text-sm font-bold">Kelengkapan Nilai &amp; Sertifikat</h3>
                    </div>

                    <div class="my-4 flex justify-center">
                        <div class="relative flex h-32 w-32 items-center justify-center">
                            <svg class="h-32 w-32 -rotate-90" viewBox="0 0 120 120">
                                <circle cx="60" cy="60" r="48" fill="none" stroke="#E2EBE5" stroke-width="12" class="dark:stroke-slate-800" />
                                <circle
                                    cx="60"
                                    cy="60"
                                    r="48"
                                    fill="none"
                                    stroke="#12372A"
                                    stroke-width="12"
                                    stroke-linecap="round"
                                    :stroke-dasharray="301.59"
                                    :stroke-dashoffset="301.59 * (1 - nilaiPct / 100)"
                                    class="dark:stroke-emerald-500"
                                />
                            </svg>
                            <div class="absolute text-center">
                                <p class="text-xl font-extrabold text-[#12372A] dark:text-white">{{ nilaiPct }}%</p>
                                <p class="text-[10px] font-semibold text-slate-500">Siap Cetak</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between rounded-xl bg-[#EEF6F0] px-3.5 py-2.5 dark:bg-slate-800">
                            <span class="font-medium text-slate-700 dark:text-slate-300">Sudah Dinilai</span>
                            <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ nilaiLengkapCount }} Siswa</span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl bg-[#EEF6F0] px-3.5 py-2.5 dark:bg-slate-800">
                            <span class="font-medium text-slate-700 dark:text-slate-300">Belum Dinilai DUDI</span>
                            <span class="font-bold text-amber-700 dark:text-amber-400">{{ belumDinilaiCount }} Siswa</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Baris Bawah: Progres Visit Guru + Monitoring Penempatan & Nilai -->
            <div class="mt-5 grid grid-cols-1 gap-6 xl:grid-cols-12">
                <div class="space-y-4 rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold">Progres Visit Guru (Min. 3x)</h3>
                        <button type="button" @click="activeMenu = 'visit'" class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            Semua →
                        </button>
                    </div>
                    <div class="space-y-3">
                        <div
                            v-for="(v, idx) in visitCards"
                            :key="idx"
                            class="space-y-2 rounded-xl border border-[#E2EBE5] bg-[#F6FAF7] p-3.5 dark:border-slate-800 dark:bg-slate-800/50"
                        >
                            <div class="flex items-start justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-bold">{{ v.dudiNama }}</p>
                                    <p class="truncate text-[11px] text-slate-500">{{ v.guruNama }}</p>
                                </div>
                                <span :class="v.total >= 3 ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400'" class="shrink-0 font-bold">
                                    {{ v.total }}/3 Visit
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#E2EBE5] dark:bg-slate-700">
                                <div
                                    class="h-full rounded-full bg-[#12372A] dark:bg-emerald-500"
                                    :style="{ width: `${Math.min(100, Math.round((v.total / 3) * 100))}%` }"
                                />
                            </div>
                        </div>
                        <p v-if="visitCards.length === 0" class="py-6 text-center text-xs text-slate-400">Belum ada ploting DUDI.</p>
                    </div>
                </div>

                <div class="space-y-4 rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold">Monitoring Penempatan, Nilai &amp; Sertifikat {{ jurusan.kode_jurusan }}</h3>
                            <p class="text-xs text-slate-500">Gunakan Emergency Override jika DUDI terlambat menilai</p>
                        </div>
                        <button type="button" @click="activeMenu = 'sertifikat'" class="shrink-0 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                            Pusat Sertifikat →
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-[#E2EBE5] text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800">
                                    <th class="py-2.5 pr-3">Siswa &amp; NISN</th>
                                    <th class="py-2.5 pr-3">DUDI &amp; Guru</th>
                                    <th class="py-2.5 pr-3">Nilai Akhir</th>
                                    <th class="py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="p in plotings.slice(0, 6)" :key="p.id">
                                    <td class="py-2.5 pr-3">
                                        <p class="font-bold">{{ p.siswa?.nama_lengkap }} <span class="font-normal text-slate-500">({{ p.siswa?.kelas?.nama_kelas }})</span></p>
                                        <p class="text-[11px] text-slate-400">{{ p.siswa?.nisn }}</p>
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <p class="font-semibold">{{ p.dudi?.nama_perusahaan ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500">{{ p.guru?.user?.name ?? p.guru?.nama_lengkap ?? '-' }}</p>
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <span
                                            v-if="p.rekap_nilai_akhir"
                                            class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400"
                                        >
                                            {{ p.rekap_nilai_akhir.nilai_rata_rata }} ({{ p.rekap_nilai_akhir.is_override ? 'Override' : 'DUDI' }})
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700 dark:bg-rose-950/50 dark:text-rose-300"
                                        >
                                            Belum Dinilai
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <button
                                            v-if="p.rekap_nilai_akhir"
                                            type="button"
                                            @click="openOrIssueCert(p)"
                                            class="inline-flex h-8 items-center rounded-full bg-[#12372A] px-3 text-[11px] font-bold text-white hover:bg-[#0C261D]"
                                        >
                                            Cetak Sertifikat
                                        </button>
                                        <button
                                            v-else
                                            type="button"
                                            @click="goToOverride(p.id)"
                                            class="inline-flex h-8 items-center rounded-full bg-amber-400 px-3 text-[11px] font-bold text-slate-950 hover:bg-amber-300"
                                        >
                                            Override Nilai
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </template>

        <!-- 2. MONITORING PRESENSI BULANAN & OVERRIDE NILAI -->
        <template v-else-if="activeMenu === 'monitoring'">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                    <button
                        type="button"
                        @click="monitoringTab = 'presensi'"
                        :class="monitoringTab === 'presensi' ? 'bg-forest-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-400'"
                        class="h-9 rounded-lg px-4 text-xs font-semibold transition-colors"
                    >
                        Matriks Presensi Bulanan
                    </button>
                    <button
                        type="button"
                        @click="monitoringTab = 'nilai'"
                        :class="monitoringTab === 'nilai' ? 'bg-forest-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-400'"
                        class="h-9 rounded-lg px-4 text-xs font-semibold transition-colors"
                    >
                        Override Nilai PKL (10 Aspek)
                    </button>
                </div>

                <div v-if="monitoringTab === 'presensi'" class="flex flex-wrap items-center gap-2">
                    <input
                        v-model="selectedMonth"
                        type="month"
                        @change="reloadMonth"
                        class="h-10 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold dark:border-slate-800 dark:bg-slate-900"
                    />
                    <a :href="route('koordinator.export.presensi', { bulan: selectedMonth })">
                        <Button variant="secondary" size="sm">Export Excel</Button>
                    </a>
                    <div class="inline-flex items-center gap-1.5 rounded-xl border border-[#E2EBE5] bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                        <select v-model="pdfScope" class="h-8 rounded-lg border-0 bg-transparent pl-2 pr-7 text-xs font-semibold focus:ring-0">
                            <option value="bulan">PDF Bulan Ini</option>
                            <option value="semua">PDF Semua Bulan</option>
                        </select>
                        <a :href="route('koordinator.export.presensi.pdf', { scope: pdfScope, bulan: selectedMonth })">
                            <Button size="sm">
                                <FileText class="h-3.5 w-3.5" /> Rekap PDF (A4)
                            </Button>
                        </a>
                    </div>
                </div>
                <a v-else :href="route('koordinator.export.nilai')">
                    <Button variant="secondary" size="sm">Export Nilai Excel</Button>
                </a>
            </div>

            <template v-if="monitoringTab === 'presensi'">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative min-w-[240px] max-w-md flex-1">
                        <Search class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="monSearch"
                            type="text"
                            placeholder="Cari NISN, nama siswa, atau DUDI..."
                            class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs focus:border-emerald-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900"
                        />
                    </div>
                    <select
                        v-model="monFilterKelas"
                        class="h-10 min-w-[160px] rounded-xl border border-slate-200 bg-white pl-3 pr-9 text-xs font-semibold dark:border-slate-800 dark:bg-slate-900"
                    >
                        <option value="ALL">Semua Kelas</option>
                        <option v-for="k in kelasOptions" :key="k" :value="k">{{ k }}</option>
                    </select>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="max-h-[700px] overflow-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="sticky top-0 z-20 bg-[#EEF6F0] text-[10px] font-bold uppercase text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                                <tr>
                                    <th class="sticky left-0 z-30 min-w-[190px] border-r border-[#E2EBE5] bg-[#EEF6F0] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800">
                                        Siswa / DUDI
                                    </th>
                                    <th
                                        v-for="d in calendarDays"
                                        :key="d.day"
                                        :title="d.holidayName ?? (d.isSunday ? 'Hari Minggu (Wajib Libur)' : d.isSaturday ? 'Sabtu (Aktif untuk DUDI 6 Hari Kerja)' : '')"
                                        :class="d.isSunday || d.holidayName ? 'bg-rose-50/90 text-rose-600 dark:bg-rose-950/30 dark:text-rose-400' : ''"
                                        class="min-w-[32px] px-1 py-2 text-center"
                                    >
                                        <span class="block leading-tight">{{ d.day }}</span>
                                        <span class="block text-[9px] font-medium opacity-80">{{ d.dayShort }}</span>
                                    </th>
                                    <th class="min-w-[38px] border-l border-[#E2EBE5] px-2 py-3 text-center text-emerald-700 dark:border-slate-700 dark:text-emerald-400">H</th>
                                    <th class="min-w-[38px] px-2 py-3 text-center text-rose-700 dark:text-rose-400">A</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <tr v-for="p in pagedMonPlotings" :key="p.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="sticky left-0 z-10 border-r border-slate-200 bg-white px-3.5 py-2.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="truncate font-bold">{{ p.siswa?.nama_lengkap }}</p>
                                                <p class="truncate text-[11px] text-slate-500">
                                                    {{ p.siswa?.kelas?.nama_kelas }} • {{ p.dudi?.nama_perusahaan }} ({{ p.dudi?.hari_kerja ?? 5 }} HK)
                                                </p>
                                            </div>
                                            <a
                                                :href="route('koordinator.export.presensi.pdf', { scope: pdfScope, bulan: selectedMonth, ploting_id: p.id })"
                                                title="Unduh Rekap PDF A4 Siswa Ini"
                                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-rose-600 hover:bg-rose-50 dark:border-slate-700 dark:hover:bg-rose-950/30"
                                            >
                                                <FileText class="h-3.5 w-3.5" />
                                            </a>
                                        </div>
                                    </td>
                                    <td
                                        v-for="d in calendarDays"
                                        :key="d.day"
                                        :title="isOffDayForPloting(p, d) ? offDayTitle(p, d) : ''"
                                        :class="
                                            d.isSunday || d.holidayName
                                                ? 'bg-rose-50/50 dark:bg-rose-950/20'
                                                : isOffDayForPloting(p, d)
                                                  ? 'bg-slate-100/70 dark:bg-slate-800/40'
                                                  : ''
                                        "
                                        class="px-0.5 py-2 text-center"
                                    >
                                        <StatusBadge v-if="statusForDay(p, d.day)" :status="statusForDay(p, d.day)" compact />
                                        <StatusBadge v-else-if="isOffDayForPloting(p, d)" status="L" compact />
                                        <span v-else class="text-[10px] text-slate-300 dark:text-slate-700">-</span>
                                    </td>
                                    <td class="border-l border-slate-200 px-2 py-2 text-center font-bold text-emerald-700 dark:border-slate-800 dark:text-emerald-400">
                                        {{ countHadir(p) }}
                                    </td>
                                    <td class="px-2 py-2 text-center font-bold text-rose-700 dark:text-rose-400">
                                        {{ countStatus(p, 'A') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-xs dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-2 text-slate-500">
                            <span>Tampilkan</span>
                            <select v-model.number="monPerPage" class="h-8 w-20 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                            </select>
                            <span>dari {{ filteredMonPlotings.length }} Siswa</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" :disabled="monPage <= 1" @click="monPage--" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                <ChevronLeft class="h-4 w-4" />
                            </button>
                            <span class="px-2 font-semibold">{{ monPage }} / {{ monTotalPages }}</span>
                            <button type="button" :disabled="monPage >= monTotalPages" @click="monPage++" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                <ChevronRight class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- OVERRIDE NILAI: IDENTIK 10 ASPEK DENGAN DUDI -->
            <div v-else class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-center dark:border-slate-800">
                    <div>
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                            Emergency Override Koordinator
                        </span>
                        <h3 class="mt-1.5 text-base font-bold">Penilaian 10 Aspek Seragam</h3>
                    </div>
                    <select
                        v-model="selectedPlotingId"
                        class="h-11 min-w-[260px] rounded-xl border border-slate-200 pl-3 pr-9 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800"
                    >
                        <option v-for="p in plotings" :key="p.id" :value="p.id">
                            {{ p.siswa?.nama_lengkap }} ({{ p.dudi?.nama_perusahaan }})
                        </option>
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div
                        v-for="aspek in aspekNilai"
                        :key="aspek.id"
                        class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-800/40"
                    >
                        <span class="text-xs font-semibold">{{ aspek.urutan }}. {{ aspek.nama_aspek }}</span>
                        <input
                            v-model.number="overrideForm.scores[aspek.id]"
                            type="number"
                            min="0"
                            max="100"
                            required
                            class="h-10 w-20 rounded-xl border border-slate-300 text-center font-bold dark:border-slate-700 dark:bg-slate-950"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/15">
                    <span class="text-xs font-bold text-amber-900 dark:text-amber-300">Rata-Rata Nilai Override</span>
                    <span class="text-2xl font-extrabold text-amber-900 dark:text-amber-200">{{ avgOverride }}</span>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold">Catatan Evaluasi</label>
                    <textarea
                        v-model="overrideForm.catatan_dudi"
                        rows="2"
                        placeholder="Catatan penilaian..."
                        class="w-full rounded-xl border border-slate-200 p-3 text-xs dark:border-slate-700 dark:bg-slate-800"
                    />
                </div>
                <div class="flex justify-end">
                    <Button type="button" @click="showOverrideConfirm = true">Simpan Override Nilai</Button>
                </div>
            </div>
        </template>

        <!-- 3. PLOTING -->
        <template v-else-if="activeMenu === 'ploting'">
            <div class="space-y-5">
                <div class="space-y-4 rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold">Ploting Siswa &amp; Guru Pembimbing per DUDI</h3>
                            <p class="text-xs text-slate-500">
                                {{ unplottedSiswa.length }} siswa belum terploting • {{ plotings.length }} siswa sudah terploting
                            </p>
                        </div>
                        <div class="relative w-full sm:w-64">
                            <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                            <input
                                v-model="dudiCardSearch"
                                type="text"
                                placeholder="Cari DUDI mitra..."
                                class="h-9 w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-3 text-xs dark:border-slate-700 dark:bg-slate-800"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                        <div
                            v-for="d in filteredDudiCards"
                            :key="d.id"
                            class="flex flex-col justify-between gap-3 rounded-xl border border-[#E2EBE5] bg-[#F8FBF9] p-4 transition hover:border-forest-700/40 dark:border-slate-800 dark:bg-slate-800/50"
                        >
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-900 dark:text-slate-100">{{ d.nama_perusahaan }}</p>
                                        <p class="truncate text-[11px] text-slate-500">{{ d.bidang_usaha || d.alamat }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                        {{ (plotingsByDudi.get(d.id) ?? []).length }} Siswa
                                    </span>
                                </div>
                                <div class="rounded-lg border border-[#E2EBE5] bg-white px-3 py-2 text-[11px] dark:border-slate-700 dark:bg-slate-900">
                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Guru Pembimbing</p>
                                    <p class="truncate font-semibold text-slate-700 dark:text-slate-200">
                                        {{ (plotingsByDudi.get(d.id) ?? [])[0]?.guru ? formatGuruName((plotingsByDudi.get(d.id) ?? [])[0].guru) : 'Belum ditetapkan' }}
                                    </p>
                                </div>
                            </div>
                            <Button type="button" size="sm" class="w-full" @click="openKanbanPloting(d)">
                                <PlusCircle class="h-3.5 w-3.5" /> Ploting
                            </Button>
                        </div>
                        <div v-if="filteredDudiCards.length === 0" class="col-span-full py-6 text-center text-xs text-slate-500">
                            Tidak ada DUDI mitra yang sesuai pencarian.
                        </div>
                    </div>
                </div>

                <!-- TABEL DATA SUDAH TERPLOTING + REKAP XLSX / PDF -->
                <div class="overflow-hidden rounded-2xl border border-[#E2EBE5] bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2EBE5] p-4 dark:border-slate-800">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="relative min-w-[220px]">
                                <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input
                                    v-model="plotSearch"
                                    type="text"
                                    placeholder="Cari NISN, siswa, DUDI, guru..."
                                    class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-xs focus:border-emerald-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                                />
                            </div>
                            <select v-model="plotFilterKelas" class="h-10 rounded-xl border border-slate-200 bg-white pl-3 pr-9 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                                <option value="ALL">Semua Kelas</option>
                                <option v-for="k in kelasOptions" :key="k" :value="k">{{ k }}</option>
                            </select>
                            <select v-model="plotFilterDudi" class="h-10 max-w-[220px] rounded-xl border border-slate-200 bg-white pl-3 pr-9 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                                <option value="ALL">Semua DUDI Mitra</option>
                                <option v-for="d in plottedDudiOptions" :key="d" :value="d">{{ d }}</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a :href="route('koordinator.export.ploting.excel')">
                                <Button variant="secondary" size="sm">
                                    <FileSpreadsheet class="h-3.5 w-3.5 text-emerald-700" /> Rekap .xlsx
                                </Button>
                            </a>
                            <a :href="route('koordinator.export.ploting.pdf')">
                                <Button variant="secondary" size="sm">
                                    <FileText class="h-3.5 w-3.5 text-rose-600" /> Rekap .pdf
                                </Button>
                            </a>
                        </div>
                    </div>

                    <div class="max-h-[700px] overflow-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="sticky top-0 z-10 bg-[#EEF6F0] text-[11px] uppercase text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                                <tr>
                                    <th class="w-12 px-4 py-3.5 text-center font-semibold">No</th>
                                    <th class="px-4 py-3.5 font-semibold">Siswa</th>
                                    <th class="px-4 py-3.5 font-semibold">Kelas</th>
                                    <th class="px-4 py-3.5 font-semibold">DUDI Mitra</th>
                                    <th class="px-4 py-3.5 font-semibold">Guru Pembimbing</th>
                                    <th class="px-4 py-3.5 font-semibold">Status</th>
                                    <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <tr v-for="(p, idx) in pagedPlotedList" :key="p.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3 text-center text-slate-500">
                                        {{ (plotPage - 1) * plotPerPage + idx + 1 }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold">{{ p.siswa?.nama_lengkap }}</p>
                                        <p class="text-[11px] text-slate-500">{{ p.siswa?.nisn }}</p>
                                    </td>
                                    <td class="px-4 py-3 font-medium">{{ p.siswa?.kelas?.nama_kelas ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold">{{ p.dudi?.nama_perusahaan ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500">{{ p.dudi?.bidang_usaha ?? '' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold">{{ formatGuruName(p.guru) }}</p>
                                        <p class="text-[11px] text-slate-500">{{ p.guru?.nip ?? '' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <StatusBadge :status="p.status ?? 'aktif'" />
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            @click="openEditPloting(p)"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                        >
                                            <Pencil class="h-3 w-3" /> Ubah
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="pagedPlotedList.length === 0">
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                        Belum ada data siswa terploting yang sesuai filter.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs dark:border-slate-800">
                        <div class="flex items-center gap-2 text-slate-500">
                            <span>Tampilkan</span>
                            <select v-model.number="plotPerPage" class="h-8 w-20 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                            </select>
                            <span>dari {{ filteredPlotedList.length }} Siswa Terploting</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" :disabled="plotPage <= 1" @click="plotPage--" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                <ChevronLeft class="h-4 w-4" />
                            </button>
                            <span class="px-2 font-semibold">{{ plotPage }} / {{ plotTotalPages }}</span>
                            <button type="button" :disabled="plotPage >= plotTotalPages" @click="plotPage++" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                <ChevronRight class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- 4. VISIT PROGRESS -->
        <template v-else-if="activeMenu === 'visit'">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <table class="w-full border-collapse text-left text-xs">
                    <thead class="bg-[#EEF6F0] text-[11px] uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-5 py-3.5 font-semibold">Guru Pembimbing</th>
                            <th class="px-5 py-3.5 font-semibold">DUDI Mitra</th>
                            <th class="px-5 py-3.5 font-semibold">Capaian Visit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        <tr v-for="v in visitProgress" :key="`${v.guru_id}-${v.dudi_id}`">
                            <td class="px-5 py-3.5 font-semibold">{{ formatGuruName(v.guru) }}</td>
                            <td class="px-5 py-3.5">{{ v.dudi?.nama_perusahaan }}</td>
                            <td class="px-5 py-3.5 font-bold">{{ v.total }}/3x</td>
                        </tr>
                        <tr v-if="visitProgress.length === 0">
                            <td colspan="3" class="px-5 py-8 text-center text-slate-500">Belum ada laporan visit pada periode aktif.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <!-- 5. BIMBINGAN SAYA (RANGKAP PEMBIMBING SEKOLAH) -->
        <template v-else-if="activeMenu === 'bimbingan'">
            <div class="space-y-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="flex flex-col justify-between rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <Users class="h-5 w-5 text-emerald-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ myPlotings.length }}</p>
                            <p class="text-xs text-slate-500">Siswa Bimbingan Saya</p>
                        </div>
                    </div>
                    <div class="flex flex-col justify-between rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <Building2 class="h-5 w-5 text-sky-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ myDudis.length }}</p>
                            <p class="text-xs text-slate-500">DUDI Binaan Saya</p>
                        </div>
                    </div>
                    <div class="flex flex-col justify-between rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <AlertCircle class="h-5 w-5 text-amber-600" />
                        <div class="mt-4">
                            <p class="text-2xl font-extrabold">{{ myPendingIzin.length }}</p>
                            <p class="text-xs text-slate-500">Izin Menunggu Approval</p>
                        </div>
                    </div>
                </div>

                <!-- Dual-Approval Level 2 -->
                <section
                    v-if="myPendingIzin.length > 0"
                    class="space-y-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-500/30 dark:bg-amber-500/10"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-amber-900 dark:text-amber-300">
                            Persetujuan Izin Tingkat 2 ({{ myPendingIzin.length }})
                        </h3>
                        <span class="text-xs text-amber-800 dark:text-amber-400">Dual-Approval DUDI &amp; Sekolah</span>
                    </div>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div
                            v-for="izin in myPendingIzin"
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
                            v-model="mySearch"
                            type="text"
                            placeholder="Cari NISN, nama siswa, atau kelas..."
                            class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs focus:border-emerald-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900"
                        />
                    </div>
                    <select
                        v-model="myFilterDudi"
                        class="h-10 min-w-[180px] rounded-xl border border-slate-200 bg-white pl-3 pr-9 text-xs font-semibold dark:border-slate-800 dark:bg-slate-900"
                    >
                        <option value="ALL">Semua DUDI</option>
                        <option v-for="d in myDudis" :key="d.id" :value="String(d.id)">{{ d.nama_perusahaan }}</option>
                    </select>
                </div>

                <!-- Table Siswa Bimbingan -->
                <div class="overflow-hidden rounded-2xl border border-[#E2EBE5] bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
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
                                <tr v-for="p in pagedMyPlotings" :key="p.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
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
                                <tr v-if="pagedMyPlotings.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada siswa bimbingan Anda pada periode aktif.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-xs dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-2 text-slate-500">
                            <span>Tampilkan</span>
                            <select v-model.number="myPerPage" class="h-8 w-20 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                                <option :value="10">10</option>
                                <option :value="25">25</option>
                                <option :value="50">50</option>
                            </select>
                            <span>dari {{ filteredMyPlotings.length }} Siswa</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" :disabled="myPage <= 1" @click="myPage--" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                <ChevronLeft class="h-4 w-4" />
                            </button>
                            <span class="px-2 font-semibold">{{ myPage }} / {{ myTotalPages }}</span>
                            <button type="button" :disabled="myPage >= myTotalPages" @click="myPage++" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                <ChevronRight class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- 6. VISIT DUDI SAYA -->
        <template v-else-if="activeMenu === 'visit-saya'">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold">Progres Target Kunjungan Saya (Minimal 3x / DUDI)</h3>
                        <p class="text-xs text-slate-500">Pengantaran, Monitoring, &amp; Penjemputan pada DUDI binaan Anda</p>
                    </div>
                    <Button :disabled="myDudis.length === 0" @click="showMyVisitModal = true">
                        <PlusCircle class="h-4 w-4" /> Lapor Visit DUDI
                    </Button>
                </div>

                <div v-if="myDudis.length === 0" class="rounded-2xl border border-[#E2EBE5] bg-white p-8 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900">
                    Anda belum memiliki DUDI binaan pada periode aktif.
                </div>

                <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div
                        v-for="d in myDudis"
                        :key="d.id"
                        class="space-y-3 rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold">{{ d.nama_perusahaan }}</h4>
                                <p class="text-xs text-slate-500">{{ d.alamat }}</p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                <MapPin class="h-3.5 w-3.5" /> {{ myVisitCountFor(d.id) }}/3x
                            </span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-emerald-100 dark:bg-slate-800">
                            <div
                                class="h-full rounded-full bg-[#12372A] dark:bg-emerald-500"
                                :style="{ width: `${Math.min(100, Math.round((myVisitCountFor(d.id) / 3) * 100))}%` }"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- 7. SERTIFIKAT DIGITAL -->
        <template v-else>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="relative min-w-[240px] max-w-md flex-1">
                    <Search class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="certSearch"
                        type="text"
                        placeholder="Cari NISN, nama siswa, atau DUDI..."
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs focus:border-emerald-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900"
                    />
                </div>
                <a :href="route('koordinator.sertifikat.batch-zip')">
                    <Button variant="secondary" size="sm">Unduh Batch ZIP Sertifikat</Button>
                </a>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="max-h-[700px] overflow-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead class="sticky top-0 z-10 bg-[#EEF6F0] text-[11px] uppercase text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                            <tr>
                                <th class="px-4 py-3.5 font-semibold">Siswa &amp; DUDI</th>
                                <th class="px-4 py-3.5 font-semibold">Nilai Akhir</th>
                                <th class="px-4 py-3.5 font-semibold">Nomor Sertifikat</th>
                                <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            <tr v-for="p in pagedCertPlotings" :key="p.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <p class="font-bold">{{ p.siswa?.nama_lengkap }}</p>
                                    <p class="text-[11px] text-slate-500">{{ p.siswa?.nisn }} • {{ p.dudi?.nama_perusahaan }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span v-if="p.rekap_nilai_akhir" class="font-semibold">
                                        {{ p.rekap_nilai_akhir.nilai_rata_rata }} ({{ p.rekap_nilai_akhir.predikat }})
                                    </span>
                                    <span v-else class="text-slate-400">Belum Dinilai</span>
                                </td>
                                <td class="px-4 py-3">{{ p.sertifikat_pkl?.nomor_sertifikat ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex gap-1.5">
                                        <Button
                                            v-if="p.rekap_nilai_akhir && !p.sertifikat_pkl"
                                            size="sm"
                                            @click="issueCert(p.id)"
                                        >
                                            <Award class="h-3.5 w-3.5" /> Terbitkan
                                        </Button>
                                        <Button
                                            v-if="p.sertifikat_pkl"
                                            variant="secondary"
                                            size="sm"
                                            @click="certPreviewPloting = p"
                                        >
                                            Pratinjau
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-2 text-slate-500">
                        <span>Tampilkan</span>
                        <select v-model.number="certPerPage" class="h-8 w-20 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                        <span>dari {{ filteredCertPlotings.length }} Siswa</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" :disabled="certPage <= 1" @click="certPage--" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                            <ChevronLeft class="h-4 w-4" />
                        </button>
                        <span class="px-2 font-semibold">{{ certPage }} / {{ certTotalPages }}</span>
                        <button type="button" :disabled="certPage >= certTotalPages" @click="certPage++" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                            <ChevronRight class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Kanban Ploting DUDI -->
        <Dialog :open="!!kanbanDudi" :title="kanbanDudi ? `Ploting DUDI: ${kanbanDudi.nama_perusahaan}` : 'Ploting DUDI'" max-width-class="max-w-4xl" @update:open="(v) => !v && closeKanbanPloting()">
            <div v-if="kanbanDudi" class="space-y-4 text-xs">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <!-- Kolom Kiri: Siswa Belum Diploting -->
                    <div class="flex flex-col rounded-2xl border border-[#E2EBE5] bg-[#F8FBF9] p-3.5 dark:border-slate-700 dark:bg-slate-800/40">
                        <div class="mb-2.5 flex items-center justify-between">
                            <span class="font-bold text-slate-800 dark:text-slate-100">Siswa Belum Diploting</span>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                {{ kanbanLeftSiswa.length }} Siswa
                            </span>
                        </div>
                        <div class="relative mb-2.5">
                            <Search class="pointer-events-none absolute left-3 top-2.5 h-3.5 w-3.5 text-slate-400" />
                            <input
                                v-model="kanbanStudentSearch"
                                type="text"
                                placeholder="Ketik nama, NISN, atau kelas..."
                                class="h-9 w-full rounded-xl border border-slate-200 bg-white pl-8 pr-3 text-xs dark:border-slate-700 dark:bg-slate-900"
                            />
                        </div>
                        <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                            <div
                                v-for="s in kanbanLeftSiswa"
                                :key="s.id"
                                draggable="true"
                                @dragstart="draggedSiswaId = s.id"
                                @dragend="draggedSiswaId = null"
                                class="flex cursor-grab items-center justify-between gap-2 rounded-xl border border-[#E2EBE5] bg-white p-2.5 shadow-sm transition hover:border-forest-700/50 active:cursor-grabbing dark:border-slate-700 dark:bg-slate-900"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <GripVertical class="h-4 w-4 shrink-0 text-slate-300" />
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-slate-900 dark:text-slate-100">{{ s.nama_lengkap }}</p>
                                        <p class="truncate text-[11px] text-slate-500">{{ s.kelas?.nama_kelas }} • {{ s.nisn }}</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="stagePlotSiswa(s.id)"
                                    class="shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                >
                                    + Plot
                                </button>
                            </div>
                            <p v-if="kanbanLeftSiswa.length === 0" class="py-8 text-center text-slate-400">
                                Tidak ada siswa belum terploting yang sesuai.
                            </p>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Terploting di DUDI (Drop Zone) -->
                    <div
                        @dragover.prevent="isDropActive = true"
                        @dragleave="isDropActive = false"
                        @drop.prevent="onDropToAssigned"
                        :class="[
                            'flex flex-col rounded-2xl border-2 border-dashed p-3.5 transition',
                            isDropActive
                                ? 'border-forest-700 bg-emerald-50/70 dark:border-emerald-500 dark:bg-emerald-950/30'
                                : 'border-emerald-200 bg-white dark:border-slate-700 dark:bg-slate-900',
                        ]"
                    >
                        <div class="mb-2.5 flex items-center justify-between">
                            <span class="truncate font-bold text-slate-800 dark:text-slate-100">Terploting di {{ kanbanDudi.nama_perusahaan }}</span>
                            <span class="shrink-0 rounded-full bg-forest-900 px-2.5 py-0.5 text-[11px] font-bold text-white dark:bg-emerald-700">
                                {{ kanbanRightSiswa.length }} Terploting
                            </span>
                        </div>
                        <p class="mb-2.5 rounded-lg bg-[#EEF6F0] px-3 py-2 text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            Tarik (<em>Drag &amp; Drop</em>) kartu siswa ke kotak ini atau klik <strong>+ Plot</strong>.
                        </p>
                        <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                            <div
                                v-for="s in kanbanRightSiswa"
                                :key="s.id"
                                class="flex items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-[#F8FBF9] p-2.5 dark:border-emerald-900/50 dark:bg-slate-800/60"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-bold text-slate-900 dark:text-slate-100">{{ s.nama_lengkap }}</p>
                                    <p class="truncate text-[11px] text-slate-500">{{ s.kelas?.nama_kelas }} • {{ s.nisn }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="unstagePlotSiswa(s.id)"
                                    class="shrink-0 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300"
                                >
                                    Lepas
                                </button>
                            </div>
                            <p v-if="kanbanRightSiswa.length === 0" class="py-10 text-center text-slate-400">
                                Belum ada siswa di-plot ke DUDI ini.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Bagian Bawah: Searchable Dropdown Guru Pembimbing -->
                <div
                    :class="[
                        'rounded-2xl border p-3.5 transition',
                        guruWarning
                            ? 'border-amber-500 bg-amber-50/70 ring-2 ring-amber-400/40 dark:border-amber-500 dark:bg-amber-950/20'
                            : 'border-[#E2EBE5] bg-[#F8FBF9] dark:border-slate-700 dark:bg-slate-800/40',
                    ]"
                >
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-slate-800 dark:text-slate-100">
                            Guru Pembimbing Sekolah untuk {{ kanbanDudi.nama_perusahaan }}
                        </span>
                        <span class="text-[11px] text-slate-500">
                            Otomatis berlaku untuk {{ kanbanRightSiswa.length }} siswa terploting
                        </span>
                    </div>

                    <p v-if="guruWarning" class="mb-2 flex items-center gap-1.5 rounded-lg bg-amber-100 px-3 py-1.5 text-[11px] font-semibold text-amber-900 dark:bg-amber-950/60 dark:text-amber-300">
                        <AlertTriangle class="h-3.5 w-3.5 shrink-0" />
                        {{ guruWarning }}
                    </p>

                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                        <input
                            ref="guruSearchInputRef"
                            v-model="guruSearchQuery"
                            type="text"
                            @focus="showGuruDropdown = true"
                            :placeholder="selectedKanbanGuru ? formatGuruName(selectedKanbanGuru) : 'Cari nama atau NIP guru pembimbing...'"
                            class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-xs dark:border-slate-700 dark:bg-slate-900"
                        />
                        <button
                            type="button"
                            @click="showGuruDropdown = !showGuruDropdown"
                            class="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600"
                        >
                            <ChevronDown class="h-4 w-4" />
                        </button>

                        <div
                            v-if="showGuruDropdown"
                            class="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg dark:border-slate-700 dark:bg-slate-900"
                        >
                            <button
                                v-for="g in filteredKanbanGurus"
                                :key="g.id"
                                type="button"
                                @click="selectKanbanGuru(g)"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs hover:bg-[#EEF6F0] dark:hover:bg-slate-800"
                            >
                                <div>
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">{{ formatGuruName(g) }}</p>
                                    <p class="text-[11px] text-slate-500">NIP. {{ g.nip || '-' }}</p>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    {{ g.bimbingan_count ?? 0 }} Bimbingan
                                </span>
                            </button>
                            <p v-if="filteredKanbanGurus.length === 0" class="px-3 py-3 text-center text-slate-400">
                                Guru tidak ditemukan.
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="selectedKanbanGuru"
                        class="mt-2.5 flex items-center justify-between rounded-xl border border-[#E2EBE5] bg-white px-3.5 py-2.5 dark:border-slate-700 dark:bg-slate-900"
                    >
                        <div>
                            <p class="font-bold text-slate-900 dark:text-slate-100">{{ formatGuruName(selectedKanbanGuru) }}</p>
                            <p class="text-[11px] text-slate-500">NIP. {{ selectedKanbanGuru.nip || '-' }}</p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                            {{ selectedKanbanGuru.bimbingan_count ?? 0 }} Bimbingan
                        </span>
                    </div>
                </div>

                <p v-if="(kanbanSaveForm.errors as Record<string, string>).ploting || kanbanSaveForm.errors.guru_id" class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                    {{ (kanbanSaveForm.errors as Record<string, string>).ploting || kanbanSaveForm.errors.guru_id }}
                </p>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <span class="text-[11px] text-slate-500">Perubahan baru tersimpan setelah Anda menekan tombol Simpan Ploting.</span>
                    <div class="flex items-center gap-2">
                        <Button type="button" variant="secondary" @click="closeKanbanPloting">Batal</Button>
                        <Button type="button" :disabled="kanbanSaveForm.processing" @click="saveKanbanPloting">
                            {{ kanbanSaveForm.processing ? 'Menyimpan...' : 'Simpan Ploting' }}
                        </Button>
                    </div>
                </div>
            </div>
        </Dialog>

        <!-- Modal Ubah Ploting Siswa -->
        <Dialog :open="!!editingPloting" title="Ubah Ploting DUDI & Guru Pembimbing" max-width-class="max-w-lg" @update:open="editingPloting = null">
            <form v-if="editingPloting" @submit.prevent="submitEditPloting" class="space-y-4 text-xs">
                <div class="rounded-xl border border-[#E2EBE5] bg-[#EEF6F0] p-3 dark:border-slate-700 dark:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-slate-100">{{ editingPloting.siswa?.nama_lengkap }}</p>
                    <p class="text-[11px] text-slate-500">{{ editingPloting.siswa?.nisn }} • {{ editingPloting.siswa?.kelas?.nama_kelas }}</p>
                </div>
                <div>
                    <label class="mb-1 block font-semibold">DUDI Mitra</label>
                    <select v-model="editPlotingForm.dudi_id" class="h-10 w-full rounded-xl border border-slate-200 pl-3 pr-9 text-xs dark:border-slate-700 dark:bg-slate-800">
                        <option v-for="d in dudiList" :key="d.id" :value="d.id">{{ d.nama_perusahaan }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Guru Pembimbing</label>
                    <select v-model="editPlotingForm.guru_id" class="h-10 w-full rounded-xl border border-slate-200 pl-3 pr-9 text-xs dark:border-slate-700 dark:bg-slate-800">
                        <option v-for="g in guruList" :key="g.id" :value="g.id">{{ formatGuruName(g) }}</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <Button type="button" variant="secondary" @click="editingPloting = null">Batal</Button>
                    <Button type="submit" :disabled="editPlotingForm.processing">Simpan Perubahan</Button>
                </div>
            </form>
        </Dialog>

        <!-- Modal Lapor Visit Saya -->
        <Dialog v-model:open="showMyVisitModal" title="Laporan Kunjungan DUDI" description="Target minimal 3x per DUDI selama periode PKL">
            <form @submit.prevent="submitMyVisit" class="space-y-3.5 text-xs">
                <div>
                    <label class="mb-1 block font-semibold">DUDI Tujuan</label>
                    <select v-model="myVisitForm.dudi_id" class="h-10 w-full rounded-xl border border-slate-200 pl-3 pr-9 dark:border-slate-700 dark:bg-slate-800">
                        <option v-for="d in myDudis" :key="d.id" :value="d.id">{{ d.nama_perusahaan }}</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold">Tanggal Visit</label>
                        <input v-model="myVisitForm.tanggal_visit" type="date" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold">Tahap Kunjungan</label>
                        <select v-model="myVisitForm.tahap_visit" class="h-10 w-full rounded-xl border border-slate-200 pl-3 pr-9 dark:border-slate-700 dark:bg-slate-800">
                            <option value="tahap_1_pengantaran">Tahap 1: Pengantaran</option>
                            <option value="tahap_2_monitoring">Tahap 2: Monitoring</option>
                            <option value="tahap_3_penjemputan">Tahap 3: Penjemputan</option>
                            <option value="insidental">Insidental</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Catatan Evaluasi</label>
                    <textarea v-model="myVisitForm.catatan_evaluasi" rows="2" required class="w-full rounded-xl border border-slate-200 p-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <ImageCompressor label="Foto Bukti Kunjungan (Maks. 200 KB)" @compressed="myVisitForm.foto = $event" />
                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="secondary" @click="showMyVisitModal = false">Batal</Button>
                    <Button type="submit" :disabled="myVisitForm.processing || !myVisitForm.foto">Simpan Laporan</Button>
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

        <!-- Alert Konfirmasi Override Nilai -->
        <Dialog v-model:open="showOverrideConfirm" title="Konfirmasi Simpan Override Nilai" max-width-class="max-w-md">
            <div class="space-y-4 text-xs">
                <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>
                        Nilai untuk <strong>{{ selectedPloting?.siswa?.nama_lengkap }}</strong> akan disimpan sebagai <strong>Override Koordinator</strong> dengan rata-rata <strong>{{ avgOverride }}</strong>.
                    </p>
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="secondary" @click="showOverrideConfirm = false">Batal</Button>
                    <Button :disabled="overrideForm.processing" @click="submitOverride">Ya, Simpan Nilai</Button>
                </div>
            </div>
        </Dialog>

        <CertificateModal
            :open="!!certPreviewPloting"
            :data="certModalData"
            @update:open="certPreviewPloting = null"
        />
        <IzinPreviewDialog :izin="previewIzin" @close="previewIzin = null" />
    </AppLayout>
</template>
