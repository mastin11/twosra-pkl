<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Archive,
    BookOpenCheck,
    Building2,
    CalendarOff,
    CalendarRange,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    DatabaseBackup,
    FileSpreadsheet,
    GitFork,
    GraduationCap,
    KeyRound,
    Layers,
    LayoutGrid,
    Lock,
    LogOut,
    Menu,
    Moon,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    Sun,
    Trash2,
    Users,
    X,
    XCircle,
} from 'lucide-vue-next';
import { useTheme } from '@/composables/useTheme';
import { useUrlParam } from '@/composables/useUrlParam';
import ExcelImportPanel from '@/Components/ExcelImportPanel.vue';
import LocationPicker from '@/Components/LocationPicker.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';

const props = defineProps<{
    periodeAktif: any;
    periodeList: any[];
    dudiList: any[];
    jurusanList: any[];
    kelasList: any[];
    siswaList: any[];
    guruList: any[];
    koordinatorList: any[];
    hariLibur: any[];
    stats: { siswa: number; guru: number; dudi: number; mentor: number; koordinator: number; ploting: number };
    validationStats: {
        siswa_total: number;
        siswa_aktif: number;
        mentor_total: number;
        dudi_total: number;
        dudi_gps: number;
        overall_pct: number;
    };
    recentLogs: Array<{ waktu: string; aktor: string; keterangan: string }>;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const { isDark, toggleTheme } = useTheme();

const menuItems = [
    { id: 'overview', label: 'Overview', title: 'Dashboard Utama', icon: LayoutGrid },
    { id: 'periode', label: 'Manajemen Periode PKL', title: 'Manajemen Periode PKL', icon: CalendarRange },
    { id: 'dudi', label: 'Master Mitra DUDI', title: 'Master Mitra DUDI & Mentor', icon: Building2 },
    { id: 'jurusan', label: 'Jurusan & Rombel', title: 'Master Jurusan & Rombel Kelas', icon: Layers },
    { id: 'master', label: 'Master Siswa & Guru', title: 'Master Data Siswa & Guru', icon: Users },
    { id: 'koordinator', label: 'Ploting Koordinator', title: 'Ploting Koordinator Jurusan', icon: GitFork },
    { id: 'libur', label: 'Kalender Hari Libur', title: 'Kalender Hari Libur', icon: CalendarOff },
    { id: 'arsip', label: 'Arsip Periode Lampau', title: 'Arsip Periode Lampau', icon: Archive },
    { id: 'backup', label: 'Backup Database', title: 'Backup Database', icon: DatabaseBackup },
];

const activePage = useUrlParam('menu', 'overview', menuItems.map((m) => m.id));
const mobileSidebarOpen = ref(false);
const activeMenuObj = computed(() => menuItems.find((m) => m.id === activePage.value) ?? menuItems[0]);

// --- TOAST NOTIFICATIONS ---
interface ToastItem {
    id: number;
    title: string;
    desc?: string;
    type: 'success' | 'error' | 'warning';
}
const toasts = ref<ToastItem[]>([]);
const pushToast = (title: string, desc = '', type: 'success' | 'error' | 'warning' = 'success') => {
    const id = Date.now() + Math.random();
    toasts.value.push({ id, title, desc, type });
    setTimeout(() => {
        toasts.value = toasts.value.filter((t) => t.id !== id);
    }, 4200);
};

watch(
    () => page.props.flash?.success,
    (msg) => {
        if (msg) pushToast('Berhasil', String(msg), 'success');
    },
);

watch(
    () => page.props.errors,
    (errs) => {
        const first = errs ? Object.values(errs)[0] : null;
        if (first) pushToast('Gagal Memproses', String(first), 'error');
    },
    { deep: true },
);

// --- CONFIRMATION ALERT MODAL ---
const confirmState = ref<{
    open: boolean;
    title: string;
    message: string;
    confirmLabel: string;
    onConfirm: () => void;
}>({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Ya, Hapus',
    onConfirm: () => {},
});

const askConfirm = (title: string, message: string, onConfirm: () => void, confirmLabel = 'Ya, Hapus') => {
    confirmState.value = { open: true, title, message, confirmLabel, onConfirm };
};

const runConfirm = () => {
    confirmState.value.onConfirm();
    confirmState.value.open = false;
};

// --- ARCHIVE DOUBLE CONFIRMATION ---
const archiveModal = ref<{ open: boolean; periode: any; keyword: string }>({
    open: false,
    periode: null,
    keyword: '',
});

// --- PERIODE CRUD ---
const showPeriodeModal = ref(false);
const editingPeriodeId = ref<number | null>(null);
const periodeForm = useForm({ nama_periode: '', tanggal_mulai: '', tanggal_selesai: '' });

const openPeriodeModal = (p: any = null) => {
    editingPeriodeId.value = p?.id ?? null;
    periodeForm.nama_periode = p?.nama_periode ?? '';
    periodeForm.tanggal_mulai = p?.tanggal_mulai ? String(p.tanggal_mulai).slice(0, 10) : '';
    periodeForm.tanggal_selesai = p?.tanggal_selesai ? String(p.tanggal_selesai).slice(0, 10) : '';
    showPeriodeModal.value = true;
};

const submitPeriode = () => {
    if (editingPeriodeId.value) {
        periodeForm.put(route('admin.periode.update', editingPeriodeId.value), {
            onSuccess: () => (showPeriodeModal.value = false),
        });
    } else {
        periodeForm.post(route('admin.periode.store'), {
            onSuccess: () => (showPeriodeModal.value = false),
        });
    }
};

// --- DUDI SEARCH, PAGINATION (STICKY HEADER), BULK DELETE & CRUD ---
const dudiSearch = ref('');
const dudiPage = ref(1);
const dudiPerPage = ref(10);
const selectedDudiIds = ref<number[]>([]);

const filteredDudis = computed(() => {
    const q = dudiSearch.value.toLowerCase();
    return props.dudiList.filter(
        (d) =>
            d.nama_perusahaan.toLowerCase().includes(q) ||
            (d.bidang_usaha ?? '').toLowerCase().includes(q) ||
            d.nama_pic.toLowerCase().includes(q),
    );
});
const dudiTotalPages = computed(() => Math.max(1, Math.ceil(filteredDudis.value.length / dudiPerPage.value)));
const pagedDudis = computed(() => {
    const start = (dudiPage.value - 1) * dudiPerPage.value;
    return filteredDudis.value.slice(start, start + dudiPerPage.value);
});
watch([dudiSearch, dudiPerPage], () => (dudiPage.value = 1));

const toggleAllDudiOnPage = (checked: boolean) => {
    const pageIds = pagedDudis.value.map((d) => d.id);
    if (checked) {
        selectedDudiIds.value = Array.from(new Set([...selectedDudiIds.value, ...pageIds]));
    } else {
        selectedDudiIds.value = selectedDudiIds.value.filter((id) => !pageIds.includes(id));
    }
};
const allDudiPageSelected = computed(() => pagedDudis.value.length > 0 && pagedDudis.value.every((d) => selectedDudiIds.value.includes(d.id)));

const showDudiModal = ref(false);
const dudiModalTab = ref<'manual' | 'import'>('manual');
const editingDudiId = ref<number | null>(null);
const dudiForm = useForm({
    nama_perusahaan: '',
    bidang_usaha: '',
    alamat: '',
    latitude: -7.4245,
    longitude: 111.0221,
    radius_meter: 100,
    jam_masuk: '08:00',
    jam_pulang: '17:00',
    toleransi_menit: 15,
    hari_kerja: 5,
    nama_pic: '',
    kontak_pic: '',
    jurusan_ids: [] as number[],
});

const openDudiModal = (d: any = null) => {
    editingDudiId.value = d?.id ?? null;
    dudiModalTab.value = 'manual';
    dudiForm.nama_perusahaan = d?.nama_perusahaan ?? '';
    dudiForm.bidang_usaha = d?.bidang_usaha ?? '';
    dudiForm.alamat = d?.alamat ?? '';
    dudiForm.latitude = d ? Number(d.latitude) : -7.4245;
    dudiForm.longitude = d ? Number(d.longitude) : 111.0221;
    dudiForm.radius_meter = d ? Number(d.radius_meter) : 100;
    dudiForm.jam_masuk = d?.jam_masuk ? String(d.jam_masuk).slice(0, 5) : '08:00';
    dudiForm.jam_pulang = d?.jam_pulang ? String(d.jam_pulang).slice(0, 5) : '17:00';
    dudiForm.toleransi_menit = d ? Number(d.toleransi_menit) : 15;
    dudiForm.hari_kerja = d ? Number(d.hari_kerja) : 5;
    dudiForm.nama_pic = d?.nama_pic ?? '';
    dudiForm.kontak_pic = d?.kontak_pic ?? '';
    dudiForm.jurusan_ids = d?.jurusan ? d.jurusan.map((j: any) => j.id) : [];
    showDudiModal.value = true;
};

const toggleDudiJurusan = (jurusanId: number) => {
    if (dudiForm.jurusan_ids.includes(jurusanId)) {
        dudiForm.jurusan_ids = dudiForm.jurusan_ids.filter((id) => id !== jurusanId);
    } else {
        dudiForm.jurusan_ids = [...dudiForm.jurusan_ids, jurusanId];
    }
};

const submitDudi = () => {
    if (editingDudiId.value) {
        dudiForm.put(route('admin.dudi.update', editingDudiId.value), {
            onSuccess: () => (showDudiModal.value = false),
        });
    } else {
        dudiForm.post(route('admin.dudi.store'), {
            onSuccess: () => (showDudiModal.value = false),
        });
    }
};

// Mentor Modal
const mentorDudi = ref<any | null>(null);
const editingMentorId = ref<number | null>(null);
const mentorForm = useForm({ nama_lengkap: '', jabatan: '', no_hp: '' });

watch(
    () => props.dudiList,
    (list) => {
        if (mentorDudi.value) {
            mentorDudi.value = list.find((d) => d.id === mentorDudi.value.id) ?? null;
        }
    },
);

const openEditMentor = (m: any) => {
    editingMentorId.value = m.id;
    mentorForm.nama_lengkap = m.nama_lengkap ?? '';
    mentorForm.jabatan = m.jabatan ?? '';
    mentorForm.no_hp = m.no_hp ?? '';
};

const cancelEditMentor = () => {
    editingMentorId.value = null;
    mentorForm.reset();
};

const submitMentor = () => {
    if (editingMentorId.value) {
        mentorForm.put(route('admin.mentor.update', editingMentorId.value), {
            onSuccess: () => cancelEditMentor(),
        });
        return;
    }
    if (!mentorDudi.value) return;
    mentorForm.post(route('admin.dudi.mentor', mentorDudi.value.id), {
        onSuccess: () => mentorForm.reset(),
    });
};

// --- JURUSAN & KELAS (ROMBEL) CRUD ---
const showJurusanModal = ref(false);
const editingJurusanId = ref<number | null>(null);
const jurusanForm = useForm({ kode_jurusan: '', nama_jurusan: '', deskripsi: '' });
const openJurusanModal = (j: any = null) => {
    editingJurusanId.value = j?.id ?? null;
    jurusanForm.kode_jurusan = j?.kode_jurusan ?? '';
    jurusanForm.nama_jurusan = j?.nama_jurusan ?? '';
    jurusanForm.deskripsi = j?.deskripsi ?? '';
    showJurusanModal.value = true;
};
const submitJurusan = () => {
    if (editingJurusanId.value) {
        jurusanForm.put(route('admin.jurusan.update', editingJurusanId.value), { onSuccess: () => (showJurusanModal.value = false) });
    } else {
        jurusanForm.post(route('admin.jurusan.store'), { onSuccess: () => (showJurusanModal.value = false) });
    }
};

const showKelasModal = ref(false);
const editingKelasId = ref<number | null>(null);
const kelasForm = useForm({ jurusan_id: props.jurusanList[0]?.id ?? 0, nama_kelas: '', tingkatan: 11 });
const openKelasModal = (k: any = null, defaultJurusanId?: number) => {
    editingKelasId.value = k?.id ?? null;
    kelasForm.jurusan_id = k?.jurusan_id ?? defaultJurusanId ?? props.jurusanList[0]?.id ?? 0;
    kelasForm.nama_kelas = k?.nama_kelas ?? '';
    kelasForm.tingkatan = k?.tingkatan ?? 11;
    showKelasModal.value = true;
};
const submitKelas = () => {
    if (editingKelasId.value) {
        kelasForm.put(route('admin.kelas.update', editingKelasId.value), { onSuccess: () => (showKelasModal.value = false) });
    } else {
        kelasForm.post(route('admin.kelas.store'), { onSuccess: () => (showKelasModal.value = false) });
    }
};

// --- MASTER SISWA & GURU (TABS, SEARCH, PAGINATION, STICKY HEADER, BULK DELETE) ---
const masterTab = useUrlParam<'siswa' | 'guru'>('tab', 'siswa', ['siswa', 'guru']);

const siswaSearch = ref('');
const siswaFilterJurusan = ref('ALL');
const siswaFilterKelas = ref('ALL');
const siswaPage = ref(1);
const siswaPerPage = ref(10);
const selectedSiswaIds = ref<number[]>([]);

const availableKelasOptions = computed(() => {
    if (siswaFilterJurusan.value === 'ALL') return props.kelasList;
    return props.kelasList.filter((k) => k.jurusan?.kode_jurusan === siswaFilterJurusan.value);
});

watch(siswaFilterJurusan, () => {
    siswaFilterKelas.value = 'ALL';
});

const filteredSiswa = computed(() => {
    const q = siswaSearch.value.toLowerCase();
    return props.siswaList.filter((s) => {
        const matchQ =
            s.nama_lengkap.toLowerCase().includes(q) ||
            s.nisn.includes(q) ||
            (s.kelas?.nama_kelas ?? '').toLowerCase().includes(q);
        const matchJ = siswaFilterJurusan.value === 'ALL' || s.kelas?.jurusan?.kode_jurusan === siswaFilterJurusan.value;
        const matchK = siswaFilterKelas.value === 'ALL' || String(s.kelas_id) === siswaFilterKelas.value;
        return matchQ && matchJ && matchK;
    });
});
const siswaTotalPages = computed(() => Math.max(1, Math.ceil(filteredSiswa.value.length / siswaPerPage.value)));
const pagedSiswa = computed(() => filteredSiswa.value.slice((siswaPage.value - 1) * siswaPerPage.value, siswaPage.value * siswaPerPage.value));
watch([siswaSearch, siswaFilterJurusan, siswaFilterKelas, siswaPerPage], () => (siswaPage.value = 1));

const toggleAllSiswaOnPage = (checked: boolean) => {
    const pageIds = pagedSiswa.value.map((s) => s.id);
    if (checked) {
        selectedSiswaIds.value = Array.from(new Set([...selectedSiswaIds.value, ...pageIds]));
    } else {
        selectedSiswaIds.value = selectedSiswaIds.value.filter((id) => !pageIds.includes(id));
    }
};
const allSiswaPageSelected = computed(() => pagedSiswa.value.length > 0 && pagedSiswa.value.every((s) => selectedSiswaIds.value.includes(s.id)));

const showSiswaModal = ref(false);
const siswaModalTab = ref<'manual' | 'import'>('manual');
const editingSiswaId = ref<number | null>(null);
const siswaForm = useForm({
    nisn: '',
    nama_lengkap: '',
    kelas_id: props.kelasList[0]?.id ?? 0,
    jenis_kelamin: 'L',
    tempat_lahir: 'Sragen',
    tanggal_lahir: '',
    no_hp: '',
});
const openSiswaModal = (s: any = null) => {
    editingSiswaId.value = s?.id ?? null;
    siswaModalTab.value = 'manual';
    siswaForm.nisn = s?.nisn ?? '';
    siswaForm.nama_lengkap = s?.nama_lengkap ?? '';
    siswaForm.kelas_id = s?.kelas_id ?? props.kelasList[0]?.id ?? 0;
    siswaForm.jenis_kelamin = s?.jenis_kelamin ?? 'L';
    siswaForm.tempat_lahir = s?.tempat_lahir ?? 'Sragen';
    siswaForm.tanggal_lahir = s?.tanggal_lahir ? String(s.tanggal_lahir).slice(0, 10) : '';
    siswaForm.no_hp = s?.user?.no_hp ?? '';
    showSiswaModal.value = true;
};
const submitSiswa = () => {
    if (editingSiswaId.value) {
        siswaForm.put(route('admin.siswa.update', editingSiswaId.value), { onSuccess: () => (showSiswaModal.value = false) });
    } else {
        siswaForm.post(route('admin.siswa.store'), { onSuccess: () => (showSiswaModal.value = false) });
    }
};

// Guru tab state
const guruSearch = ref('');
const guruPage = ref(1);
const guruPerPage = ref(10);
const selectedGuruIds = ref<number[]>([]);

const filteredGuru = computed(() => {
    const q = guruSearch.value.toLowerCase();
    return props.guruList.filter(
        (g) =>
            g.nama_lengkap.toLowerCase().includes(q) ||
            (g.nip ?? '').includes(q) ||
            (g.user?.email ?? '').toLowerCase().includes(q),
    );
});
const guruTotalPages = computed(() => Math.max(1, Math.ceil(filteredGuru.value.length / guruPerPage.value)));
const pagedGuru = computed(() => filteredGuru.value.slice((guruPage.value - 1) * guruPerPage.value, guruPage.value * guruPerPage.value));
watch([guruSearch, guruPerPage], () => (guruPage.value = 1));

const toggleAllGuruOnPage = (checked: boolean) => {
    const pageIds = pagedGuru.value.map((g) => g.id);
    if (checked) {
        selectedGuruIds.value = Array.from(new Set([...selectedGuruIds.value, ...pageIds]));
    } else {
        selectedGuruIds.value = selectedGuruIds.value.filter((id) => !pageIds.includes(id));
    }
};
const allGuruPageSelected = computed(() => pagedGuru.value.length > 0 && pagedGuru.value.every((g) => selectedGuruIds.value.includes(g.id)));

const showGuruModal = ref(false);
const guruModalTab = ref<'manual' | 'import'>('manual');
const editingGuruId = ref<number | null>(null);
const guruForm = useForm({
    nip: '',
    gelar_depan: '',
    nama_lengkap: '',
    gelar_belakang: '',
    no_hp_guru: '',
    email: '',
});
const openGuruModal = (g: any = null) => {
    editingGuruId.value = g?.id ?? null;
    guruModalTab.value = 'manual';
    guruForm.nip = g?.nip ?? '';
    guruForm.gelar_depan = g?.gelar_depan ?? '';
    guruForm.nama_lengkap = g?.nama_lengkap ?? '';
    guruForm.gelar_belakang = g?.gelar_belakang ?? '';
    guruForm.no_hp_guru = g?.no_hp_guru ?? '';
    guruForm.email = g?.user?.email ?? '';
    showGuruModal.value = true;
};
const submitGuru = () => {
    if (editingGuruId.value) {
        guruForm.put(route('admin.guru.update', editingGuruId.value), { onSuccess: () => (showGuruModal.value = false) });
    } else {
        guruForm.post(route('admin.guru.store'), { onSuccess: () => (showGuruModal.value = false) });
    }
};

// Koordinator & Libur
const koorForm = useForm({ jurusan_id: props.jurusanList[0]?.id ?? 0, guru_id: props.guruList[0]?.id ?? 0 });
const liburForm = useForm({ tanggal: '', keterangan: '', tipe: 'sekolah_manual' });
const syncLiburForm = useForm({
    year: Number(new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }).slice(0, 4)),
    include_cuti_bersama: false,
});

