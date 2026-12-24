<script setup>
import { computed } from 'vue';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import { useLmsStore } from '@/Stores/lmsStateStore';

const emit = defineEmits(['selectTab']);

const {
    academicYears,
    selectedAcademicYearId,
    selectedAcademicYearLabel,
    selectedAcademicYear,
    activeAcademicYear,
    isSelectedYearArchive,
    usersList,
    departmentsList,
    rombelList,
    mapelList,
    teachersList,
    teachingAssignments,
    plottingWaliList,
    jadwalList,
    setSelectedActiveAcademicYear,
} = useLmsStore();

const selectedRombels = computed(() => {
    return rombelList.value.filter((rombel) => rombel.academicYearId === selectedAcademicYearId.value);
});

const selectedTeachingAssignments = computed(() => {
    return teachingAssignments.value.filter((item) => item.academicYearId === selectedAcademicYearId.value);
});

const selectedPlottingWali = computed(() => {
    return plottingWaliList.value.filter((item) => item.academicYearId === selectedAcademicYearId.value);
});

const selectedJadwal = computed(() => {
    return jadwalList.value.filter((item) => item.academicYearId === selectedAcademicYearId.value);
});

const hasAnyYear = computed(() => academicYears.value.length > 0);
const hasActiveYear = computed(() => Boolean(activeAcademicYear.value));
const departmentCount = computed(() => departmentsList.value.length);
const teacherCount = computed(() => teachersList.value.length);
const mapelCount = computed(() => mapelList.value.length);
const rombelCount = computed(() => selectedRombels.value.length);
const plottingGuruCount = computed(() => selectedTeachingAssignments.value.length);
const jadwalCount = computed(() => selectedJadwal.value.length);
const plottedWaliCount = computed(() => {
    return selectedPlottingWali.value.filter((item) => item.status === 'Terplot').length;
});
const siswaCount = computed(() => usersList.value.filter((user) => user.role === 'siswa').length);

const steps = computed(() => {
    const yearReady = hasAnyYear.value && hasActiveYear.value;

    return [
        {
            id: 'tahunajaran',
            tab: 'tahunajaran',
            label: 'Tahun Ajaran',
            description: 'Tetapkan tahun ajaran & semester aktif.',
            icon: 'clock',
            done: yearReady,
            countLabel: hasAnyYear.value
                ? `${academicYears.value.length} tahun ajaran${hasActiveYear.value ? '' : ' · belum ada yang aktif'}`
                : 'Belum ada tahun ajaran',
            blockedReason: null,
        },
        {
            id: 'jurusan',
            tab: 'jurusan',
            label: 'Program Keahlian',
            description: 'Dibutuhkan saat membuat rombel.',
            icon: 'folder',
            done: departmentCount.value > 0,
            countLabel: `${departmentCount.value} program keahlian`,
            blockedReason: !yearReady ? 'Buat dan aktifkan tahun ajaran terlebih dahulu.' : null,
        },
        {
            id: 'pengguna',
            tab: 'pengguna',
            label: 'Guru & Akun',
            description: 'Akun guru, wali, siswa, dan kepsek.',
            icon: 'user',
            done: teacherCount.value > 0,
            countLabel: `${teacherCount.value} guru/wali · ${siswaCount.value} siswa`,
            blockedReason: !yearReady ? 'Buat dan aktifkan tahun ajaran terlebih dahulu.' : null,
        },
        {
            id: 'matapelajaran',
            tab: 'matapelajaran',
            label: 'Mata Pelajaran',
            description: 'Mapel, KKM, dan jam per minggu.',
            icon: 'task',
            done: mapelCount.value > 0,
            countLabel: `${mapelCount.value} mata pelajaran`,
            blockedReason: !yearReady
                ? 'Buat dan aktifkan tahun ajaran terlebih dahulu.'
                : departmentCount.value === 0
                  ? 'Buat program keahlian terlebih dahulu.'
                  : null,
        },
        {
            id: 'rombel',
            tab: 'rombel',
            label: 'Rombel / Kelas',
            description: 'Kelas pada tahun ajaran terpilih.',
            icon: 'book',
            done: rombelCount.value > 0,
            countLabel: `${rombelCount.value} rombel`,
            blockedReason: !yearReady
                ? 'Buat dan aktifkan tahun ajaran terlebih dahulu.'
                : departmentCount.value === 0
                  ? 'Buat program keahlian terlebih dahulu.'
                  : null,
        },
        {
            id: 'plottingguru',
            tab: 'plottingguru',
            label: 'Penugasan Guru & Mata Pelajaran',
            description: 'Hubungkan guru dengan mata pelajaran dan rombel sebelum menyusun jadwal.',
            icon: 'user',
            done: plottingGuruCount.value > 0,
            countLabel: `${plottingGuruCount.value} penugasan`,
            blockedReason: rombelCount.value === 0
                ? 'Buat rombel terlebih dahulu.'
                : teacherCount.value === 0
                  ? 'Tambah akun guru terlebih dahulu.'
                  : mapelCount.value === 0
                    ? 'Buat mata pelajaran terlebih dahulu.'
                    : null,
        },
        {
            id: 'walikelas',
            tab: 'walikelas',
            label: 'Wali Kelas',
            description: 'Tetapkan wali untuk tiap rombel.',
            icon: 'shield',
            done: plottedWaliCount.value > 0,
            countLabel: `${plottedWaliCount.value} dari ${rombelCount.value} rombel memiliki wali kelas`,
            blockedReason: rombelCount.value === 0
                ? 'Buat rombel terlebih dahulu.'
                : teacherCount.value === 0
                  ? 'Tambah akun guru terlebih dahulu.'
                  : null,
        },
        {
            id: 'jadwalpelajaran',
            tab: 'jadwalpelajaran',
            label: 'Jadwal Pelajaran',
            description: 'Atur hari, jam, dan ruang untuk penugasan yang tersedia.',
            icon: 'calendar',
            done: jadwalCount.value > 0,
            countLabel: `${jadwalCount.value} sesi jadwal`,
            blockedReason: plottingGuruCount.value === 0
                ? 'Buat penugasan guru dan mata pelajaran terlebih dahulu.'
                : null,
        },
    ];
});

