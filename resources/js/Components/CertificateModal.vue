<script setup lang="ts">
import { ref } from 'vue';
import { Download } from 'lucide-vue-next';
import Dialog from '@/Components/ui/Dialog.vue';
import Button from '@/Components/ui/Button.vue';

export interface CertificateAspect {
    nama: string;
    nilai: number;
    predikat: string;
}

export interface CertificateData {
    noUrut?: string;
    nomorSertifikat: string;
    namaSiswa: string;
    nisn: string;
    ttl: string;
    jurusan: string;
    periode: string;
    dudiNama: string;
    dudiAlamat: string;
    dudiPic: string;
    predikatKompetensi: string;
    nilaiKompetensi?: number;
    kepribadian?: CertificateAspect[];
    tanggalTerbit?: string;
    downloadUrl?: string;
}

interface Props {
    open: boolean;
    data: CertificateData;
}

defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const side = ref<'front' | 'back'>('front');
</script>

<template>
    <Dialog
        :open="open"
        title="Sertifikat PKL Resmi — SMKN 2 Sragen"
        description="Format 2 sisi (Depan: Piagam • Belakang: Transkrip Penilaian)"
        max-width-class="max-w-2xl"
        @update:open="emit('update:open', $event)"
    >
        <div class="space-y-4">
            <!-- Toggle Sisi Depan / Belakang -->
            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-900">
                <button
                    type="button"
                    @click="side = 'front'"
                    :class="
                        side === 'front'
                            ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                            : 'text-slate-600 dark:text-slate-400'
                    "
                    class="h-9 rounded-md px-3.5 text-xs font-semibold transition-colors"
                >
                    Halaman 1 (Depan)
                </button>
                <button
                    type="button"
                    @click="side = 'back'"
                    :class="
                        side === 'back'
                            ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-slate-100'
                            : 'text-slate-600 dark:text-slate-400'
                    "
                    class="h-9 rounded-md px-3.5 text-xs font-semibold transition-colors"
                >
                    Halaman 2 (Penilaian Belakang)
                </button>
            </div>

            <!-- HALAMAN 1: DEPAN -->
            <div
                v-if="side === 'front'"
                class="space-y-4 rounded-lg border-2 border-slate-800 bg-white p-5 text-slate-900 dark:border-slate-600"
            >
                <div class="flex items-center justify-between border-b border-slate-200 pb-2 text-[11px] font-bold">
                    <span class="font-mono text-slate-500">No_Urut : {{ data.noUrut ?? '001' }}</span>
                    <span class="uppercase tracking-wider text-slate-800">SMK NEGERI 2 SRAGEN</span>
                </div>

                <div class="space-y-0.5 text-center">
                    <p class="font-serif text-2xl font-bold italic text-slate-900">Sertifikat</p>
                    <h4 class="text-sm font-extrabold uppercase tracking-wide">PRAKTEK KERJA LAPANGAN (PKL)</h4>
                    <p class="text-[11px] italic text-slate-500">On The Job Training</p>
                    <p class="pt-1 font-mono text-xs font-semibold text-slate-700">
                        Nomor : {{ data.nomorSertifikat }}
                    </p>
                </div>

                <div class="space-y-1.5 text-xs">
                    <p class="text-center text-[11px] text-slate-600">
                        Diberikan kepada :: <span class="italic text-slate-400">Given to ::</span>
                    </p>
                    <div class="mx-auto max-w-md space-y-1 pt-1">
                        <div class="grid grid-cols-[155px_12px_1fr]">
                            <span class="font-semibold">Nama Siswa <span class="block text-[10px] font-normal italic text-slate-500">Student Name</span></span>
                            <span>:</span>
                            <span class="font-bold">{{ data.namaSiswa }}</span>
                        </div>
                        <div class="grid grid-cols-[155px_12px_1fr]">
                            <span class="font-semibold">NISN <span class="block text-[10px] font-normal italic text-slate-500">National Student Number</span></span>
                            <span>:</span>
                            <span class="font-mono font-bold">{{ data.nisn }}</span>
                        </div>
                        <div class="grid grid-cols-[155px_12px_1fr]">
                            <span class="font-semibold">Tempat / Tanggal Lahir <span class="block text-[10px] font-normal italic text-slate-500">Place and Date of Birth</span></span>
                            <span>:</span>
                            <span>{{ data.ttl }}</span>
                        </div>
                        <div class="grid grid-cols-[155px_12px_1fr]">
                            <span class="font-semibold">Program Keahlian <span class="block text-[10px] font-normal italic text-slate-500">Expertise Program</span></span>
                            <span>:</span>
                            <span class="font-semibold">{{ data.jurusan }}</span>
                        </div>
                        <div class="grid grid-cols-[155px_12px_1fr]">
                            <span class="font-semibold">Asal Sekolah <span class="block text-[10px] font-normal italic text-slate-500">School of Origin</span></span>
                            <span>:</span>
                            <span class="font-bold">SMK NEGERI 2 SRAGEN</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-1 pt-1 text-center text-xs">
                    <p>Telah menyelesaikan kegiatan Praktek Kerja Lapangan (PKL)</p>
                    <p>terhitung mulai <strong>{{ data.periode }}</strong> di Industri Dunia Kerja (IDUKA) :</p>
                    <p class="pt-1 text-sm font-extrabold uppercase text-slate-900">{{ data.dudiNama }}</p>
                    <p class="text-[11px] text-slate-600">{{ data.dudiAlamat }}</p>
                    <p class="pt-1 text-[11px] text-slate-600">
                        Atas Nama SMK Negeri 2 Sragen dan Industri Dunia Kerja (IDUKA) menerangkan yang bersangkutan :
                    </p>
                    <p class="pt-1 text-xs font-extrabold uppercase tracking-wide text-emerald-800">
                        {{ data.predikatKompetensi }}
                    </p>
                </div>

                <div class="grid grid-cols-3 items-end gap-3 border-t border-slate-200 pt-4 text-center text-[11px]">
                    <div class="space-y-8">
                        <p>Kepala Sekolah<br />SMK Negeri 2 Sragen</p>
                        <p class="border-t border-slate-400 pt-1 text-[10px] text-slate-600">NIP. .........................</p>
                    </div>
                    <div class="mx-auto flex h-20 w-16 items-center justify-center border border-slate-400 bg-slate-50 text-[10px] text-slate-400">
                        foto 3X4
                    </div>
                    <div class="space-y-8">
                        <p>{{ data.tanggalTerbit ?? 'Sragen, .................' }}<br />Pimpinan / Direktur / Manager</p>
                        <p class="font-bold">{{ data.dudiPic }}</p>
                    </div>
                </div>
            </div>

            <!-- HALAMAN 2: BELAKANG (PENILAIAN) -->
            <div
                v-else
                class="space-y-4 rounded-lg border-2 border-slate-800 bg-white p-5 text-slate-900 dark:border-slate-600"
            >
                <div class="flex items-center justify-between text-[11px] font-bold">
                    <span class="uppercase">SMK NEGERI 2 SRAGEN</span>
                    <span class="font-mono text-slate-500">No_Urut : {{ data.noUrut ?? '001' }}</span>
                </div>

                <div class="text-center">
                    <h4 class="text-sm font-extrabold uppercase">PENILAIAN PRAKTEK KERJA LAPANGAN (PKL)</h4>
                </div>

                <div class="space-y-0.5 text-xs">
                    <p>Nama Siswa : <strong>{{ data.namaSiswa }}</strong></p>
                    <p>NISN : <strong class="font-mono">{{ data.nisn }}</strong></p>
                    <p>Tempat / Tanggal Lahir : {{ data.ttl }}</p>
                </div>

                <table class="w-full border-collapse border border-slate-800 text-xs">
                    <thead>
                        <tr class="bg-slate-800 text-white">
                            <th class="border border-slate-700 px-2 py-1.5 text-center w-10">No</th>
                            <th class="border border-slate-700 px-2.5 py-1.5 text-left">Komponen</th>
                            <th class="border border-slate-700 px-2 py-1.5 text-center w-28">Nilai Pencapaian</th>
                            <th class="border border-slate-700 px-2 py-1.5 text-center w-28">Predikat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="bg-slate-200 font-bold">
                            <td class="border border-slate-800 px-2 py-1 text-center">A</td>
                            <td class="border border-slate-800 px-2.5 py-1" colspan="3">KEPRIBADIAN</td>
                        </tr>
                        <tr v-for="(item, idx) in (data.kepribadian ?? [])" :key="item.nama">
                            <td class="border border-slate-800 px-2 py-1 text-center">{{ idx + 1 }}</td>
                            <td class="border border-slate-800 px-2.5 py-1">{{ item.nama }}</td>
                            <td class="border border-slate-800 px-2 py-1 text-center font-mono">{{ item.nilai }}</td>
                            <td class="border border-slate-800 px-2 py-1 text-center font-bold">{{ item.predikat }}</td>
                        </tr>
                        <tr class="bg-slate-200 font-bold">
                            <td class="border border-slate-800 px-2 py-1 text-center">B</td>
                            <td class="border border-slate-800 px-2.5 py-1" colspan="3">Kompetensi</td>
                        </tr>
                        <tr>
                            <td class="border border-slate-800 px-2 py-1.5 text-center">1</td>
                            <td class="border border-slate-800 px-2.5 py-1.5 font-semibold">{{ data.jurusan }}</td>
                            <td class="border border-slate-800 px-2 py-1.5 text-center font-mono font-bold">
                                {{ data.nilaiKompetensi ?? '-' }}
                            </td>
                            <td class="border border-slate-800 px-2 py-1.5 text-center font-bold">
                                {{ data.predikatKompetensi }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="text-[10px] leading-relaxed text-slate-600">
                    <p class="font-bold text-slate-800">Ketentuan Predikat dan Nilai Pencapaian :</p>
                    <p>A. Predikat Kepribadian (A: 90 - 100; B: 80 - 89; C: 70 - 79)</p>
                    <p>B. Predikat Kompetensi (Cukup Kompeten: 61 - 74; Kompeten: 75 - 90; Sangat Kompeten: 91 - 100)</p>
                </div>

                <div class="pt-2 text-right text-xs">
                    <p>Pimpinan / Direktur / Manager</p>
                    <p class="font-bold">{{ data.dudiNama }}</p>
                    <p class="mt-10 font-bold">{{ data.dudiPic }}</p>
                </div>
            </div>
        </div>

        <template #footer>
            <Button variant="secondary" @click="emit('update:open', false)">Tutup</Button>
            <a v-if="data.downloadUrl" :href="data.downloadUrl" target="_blank" rel="noopener">
                <Button variant="primary">
                    <Download class="h-4 w-4" />
                    Unduh PDF Resmi
                </Button>
            </a>
        </template>
    </Dialog>
</template>
