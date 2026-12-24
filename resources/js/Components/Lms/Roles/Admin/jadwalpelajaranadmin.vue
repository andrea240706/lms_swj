<script setup>
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import { useLmsStore } from '@/Stores/lmsStateStore';
import { slotJamPelajaran } from './adminData';
import AdminEmptyState from './AdminEmptyState.vue';

const emit = defineEmits(['showToast', 'selectTab']);

const {
    selectedAcademicYearId,
    selectedAcademicYearLabel,
    activeAcademicYear,
    jadwalList: jadwalMingguan,
    rombelList: masterRombelList,
    mapelList: masterMapelList,
    teachersList: allGuruList,
    roomsList: masterRuanganList,
} = useLmsStore();

const jadwalViewMode = ref('rombel'); // 'rombel' | 'guru'
const selectedHariJadwal = ref('Senin');
const selectedRombelFilter = ref('semua'); // 'semua' | Rombel Name
const selectedGuruFilter = ref(allGuruList.value[0]?.name || '');

const filteredRombelList = computed(() => {
    return masterRombelList.value.filter((rombel) => rombel.academicYearId === selectedAcademicYearId.value);
});

watch(selectedAcademicYearId, () => {
    if (!filteredRombelList.value.some((rombel) => rombel.name === selectedRombelFilter.value)) {
        selectedRombelFilter.value = 'semua';
    }
});

// Filtered schedules for Rombel view
const filteredJadwal = computed(() => {
    return jadwalMingguan.value.filter((j) => {
        const matchHari = j.hari === selectedHariJadwal.value;
        const matchRombel = selectedRombelFilter.value === 'semua' || j.rombel === selectedRombelFilter.value;
        const matchTa = j.academicYearId === selectedAcademicYearId.value;
        return matchHari && matchRombel && matchTa;
    });
});

// Filtered schedules for Guru Timeline view
const guruTimelineJadwal = computed(() => {
    return jadwalMingguan.value.filter((j) => {
        const matchGuru = j.guru === selectedGuruFilter.value;
        const matchTa = j.academicYearId === selectedAcademicYearId.value;
        return matchGuru && matchTa;
    });
});

// Jadwal Guru for selected day
const guruDayJadwal = computed(() => {
    return guruTimelineJadwal.value.filter((j) => j.hari === selectedHariJadwal.value);
});

// Total jam mengajar guru dalam seminggu
const guruTotalJamMinggu = computed(() => {
    return guruTimelineJadwal.value.length * 3;
});

// Engine Deteksi Bentrok Jadwal (Collision Detection Engine)
const detectConflict = (form, excludeId = null) => {
    for (const item of jadwalMingguan.value) {
        if (excludeId && item.id === excludeId) continue;
        if (item.academicYearId !== form.academicYearId) continue;
        if (item.hari === form.hari && item.jamKe === form.jamKe) {
            // 1. Bentrok Guru
            if (form.guru && item.guru === form.guru) {
                return {
                    conflict: true,
                    type: 'guru',
                    message: `BENTROK GURU: ${form.guru} sudah memiliki jadwal mengajar di kelas [${item.rombel}] pada ${form.hari}, ${form.jamKe}!`,
                };
            }
            // 2. Bentrok Rombel
            if (form.rombel && item.rombel === form.rombel) {
                return {
                    conflict: true,
                    type: 'rombel',
                    message: `BENTROK KELAS: Rombel [${form.rombel}] sudah memiliki jadwal [${item.mapel}] pada ${form.hari}, ${form.jamKe}!`,
                };
            }
            // 3. Bentrok Ruangan
            if (form.ruang && item.ruang === form.ruang) {
                return {
                    conflict: true,
                    type: 'ruang',
                    message: `BENTROK RUANGAN: Ruangan [${form.ruang}] sedang digunakan oleh rombel [${item.rombel}] (${item.mapel})!`,
                };
            }
        }
    }
    return { conflict: false, type: '', message: '' };
};