const statusBadgeCls = (status: string) => {
    if (status === 'aktif') return 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800';
    if (status === 'draft') return 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400 dark:border-amber-800';
    return 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400 dark:border-rose-800';
};
</script>

<template>
    <Head title="Admin — Jurnal PKL SMKN 2 Sragen" />

    <div class="flex min-h-screen overflow-x-clip bg-[#F6FAF7] text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- Mobile Sidebar Backdrop -->
        <div
            v-if="mobileSidebarOpen"
            class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
            @click="mobileSidebarOpen = false"
        />

        <!-- LEFT SIDEBAR (SAGE-EMERALD WORKSPACE) -->
        <aside
            :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed left-0 top-0 z-50 flex h-screen w-64 shrink-0 flex-col justify-between border-r border-[#E2EBE5] bg-[#EEF6F0] transition-transform duration-200 lg:sticky dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="flex flex-1 flex-col overflow-y-auto px-4 py-5">
                <div class="mb-6 flex items-center justify-between px-2">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-forest-900 text-emerald-300 shadow-sm dark:bg-emerald-600 dark:text-white">
                            <BookOpenCheck class="h-5 w-5" />
                        </div>
                        <div>
                            <h1 class="text-sm font-extrabold leading-none tracking-tight">JURNAL PKL</h1>
                            <p class="mt-0.5 text-[11px] font-medium text-emerald-700 dark:text-emerald-400">SMKN 2 Sragen</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-200/70 lg:hidden dark:hover:bg-slate-800"
                        @click="mobileSidebarOpen = false"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <nav class="space-y-1">
                    <button
                        v-for="item in menuItems"
                        :key="item.id"
                        type="button"
                        @click="activePage = item.id; mobileSidebarOpen = false"
                        :class="
                            activePage === item.id
                                ? 'bg-[#A3E635]/85 text-[#12372A] shadow-sm dark:bg-emerald-600 dark:text-white'
                                : 'text-slate-600 hover:bg-emerald-100/60 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white'
                        "
                        class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-xs font-semibold transition-colors"
                    >
                        <component :is="item.icon" class="h-4 w-4 shrink-0" />
                        <span class="truncate">{{ item.label }}</span>
                    </button>
                </nav>
            </div>

            <!-- Bottom Forest Profile & Theme Card -->
            <div class="p-4">
                <div class="space-y-3 rounded-2xl border border-emerald-900/50 bg-[#12372A] p-3.5 text-white dark:border-slate-700 dark:bg-slate-800/90">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#A3E635]/30 bg-[#A3E635]/20 text-xs font-bold text-[#A3E635]">
                            AD
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold">{{ user?.name }}</p>
                            <p class="truncate text-[10px] text-emerald-200/80">{{ user?.email ?? user?.username }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="button"
                            @click="toggleTheme"
                            class="flex h-8 flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#A3E635] text-[11px] font-semibold text-[#12372A] transition-colors hover:bg-lime-300"
                        >
                            <Sun v-if="isDark" class="h-3.5 w-3.5" />
                            <Moon v-else class="h-3.5 w-3.5" />
                            <span>{{ isDark ? 'Terang' : 'Gelap' }}</span>
                        </button>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="flex h-8 items-center justify-center gap-1 rounded-xl bg-white/10 px-2.5 text-[11px] font-semibold text-white hover:bg-rose-500/40"
                        >
                            <LogOut class="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-[#E2EBE5] bg-[#F6FAF7]/95 px-4 py-3.5 backdrop-blur sm:px-6 lg:px-8 dark:border-slate-800 dark:bg-slate-900/90">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            class="rounded-xl bg-slate-100 p-2 text-slate-700 lg:hidden dark:bg-slate-800 dark:text-slate-200"
                            @click="mobileSidebarOpen = true"
                        >
                            <Menu class="h-5 w-5" />
                        </button>
                        <div>
                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                <span>Admin</span>
                                <ChevronRight class="h-3 w-3" />
                                <span class="font-medium text-emerald-700 dark:text-emerald-400">{{ activeMenuObj.label }}</span>
                            </div>
                            <h2 class="text-lg font-bold leading-tight sm:text-xl">{{ activeMenuObj.title }}</h2>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div
                            v-if="periodeAktif"
                            class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-300"
                        >
                            <span class="h-2 w-2 rounded-full bg-emerald-500" />
                            <span>{{ periodeAktif.nama_periode }} • AKTIF</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1440px] flex-1 p-4 sm:p-6 lg:p-8">
                <!-- ========================================================= -->
                <!-- 1. OVERVIEW (BENTO DASHBOARD INFORMATIF)                  -->
                <!-- ========================================================= -->
                <div v-if="activePage === 'overview'" class="space-y-6">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-12">
                        <!-- Hero Forest Card -->
                        <div class="flex flex-col justify-between gap-4 rounded-2xl border border-emerald-900/60 bg-forest-900 p-5 text-white shadow-sm xl:col-span-5 dark:bg-emerald-950">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-400/20 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                                        Periode Berjalan
                                    </span>
                                    <h3 class="mt-2.5 text-xl font-bold">{{ periodeAktif?.nama_periode ?? 'Belum Ada Periode Aktif' }}</h3>
                                    <p class="mt-0.5 font-mono text-xs text-emerald-200/80">
                                        {{ periodeAktif ? `${String(periodeAktif.tanggal_mulai).slice(0, 10)} s/d ${String(periodeAktif.tanggal_selesai).slice(0, 10)}` : '-' }}
                                    </p>
                                </div>
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10">
                                    <CalendarRange class="h-5 w-5 text-emerald-300" />
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="activePage = 'periode'"
                                    class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-[#A3E635] px-3.5 text-xs font-semibold text-[#12372A] hover:bg-lime-300"
                                >
                                    Kelola Periode
                                </button>
                                <button
                                    v-if="periodeAktif"
                                    type="button"
                                    @click="archiveModal = { open: true, periode: periodeAktif, keyword: '' }"
                                    class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white hover:bg-rose-500/30"
                                >
                                    <Archive class="h-3.5 w-3.5" /> Tutup &amp; Arsipkan
                                </button>
                            </div>
                        </div>

                        <!-- 3 KPI Cards -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 xl:col-span-7">
                            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-center justify-between">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                                        <Building2 class="h-4 w-4" />
                                    </div>
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                                        {{ stats.mentor }} Mentor
                                    </span>
                                </div>
                                <div class="mt-4">
                                    <p class="text-2xl font-extrabold">{{ stats.dudi }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Mitra DUDI Aktif</p>
                                </div>
                            </div>

                            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-center justify-between">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                                        <Users class="h-4 w-4" />
                                    </div>
                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 dark:bg-sky-950/60 dark:text-sky-400">
                                        {{ stats.ploting }} Terploting
                                    </span>
                                </div>
                                <div class="mt-4">
                                    <p class="text-2xl font-extrabold">{{ stats.siswa }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Siswa PKL ({{ jurusanList.length }} Jurusan)</p>
                                </div>
                            </div>

                            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-center justify-between">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                                        <GraduationCap class="h-4 w-4" />
                                    </div>
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/60 dark:text-amber-400">
                                        {{ stats.koordinator }} Koordinator
                                    </span>
                                </div>
                                <div class="mt-4">
                                    <p class="text-2xl font-extrabold">{{ stats.guru }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Guru Pembimbing</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Infografis Kehadiran/Jurnal + Validasi Akun -->
                    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                        <div class="flex flex-col justify-between rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-8 dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-bold">Perbandingan Kehadiran &amp; Keterisian Jurnal ({{ jurusanList.length }} Jurusan)</h3>
                                </div>
                                <div class="flex items-center gap-4 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-2.5 w-2.5 rounded-sm bg-[#12372A] dark:bg-emerald-500" /> Kehadiran (%)
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-2.5 w-2.5 rounded-sm bg-[#A3E635]" /> Jurnal Terisi (%)
                                    </span>
                                </div>
                            </div>

                            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-6">
                                <div v-for="j in jurusanList" :key="j.id" class="flex flex-col items-center">
                                    <div class="flex h-36 items-end gap-2">
                                        <div class="group relative flex flex-col items-center">
                                            <span class="mb-1 text-[10px] font-bold text-[#12372A] dark:text-emerald-300">{{ j.kehadiran_pct }}%</span>
                                            <div
                                                class="w-5 rounded-t-md bg-[#12372A] transition-all dark:bg-emerald-500"
                                                :style="{ height: `${Math.max(6, Math.round((j.kehadiran_pct / 100) * 108))}px` }"
                                                :title="`Kehadiran ${j.kode_jurusan}: ${j.kehadiran_pct}%`"
                                            />
                                        </div>
                                        <div class="group relative flex flex-col items-center">
                                            <span class="mb-1 text-[10px] font-bold text-lime-700 dark:text-lime-300">{{ j.jurnal_pct }}%</span>
                                            <div
                                                class="w-5 rounded-t-md bg-[#A3E635] transition-all"
                                                :style="{ height: `${Math.max(6, Math.round((j.jurnal_pct / 100) * 108))}px` }"
                                                :title="`Jurnal Terisi ${j.kode_jurusan}: ${j.jurnal_pct}%`"
                                            />
                                        </div>
                                    </div>
                                    <p class="mt-2.5 text-xs font-extrabold">{{ j.kode_jurusan }}</p>
                                    <p class="text-[11px] text-slate-500">{{ j.terploting }} Siswa</p>
                                </div>
                            </div>
                        </div>

                        <!-- Validasi Akun & Master Data -->
                        <div class="flex flex-col justify-between rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-4 dark:border-slate-800 dark:bg-slate-900">
                            <div>
                                <h3 class="text-sm font-bold">Validasi Akun &amp; Master Data</h3>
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
                                            :stroke-dashoffset="301.59 * (1 - validationStats.overall_pct / 100)"
                                            class="dark:stroke-emerald-500"
                                        />
                                    </svg>
                                    <div class="absolute text-center">
                                        <p class="text-xl font-extrabold text-[#12372A] dark:text-white">{{ validationStats.overall_pct }}%</p>
                                        <p class="text-[10px] font-semibold text-slate-500">Tervalidasi</p>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2 text-xs">
                                <div class="flex items-center justify-between rounded-xl bg-[#EEF6F0] px-3.5 py-2.5 dark:bg-slate-800">
                                    <span class="font-medium text-slate-700 dark:text-slate-300">Akun Siswa (NISN)</span>
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ validationStats.siswa_aktif }} / {{ validationStats.siswa_total }}</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl bg-[#EEF6F0] px-3.5 py-2.5 dark:bg-slate-800">
                                    <span class="font-medium text-slate-700 dark:text-slate-300">Mentor DUDI (Maks 2/DUDI)</span>
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ validationStats.mentor_total }} Akun</span>
                                </div>
                                <div class="flex items-center justify-between rounded-xl bg-[#EEF6F0] px-3.5 py-2.5 dark:bg-slate-800">
                                    <span class="font-medium text-slate-700 dark:text-slate-300">Titik Geofencing GPS</span>
                                    <span :class="validationStats.dudi_gps === validationStats.dudi_total ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400'" class="font-bold">
                                        {{ validationStats.dudi_gps }} / {{ validationStats.dudi_total }} DUDI
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Row: Kesiapan Ploting per Jurusan + Log Aktivitas -->
                    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                        <div class="space-y-4 rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-bold">Koordinator Jurusan</h3>
                                </div>
                                <button type="button" @click="activePage = 'koordinator'" class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                    Detail →
                                </button>
                            </div>
                            <div class="space-y-3">
                                <div v-for="j in jurusanList" :key="j.id" class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="truncate pr-2">
                                            <strong>{{ j.kode_jurusan }}</strong> • <span class="text-slate-500">{{ j.koordinator_nama }}</span>
                                        </span>
                                        <span class="shrink-0 font-bold text-emerald-700 dark:text-emerald-400">
                                            {{ j.total_siswa ? Math.round((j.terploting / j.total_siswa) * 100) : 0 }}%
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-[#EEF6F0] dark:bg-slate-800">
                                        <div
                                            class="h-full rounded-full bg-[#12372A] dark:bg-emerald-500"
                                            :style="{ width: `${j.total_siswa ? Math.round((j.terploting / j.total_siswa) * 100) : 0}%` }"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4 rounded-2xl border border-[#E2EBE5] bg-white p-5 shadow-sm xl:col-span-7 dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-bold">Log Aktivitas</h3>
                                </div>
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                                    Realtime Active
                                </span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full border-collapse text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-[#E2EBE5] text-[10px] font-bold uppercase text-slate-500 dark:border-slate-800">
                                            <th class="py-2.5 pr-3">Waktu</th>
                                            <th class="py-2.5 pr-3">Modul</th>
                                            <th class="py-2.5">Aktivitas</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="(log, idx) in recentLogs" :key="idx">
                                            <td class="whitespace-nowrap py-2.5 pr-3 text-slate-500">{{ log.waktu }}</td>
                                            <td class="whitespace-nowrap py-2.5 pr-3 font-bold">{{ log.aktor }}</td>
                                            <td class="py-2.5 text-slate-600 dark:text-slate-300">{{ log.keterangan }}</td>
                                        </tr>
                                        <tr v-if="recentLogs.length === 0">
                                            <td colspan="3" class="py-6 text-center text-slate-400">Belum ada aktivitas tercatat.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ========================================================= -->
                <!-- 2. MANAJEMEN PERIODE PKL (WITH EDIT & DELETE + ALERT)      -->
                <!-- ========================================================= -->
                <div v-else-if="activePage === 'periode' || activePage === 'arsip'" class="space-y-5">
                    <div v-if="activePage === 'periode'" class="flex justify-end">
                        <button
                            type="button"
                            @click="openPeriodeModal()"
                            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700"
                        >
                            <Plus class="h-4 w-4" /> Buat Periode Baru
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div
                            v-for="p in periodeList.filter((x) => activePage === 'periode' || x.status === 'diarsipkan')"
                            :key="p.id"
                            :class="
                                p.status === 'aktif'
                                    ? 'border-emerald-900/60 bg-forest-900 text-white dark:bg-emerald-950'
                                    : p.status === 'draft'
                                      ? 'border-amber-200 bg-amber-50/80 text-slate-900 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-slate-100'
                                      : 'border-slate-200 bg-white text-slate-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100'
                            "
                            class="flex flex-col justify-between gap-4 rounded-2xl border p-5 shadow-sm"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h4 class="text-base font-bold">{{ p.nama_periode }}</h4>
                                    <p :class="p.status === 'aktif' ? 'text-emerald-200/80' : 'text-slate-500'" class="mt-1 font-mono text-xs">
                                        {{ String(p.tanggal_mulai).slice(0, 10) }} s/d {{ String(p.tanggal_selesai).slice(0, 10) }}
                                    </p>
                                </div>
                                <span
                                    :class="p.status === 'aktif' ? 'border-emerald-400/30 bg-emerald-400/20 text-emerald-300' : statusBadgeCls(p.status)"
                                    class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold uppercase"
                                >
                                    {{ p.status }}
                                </span>
                            </div>

                            <div
                                :class="
                                    p.status === 'aktif'
                                        ? 'bg-white/10 text-emerald-100'
                                        : p.status === 'draft'
                                          ? 'bg-amber-100/70 dark:bg-amber-900/30'
                                          : 'bg-slate-50 dark:bg-slate-800/60'
                                "
                                class="rounded-xl p-3 text-xs"
                            >
                                <span :class="p.status === 'aktif' ? 'text-emerald-200/80' : 'text-slate-500'">Total Ploting Siswa:</span>
                                <strong class="ml-1">{{ p.ploting_pkl_count }} Siswa</strong>
                            </div>

                            <div
                                :class="p.status === 'aktif' ? 'border-white/15' : 'border-slate-100 dark:border-slate-800'"
                                class="flex flex-wrap items-center justify-end gap-2 border-t pt-3"
                            >
                                <button
                                    type="button"
                                    @click="openPeriodeModal(p)"
                                    :class="
                                        p.status === 'aktif'
                                            ? 'border-white/15 bg-white/10 text-white hover:bg-white/20'
                                            : 'border-slate-200 bg-white hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800'
                                    "
                                    class="inline-flex h-9 items-center gap-1 rounded-xl border px-3 text-xs font-semibold"
                                >
                                    <Pencil class="h-3.5 w-3.5" /> Edit
                                </button>
                                <button
                                    v-if="p.status !== 'aktif'"
                                    type="button"
                                    @click="askConfirm('Hapus Periode PKL', `Yakin ingin menghapus periode ${p.nama_periode}?`, () => router.delete(route('admin.periode.destroy', p.id)))"
                                    class="inline-flex h-9 items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 hover:bg-rose-100 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-400"
                                >
                                    <Trash2 class="h-3.5 w-3.5" /> Hapus
                                </button>
                                <button
                                    v-if="p.status === 'draft'"
                                    type="button"
                                    @click="router.post(route('admin.periode.activate', p.id))"
                                    class="h-9 rounded-xl bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                >
                                    Aktifkan
                                </button>
                                <button
                                    v-if="p.status === 'aktif'"
                                    type="button"
                                    @click="archiveModal = { open: true, periode: p, keyword: '' }"
                                    class="h-9 rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white hover:bg-rose-500/30"
                                >
                                    Tutup &amp; Arsipkan
                                </button>
                                <span v-if="p.status === 'diarsipkan'" class="inline-flex items-center gap-1 text-[11px] text-slate-400">
                                    <Lock class="h-3.5 w-3.5" /> Read-Only
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- 3. MASTER DUDI (SEARCH + STICKY HEADER + PAGINATION + CRUD)-->
                <!-- ========================================================= -->
                <div v-else-if="activePage === 'dudi'" class="space-y-4">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div class="relative max-w-md flex-1">
                            <Search class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="dudiSearch"
                                type="text"
                                placeholder="Cari nama DUDI, bidang usaha, atau PIC..."
                                class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs focus:border-emerald-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900"
                            />
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="selectedDudiIds.length > 0"
                                type="button"
                                @click="askConfirm('Hapus Massal DUDI', `Yakin menghapus ${selectedDudiIds.length} mitra DUDI terpilih beserta akun mentornya?`, () => router.post(route('admin.dudi.bulk-destroy'), { ids: selectedDudiIds }, { onSuccess: () => (selectedDudiIds = []) }))"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700"
                            >
                                <Trash2 class="h-4 w-4" /> Hapus Terpilih ({{ selectedDudiIds.length }})
                            </button>
                            <button
                                type="button"
                                @click="openDudiModal()"
                                class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                <Plus class="h-4 w-4" /> Tambah DUDI &amp; Peta GPS
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="max-h-[700px] overflow-auto">
                            <table class="w-full border-collapse text-left text-xs">
                                <thead class="sticky top-0 z-10 bg-[#EEF6F0] text-[11px] uppercase text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                                    <tr>
                                        <th class="w-10 px-4 py-3.5">
                                            <input
                                                type="checkbox"
                                                :checked="allDudiPageSelected"
                                                @change="toggleAllDudiOnPage(($event.target as HTMLInputElement).checked)"
                                                class="rounded border-slate-300 text-emerald-600"
                                            />
                                        </th>
                                        <th class="px-4 py-3.5 font-semibold">Perusahaan &amp; Alamat</th>
                                        <th class="px-4 py-3.5 font-semibold">Jadwal &amp; Toleransi</th>
                                        <th class="px-4 py-3.5 font-semibold">Geofencing GPS</th>
                                        <th class="px-4 py-3.5 font-semibold">PIC Utama</th>
                                        <th class="px-4 py-3.5 font-semibold">Mentor</th>
                                        <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    <tr v-for="d in pagedDudis" :key="d.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                        <td class="px-4 py-3.5">
                                            <input v-model="selectedDudiIds" :value="d.id" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <p class="font-bold">{{ d.nama_perusahaan }}</p>
                                            <p class="text-[11px] text-slate-500">{{ d.bidang_usaha }} • {{ d.alamat }}</p>
                                            <div v-if="d.jurusan?.length" class="mt-1 flex flex-wrap gap-1">
                                                <span
                                                    v-for="j in d.jurusan"
                                                    :key="j.id"
                                                    class="rounded bg-[#12372A] px-1.5 py-0.5 text-[10px] font-bold text-amber-300"
                                                >
                                                    {{ j.kode_jurusan }}
                                                </span>
                                            </div>
                                            <span v-else class="mt-1 inline-block text-[10px] font-medium text-amber-700">Belum diikat ke jurusan</span>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <p class="font-semibold">{{ String(d.jam_masuk).slice(0, 5) }} – {{ String(d.jam_pulang).slice(0, 5) }}</p>
                                            <p class="text-[11px] text-slate-500">Toleransi: {{ d.toleransi_menit }} mnt</p>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span class="rounded bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                                                Radius {{ d.radius_meter }}m
                                            </span>
                                            <p class="mt-0.5 text-[10px] text-slate-400">{{ Number(d.latitude).toFixed(4) }}, {{ Number(d.longitude).toFixed(4) }}</p>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <p class="font-medium">{{ d.nama_pic }}</p>
                                            <p class="text-[11px] text-slate-500">{{ d.kontak_pic }}</p>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <button
                                                type="button"
                                                @click="mentorDudi = d"
                                                class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-400"
                                            >
                                                {{ d.pembimbing_dudi?.length ?? 0 }}/2 Akun
                                            </button>
                                        </td>
                                        <td class="px-4 py-3.5 text-right">
                                            <div class="inline-flex gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="openDudiModal(d)"
                                                    class="inline-flex h-8 items-center gap-1 rounded-lg bg-slate-100 px-2.5 text-xs font-semibold hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700"
                                                >
                                                    <Pencil class="h-3.5 w-3.5" /> Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="askConfirm('Hapus Mitra DUDI', `Hapus ${d.nama_perusahaan} beserta akun mentornya?`, () => router.delete(route('admin.dudi.destroy', d.id)))"
                                                    class="inline-flex h-8 items-center rounded-lg bg-rose-50 px-2.5 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                                                >
                                                    <Trash2 class="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="pagedDudis.length === 0">
                                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada data DUDI yang cocok.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Bar -->
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-xs dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center gap-2 text-slate-500">
                                <span>Tampilkan</span>
                                <select v-model.number="dudiPerPage" class="h-8 w-20 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                                    <option :value="10">10</option>
                                    <option :value="25">25</option>
                                    <option :value="50">50</option>
                                </select>
                                <span>dari {{ filteredDudis.length }} DUDI</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    :disabled="dudiPage <= 1"
                                    @click="dudiPage--"
                                    class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <ChevronLeft class="h-4 w-4" />
                                </button>
                                <span class="px-2 font-semibold">{{ dudiPage }} / {{ dudiTotalPages }}</span>
                                <button
                                    type="button"
                                    :disabled="dudiPage >= dudiTotalPages"
                                    @click="dudiPage++"
                                    class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <ChevronRight class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- 4. JURUSAN & KELAS / ROMBEL                               -->
                <!-- ========================================================= -->
                <div v-else-if="activePage === 'jurusan'" class="space-y-5">
                    <div class="flex justify-end">
                        <button
                            type="button"
                            @click="openJurusanModal()"
                            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700"
                        >
                            <Plus class="h-4 w-4" /> Tambah Jurusan
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <div
                            v-for="j in jurusanList"
                            :key="j.id"
                            class="flex flex-col justify-between space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="rounded-md bg-forest-900 px-2.5 py-0.5 text-xs font-bold text-amber-300">{{ j.kode_jurusan }}</span>
                                    <div class="flex gap-1">
                                        <button type="button" @click="openJurusanModal(j)" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            @click="askConfirm('Hapus Jurusan', `Hapus jurusan ${j.kode_jurusan}?`, () => router.delete(route('admin.jurusan.destroy', j.id)))"
                                            class="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>
                                <h4 class="mt-2 text-sm font-bold">{{ j.nama_jurusan }}</h4>
                                <p class="text-[11px] text-slate-500">Koordinator: {{ j.koordinator_nama }}</p>
                            </div>

                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-semibold uppercase text-slate-500">Daftar Rombel ({{ j.kelas?.length ?? 0 }})</span>
                                    <button
                                        type="button"
                                        @click="openKelasModal(null, j.id)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800 transition-colors hover:bg-amber-100 dark:border-amber-800/60 dark:bg-amber-950/50 dark:text-amber-300"
                                    >
                                        <Plus class="h-3 w-3" /> Tambah Rombel
                                    </button>
                                </div>
                                <div class="space-y-1.5">
                                    <div
                                        v-for="k in j.kelas"
                                        :key="k.id"
                                        class="flex items-center justify-between rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs dark:bg-slate-800/70"
                                    >
                                        <span><strong>{{ k.nama_kelas }}</strong> <span class="text-[11px] text-slate-500">({{ k.siswa_count }} siswa)</span></span>
                                        <div class="flex gap-1">
                                            <button type="button" @click="openKelasModal(k)" class="p-1 text-slate-500 hover:text-slate-900"><Pencil class="h-3 w-3" /></button>
                                            <button
                                                type="button"
                                                @click="askConfirm('Hapus Rombel', `Hapus kelas ${k.nama_kelas}?`, () => router.delete(route('admin.kelas.destroy', k.id)))"
                                                class="p-1 text-rose-600 hover:text-rose-800"
                                            >
                                                <Trash2 class="h-3 w-3" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- 5. MASTER SISWA & GURU (TABS + SEARCH + PAGINATION + BULK)-->
                <!-- ========================================================= -->
                <div v-else-if="activePage === 'master'" class="space-y-4">
                    <!-- Tab Switcher + Bulk Action -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                            <button
                                type="button"
                                @click="masterTab = 'siswa'"
                                :class="masterTab === 'siswa' ? 'bg-forest-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-400'"
                                class="h-9 rounded-lg px-4 text-xs font-semibold transition-colors"
                            >
                                Data Siswa ({{ siswaList.length }})
                            </button>
                            <button
                                type="button"
                                @click="masterTab = 'guru'"
                                :class="masterTab === 'guru' ? 'bg-forest-900 text-white dark:bg-emerald-600' : 'text-slate-600 dark:text-slate-400'"
                                class="h-9 rounded-lg px-4 text-xs font-semibold transition-colors"
                            >
                                Data Guru ({{ guruList.length }})
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="masterTab === 'siswa' && selectedSiswaIds.length > 0"
                                type="button"
                                @click="askConfirm('Hapus Massal Siswa', `Yakin menghapus ${selectedSiswaIds.length} data siswa terpilih?`, () => router.post(route('admin.siswa.bulk-destroy'), { ids: selectedSiswaIds }, { onSuccess: () => (selectedSiswaIds = []) }))"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700"
                            >
                                <Trash2 class="h-4 w-4" /> Hapus Terpilih ({{ selectedSiswaIds.length }})
                            </button>
                            <button
                                v-if="masterTab === 'guru' && selectedGuruIds.length > 0"
                                type="button"
                                @click="askConfirm('Hapus Massal Guru', `Yakin menghapus ${selectedGuruIds.length} data guru terpilih?`, () => router.post(route('admin.guru.bulk-destroy'), { ids: selectedGuruIds }, { onSuccess: () => (selectedGuruIds = []) }))"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700"
                            >
                                <Trash2 class="h-4 w-4" /> Hapus Terpilih ({{ selectedGuruIds.length }})
                            </button>
                            <button
                                type="button"
                                @click="masterTab === 'siswa' ? openSiswaModal() : openGuruModal()"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                                <Plus class="h-4 w-4" /> {{ masterTab === 'siswa' ? 'Tambah Siswa' : 'Tambah Guru' }}
                            </button>
                        </div>
                    </div>

                    <!-- TAB SISWA -->
                    <template v-if="masterTab === 'siswa'">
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
                                v-model="siswaFilterJurusan"
                                class="h-10 min-w-[160px] rounded-xl border border-slate-200 bg-white pl-3 pr-9 text-xs font-semibold dark:border-slate-800 dark:bg-slate-900"
                            >
                                <option value="ALL">Semua Jurusan</option>
                                <option v-for="j in jurusanList" :key="j.id" :value="j.kode_jurusan">{{ j.kode_jurusan }}</option>
                            </select>
                            <select
                                v-model="siswaFilterKelas"
                                class="h-10 min-w-[160px] rounded-xl border border-slate-200 bg-white pl-3 pr-9 text-xs font-semibold dark:border-slate-800 dark:bg-slate-900"
                            >
                                <option value="ALL">Semua Kelas</option>
                                <option v-for="k in availableKelasOptions" :key="k.id" :value="String(k.id)">{{ k.nama_kelas }}</option>
                            </select>
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="max-h-[700px] overflow-auto">
                                <table class="w-full border-collapse text-left text-xs">
                                    <thead class="sticky top-0 z-10 bg-[#EEF6F0] text-[11px] uppercase text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                                        <tr>
                                            <th class="w-10 px-4 py-3.5">
                                                <input
                                                    type="checkbox"
                                                    :checked="allSiswaPageSelected"
                                                    @change="toggleAllSiswaOnPage(($event.target as HTMLInputElement).checked)"
                                                    class="rounded border-slate-300 text-emerald-600"
                                                />
                                            </th>
                                            <th class="px-4 py-3.5 font-semibold">NISN</th>
                                            <th class="px-4 py-3.5 font-semibold">Nama Lengkap</th>
                                            <th class="px-4 py-3.5 font-semibold">Kelas</th>
                                            <th class="px-4 py-3.5 font-semibold">TTL</th>
                                            <th class="px-4 py-3.5 font-semibold">No. HP / WA</th>
                                            <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                        <tr v-for="s in pagedSiswa" :key="s.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                            <td class="px-4 py-3">
                                                <input v-model="selectedSiswaIds" :value="s.id" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                                            </td>
                                            <td class="px-4 py-3 font-semibold">{{ s.nisn }}</td>
                                            <td class="px-4 py-3 font-semibold">{{ s.nama_lengkap }} <span class="font-normal text-slate-400">({{ s.jenis_kelamin }})</span></td>
                                            <td class="px-4 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 font-medium dark:bg-slate-800">{{ s.kelas?.nama_kelas }}</span></td>
                                            <td class="px-4 py-3 text-slate-500">{{ s.tempat_lahir ?? '-' }}, {{ s.tanggal_lahir ? String(s.tanggal_lahir).slice(0, 10) : '-' }}</td>
                                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ s.user?.no_hp ?? '-' }}</td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="inline-flex gap-1.5">
                                                    <button
                                                        type="button"
                                                        title="Reset password ke NISN"
                                                        @click="askConfirm('Reset Password Siswa', `Reset password ${s.nama_lengkap} kembali ke NISN (${s.nisn})? Siswa akan diminta membuat password baru saat login berikutnya.`, () => router.post(route('admin.siswa.reset-password', s.id)), 'Ya, Reset Password')"
                                                        class="inline-flex h-8 items-center gap-1 rounded-lg bg-amber-50 px-2.5 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300"
                                                    >
                                                        <KeyRound class="h-3.5 w-3.5" /> Reset
                                                    </button>
                                                    <button type="button" @click="openSiswaModal(s)" class="inline-flex h-8 items-center gap-1 rounded-lg bg-slate-100 px-2.5 font-semibold hover:bg-slate-200 dark:bg-slate-800">
                                                        <Pencil class="h-3.5 w-3.5" /> Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="askConfirm('Hapus Siswa', `Hapus data siswa ${s.nama_lengkap} (${s.nisn})?`, () => router.delete(route('admin.siswa.destroy', s.id)))"
                                                        class="inline-flex h-8 items-center rounded-lg bg-rose-50 px-2.5 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                                                    >
                                                        <Trash2 class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </td>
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
                                    <span>dari {{ filteredSiswa.length }} Siswa</span>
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

                    <!-- TAB GURU -->
                    <template v-else>
                        <div class="relative max-w-md">
                            <Search class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="guruSearch"
                                type="text"
                                placeholder="Cari NIP, nama guru, atau email..."
                                class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-4 text-xs focus:border-emerald-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900"
                            />
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="max-h-[700px] overflow-auto">
                                <table class="w-full border-collapse text-left text-xs">
                                    <thead class="sticky top-0 z-10 bg-[#EEF6F0] text-[11px] uppercase text-slate-600 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                                        <tr>
                                            <th class="w-10 px-4 py-3.5">
                                                <input
                                                    type="checkbox"
                                                    :checked="allGuruPageSelected"
                                                    @change="toggleAllGuruOnPage(($event.target as HTMLInputElement).checked)"
                                                    class="rounded border-slate-300 text-emerald-600"
                                                />
                                            </th>
                                            <th class="px-4 py-3.5 font-semibold">NIP</th>
                                            <th class="px-4 py-3.5 font-semibold">Nama Lengkap &amp; Gelar</th>
                                            <th class="px-4 py-3.5 font-semibold">Email &amp; No. HP</th>
                                            <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                        <tr v-for="g in pagedGuru" :key="g.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                            <td class="px-4 py-3">
                                                <input v-model="selectedGuruIds" :value="g.id" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                                            </td>
                                            <td class="px-4 py-3 font-semibold">{{ g.nip ?? '-' }}</td>
                                            <td class="px-4 py-3 font-semibold">{{ g.user?.name ?? g.nama_lengkap }}</td>
                                            <td class="px-4 py-3 text-slate-500">
                                                {{ g.user?.email ?? '-' }}<br />
                                                <span class="text-[11px]">{{ g.no_hp_guru ?? '-' }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="inline-flex gap-1.5">
                                                    <button
                                                        type="button"
                                                        title="Reset password ke default"
                                                        @click="askConfirm('Reset Password Guru', `Reset password ${g.nama_lengkap} kembali ke default (smkn2sragen)? Pengguna akan diminta membuat password baru saat login berikutnya.`, () => router.post(route('admin.guru.reset-password', g.id)), 'Ya, Reset Password')"
                                                        class="inline-flex h-8 items-center gap-1 rounded-lg bg-amber-50 px-2.5 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300"
                                                    >
                                                        <KeyRound class="h-3.5 w-3.5" /> Reset
                                                    </button>
                                                    <button type="button" @click="openGuruModal(g)" class="inline-flex h-8 items-center gap-1 rounded-lg bg-slate-100 px-2.5 font-semibold hover:bg-slate-200 dark:bg-slate-800">
                                                        <Pencil class="h-3.5 w-3.5" /> Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="askConfirm('Hapus Guru', `Hapus data guru ${g.nama_lengkap}?`, () => router.delete(route('admin.guru.destroy', g.id)))"
                                                        class="inline-flex h-8 items-center rounded-lg bg-rose-50 px-2.5 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                                                    >
                                                        <Trash2 class="h-3.5 w-3.5" />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3 text-xs dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-center gap-2 text-slate-500">
                                    <span>Tampilkan</span>
                                    <select v-model.number="guruPerPage" class="h-8 w-20 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                                        <option :value="10">10</option>
                                        <option :value="25">25</option>
                                        <option :value="50">50</option>
                                    </select>
                                    <span>dari {{ filteredGuru.length }} Guru</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" :disabled="guruPage <= 1" @click="guruPage--" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                        <ChevronLeft class="h-4 w-4" />
                                    </button>
                                    <span class="px-2 font-semibold">{{ guruPage }} / {{ guruTotalPages }}</span>
                                    <button type="button" :disabled="guruPage >= guruTotalPages" @click="guruPage++" class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-800">
                                        <ChevronRight class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- ========================================================= -->
                <!-- 6. PLOTING KOORDINATOR                                    -->
                <!-- ========================================================= -->
                <div v-else-if="activePage === 'koordinator'" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <form @submit.prevent="koorForm.post(route('admin.koordinator.assign'))" class="flex flex-col gap-3 md:flex-row md:items-center">
                        <select v-model="koorForm.jurusan_id" class="h-10 min-w-0 flex-[1.4] rounded-xl border border-slate-200 pl-3 pr-9 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <option v-for="j in jurusanList" :key="j.id" :value="j.id">{{ j.kode_jurusan }} — {{ j.nama_jurusan }}</option>
                        </select>
                        <select v-model="koorForm.guru_id" class="h-10 min-w-0 flex-1 rounded-xl border border-slate-200 pl-3 pr-9 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <option v-for="g in guruList" :key="g.id" :value="g.id">{{ g.user?.name ?? g.nama_lengkap }}</option>
                        </select>
                        <Button type="submit" class="w-full shrink-0 px-5 md:w-auto">Tetapkan Koordinator</Button>
                    </form>
                    <div class="overflow-x-auto rounded-xl border border-[#E2EBE5] dark:border-slate-800">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="bg-[#EEF6F0] text-[11px] uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Jurusan</th>
                                    <th class="px-4 py-3 font-semibold">Koordinator</th>
                                    <th class="px-4 py-3 font-semibold">Email</th>
                                    <th class="px-4 py-3 font-semibold">No. WA / HP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="k in koordinatorList" :key="k.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3 font-bold">{{ k.jurusan?.kode_jurusan }} — {{ k.jurusan?.nama_jurusan }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ k.guru?.user?.name ?? k.guru?.nama_lengkap ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ k.guru?.user?.email ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ k.guru?.no_hp_guru ?? k.guru?.user?.no_hp ?? '-' }}</td>
                                </tr>
                                <tr v-if="koordinatorList.length === 0">
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada koordinator ditetapkan pada periode aktif.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- 7. KALENDER HARI LIBUR                                    -->
                <!-- ========================================================= -->
                <div v-else-if="activePage === 'libur'" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <form
                        @submit.prevent="syncLiburForm.post(route('admin.libur.sync'))"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs dark:border-emerald-900/60 dark:bg-emerald-950/30"
                    >
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-200">
                                <span>Tahun</span>
                                <input
                                    v-model.number="syncLiburForm.year"
                                    type="number"
                                    min="2010"
                                    max="2100"
                                    required
                                    class="h-9 w-24 rounded-lg border border-slate-200 bg-white px-2.5 text-xs dark:border-slate-700 dark:bg-slate-800"
                                />
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 text-slate-700 dark:text-slate-300">
                                <input v-model="syncLiburForm.include_cuti_bersama" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-forest-700 focus:ring-forest-600" />
                                <span>Sertakan Cuti Bersama</span>
                            </label>
                        </div>
                        <Button type="submit" :disabled="syncLiburForm.processing" class="gap-1.5">
                            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': syncLiburForm.processing }" />
                            {{ syncLiburForm.processing ? 'Menyinkronkan...' : 'Sinkronkan Libur Nasional' }}
                        </Button>
                    </form>
                    <form
                        @submit.prevent="liburForm.post(route('admin.libur.store'), { onSuccess: () => liburForm.reset('tanggal', 'keterangan') })"
                        class="grid grid-cols-1 gap-3 md:grid-cols-4"
                    >
                        <input v-model="liburForm.tanggal" type="date" required class="h-10 rounded-xl border border-slate-200 px-3 text-xs dark:border-slate-700 dark:bg-slate-800" />
                        <input v-model="liburForm.keterangan" type="text" placeholder="Keterangan libur" required class="h-10 rounded-xl border border-slate-200 px-3 text-xs dark:border-slate-700 dark:bg-slate-800" />
                        <select v-model="liburForm.tipe" class="h-10 rounded-xl border border-slate-200 px-3 text-xs dark:border-slate-700 dark:bg-slate-800">
                            <option value="sekolah_manual">Sekolah Manual</option>
                            <option value="nasional_api">Nasional</option>
                        </select>
                        <Button type="submit">Tambah Libur</Button>
                    </form>
                    <div class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                        <div v-for="h in hariLibur" :key="h.id" class="flex items-center justify-between py-2.5">
                            <div><span class="font-bold">{{ String(h.tanggal).slice(0, 10) }}</span> — {{ h.keterangan }}</div>
                            <button
                                type="button"
                                @click="askConfirm('Hapus Hari Libur', `Hapus hari libur ${h.keterangan}?`, () => router.delete(route('admin.libur.destroy', h.id)))"
                                class="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- 8. BACKUP DATABASE                                        -->
                <!-- ========================================================= -->
                <div v-else class="flex flex-col justify-between gap-4 rounded-2xl bg-forest-900 p-6 text-white sm:flex-row sm:items-center dark:bg-emerald-950">
                    <div>
                        <h3 class="text-lg font-bold">Backup Data Sistem PKL</h3>
                        <p class="mt-1 text-xs text-emerald-200/80">Unduh arsip terkompresi (.json.gz) seluruh master &amp; periode aktif.</p>
                    </div>
                    <a :href="route('admin.backup.download')">
                        <button type="button" class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#A3E635] px-5 text-xs font-bold text-[#12372A] hover:bg-lime-300">
                            <DatabaseBackup class="h-4 w-4" /> Unduh Backup Sekarang
                        </button>
                    </a>
                </div>
            </main>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODALS                                                                -->
    <!-- ===================================================================== -->
    <Dialog v-model:open="showPeriodeModal" :title="editingPeriodeId ? 'Edit Periode PKL' : 'Buat Periode PKL Baru'">
        <form @submit.prevent="submitPeriode" class="space-y-3 text-xs">
            <div>
                <label class="mb-1 block font-semibold">Nama Periode</label>
                <input v-model="periodeForm.nama_periode" required placeholder="2026/2027 Gelombang 1" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block font-semibold">Tanggal Mulai</label>
                    <input v-model="periodeForm.tanggal_mulai" type="date" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Tanggal Selesai</label>
                    <input v-model="periodeForm.tanggal_selesai" type="date" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <Button variant="secondary" @click="showPeriodeModal = false">Batal</Button>
                <Button type="submit" :disabled="periodeForm.processing">Simpan Periode</Button>
            </div>
        </form>
    </Dialog>

    <Dialog v-model:open="showDudiModal" :title="editingDudiId ? 'Edit Mitra DUDI & Peta GPS' : 'Tambah Mitra DUDI'" max-width-class="max-w-3xl">
        <div v-if="!editingDudiId" class="mb-4 inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 text-xs dark:border-slate-700 dark:bg-slate-800">
            <button
                type="button"
                @click="dudiModalTab = 'manual'"
                :class="dudiModalTab === 'manual' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
                class="h-8 rounded-lg px-3.5 font-semibold"
            >
                Input Manual
            </button>
            <button
                type="button"
                @click="dudiModalTab = 'import'"
                :class="dudiModalTab === 'import' ? 'bg-emerald-600 text-white' : 'text-slate-600 dark:text-slate-400'"
                class="inline-flex h-8 items-center gap-1.5 rounded-lg px-3.5 font-semibold"
            >
                <FileSpreadsheet class="h-3.5 w-3.5" />
                Import Excel (.xlsx)
            </button>
        </div>

        <form v-if="editingDudiId || dudiModalTab === 'manual'" @submit.prevent="submitDudi" class="space-y-3 text-xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-semibold">Nama Perusahaan / DUDI</label>
                    <input v-model="dudiForm.nama_perusahaan" placeholder="PT Contoh Nusantara" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Bidang Usaha</label>
                    <input v-model="dudiForm.bidang_usaha" placeholder="IT / Otomotif / Kelistrikan" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Nama PIC / Pimpinan</label>
                    <input v-model="dudiForm.nama_pic" placeholder="Nama PIC Utama" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                    <label class="mb-1 block font-semibold">No. WA PIC (Username Login)</label>
                    <input v-model="dudiForm.kontak_pic" placeholder="0812..." required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                </div>
            </div>
            <div>
                <label class="mb-1 block font-semibold">Alamat Lengkap</label>
                <input v-model="dudiForm.alamat" placeholder="Alamat lengkap perusahaan" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <div>
                <label class="mb-1.5 block font-semibold">Ikatan Jurusan (Boleh pilih lebih dari 1 jurusan)</label>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="j in jurusanList"
                        :key="j.id"
                        type="button"
                        @click="toggleDudiJurusan(j.id)"
                        :class="
                            dudiForm.jurusan_ids.includes(j.id)
                                ? 'border-[#12372A] bg-[#12372A] text-amber-300'
                                : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'
                        "
                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border px-3 text-[11px] font-bold transition-colors"
                    >
                        {{ j.kode_jurusan }}
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-6">
                <div>
                    <label class="mb-1 block font-semibold">Jam Masuk</label>
                    <input v-model="dudiForm.jam_masuk" type="time" required class="h-10 w-full rounded-xl border border-slate-200 px-2.5 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Jam Pulang</label>
                    <input v-model="dudiForm.jam_pulang" type="time" required class="h-10 w-full rounded-xl border border-slate-200 px-2.5 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Toleransi (mnt)</label>
                    <input v-model.number="dudiForm.toleransi_menit" type="number" min="0" max="120" required class="h-10 w-full rounded-xl border border-slate-200 px-2.5 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Radius (m)</label>
                    <input v-model.number="dudiForm.radius_meter" type="number" min="20" max="1000" required class="h-10 w-full rounded-xl border border-slate-200 px-2.5 dark:border-slate-700 dark:bg-slate-800" />
                </div>
                <div class="col-span-2">
                    <label class="mb-1 block font-semibold">Hari Kerja</label>
                    <select v-model.number="dudiForm.hari_kerja" required class="h-10 w-full rounded-xl border border-slate-200 pl-3 pr-9 dark:border-slate-700 dark:bg-slate-800">
                        <option :value="5">5 Hari (Senin – Jumat)</option>
                        <option :value="6">6 Hari (Senin – Sabtu)</option>
                    </select>
                </div>
            </div>
            <LocationPicker v-model:latitude="dudiForm.latitude" v-model:longitude="dudiForm.longitude" :radius-meter="dudiForm.radius_meter" />
            <div class="flex justify-end gap-2 pt-2">
                <Button variant="secondary" @click="showDudiModal = false">Batal</Button>
                <Button type="submit" :disabled="dudiForm.processing">Simpan DUDI</Button>
            </div>
        </form>

        <ExcelImportPanel
            v-else
            entity-label="Mitra DUDI"
            :template-url="route('admin.dudi.template')"
            :preview-url="route('admin.dudi.preview')"
            :import-url="route('admin.dudi.import')"
            @success="showDudiModal = false"
            @cancel="showDudiModal = false"
        />
    </Dialog>

    <Dialog :open="!!mentorDudi" :title="`Mentor DUDI: ${mentorDudi?.nama_perusahaan ?? ''}`" @update:open="mentorDudi = null; cancelEditMentor()">
        <div v-if="mentorDudi" class="space-y-4 text-xs">
            <div class="space-y-2">
                <div v-for="m in mentorDudi.pembimbing_dudi" :key="m.id" class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800">
                    <div class="min-w-0">
                        <p class="truncate font-bold">{{ m.nama_lengkap }} <span v-if="m.is_pic_utama" class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-800">PIC Utama</span></p>
                        <p class="truncate text-slate-500">{{ m.jabatan }} • WA: {{ m.no_hp }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button
                            type="button"
                            title="Reset Password ke Default (dudi1234)"
                            @click="askConfirm('Reset Password Mentor DUDI', `Reset password ${m.nama_lengkap} ke default (dudi1234)? Mentor akan diminta membuat password baru saat login berikutnya.`, () => router.post(route('admin.mentor.reset-password', m.id)), 'Ya, Reset Password')"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300"
                        >
                            <KeyRound class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            title="Edit PIC / Mentor"
                            @click="openEditMentor(m)"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-200/80 text-slate-700 hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-200"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </button>
                        <button
                            v-if="!m.is_pic_utama"
                            type="button"
                            title="Hapus Mentor Pendamping"
                            @click="askConfirm('Hapus Mentor DUDI', `Hapus akun mentor ${m.nama_lengkap}?`, () => router.delete(route('admin.mentor.destroy', m.id)))"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
            <form v-if="editingMentorId || (mentorDudi.pembimbing_dudi?.length ?? 0) < 2" @submit.prevent="submitMentor" class="space-y-2.5 border-t border-slate-200 pt-3 dark:border-slate-700">
                <div class="flex items-center justify-between">
                    <p class="font-bold">{{ editingMentorId ? 'Edit Data PIC / Mentor' : 'Tambah Mentor ke-2 (Maksimal 2 Akun)' }}</p>
                    <button v-if="editingMentorId" type="button" @click="cancelEditMentor" class="text-[11px] font-semibold text-slate-500 hover:underline">Batal Edit</button>
                </div>
                <input v-model="mentorForm.nama_lengkap" placeholder="Nama Lengkap" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                <input v-if="editingMentorId" v-model="mentorForm.jabatan" placeholder="Jabatan" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                <input v-model="mentorForm.no_hp" placeholder="No. WA Login (Username)" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                <Button type="submit" class="w-full" :disabled="mentorForm.processing">{{ editingMentorId ? 'Simpan Perubahan' : 'Tambah Akun Mentor' }}</Button>
            </form>
        </div>
    </Dialog>

    <Dialog v-model:open="showJurusanModal" :title="editingJurusanId ? 'Edit Jurusan' : 'Tambah Jurusan Baru'">
        <form @submit.prevent="submitJurusan" class="space-y-3 text-xs">
            <input v-model="jurusanForm.kode_jurusan" placeholder="Kode (cth: TKJ)" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <input v-model="jurusanForm.nama_jurusan" placeholder="Nama Lengkap Program Keahlian" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <textarea v-model="jurusanForm.deskripsi" placeholder="Deskripsi singkat" rows="2" class="w-full rounded-xl border border-slate-200 p-3 dark:border-slate-700 dark:bg-slate-800" />
            <div class="flex justify-end gap-2"><Button variant="secondary" @click="showJurusanModal = false">Batal</Button><Button type="submit">Simpan</Button></div>
        </form>
    </Dialog>

    <Dialog v-model:open="showKelasModal" :title="editingKelasId ? 'Edit Kelas / Rombel' : 'Tambah Kelas / Rombel Baru'">
        <form @submit.prevent="submitKelas" class="space-y-3 text-xs">
            <select v-model="kelasForm.jurusan_id" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800">
                <option v-for="j in jurusanList" :key="j.id" :value="j.id">{{ j.kode_jurusan }} — {{ j.nama_jurusan }}</option>
            </select>
            <input v-model="kelasForm.nama_kelas" placeholder="Nama Kelas / Rombel (cth: XI TKJ 3)" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <select v-model.number="kelasForm.tingkatan" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800">
                <option :value="10">Tingkat 10 (X)</option>
                <option :value="11">Tingkat 11 (XI)</option>
                <option :value="12">Tingkat 12 (XII)</option>
            </select>
            <div class="flex justify-end gap-2"><Button variant="secondary" @click="showKelasModal = false">Batal</Button><Button type="submit">Simpan Rombel</Button></div>
        </form>
    </Dialog>

    <Dialog v-model:open="showSiswaModal" :title="editingSiswaId ? 'Edit Data Siswa' : 'Tambah Siswa Baru'" max-width-class="max-w-2xl">
        <div v-if="!editingSiswaId" class="mb-4 inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 text-xs dark:border-slate-700 dark:bg-slate-800">
            <button
                type="button"
                @click="siswaModalTab = 'manual'"
                :class="siswaModalTab === 'manual' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
                class="h-8 rounded-lg px-3.5 font-semibold"
            >
                Input Manual
            </button>
            <button
                type="button"
                @click="siswaModalTab = 'import'"
                :class="siswaModalTab === 'import' ? 'bg-emerald-600 text-white' : 'text-slate-600 dark:text-slate-400'"
                class="inline-flex h-8 items-center gap-1.5 rounded-lg px-3.5 font-semibold"
            >
                <FileSpreadsheet class="h-3.5 w-3.5" />
                Import Excel (.xlsx)
            </button>
        </div>

        <form v-if="editingSiswaId || siswaModalTab === 'manual'" @submit.prevent="submitSiswa" class="space-y-3 text-xs">
            <input v-model="siswaForm.nisn" placeholder="NISN" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <input v-model="siswaForm.nama_lengkap" placeholder="Nama Lengkap" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <div class="grid grid-cols-2 gap-2">
                <select v-model="siswaForm.kelas_id" class="h-10 rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800">
                    <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama_kelas }}</option>
                </select>
                <select v-model="siswaForm.jenis_kelamin" class="h-10 rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800">
                    <option value="L">Laki-laki (L)</option>
                    <option value="P">Perempuan (P)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input v-model="siswaForm.tempat_lahir" placeholder="Tempat Lahir" class="h-10 rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
                <input v-model="siswaForm.tanggal_lahir" type="date" class="h-10 rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <input v-model="siswaForm.no_hp" placeholder="No. HP / WhatsApp Siswa (opsional)" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <div class="flex justify-end gap-2"><Button variant="secondary" @click="showSiswaModal = false">Batal</Button><Button type="submit">Simpan Siswa</Button></div>
        </form>

        <ExcelImportPanel
            v-else
            entity-label="Data Siswa"
            :template-url="route('admin.siswa.template')"
            :preview-url="route('admin.siswa.preview')"
            :import-url="route('admin.siswa.import')"
            @success="showSiswaModal = false"
            @cancel="showSiswaModal = false"
        />
    </Dialog>

    <Dialog v-model:open="showGuruModal" :title="editingGuruId ? 'Edit Data Guru' : 'Tambah Guru Baru'" max-width-class="max-w-2xl">
        <div v-if="!editingGuruId" class="mb-4 inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 text-xs dark:border-slate-700 dark:bg-slate-800">
            <button
                type="button"
                @click="guruModalTab = 'manual'"
                :class="guruModalTab === 'manual' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-400'"
                class="h-8 rounded-lg px-3.5 font-semibold"
            >
                Input Manual
            </button>
            <button
                type="button"
                @click="guruModalTab = 'import'"
                :class="guruModalTab === 'import' ? 'bg-emerald-600 text-white' : 'text-slate-600 dark:text-slate-400'"
                class="inline-flex h-8 items-center gap-1.5 rounded-lg px-3.5 font-semibold"
            >
                <FileSpreadsheet class="h-3.5 w-3.5" />
                Import Excel (.xlsx)
            </button>
        </div>

        <form v-if="editingGuruId || guruModalTab === 'manual'" @submit.prevent="submitGuru" class="space-y-3 text-xs">
            <input v-model="guruForm.nip" placeholder="NIP (opsional untuk honorer)" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <div class="grid grid-cols-3 gap-2">
                <input v-model="guruForm.gelar_depan" placeholder="Gelar Depan" class="h-10 rounded-xl border border-slate-200 px-2.5 dark:border-slate-700 dark:bg-slate-800" />
                <input v-model="guruForm.nama_lengkap" placeholder="Nama Lengkap" required class="h-10 rounded-xl border border-slate-200 px-2.5 dark:border-slate-700 dark:bg-slate-800" />
                <input v-model="guruForm.gelar_belakang" placeholder="Gelar Belakang" class="h-10 rounded-xl border border-slate-200 px-2.5 dark:border-slate-700 dark:bg-slate-800" />
            </div>
            <input v-model="guruForm.email" type="email" placeholder="Email Sekolah" required class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <input v-model="guruForm.no_hp_guru" placeholder="No. HP / WhatsApp" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-slate-700 dark:bg-slate-800" />
            <div class="flex justify-end gap-2"><Button variant="secondary" @click="showGuruModal = false">Batal</Button><Button type="submit">Simpan Guru</Button></div>
        </form>

        <ExcelImportPanel
            v-else
            entity-label="Data Guru"
            :template-url="route('admin.guru.template')"
            :preview-url="route('admin.guru.preview')"
            :import-url="route('admin.guru.import')"
            @success="showGuruModal = false"
            @cancel="showGuruModal = false"
        />
    </Dialog>

    <!-- KONFIRMASI ARSIP -->
    <Dialog v-model:open="archiveModal.open" title="Konfirmasi Tutup & Arsipkan Periode" max-width-class="max-w-md">
        <div class="space-y-3 text-xs">
            <p class="text-slate-600 dark:text-slate-400">
                Menutup <strong>{{ archiveModal.periode?.nama_periode }}</strong> akan mengunci data periode ini menjadi <strong>Read-Only</strong>.
            </p>
            <input v-model="archiveModal.keyword" placeholder="Ketik ARSIPKAN" class="h-10 w-full rounded-xl border border-slate-300 px-3 font-mono dark:border-slate-700 dark:bg-slate-800" />
            <div class="flex justify-end gap-2">
                <Button variant="secondary" @click="archiveModal.open = false">Batal</Button>
                <Button
                    variant="destructive"
                    :disabled="archiveModal.keyword.trim() !== 'ARSIPKAN'"
                    @click="router.post(route('admin.periode.archive', archiveModal.periode.id), {}, { onSuccess: () => (archiveModal.open = false) })"
                >
                    Ya, Arsipkan
                </Button>
            </div>
        </div>
    </Dialog>

    <!-- ALERT KONFIRMASI HAPUS -->
    <Dialog v-model:open="confirmState.open" :title="confirmState.title" max-width-class="max-w-md">
        <div class="space-y-4 text-xs">
            <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                <p>{{ confirmState.message }}</p>
            </div>
            <div class="flex justify-end gap-2">
                <Button variant="secondary" @click="confirmState.open = false">Batal</Button>
                <Button variant="destructive" @click="runConfirm">{{ confirmState.confirmLabel }}</Button>
            </div>
        </div>
    </Dialog>

    <!-- SONNER-STYLE TOASTS -->
    <div class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-2">
        <div
            v-for="t in toasts"
            :key="t.id"
            class="pointer-events-auto flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-3.5 text-slate-900 shadow-md dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100"
        >
            <CheckCircle2 v-if="t.type === 'success'" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
            <XCircle v-else class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
            <div class="min-w-0 flex-1">
                <p class="text-xs font-bold">{{ t.title }}</p>
                <p v-if="t.desc" class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ t.desc }}</p>
            </div>
        </div>
    </div>
</template>