const doneCount = computed(() => steps.value.filter((step) => step.done).length);

const nextStepId = computed(() => {
    const next = steps.value.find((step) => !step.done && !step.blockedReason);
    return next?.id ?? null;
});

const openStep = (step) => {
    if (step.blockedReason) {
        return;
    }

    emit('selectTab', step.tab);
};
</script>

<template>
    <div class="bg-white rounded-[26px] p-4 sm:p-5 border border-[#ECEAE4] soft-shadow space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-charcoal"></span>
                    <h3 class="text-sm font-black text-charcoal uppercase tracking-wider">Alur Persiapan Sekolah</h3>
                </div>
                <p class="text-xs text-subtext mt-1">
                    Ikuti urutan ini agar data sekolah, penugasan, dan jadwal saling terhubung.
                    Data ditampilkan untuk
                    <strong class="text-charcoal">{{ selectedAcademicYearLabel }}</strong>.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="px-3 py-1.5 rounded-full bg-canvas border border-[#ECEAE4] text-[11px] font-extrabold text-charcoal">
                    {{ doneCount }} / {{ steps.length }} tahap selesai
                </span>
                <button
                    v-if="isSelectedYearArchive && activeAcademicYear"
                    type="button"
                    class="px-3 py-1.5 rounded-full bg-charcoal text-white text-[11px] font-bold hover:bg-black transition-colors cursor-pointer whitespace-nowrap"
                    @click="setSelectedActiveAcademicYear"
                >
                    Ke Tahun Ajaran Aktif
                </button>
            </div>
        </div>

        <div
            v-if="isSelectedYearArchive"
            class="rounded-2xl bg-amberpastel-light/70 border border-amberpastel/40 px-3.5 py-2.5 text-[11px] font-bold text-amberpastel-dark"
        >
            Kamu sedang melihat tahun ajaran arsip ({{ selectedAcademicYear?.tahun }} {{ selectedAcademicYear?.semester }}).
            Data yang tampil mengikuti tahun ajaran ini.
        </div>

        <div class="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-4">
            <button
                v-for="(step, index) in steps"
                :key="step.id"
                type="button"
                :disabled="Boolean(step.blockedReason)"
                class="text-left rounded-2xl border p-3 transition-all"
                :class="[
                    step.done
                        ? 'bg-[#F3F8F3] border-[#D8EBD8] cursor-pointer hover:border-sage-dark/50'
                        : step.blockedReason
                          ? 'bg-canvas/50 border-[#ECEAE4] opacity-70 cursor-not-allowed'
                          : step.id === nextStepId
                            ? 'bg-white border-charcoal/50 shadow-xs ring-1 ring-charcoal/10 cursor-pointer hover:border-charcoal'
                            : 'bg-white border-[#ECEAE4] cursor-pointer hover:border-charcoal/40',
                ]"
                @click="openStep(step)"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2 min-w-0">
                        <span
                            class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-black shrink-0"
                            :class="[
                                step.done
                                    ? 'bg-sage-dark text-white'
                                    : step.blockedReason
                                      ? 'bg-muted text-subtext'
                                      : 'bg-charcoal text-white',
                            ]"
                        >
                            <LmsIcon v-if="step.done" name="check" className="w-3.5 h-3.5" />
                            <template v-else>{{ index + 1 }}</template>
                        </span>
                        <div class="min-w-0">
                            <div class="text-[11px] font-extrabold text-charcoal leading-tight">{{ step.label }}</div>
                            <div class="text-[10px] text-subtext mt-0.5">{{ step.countLabel }}</div>
                        </div>
                    </div>
                    <LmsIcon
                        :name="step.done ? 'check' : step.blockedReason ? 'lock' : 'chevronRight'"
                        className="w-3.5 h-3.5 shrink-0 mt-0.5"
                        :class="step.done ? 'text-sage-dark' : step.blockedReason ? 'text-subtext' : 'text-charcoal/60'"
                    />
                </div>
                <p
                    class="text-[10px] leading-snug mt-2"
                    :class="step.blockedReason ? 'text-amberpastel-dark font-bold' : 'text-subtext'"
                >
                    {{ step.blockedReason || step.description }}
                </p>
                <span
                    v-if="step.id === nextStepId"
                    class="inline-flex mt-2 px-2 py-0.5 rounded-full bg-charcoal text-white text-[9px] font-black uppercase tracking-wider"
                >
                    Berikutnya
                </span>
            </button>
        </div>
    </div>
</template>
