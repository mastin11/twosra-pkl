<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Award, Lock, LogIn, LogOut, MapPin, PlusCircle } from 'lucide-vue-next';
import { useUrlParam } from '@/composables/useUrlParam';
import SiswaMobileLayout from '@/Layouts/SiswaMobileLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ImageCompressor from '@/Components/ImageCompressor.vue';
import CertificateModal, { type CertificateData } from '@/Components/CertificateModal.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';

const props = defineProps<{
    siswa: any;
    ploting: any;
    isAlumni: boolean;
    todayPresensi: any;
    presensiHistory: any[];
    summary: { H: number; T?: number; P?: number; TP?: number; TAM: number; TAP: number; IS: number; A: number };
    jurnals: any[];
    perizinan: any[];
}>();

const activeTab = useUrlParam<'home' | 'presensi' | 'jurnal' | 'profil'>('tab', 'home', ['home', 'presensi', 'jurnal', 'profil']);
const showJurnalModal = ref(false);
const showIzinModal = ref(false);
const showCertModal = ref(false);
const showEarlyCheckoutModal = ref(false);
const earlyReason = ref('');

const gps = ref<{ lat: number | null; lng: number | null; distance: number | null; error: string | null }>({
    lat: null,
    lng: null,
    distance: null,
    error: null,
});

const haversine = (lat1: number, lon1: number, lat2: number, lon2: number) => {
    const R = 6371000;
    const dLat = ((lat2 - lat1) * Math.PI) / 180;
    const dLon = ((lon2 - lon1) * Math.PI) / 180;
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos((lat1 * Math.PI) / 180) * Math.cos((lat2 * Math.PI) / 180) * Math.sin(dLon / 2) ** 2;
    return Math.round(R * 2 * Math.asin(Math.sqrt(a)));
};

const refreshGps = () => {
    if (!navigator.geolocation || !props.ploting?.dudi) {
        gps.value.error = 'GPS tidak tersedia di perangkat ini.';
        return;
    }
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            gps.value.lat = pos.coords.latitude;
            gps.value.lng = pos.coords.longitude;
            gps.value.distance = haversine(
                pos.coords.latitude,
                pos.coords.longitude,
                Number(props.ploting.dudi.latitude),
                Number(props.ploting.dudi.longitude),
            );
            gps.value.error = null;
        },
        () => {
            gps.value.error = 'Izin lokasi ditolak atau sinyal GPS lemah.';
        },
        { enableHighAccuracy: true, timeout: 10000 },
    );
};

onMounted(() => {
    if (!props.isAlumni) refreshGps();
});

const inRadius = computed(() => {
    if (gps.value.distance === null || !props.ploting?.dudi) return false;
    return gps.value.distance <= Number(props.ploting.dudi.radius_meter);
});

const isPastJamPulang = computed(() => {
    const jamPulang = String(props.ploting?.dudi?.jam_pulang ?? '17:00:00');
    const nowWib = new Date().toLocaleTimeString('en-GB', { timeZone: 'Asia/Jakarta', hour12: false });
    return nowWib >= jamPulang;
});

const checkIn = () => {
    if (gps.value.lat === null || gps.value.lng === null) return;
    router.post(route('siswa.presensi.masuk'), { latitude: gps.value.lat, longitude: gps.value.lng });
};

const checkOut = () => {
    if (gps.value.lat === null || gps.value.lng === null) return;
    if (props.todayPresensi?.jam_masuk && !isPastJamPulang.value) {
        showEarlyCheckoutModal.value = true;
        return;
    }
    router.post(route('siswa.presensi.pulang'), { latitude: gps.value.lat, longitude: gps.value.lng });
};

const submitEarlyCheckout = () => {
    if (gps.value.lat === null || gps.value.lng === null || !earlyReason.value.trim()) return;
    router.post(
        route('siswa.presensi.pulang'),
        { latitude: gps.value.lat, longitude: gps.value.lng, alasan: earlyReason.value.trim() },
        {
            onSuccess: () => {
                showEarlyCheckoutModal.value = false;
                earlyReason.value = '';
            },
        },
    );
};

const formatDateWib = (val?: string | null) => {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};

const formatTimeWib = (val?: string | null) => {
    if (!val) return '';
    return new Date(val).toLocaleTimeString('en-GB', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
};

const todayIso = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
const yesterdayIso = new Date(Date.now() - 86400000).toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });

