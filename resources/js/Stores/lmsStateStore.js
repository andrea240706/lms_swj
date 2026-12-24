import { computed, reactive, ref } from 'vue';
import {
    initialSystemSettings,
    initialUsersList,
    masterJurusan,
    masterMapel,
    masterRombel,
    masterTahunAjaran,
    masterGuruList,
    masterRuanganList,
    initialPlottingWali,
    initialPlottingGuruMapel,
    initialJadwalMingguan,
} from '@/Components/Lms/Roles/Admin/adminData';
import { daftarSiswaPerwalian, rombelInfo } from '@/Components/Lms/Roles/WaliKelas/waliKelasData';
import { kepsekOverviewData, kbmTingkatData, teacherSupervisionList } from '@/Components/Lms/Roles/Kepsek/kepsekData';
import { applyLmsData } from '@/Stores/lmsDataMapper';

/**
 * LMS CENTRALIZED REACTIVE STATE STORE
 * Menghubungkan seluruh 5 peran (Admin, Guru, Siswa, Wali Kelas, Kepsek)
 * secara realtime, dua arah, dan berkesinambungan.
 */

// 1. PENGATURAN SISTEM & MAINTENANCE MODE (Admin -> Seluruh Role)
const systemSettings = reactive({ ...initialSystemSettings });

const toggleMaintenanceMode = (override = null) => {
    if (override !== null) {
        systemSettings.maintenanceMode = override;
    } else {
        systemSettings.maintenanceMode = !systemSettings.maintenanceMode;
    }
    return systemSettings.maintenanceMode;
};

// 2. DATA MASTER AKADEMIK (Admin -> Guru, Siswa, Wali, Kepsek)
const academicYears = ref([...masterTahunAjaran]);
const selectedAcademicYearId = ref(null);

const selectedAcademicYear = computed(() => {
    return academicYears.value.find((year) => year.id === selectedAcademicYearId.value) || null;
});

const selectedAcademicYearLabel = computed(() => {
    if (!selectedAcademicYear.value) {
        return 'Belum ada tahun ajaran';
    }

    return `${selectedAcademicYear.value.tahun} • ${selectedAcademicYear.value.semester}`;
});

const activeAcademicYear = computed(() => {
    return academicYears.value.find((year) => year.status === 'Aktif') || null;
});

const isSelectedYearArchive = computed(() => {
    return Boolean(selectedAcademicYear.value && selectedAcademicYear.value.status !== 'Aktif');
});

const setSelectedAcademicYear = (id) => {
    if (id === null || id === undefined || id === '') {
        selectedAcademicYearId.value = activeAcademicYear.value?.id ?? academicYears.value[0]?.id ?? null;
        return;
    }

    if (academicYears.value.some((year) => year.id === id)) {
        selectedAcademicYearId.value = id;
    }
};

const setSelectedActiveAcademicYear = () => {
    if (activeAcademicYear.value) {
        selectedAcademicYearId.value = activeAcademicYear.value.id;
    }
};

const usersList = ref([...initialUsersList]);
const departmentsList = ref([...masterJurusan]);
const rombelList = ref([...masterRombel]);
const mapelList = ref([...masterMapel]);
const teachersList = ref([...masterGuruList]);
const roomsList = ref([...masterRuanganList]);
const jadwalList = ref([...initialJadwalMingguan]);
const plottingWaliList = ref([...initialPlottingWali]);
const plottingGuruList = ref([...initialPlottingGuruMapel]);

// 3. DATA SISWA & PERWALIAN (Wali Kelas <-> Siswa <-> Kepsek)
const waliKelasStudents = ref(JSON.parse(JSON.stringify(daftarSiswaPerwalian)));

// Hitung presensi agregat siswa X DKV 1 dari Wali Kelas
const waliKelasPresensiCounts = computed(() => {
    const counts = { Hadir: 0, Sakit: 0, Izin: 0, Alpa: 0, Terlambat: 0 };
    waliKelasStudents.value.forEach((s) => {
        const st = s.presensiHariIni || 'Hadir';
        if (counts[st] !== undefined) {
            counts[st]++;
        } else {
            counts.Hadir++;
        }
    });
    return counts;
});

// Update presensi per siswa oleh Wali Kelas (Otomatis merefleksikan ke Kepsek & Siswa)
const updateStudentPresensi = (studentId, status, keterangan = '') => {
    const student = waliKelasStudents.value.find((s) => s.id === studentId);
    if (student) {
        const oldStatus = student.presensiHariIni;
        student.presensiHariIni = status;
        if (keterangan) {
            student.keteranganPresensi = keterangan;
        }

        // Sinkronisasi ke rekap tingkat X di Kepala Sekolah
        const tingkatX = kbmTingkatData.find((t) => t.tingkat.includes('Kelas X'));
        if (tingkatX) {
            if (oldStatus === 'Hadir' && status !== 'Hadir') {
                tingkatX.hadir = Math.max(0, tingkatX.hadir - 1);
                if (status === 'Sakit') tingkatX.sakit++;
                if (status === 'Izin') tingkatX.izin++;
                if (status === 'Alpa') tingkatX.alpa++;
            } else if (oldStatus !== 'Hadir' && status === 'Hadir') {
                tingkatX.hadir++;
                if (oldStatus === 'Sakit') tingkatX.sakit = Math.max(0, tingkatX.sakit - 1);
                if (oldStatus === 'Izin') tingkatX.izin = Math.max(0, tingkatX.izin - 1);
                if (oldStatus === 'Alpa') tingkatX.alpa = Math.max(0, tingkatX.alpa - 1);
            }
            tingkatX.presensiPct = `${((tingkatX.hadir / tingkatX.siswaCount) * 100).toFixed(1)}%`;
        }

        // Sinkronisasi ke kartu KPI Eksekutif Kepala Sekolah
        const totalHadirSemua = kbmTingkatData.reduce((acc, curr) => acc + curr.hadir, 0);
        kepsekOverviewData.siswaHadirCount = totalHadirSemua;
        kepsekOverviewData.siswaHadirPct = `${((totalHadirSemua / kepsekOverviewData.totalSiswa) * 100).toFixed(1)}%`;
    }
};