// Modal: Tambah/Edit Jadwal
const isJadwalModalOpen = ref(false);
const isEditingJadwal = ref(false);
const jadwalForm = ref({
    id: null,
    academicYearId: null,
    teachingAssignmentId: null,
    ta: '-',
    hari: 'Senin',
    jamKe: 'Jam 1 - 3 (07:15 - 09:30)',
    rombel: '',
    rombelId: null,
    mapel: '',
    subjectId: null,
    guru: '',
    teacherId: null,
    ruang: '',
    status: 'Terjadwal',
});

const currentConflict = computed(() => {
    if (!isJadwalModalOpen.value) return { conflict: false, message: '' };
    return detectConflict(jadwalForm.value, isEditingJadwal.value ? jadwalForm.value.id : null);
});

const prerequisite = computed(() => {
    if (!activeAcademicYear.value) {
        return { message: 'Buat dan aktifkan Tahun Ajaran terlebih dahulu.', label: 'Atur Tahun Ajaran', tab: 'tahunajaran' };
    }
    if (filteredRombelList.value.length === 0) {
        return { message: `Belum ada rombel pada tahun ajaran ${selectedAcademicYearLabel.value}.`, label: 'Buka Rombel', tab: 'rombel' };
    }
    if (masterMapelList.value.length === 0) {
        return { message: 'Belum ada mata pelajaran untuk dijadwalkan.', label: 'Buka Mata Pelajaran', tab: 'matapelajaran' };
    }
    if (allGuruList.value.length === 0) {
        return { message: 'Belum ada akun guru untuk dijadwalkan.', label: 'Buka Pengguna', tab: 'pengguna' };
    }
    return null;
});

const canAddJadwal = computed(() => prerequisite.value === null);
const handleEmptyStateAction = () => {
    if (prerequisite.value) {
        emit('selectTab', prerequisite.value.tab);
    }
};

const openAddJadwalModal = (prefillHari = null, prefillRombel = null) => {
    if (prerequisite.value) {
        emit('showToast', prerequisite.value.message);
        return;
    }

    const prefillRombelName =
        prefillRombel ||
        (selectedRombelFilter.value !== 'semua' ? selectedRombelFilter.value : filteredRombelList.value[0].name);
    const selectedRombel = filteredRombelList.value.find((r) => r.name === prefillRombelName);
    const selectedMapel = masterMapelList.value[0];
    const selectedGuru = allGuruList.value[0];

    isEditingJadwal.value = false;
    jadwalForm.value = {
        id: null,
        academicYearId: selectedAcademicYearId.value,
        teachingAssignmentId: null,
        ta: selectedAcademicYearLabel.value,
        hari: prefillHari || selectedHariJadwal.value,
        jamKe: slotJamPelajaran[0].label,
        rombel: selectedRombel?.name || prefillRombelName,
        rombelId: selectedRombel?.id ?? null,
        mapel: selectedMapel?.name || '',
        subjectId: selectedMapel?.id ?? null,
        guru: selectedGuru?.name || '',
        teacherId: selectedGuru?.id ?? null,
        ruang: masterRuanganList.value[0] || '-',
        status: 'Terjadwal',
    };
    isJadwalModalOpen.value = true;
};

const openEditJadwalModal = (item) => {
    const clone = JSON.parse(JSON.stringify(item));
    const matchedRombel = filteredRombelList.value.find((r) => r.name === clone.rombel);
    const matchedMapel = masterMapelList.value.find((m) => m.name === clone.mapel);
    const matchedGuru = allGuruList.value.find((g) => g.name === clone.guru);

    isEditingJadwal.value = true;
    jadwalForm.value = {
        ...clone,
        rombelId: matchedRombel?.id ?? null,
        subjectId: matchedMapel?.id ?? null,
        teacherId: matchedGuru?.id ?? null,
    };
    isJadwalModalOpen.value = true;
};

const syncJadwalRombelId = () => {
    jadwalForm.value.rombelId =
        filteredRombelList.value.find((r) => r.name === jadwalForm.value.rombel)?.id ?? null;
};

const syncJadwalSubjectId = () => {
    jadwalForm.value.subjectId =
        masterMapelList.value.find((m) => m.name === jadwalForm.value.mapel)?.id ?? null;
};

