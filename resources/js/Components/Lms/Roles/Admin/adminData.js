/**
 * Data Model Admin Operator Sekolah (Operasional Akademik)
 * LMS SMK SWJ
 *
 * Nilai awal sengaja kosong. Data diisi dari database melalui
 * lmsDataMapper.applyLmsData() sebelum komponen di-mount.
 */

export const adminStats = {};

export const initialUsersList = [];

export const masterTahunAjaran = [];

export const masterJurusan = [];

export const masterRombel = [];

export const masterMapel = [];

export const masterRuanganList = [];

export const slotJamPelajaran = [
    { id: 1, label: 'Jam 1 - 3 (07:15 - 09:30)', waktu: '07:15 - 09:30', durasiJam: 3 },
    { id: 2, label: 'Jam 4 - 6 (09:45 - 12:00)', waktu: '09:45 - 12:00', durasiJam: 3 },
    { id: 3, label: 'Jam 7 - 8 (12:45 - 14:15)', waktu: '12:45 - 14:15', durasiJam: 2 },
    { id: 4, label: 'Jam 9 - 10 (14:15 - 15:45)', waktu: '14:15 - 15:45', durasiJam: 2 },
];

export const masterGuruList = [];

export const initialPlottingWali = [];

export const initialPlottingGuruMapel = [];

export const initialJadwalMingguan = [];

export const initialSystemSettings = {};