// 4. PENUGASAN, TUGAS & NILAI (Siswa <-> Guru <-> Wali Kelas Leger)
const assignments = ref([]);

// Siswa mengumpulkan tugas -> Update status tugas & antrean guru
const submitStudentAssignment = (assignmentId) => {
    const target = assignments.value.find((a) => a.id === assignmentId);
    if (target) {
        target.status = 'Menunggu Penilaian Guru';
    }
};

// Guru menilai tugas -> Update nilai siswa & sinkron ke Leger Nilai Wali Kelas
const gradeStudentAssignment = (assignmentId, score, feedback = '') => {
    const target = assignments.value.find((a) => a.id === assignmentId);
    if (target) {
        target.score = Number(score);
        target.feedback = feedback;
        target.status = 'Dinilai';

        // Sinkronisasi otomatis ke Leger Nilai Wali Kelas
        // Cari siswa pertama di perwalian untuk refleksi live
        if (waliKelasStudents.value.length > 0 && target.mapelCode) {
            const firstStudent = waliKelasStudents.value[0];
            if (firstStudent.grades && firstStudent.grades[target.mapelCode] !== undefined) {
                firstStudent.grades[target.mapelCode] = Number(score);
            }
        }
    }
};

// 5. KUNCI MATERI GURU (Guru -> Siswa)
const materialsLock = reactive({ 1: false, 2: false, 3: true, 4: true });

const toggleMaterialLock = (meetingId) => {
    materialsLock[meetingId] = !materialsLock[meetingId];
};

// 6. SUPERVISI GURU & JURNAL (Guru -> Kepsek)
const teacherList = ref([...teacherSupervisionList]);

const updateTeacherJournalStatus = (teacherId, status = 'Tertib Terisi') => {
    const t = teacherList.value.find((item) => item.id === teacherId);
    if (t) {
        t.journalStatus = status;
    }
};

// 7. SINKRONISASI DATA DATABASE -> STATE FRONTEND
const initializeLmsData = (lmsData) => {
    if (!lmsData) {
        return;
    }

    const result = applyLmsData(lmsData);

    const previousActiveYearId = activeAcademicYear.value?.id ?? null;
    const previousSelectedYearId = selectedAcademicYearId.value;

    academicYears.value = [...(result.admin.academicYears || masterTahunAjaran)];

    const activeYear = activeAcademicYear.value || academicYears.value[0];
    const selectionIsValid = academicYears.value.some((year) => year.id === selectedAcademicYearId.value);
    const followedPreviousActive =
        previousActiveYearId !== null && previousSelectedYearId === previousActiveYearId;

    if (!selectionIsValid || (followedPreviousActive && activeYear && activeYear.id !== previousSelectedYearId)) {
        selectedAcademicYearId.value = activeYear?.id ?? null;
    }

    usersList.value = [...result.admin.users];
    departmentsList.value = [...result.admin.departments];
    rombelList.value = [...result.admin.rombels];
    mapelList.value = [...result.admin.subjects];
    teachersList.value = [...result.admin.teachers];
    roomsList.value = [...result.admin.rooms];
    jadwalList.value = [...result.admin.schedules];
    plottingWaliList.value = [...result.admin.plottingWali];
    plottingGuruList.value = [...result.admin.plottingGuru];

    Object.keys(systemSettings).forEach((key) => delete systemSettings[key]);
    Object.assign(systemSettings, result.admin.systemSettings);

    waliKelasStudents.value = JSON.parse(JSON.stringify(result.wali.students));
    teacherList.value = [...result.kepsek.teachers];
};

export const useLmsStore = () => {
    return {
        // Sinkronisasi awal dari database
        initializeLmsData,

        // System & Maintenance
        systemSettings,
        toggleMaintenanceMode,

        // Data Master
        academicYears,
        selectedAcademicYearId,
        selectedAcademicYear,
        selectedAcademicYearLabel,
        activeAcademicYear,
        isSelectedYearArchive,
        setSelectedAcademicYear,
        setSelectedActiveAcademicYear,
        usersList,
        departmentsList,
        rombelList,
        mapelList,
        teachersList,
        roomsList,
        jadwalList,
        plottingWaliList,
        plottingGuruList,

        // Wali Kelas & Presensi
        waliKelasStudents,
        waliKelasPresensiCounts,
        updateStudentPresensi,
        rombelInfo,

        // Siswa & Guru (Tugas & Nilai)
        assignments,
        submitStudentAssignment,
        gradeStudentAssignment,

        // Kunci Materi
        materialsLock,
        toggleMaterialLock,

        // Kepsek
        teacherList,
        updateTeacherJournalStatus,
        kepsekOverviewData,
        kbmTingkatData,
    };
};