const syncJadwalTeacherId = () => {
    jadwalForm.value.teacherId =
        allGuruList.value.find((g) => g.name === jadwalForm.value.guru)?.id ?? null;
};

const saveJadwal = () => {
    const conflict = detectConflict(jadwalForm.value, isEditingJadwal.value ? jadwalForm.value.id : null);
    if (conflict.conflict) {
        emit('showToast', conflict.message);
        return;
    }

    const payload = {
        academic_year_id: selectedAcademicYearId.value,
        teaching_assignment_id: null,
        rombel_id: jadwalForm.value.rombelId || null,
        subject_id: jadwalForm.value.subjectId || null,
        teacher_id: jadwalForm.value.teacherId || null,
        ta: jadwalForm.value.ta,
        hari: jadwalForm.value.hari,
        jamKe: jadwalForm.value.jamKe,
        rombel: jadwalForm.value.rombel,
        mapel: jadwalForm.value.mapel,
        guru: jadwalForm.value.guru,
        ruang: jadwalForm.value.ruang,
        status: jadwalForm.value.status,
    };

    const onError = (errors) => {
        emit('showToast', Object.values(errors)[0] || 'Jadwal pelajaran gagal disimpan.');
    };

    if (isEditingJadwal.value) {
        router.patch(route('admin.schedules.update', jadwalForm.value.id), payload, {
            preserveScroll: true,
            onError,
            onSuccess: () => {
                isJadwalModalOpen.value = false;
            },
        });
    } else {
        router.post(route('admin.schedules.store'), payload, {
            preserveScroll: true,
            onError,
            onSuccess: () => {
                isJadwalModalOpen.value = false;
            },
        });
    }
};

const deleteJadwal = (id) => {
    if (!window.confirm('Hapus jadwal ini? Tindakan ini tidak dapat dibatalkan.')) {
        return;
    }
    router.delete(route('admin.schedules.destroy', id), {
        preserveScroll: true,
        onSuccess: () => {
            isJadwalModalOpen.value = false;
        },
        onError: (errors) => emit('showToast', Object.values(errors)[0] || 'Jadwal gagal dihapus.'),
    });
};


// Modal: Salin Template Jadwal (Clone)
const isCloneModalOpen = ref(false);
const cloneForm = ref({
    fromRombelId: null,
    toRombelId: null,
});
const isCloning = ref(false);

const openCloneModal = () => {
    if (prerequisite.value) {
        emit('showToast', prerequisite.value.message);
        return;
    }
    if (filteredRombelList.value.length < 2) {
        emit('showToast', 'Butuh minimal dua rombel untuk menyalin jadwal.');
        return;
    }

    const filteredSource = filteredRombelList.value.find((r) => r.name === selectedRombelFilter.value);
    const source = filteredSource || filteredRombelList.value[0];
    const target = filteredRombelList.value.find((r) => r.id !== source.id) || filteredRombelList.value[1];

    cloneForm.value = {
        fromRombelId: source.id,
        toRombelId: target.id,
    };
    isCloneModalOpen.value = true;
};

const executeCloneJadwal = () => {
    if (!cloneForm.value.fromRombelId || !cloneForm.value.toRombelId) {
        emit('showToast', 'Pilih rombel sumber dan tujuan terlebih dahulu.');
        return;
    }
    if (cloneForm.value.fromRombelId === cloneForm.value.toRombelId) {
        emit('showToast', 'Rombel tujuan tidak boleh sama dengan rombel sumber.');
        return;
    }

    const target = filteredRombelList.value.find((r) => r.id === cloneForm.value.toRombelId);
    isCloning.value = true;

    router.post(
        route('admin.schedules.clone'),
        {
            academic_year_id: selectedAcademicYearId.value,
            from_rombel_id: cloneForm.value.fromRombelId,
            to_rombel_id: cloneForm.value.toRombelId,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                isCloneModalOpen.value = false;
                if (target) {
                    selectedRombelFilter.value = target.name;
                }
            },
            onError: (errors) => emit('showToast', Object.values(errors)[0] || 'Jadwal gagal disalin.'),
            onFinish: () => {
                isCloning.value = false;
            },
        }
    );
};
</script>