const jurnalForm = useForm<{
    tanggal: string;
    judul_kegiatan: string;
    deskripsi: string;
    foto: File | null;
}>({
    tanggal: todayIso,
    judul_kegiatan: '',
    deskripsi: '',
    foto: null,
});

const submitJurnal = () => {
    jurnalForm.post(route('siswa.jurnal.store'), {
        forceFormData: true,
        onSuccess: () => {
            showJurnalModal.value = false;
            jurnalForm.reset('judul_kegiatan', 'deskripsi', 'foto');
        },
    });
};

const izinForm = useForm<{
    jenis_izin: 'I' | 'S';
    tanggal_mulai: string;
    tanggal_selesai: string;
    keterangan: string;
    berkas: File | null;
}>({
    jenis_izin: 'S',
    tanggal_mulai: todayIso,
    tanggal_selesai: todayIso,
    keterangan: '',
    berkas: null,
});

const submitIzin = () => {
    izinForm.post(route('siswa.izin.store'), {
        forceFormData: true,
        onSuccess: () => {
            showIzinModal.value = false;
            izinForm.reset('keterangan', 'berkas');
        },
    });
};

const certData = computed<CertificateData>(() => {
    const p = props.ploting;
    const nilaiList = p?.nilai_pkl ?? [];
    const kepribadian = nilaiList
        .filter((n: any) => n.aspek_nilai?.kategori === 'non_teknis')
        .map((n: any) => ({
            nama: n.aspek_nilai?.nama_aspek,
            nilai: Number(n.nilai_angka),
            predikat: Number(n.nilai_angka) >= 90 ? 'A' : Number(n.nilai_angka) >= 80 ? 'B' : 'C',
        }));

    return {
        nomorSertifikat: p?.sertifikat_pkl?.nomor_sertifikat ?? 'Belum Diterbitkan',
        namaSiswa: props.siswa.nama_lengkap,
        nisn: props.siswa.nisn,
        ttl: `${props.siswa.tempat_lahir ?? 'Sragen'}, ${props.siswa.tanggal_lahir ?? '-'}`,
        jurusan: props.siswa.kelas?.jurusan?.nama_jurusan ?? '-',
        periode: p?.periode?.nama_periode ?? '-',
        dudiNama: p?.dudi?.nama_perusahaan ?? '-',
        dudiAlamat: p?.dudi?.alamat ?? '-',
        dudiPic: p?.dudi?.nama_pic ?? '-',
        predikatKompetensi: p?.rekap_nilai_akhir?.predikat ?? 'Belum Dinilai',
        nilaiKompetensi: p?.rekap_nilai_akhir?.nilai_rata_rata,
        kepribadian,
        downloadUrl: p?.sertifikat_pkl ? route('sertifikat.pdf', p.id) : undefined,
    };
});
</script>