<template>
    <div class="space-y-4">
        <!-- Filter & Control Panel -->
        <div class="bg-white rounded-[26px] p-4 border border-[#ECEAE4] soft-shadow space-y-3.5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-[#F2F0EC]">
                <div class="flex items-center gap-2 flex-wrap">
                    <!-- Tahun Ajaran Aktif -->
                    <div class="flex items-center gap-2 bg-canvas px-3 py-1.5 rounded-2xl border border-[#ECEAE4]">
                        <span class="text-[11px] font-bold text-subtext">Tahun Ajaran:</span>
                        <span class="text-xs font-black text-charcoal">{{ selectedAcademicYearLabel }}</span>
                    </div>

                    <!-- Dual View Mode: Per Rombel vs Timeline Guru -->
                    <div class="flex items-center p-1 bg-muted/70 rounded-xl">
                        <button
                            type="button"
                            @click="jadwalViewMode = 'rombel'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5"
                            :class="jadwalViewMode === 'rombel' ? 'bg-white text-charcoal shadow-2xs' : 'text-subtext hover:text-charcoal'"
                        >
                            <LmsIcon name="user" className="w-3.5 h-3.5" />
                            <span>Jadwal per Rombel</span>
                        </button>
                        <button
                            type="button"
                            @click="jadwalViewMode = 'guru'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5"
                            :class="jadwalViewMode === 'guru' ? 'bg-white text-charcoal shadow-2xs' : 'text-subtext hover:text-charcoal'"
                        >
                            <LmsIcon name="clock" className="w-3.5 h-3.5" />
                            <span>Timeline Harian Guru</span>
                        </button>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center gap-2 self-start lg:self-auto flex-wrap">
                    <button
                        type="button"
                        @click="openCloneModal"
                        :disabled="!canAddJadwal"
                        :title="prerequisite?.message || 'Salin template jadwal dari satu rombel ke rombel lain'"
                        class="px-3.5 py-2 rounded-xl bg-canvas border border-[#ECEAE4] text-charcoal text-xs font-bold hover:bg-muted active:scale-95 transition-all cursor-pointer shadow-2xs flex items-center gap-1.5 disabled:opacity-40 disabled:cursor-not-allowed"
                        title="Salin template jadwal dari satu rombel ke rombel lain"
                    >
                        <svg class="w-3.5 h-3.5 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                        </svg>
                        <span>Salin ke Rombel Lain</span>
                    </button>

                    <button
                        type="button"
                        @click="openAddJadwalModal()"
                        :disabled="!canAddJadwal"
                        :title="prerequisite?.message || ''"
                        class="px-4 py-2 rounded-xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs flex items-center gap-1.5 disabled:opacity-40 disabled:cursor-not-allowed"
                    >
                        <span>+ Plot Jadwal Baru</span>
                    </button>


                </div>
            </div>

            <!-- SUB-FILTER VIEW 1: PER ROMBEL -->
            <div v-if="jadwalViewMode === 'rombel'" class="space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-1">
                        <span class="text-xs font-bold text-subtext mr-1 shrink-0">Pilih Rombel:</span>
                        <button
                            type="button"
                            @click="selectedRombelFilter = 'semua'"
                            class="px-3 py-1 rounded-full text-xs font-bold transition-all cursor-pointer shrink-0"
                            :class="selectedRombelFilter === 'semua' ? 'bg-charcoal text-white' : 'bg-canvas text-subtext border border-[#ECEAE4] hover:text-charcoal'"
                        >
                            Semua
                        </button>
                        <button
                            v-for="r in filteredRombelList"
                            :key="r.code"
                            type="button"
                            @click="selectedRombelFilter = r.name"
                            class="px-3 py-1 rounded-full text-xs font-bold transition-all cursor-pointer shrink-0"
                            :class="selectedRombelFilter === r.name ? 'bg-charcoal text-white shadow-2xs' : 'bg-canvas text-charcoal border border-[#ECEAE4] hover:bg-muted'"
                        >
                            {{ r.name }}
                        </button>
                    </div>
                </div>

                <!-- Hari Selector -->
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-1">
                    <button
                        v-for="h in ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']"
                        :key="h"
                        type="button"
                        @click="selectedHariJadwal = h"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer shrink-0"
                        :class="selectedHariJadwal === h ? 'bg-sage-light text-sage-dark border border-[#C8DFCD] font-black' : 'bg-canvas border border-[#ECEAE4] text-subtext hover:text-charcoal'"
                    >
                        {{ h }}
                    </button>
                </div>
            </div>

            <!-- SUB-FILTER VIEW 2: PER GURU (TIMELINE HARIAN) -->
            <div v-else class="space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-canvas p-3 rounded-2xl border border-[#ECEAE4]">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-subtext shrink-0">Pilih Guru:</span>
                        <select
                            v-model="selectedGuruFilter"
                            class="bg-white border border-[#ECEAE4] rounded-xl px-3 py-1.5 text-xs font-extrabold text-charcoal focus:outline-none cursor-pointer"
                        >
                            <option v-for="g in allGuruList" :key="g.nip" :value="g.name">
                                {{ g.name }} ({{ g.bidang }})
                            </option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-subtext">Total Beban Mengajar:</span>
                        <span class="font-black px-2.5 py-0.5 rounded-lg bg-sage-light text-sage-dark">
                            {{ guruTotalJamMinggu }} Jam / Minggu ({{ guruTimelineJadwal.length }} Sesi)
                        </span>
                    </div>
                </div>

                <!-- Hari Selector for Guru View -->
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-1">
                    <button
                        v-for="h in ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']"
                        :key="h"
                        type="button"
                        @click="selectedHariJadwal = h"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer shrink-0"
                        :class="selectedHariJadwal === h ? 'bg-sky-light text-sky-dark border border-[#BAE6FD] font-black' : 'bg-canvas border border-[#ECEAE4] text-subtext hover:text-charcoal'"
                    >
                        {{ h }}
                    </button>
                </div>
            </div>
        </div>

        <AdminEmptyState
            v-if="prerequisite"
            title="Jadwal belum dapat disusun"
            description="Jadwal pelajaran membutuhkan tahun ajaran aktif, rombel, mata pelajaran, dan akun guru."
            :action-label="prerequisite.label"
            :note="prerequisite.message"
            icon="clock"
            @action="handleEmptyStateAction"
        />

        <!-- Banner Info Jadwal -->
        <div v-if="!prerequisite" class="px-2 flex items-center justify-between text-xs text-subtext">
            <span v-if="jadwalViewMode === 'rombel'">
                Jadwal <strong>{{ selectedHariJadwal }}</strong> • Rombel: <strong>{{ selectedRombelFilter }}</strong> • {{ filteredJadwal.length }} Mata Pelajaran Terjadwal
            </span>
            <span v-else>
                Timeline Mengajar <strong>{{ selectedGuruFilter }}</strong> pada hari <strong>{{ selectedHariJadwal }}</strong> • {{ guruDayJadwal.length }} Kelas
            </span>
            <span class="text-[11px] font-bold text-sage-dark flex items-center gap-1">
                <span class="w-2 h-2 rounded-full bg-[#2E7D32]"></span>
                Sistem Anti-Bentrok Aktif
            </span>
        </div>

        <!-- LIST JADWAL: MODE ROMBEL -->
        <div v-if="!prerequisite && jadwalViewMode === 'rombel'" class="space-y-3">
            <div
                v-if="filteredJadwal.length === 0"
                class="bg-white rounded-[26px] p-8 text-center border border-dashed border-[#ECEAE4] space-y-3"
            >
                <div class="w-12 h-12 rounded-full bg-canvas mx-auto flex items-center justify-center text-subtext">
                    <svg class="w-6 h-6 text-subtext/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                        <line x1="16" y1="2" x2="16" y2="6" />
                        <line x1="8" y1="2" x2="8" y2="6" />
                        <line x1="3" y1="10" x2="21" y2="10" />
                    </svg>
                </div>
                <div>
                    <h4 class="text-sm font-extrabold text-charcoal">Belum Ada Jadwal di Hari {{ selectedHariJadwal }}</h4>
                    <p class="text-xs text-subtext mt-0.5">Rombel {{ selectedRombelFilter }} belum memiliki mata pelajaran di hari ini.</p>
                </div>
                <button
                    type="button"
                    @click="openAddJadwalModal(selectedHariJadwal, selectedRombelFilter !== 'semua' ? selectedRombelFilter : null)"
                    class="px-4 py-2 rounded-xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs inline-block"
                >
                    + Plot Jadwal {{ selectedHariJadwal }}
                </button>
            </div>

            <div
                v-for="j in filteredJadwal"
                :key="j.id"
                class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col md:flex-row md:items-center justify-between gap-3 hover:border-charcoal/25 transition-all"
            >
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="px-3 py-2 rounded-2xl bg-canvas border border-[#ECEAE4] text-center shrink-0">
                        <div class="text-[10px] font-extrabold text-subtext uppercase">{{ j.hari }}</div>
                        <div class="text-xs font-black text-charcoal whitespace-nowrap">{{ j.jamKe.split('(')[0] }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-black px-2.5 py-0.5 rounded-lg bg-charcoal text-white">
                                {{ j.rombel }}
                            </span>
                            <h4 class="text-sm font-extrabold text-charcoal">{{ j.mapel }}</h4>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sage-light text-sage-dark">
                                {{ j.status }}
                            </span>
                        </div>
                        <div class="text-xs text-subtext mt-1.5 flex items-center gap-3.5 flex-wrap">
                            <span class="inline-flex items-center gap-1.5">
                                <LmsIcon name="user" className="w-3.5 h-3.5 text-subtext/80" />
                                <span>Guru: <strong class="text-charcoal">{{ j.guru }}</strong></span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-subtext/80 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                    <circle cx="12" cy="10" r="3" />
                                </svg>
                                <span>Ruang: <strong class="text-charcoal">{{ j.ruang }}</strong></span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <LmsIcon name="clock" className="w-3.5 h-3.5 text-subtext/80" />
                                <span>Waktu: <strong class="text-charcoal">{{ j.jamKe.includes('(') ? j.jamKe.split('(')[1].replace(')', '') : '' }}</strong></span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 self-end md:self-auto">
                    <button
                        type="button"
                        @click="openEditJadwalModal(j)"
                        class="px-3 py-1.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-white active:scale-95 transition-all cursor-pointer shadow-2xs"
                    >
                        Edit
                    </button>
                    <button
                        type="button"
                        @click="deleteJadwal(j.id)"
                        class="px-3 py-1.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-blossom-dark hover:bg-blossom-light active:scale-95 transition-all cursor-pointer"
                        title="Hapus jadwal ini"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- LIST JADWAL: MODE GURU (TIMELINE HARIAN) -->
        <div v-else-if="!prerequisite" class="space-y-3">
            <div
                v-if="guruDayJadwal.length === 0"
                class="bg-white rounded-[26px] p-8 text-center border border-dashed border-[#ECEAE4] space-y-2"
            >
                <div class="w-12 h-12 rounded-full bg-canvas mx-auto flex items-center justify-center text-subtext">
                    <svg class="w-6 h-6 text-subtext/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8h1a4 4 0 0 1 0 8h-1" />
                        <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z" />
                        <line x1="6" y1="1" x2="6" y2="4" />
                        <line x1="10" y1="1" x2="10" y2="4" />
                        <line x1="14" y1="1" x2="14" y2="4" />
                    </svg>
                </div>
                <h4 class="text-sm font-extrabold text-charcoal">Guru Bebas Tugas di Hari {{ selectedHariJadwal }}</h4>
                <p class="text-xs text-subtext">Tidak ada jadwal mengajar untuk {{ selectedGuruFilter }} pada hari {{ selectedHariJadwal }}.</p>
            </div>

            <div
                v-for="j in guruDayJadwal"
                :key="j.id"
                class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col md:flex-row md:items-center justify-between gap-3"
            >
                <div class="flex items-start gap-3 min-w-0">
                    <div class="px-3 py-2 rounded-2xl bg-sky-light text-sky-dark border border-[#BAE6FD] text-center shrink-0">
                        <div class="text-[10px] font-bold uppercase">{{ j.hari }}</div>
                        <div class="text-xs font-black">{{ j.jamKe.split('(')[0] }}</div>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black px-2.5 py-0.5 rounded-lg bg-canvas border border-[#ECEAE4] text-charcoal">
                                Kelas: {{ j.rombel }}
                            </span>
                            <h4 class="text-sm font-extrabold text-charcoal">{{ j.mapel }}</h4>
                        </div>
                        <div class="text-xs text-subtext mt-1">
                            Lokasi: <strong>{{ j.ruang }}</strong> • Durasi: {{ j.jamKe }}
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 self-end md:self-auto">
                    <button
                        type="button"
                        @click="openEditJadwalModal(j)"
                        class="px-3 py-1.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-white active:scale-95 transition-all cursor-pointer shadow-2xs"
                    >
                        Ubah
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: TAMBAH / EDIT JADWAL (DENGAN LIVE COLLISION DETECTION) -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isJadwalModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
                @click.self="isJadwalModalOpen = false"
            >
                <div class="bg-white w-full max-w-lg rounded-t-[32px] sm:rounded-[32px] p-5 sm:p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto no-scrollbar">
                    <div class="flex items-center justify-between pb-3 border-b border-[#ECEAE4]">
                        <div>
                            <h3 class="text-base font-extrabold text-charcoal">
                                {{ isEditingJadwal ? 'Edit Jadwal Pelajaran' : 'Plot Jadwal Pelajaran Baru' }}
                            </h3>
                            <p class="text-xs text-subtext mt-0.5">Tahun Ajaran: {{ jadwalForm.ta }}</p>
                        </div>
                        <button
                            type="button"
                            @click="isJadwalModalOpen = false"
                            class="w-8 h-8 rounded-full bg-canvas text-charcoal flex items-center justify-center hover:bg-muted font-bold cursor-pointer"
                        >
                            <LmsIcon name="x" className="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <!-- BENTROK ALERT (LIVE COLLISION DETECTION) -->
                    <div
                        v-if="currentConflict.conflict"
                        class="p-3.5 rounded-2xl bg-blossom-light border border-[#F8B4B4] text-blossom-dark space-y-1 animate-pulse"
                    >
                        <div class="flex items-center gap-2 font-black text-xs">
                            <svg class="w-4 h-4 text-blossom-dark shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                            </svg>
                            <span>TERDETEKSI BENTROK JADWAL!</span>
                        </div>
                        <p class="text-xs font-semibold leading-relaxed">
                            {{ currentConflict.message }}
                        </p>
                        <div class="text-[11px] text-blossom-dark/80 pt-0.5">
                            *Ubah guru, kelas, hari, atau slot jam untuk menghindari tabrakan waktu KBM.
                        </div>
                    </div>

                    <div class="space-y-3 text-xs">
                        <!-- Rombel & Hari -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-extrabold text-charcoal mb-1">Target Rombel (Kelas)</label>
                                <select
                                    v-model="jadwalForm.rombel"
                                    @change="syncJadwalRombelId"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                                >
                                    <option v-for="r in filteredRombelList" :key="r.code" :value="r.name">
                                        {{ r.name }} ({{ r.jurusan }})
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-extrabold text-charcoal mb-1">Hari Belajar</label>
                                <select
                                    v-model="jadwalForm.hari"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                                >
                                    <option v-for="h in ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']" :key="h" :value="h">
                                        {{ h }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <!-- Slot Jam Pelajaran -->
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Sesi / Slot Jam Pelajaran</label>
                            <select
                                v-model="jadwalForm.jamKe"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="s in slotJamPelajaran" :key="s.id" :value="s.label">
                                    {{ s.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Mata Pelajaran -->
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Mata Pelajaran</label>
                            <select
                                v-model="jadwalForm.mapel"
                                @change="syncJadwalSubjectId"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="m in masterMapelList" :key="m.code" :value="m.name">
                                    [{{ m.code }}] {{ m.name }} • ({{ m.jurusan }})
                                </option>
                            </select>
                        </div>

                        <!-- Guru Pengampu -->
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Guru Pengampu</label>
                            <select
                                v-model="jadwalForm.guru"
                                @change="syncJadwalTeacherId"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="g in allGuruList" :key="g.nip" :value="g.name">
                                    {{ g.name }} — {{ g.bidang }}
                                </option>
                            </select>
                        </div>

                        <!-- Ruangan / Bengkel / Lab -->
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Ruangan / Bengkel / Laboratorium</label>
                            <select
                                v-model="jadwalForm.ruang"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="ruang in masterRuanganList" :key="ruang" :value="ruang">
                                    {{ ruang }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button
                            v-if="isEditingJadwal"
                            type="button"
                            @click="deleteJadwal(jadwalForm.id)"
                            class="px-3.5 py-2.5 rounded-xl bg-canvas border border-[#ECEAE4] text-[#D32F2F] hover:bg-blossom-light text-xs font-bold active:scale-95 transition-all cursor-pointer shadow-2xs"
                        >
                            Hapus
                        </button>
                        <button
                            type="button"
                            @click="isJadwalModalOpen = false"
                            class="flex-1 py-2.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-muted active:scale-95 transition-all cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="saveJadwal"
                            :disabled="currentConflict.conflict"
                            class="flex-1 py-2.5 rounded-xl text-xs font-bold active:scale-95 transition-all cursor-pointer shadow-xs"
                            :class="currentConflict.conflict ? 'bg-muted text-subtext cursor-not-allowed' : 'bg-charcoal text-white hover:bg-black'"
                        >
                            {{ isEditingJadwal ? 'Simpan Perubahan' : 'Tetapkan Jadwal' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- MODAL: SALIN TEMPLATE JADWAL (CLONE) -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isCloneModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
                @click.self="isCloneModalOpen = false"
            >
                <div class="bg-white w-full max-w-md rounded-t-[32px] sm:rounded-[32px] p-5 sm:p-6 shadow-2xl space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#ECEAE4]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-amberpastel-light text-amberpastel-dark flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-base font-extrabold text-charcoal">Salin Template Jadwal</h3>
                                <p class="text-xs text-subtext mt-0.5">Duplikasi seluruh susunan mapel antar rombel paralel.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="isCloneModalOpen = false"
                            class="w-8 h-8 rounded-full bg-canvas text-charcoal flex items-center justify-center hover:bg-muted font-bold cursor-pointer"
                        >
                            <LmsIcon name="x" className="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <div class="p-3 bg-sage-light text-sage-dark rounded-2xl text-xs space-y-1">
                        <div class="font-bold">Contoh Penggunaan:</div>
                        <p class="leading-relaxed">
                            Jika jadwal <strong>X TBSM A</strong> sudah selesai disusun, Anda bisa langsung menyalinnya ke <strong>X TBSM B</strong> tanpa perlu input satu per satu!
                        </p>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Rombel Sumber (Asal)</label>
                            <select
                                v-model="cloneForm.fromRombelId"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="r in filteredRombelList" :key="r.id" :value="r.id">
                                    {{ r.name }} ({{ r.jurusan }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Rombel Tujuan (Sasaran Duplikasi)</label>
                            <select
                                v-model="cloneForm.toRombelId"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="r in filteredRombelList" :key="r.id" :value="r.id">
                                    {{ r.name }} ({{ r.jurusan }})
                                </option>
                            </select>
                        </div>

                        <p class="text-[11px] text-subtext leading-relaxed pt-1">
                            Jadwal rombel tujuan akan ditimpa. Pastikan plotting guru untuk setiap mapel di rombel tujuan sudah tersedia dan tidak bentrok dengan jadwal lain.
                        </p>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isCloneModalOpen = false"
                            class="flex-1 py-2.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-muted active:scale-95 transition-all cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            :disabled="isCloning"
                            @click="executeCloneJadwal"
                            class="flex-1 py-2.5 rounded-xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs disabled:opacity-50"
                        >
                            {{ isCloning ? 'Menyalin...' : 'Duplikasi Jadwal Sekarang' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