<template>
    <Head title="Dashboard Siswa" />

    <SiswaMobileLayout
        v-model:activeTab="activeTab"
        :kelas="siswa.kelas?.nama_kelas"
        :dudi-nama="ploting?.dudi?.nama_perusahaan"
        :is-alumni="isAlumni"
    >
        <div
            v-if="$page.props.flash?.success"
            class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $page.props.flash.success }}
        </div>
        <div
            v-if="$page.props.errors?.gps"
            class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300"
        >
            {{ $page.props.errors.gps }}
        </div>

        <!-- TAB HOME -->
        <template v-if="activeTab === 'home' && !isAlumni">
            <Card class="space-y-3 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Presensi Hari Ini</span>
                    <span class="font-mono text-xs font-semibold text-slate-700 dark:text-slate-300">{{ todayIso }}</span>
                </div>

                <!-- GPS Geofencing Box -->
                <div
                    :class="
                        inRadius
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200'
                            : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-200'
                    "
                    class="flex items-center justify-between gap-2 rounded-lg border p-3"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <MapPin class="h-4 w-4 shrink-0" />
                        <div class="text-xs">
                            <p class="font-bold">
                                <span v-if="gps.error">{{ gps.error }}</span>
                                <span v-else-if="gps.distance === null">Mencari titik GPS...</span>
                                <span v-else-if="inRadius">Dalam Radius ({{ gps.distance }}m)</span>
                                <span v-else>Di Luar Radius ({{ gps.distance }}m)</span>
                            </p>
                            <p class="text-[11px] opacity-80">
                                Batas DUDI: {{ ploting?.dudi?.radius_meter ?? 100 }}m • Toleransi {{ ploting?.dudi?.toleransi_menit ?? 15 }} menit
                            </p>
                        </div>
                    </div>
                    <Button variant="secondary" size="sm" @click="refreshGps">Cek GPS</Button>
                </div>

                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-slate-500">Jam Masuk</p>
                        <p class="mt-0.5 font-mono text-sm font-bold">
                            {{ todayPresensi?.jam_masuk ?? 'Belum Absen' }}
                        </p>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-slate-500">Jam Pulang</p>
                        <p class="mt-0.5 font-mono text-sm font-bold">
                            {{ todayPresensi?.jam_pulang ?? `Buka ${ploting?.dudi?.jam_pulang ?? '17:00'}` }}
                        </p>
                    </div>
                </div>

                <div v-if="todayPresensi?.status === 'MENUNGGU_APPROVAL'" class="rounded-lg bg-slate-100 p-3 text-center text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    Menunggu Approval Izin (Tidak Dihitung Alpa)
                </div>
                <div v-else-if="todayPresensi?.jam_pulang" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-center text-xs font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                    Presensi Hari Ini Lengkap (<StatusBadge :status="todayPresensi.status" />)
                </div>
                <Button
                    v-else-if="!todayPresensi?.jam_masuk && !isPastJamPulang"
                    variant="primary"
                    size="lg"
                    class="h-12 w-full"
                    :disabled="!inRadius"
                    @click="checkIn"
                >
                    <LogIn class="h-4 w-4" />
                    Kirim Presensi Masuk
                </Button>
                <Button
                    v-else
                    variant="primary"
                    size="lg"
                    class="h-12 w-full"
                    :disabled="!inRadius"
                    @click="checkOut"
                >
                    <LogOut class="h-4 w-4" />
                    {{ !todayPresensi?.jam_masuk ? 'Kirim Presensi Pulang (TAM)' : !isPastJamPulang ? 'Pulang Lebih Cepat' : 'Kirim Presensi Pulang' }}
                </Button>
            </Card>

            <!-- Jurnal & Izin Quick Actions -->
            <Card class="space-y-3 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Jurnal Harian</span>
                    <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Auto-Approved</span>
                </div>
                <Button variant="outline" class="h-11 w-full" @click="showJurnalModal = true">
                    <PlusCircle class="h-4 w-4" />
                    Isi Jurnal Harian Sekarang
                </Button>
            </Card>

            <Card class="flex items-center justify-between gap-3 p-3.5">
                <div>
                    <p class="text-xs font-bold">Tidak bisa hadir?</p>
                    <p class="text-[11px] text-slate-500">Ajukan izin/sakit rentang tanggal (Dual-Approval)</p>
                </div>
                <Button variant="secondary" size="sm" @click="showIzinModal = true">Ajukan Izin</Button>
            </Card>

            <Card class="p-3.5">
                <p class="mb-2.5 text-xs font-bold uppercase tracking-wider text-slate-500">Rekap Kehadiran</p>
                <div class="grid grid-cols-5 gap-1.5 text-center text-xs">
                    <div class="rounded bg-slate-50 p-2 dark:bg-slate-900">
                        <span class="block text-[11px] text-slate-500">Hadir</span>
                        <strong class="text-base text-emerald-700 dark:text-emerald-400">{{ summary.H }}</strong>
                    </div>
                    <div class="rounded bg-slate-50 p-2 dark:bg-slate-900">
                        <span class="block text-[11px] text-slate-500">Telat</span>
                        <strong class="text-base text-amber-700 dark:text-amber-400">{{ summary.T ?? 0 }}</strong>
                    </div>
                    <div class="rounded bg-slate-50 p-2 dark:bg-slate-900">
                        <span class="block text-[11px] text-slate-500">TAM</span>
                        <strong class="text-base text-amber-700 dark:text-amber-400">{{ summary.TAM }}</strong>
                    </div>
                    <div class="rounded bg-slate-50 p-2 dark:bg-slate-900">
                        <span class="block text-[11px] text-slate-500">TAP</span>
                        <strong class="text-base text-amber-700 dark:text-amber-400">{{ summary.TAP }}</strong>
                    </div>
                    <div class="rounded bg-slate-50 p-2 dark:bg-slate-900">
                        <span class="block text-[11px] text-slate-500">I/S</span>
                        <strong class="text-base text-sky-700 dark:text-sky-400">{{ summary.IS }}</strong>
                    </div>
                </div>
            </Card>
        </template>

        <!-- TAB PRESENSI -->
        <template v-else-if="activeTab === 'presensi' && !isAlumni">
            <Card class="divide-y divide-slate-100 dark:divide-slate-800">
                <div
                    v-for="row in presensiHistory"
                    :key="row.id"
                    class="flex items-center justify-between gap-2 p-3.5"
                >
                    <div>
                        <p class="text-xs font-bold">{{ formatDateWib(row.tanggal) }}</p>
                        <p class="text-[11px] text-slate-500">
                            Masuk: {{ row.jam_masuk ?? '-' }} • Pulang: {{ row.jam_pulang ?? '-' }}
                        </p>
                    </div>
                    <StatusBadge :status="row.status" />
                </div>
                <p v-if="presensiHistory.length === 0" class="p-4 text-center text-xs text-slate-500">
                    Belum ada riwayat presensi.
                </p>
            </Card>
        </template>

        <!-- TAB JURNAL -->
        <template v-else-if="activeTab === 'jurnal' && !isAlumni">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold">Jurnal Harian Saya</h3>
                    <p class="text-xs text-slate-500">Batas isi H+1 pukul 23:59 WIB</p>
                </div>
                <Button size="sm" @click="showJurnalModal = true">Isi Jurnal</Button>
            </div>
            <div class="space-y-3">
                <Card v-for="j in jurnals" :key="j.id" class="space-y-2 p-3.5">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>{{ formatDateWib(j.tanggal) }}<template v-if="j.waktu_kirim"> • {{ formatTimeWib(j.waktu_kirim) }}</template></span>
                        <span class="rounded bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">Auto-Approved</span>
                    </div>
                    <h4 class="text-sm font-bold leading-snug">{{ j.judul_kegiatan }}</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400">{{ j.deskripsi }}</p>
                </Card>
                <Card v-if="jurnals.length === 0" class="p-4 text-center text-xs text-slate-500">
                    Belum ada catatan jurnal.
                </Card>
            </div>
        </template>

        <!-- TAB PROFIL OR ALUMNI -->
        <template v-else>
            <Card v-if="isAlumni" class="space-y-2 bg-slate-900 p-4 text-white">
                <div class="flex items-center justify-between text-xs">
                    <span class="rounded bg-emerald-500/20 px-2 py-0.5 font-semibold text-emerald-300">Periode Diarsipkan</span>
                    <Lock class="h-4 w-4 text-slate-400" />
                </div>
                <p class="text-sm font-bold">Mode Alumni (Read-Only)</p>
                <p class="text-xs text-slate-300">Menu presensi & jurnal dikunci. Anda tetap dapat melihat riwayat dan sertifikat resmi.</p>
            </Card>

            <Card class="space-y-2 p-4 text-xs">
                <h3 class="text-sm font-bold">Informasi Peserta PKL</h3>
                <div class="flex justify-between border-b border-slate-100 py-1.5 dark:border-slate-800">
                    <span class="text-slate-500">NISN</span>
                    <span class="font-mono font-semibold">{{ siswa.nisn }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 py-1.5 dark:border-slate-800">
                    <span class="text-slate-500">Kelas</span>
                    <span class="font-semibold">{{ siswa.kelas?.nama_kelas }}</span>
                </div>
                <div class="flex justify-between border-b border-slate-100 py-1.5 dark:border-slate-800">
                    <span class="text-slate-500">DUDI</span>
                    <span class="font-semibold">{{ ploting?.dudi?.nama_perusahaan ?? '-' }}</span>
                </div>
                <div class="flex justify-between py-1.5">
                    <span class="text-slate-500">Guru Pembimbing</span>
                    <span class="font-semibold">{{ ploting?.guru?.nama_lengkap ?? '-' }}</span>
                </div>
            </Card>

            <Button variant="primary" size="lg" class="w-full" @click="showCertModal = true">
                <Award class="h-4 w-4" />
                Pratinjau Sertifikat PKL
            </Button>
        </template>

        <!-- Modal Konfirmasi Pulang Lebih Cepat -->
        <Dialog v-model:open="showEarlyCheckoutModal" title="Konfirmasi Pulang Lebih Cepat" max-width-class="max-w-md">
            <form @submit.prevent="submitEarlyCheckout" class="space-y-3.5 text-xs">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    Belum memasuki jam pulang ({{ ploting?.dudi?.jam_pulang }} WIB). Presensi Anda akan tercatat sebagai
                    <strong>{{ todayPresensi?.status === 'T' ? 'TP (Terlambat & Pulang Cepat)' : 'P (Pulang Cepat)' }}</strong>.
                </div>
                <div>
                    <label class="mb-1 block font-semibold">Alasan Singkat Pulang Lebih Cepat</label>
                    <input
                        v-model="earlyReason"
                        type="text"
                        required
                        maxlength="200"
                        placeholder="Contoh: Sakit / Izin keperluan keluarga / Urusan sekolah"
                        class="h-10 w-full rounded-xl border border-slate-200 px-3 text-xs dark:border-slate-700 dark:bg-slate-800"
                    />
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <Button type="button" variant="secondary" @click="showEarlyCheckoutModal = false">Batal</Button>
                    <Button type="submit" :disabled="!earlyReason.trim()">Ya, Kirim Pulang Cepat</Button>
                </div>
            </form>
        </Dialog>

        <!-- Modal Jurnal -->
        <Dialog v-model:open="showJurnalModal" title="Isi Jurnal Harian PKL" description="Auto-Approved • Foto maks. 200 KB">
            <form @submit.prevent="submitJurnal" class="space-y-3.5">
                <div>
                    <label class="mb-1 block text-xs font-semibold">Tanggal Kegiatan (Maks. H+1)</label>
                    <input
                        v-model="jurnalForm.tanggal"
                        type="date"
                        :min="yesterdayIso"
                        :max="todayIso"
                        required
                        class="h-11 w-full rounded-lg border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-900"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold">Judul Kegiatan</label>
                    <input
                        v-model="jurnalForm.judul_kegiatan"
                        type="text"
                        required
                        placeholder="Contoh: Konfigurasi VLAN & Trunking"
                        class="h-11 w-full rounded-lg border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-900"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold">Rincian Pekerjaan</label>
                    <textarea
                        v-model="jurnalForm.deskripsi"
                        rows="3"
                        required
                        class="w-full rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700 dark:bg-slate-900"
                    />
                </div>
                <ImageCompressor @compressed="jurnalForm.foto = $event" />
                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="secondary" @click="showJurnalModal = false">Batal</Button>
                    <Button type="submit" :disabled="jurnalForm.processing || !jurnalForm.foto">Kirim Jurnal</Button>
                </div>
            </form>
        </Dialog>

        <!-- Modal Izin -->
        <Dialog v-model:open="showIzinModal" title="Pengajuan Izin / Sakit" description="Memerlukan Dual-Approval (DUDI & Guru)">
            <form @submit.prevent="submitIzin" class="space-y-3.5">
                <div>
                    <label class="mb-1 block text-xs font-semibold">Jenis</label>
                    <select v-model="izinForm.jenis_izin" class="h-11 w-full rounded-lg border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-900">
                        <option value="S">S — Sakit</option>
                        <option value="I">I — Izin</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tanggal Mulai</label>
                        <input v-model="izinForm.tanggal_mulai" type="date" required class="h-11 w-full rounded-lg border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-900" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tanggal Selesai</label>
                        <input v-model="izinForm.tanggal_selesai" type="date" required class="h-11 w-full rounded-lg border border-slate-200 px-3 text-sm dark:border-slate-700 dark:bg-slate-900" />
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold">Keterangan</label>
                    <textarea v-model="izinForm.keterangan" rows="2" required class="w-full rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-700 dark:bg-slate-900" />
                </div>
                <ImageCompressor label="Foto Surat Dokter / Orang Tua (Maks. 200 KB)" @compressed="izinForm.berkas = $event" />
                <div class="flex justify-end gap-2 pt-2">
                    <Button variant="secondary" @click="showIzinModal = false">Batal</Button>
                    <Button type="submit" :disabled="izinForm.processing || !izinForm.berkas">Kirim Pengajuan</Button>
                </div>
            </form>
        </Dialog>

        <CertificateModal v-model:open="showCertModal" :data="certData" />
    </SiswaMobileLayout>
</template>
