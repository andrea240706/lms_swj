<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import { useLmsStore } from '@/Stores/lmsStateStore';
import AdminEmptyState from './AdminEmptyState.vue';

const emit = defineEmits(['showToast', 'selectTab']);

const {
    selectedAcademicYearId,
    selectedAcademicYearLabel,
    activeAcademicYear,
    plottingGuruList: plottingGuruMapel,
    mapelList: masterMapelList,
    rombelList,
    teachersList: allGuruList,
    roomsList: masterRuanganList,
} = useLmsStore();

const filteredPlottingGuru = computed(() => {
    return plottingGuruMapel.value.filter((item) => item.academicYearId === selectedAcademicYearId.value);
});
const filteredRombelList = computed(() => {
    return rombelList.value.filter((rombel) => rombel.academicYearId === selectedAcademicYearId.value);
});

const prerequisite = computed(() => {
    if (!activeAcademicYear.value) {
        return { message: 'Buat dan aktifkan Tahun Ajaran terlebih dahulu.', label: 'Atur Tahun Ajaran', tab: 'tahunajaran' };
    }
    if (filteredRombelList.value.length === 0) {
        return { message: `Belum ada rombel pada tahun ajaran ${selectedAcademicYearLabel.value}.`, label: 'Buka Rombel', tab: 'rombel' };
    }
    if (masterMapelList.value.length === 0) {
        return { message: 'Belum ada mata pelajaran yang dapat diploting.', label: 'Buka Mata Pelajaran', tab: 'matapelajaran' };
    }
    if (allGuruList.value.length === 0) {
        return { message: 'Belum ada akun guru yang dapat diploting.', label: 'Buka Pengguna', tab: 'pengguna' };
    }
    return null;
});

const canAddPlotting = computed(() => prerequisite.value === null);
const handleEmptyStateAction = () => {
    if (prerequisite.value) {
        emit('selectTab', prerequisite.value.tab);
        return;
    }
    openAddGuruMapelModal();
};

// Modal: Tambah Plotting Guru Mapel
const isGuruMapelModalOpen = ref(false);
const guruMapelForm = ref({
    teacherId: null,
    subjectId: null,
    rombelIds: [],
    totalJam: 12,
    ruang: '',
});

const openAddGuruMapelModal = () => {
    if (prerequisite.value) {
        emit('showToast', prerequisite.value.message);
        return;
    }

    guruMapelForm.value = {
        teacherId: allGuruList.value[0]?.id ?? null,
        subjectId: masterMapelList.value[0]?.id ?? null,
        rombelIds: [filteredRombelList.value[0].id],
        totalJam: 12,
        ruang: masterRuanganList.value[0] || '-',
    };
    isGuruMapelModalOpen.value = true;
};

const saveGuruMapel = () => {
    if (!guruMapelForm.value.teacherId || !guruMapelForm.value.subjectId) {
        emit('showToast', 'Pilih guru dan mata pelajaran terlebih dahulu.');
        return;
    }

    if (!guruMapelForm.value.rombelIds || guruMapelForm.value.rombelIds.length === 0) {
        emit('showToast', 'Pilih minimal satu rombel kelas.');
        return;
    }

    router.post(
        route('admin.teaching-assignments.store'),
        {
            academic_year_id: selectedAcademicYearId.value,
            teacher_id: guruMapelForm.value.teacherId,
            subject_id: guruMapelForm.value.subjectId,
            rombel_ids: [...guruMapelForm.value.rombelIds],
            hours_per_week: Number(guruMapelForm.value.totalJam),
            room: guruMapelForm.value.ruang,
        },
        {
            preserveScroll: true,
            onError: (errors) => {
                emit('showToast', Object.values(errors)[0] || 'Plotting guru gagal disimpan.');
            },
            onSuccess: () => {
                isGuruMapelModalOpen.value = false;
            },
        }
    );
};
</script>

<template>
    <div class="space-y-4">
        <!-- Header -->
        <div class="bg-white rounded-[26px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-charcoal">Distribusi Pengampu Mata Pelajaran (Plotting Guru Mapel)</h3>
                <p class="text-xs text-subtext mt-0.5">Menentukan guru mata pelajaran untuk tiap rombel &amp; total beban jam mengajar mingguan.</p>
                <p class="text-[11px] font-bold text-sky-dark mt-1">Tahun Ajaran: {{ selectedAcademicYearLabel }}</p>
            </div>
            <button
                type="button"
                @click="openAddGuruMapelModal"
                :disabled="!canAddPlotting"
                :title="prerequisite?.message || ''"
                class="px-4 py-2 rounded-2xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs shrink-0 flex items-center gap-1.5 self-start sm:self-auto disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-charcoal"
            >
                <span>+ Plot Guru Mapel</span>
            </button>
        </div>

        <AdminEmptyState
            v-if="filteredPlottingGuru.length === 0"
            :title="prerequisite ? 'Plotting belum dapat ditambahkan' : 'Belum ada Plotting Guru Mapel'"
            :description="prerequisite
                ? 'Plotting guru membutuhkan tahun ajaran aktif, rombel, mata pelajaran, dan akun guru.'
                : `Belum ada guru yang diploting untuk tahun ajaran ${selectedAcademicYearLabel}.`"
            :action-label="prerequisite ? prerequisite.label : '+ Plot Guru Mapel'"
            :note="prerequisite?.message || ''"
            icon="task"
            @action="handleEmptyStateAction"
        />

        <!-- List Cards -->
        <div v-if="filteredPlottingGuru.length > 0" class="space-y-3">
            <div
                v-for="g in filteredPlottingGuru"
                :key="g.id"
                class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-charcoal/20 transition-all"
            >
                <div>
                    <div class="flex items-center gap-2">
                        <h4 class="text-sm font-extrabold text-charcoal">{{ g.guruName }}</h4>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-canvas border border-[#ECEAE4] text-subtext">NIP: {{ g.nip }}</span>
                    </div>
                    <div class="text-xs font-extrabold text-sky-dark mt-1 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-dark"></span>
                        {{ g.mapel }}
                    </div>
                    <div class="text-[11px] text-subtext mt-1">
                        Rombel Ajar: <span class="font-bold text-charcoal">{{ g.rombelList.join(', ') }}</span> • Ruang: {{ g.ruang }}
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto">
                    <span class="px-3 py-1.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-extrabold text-charcoal">
                        {{ g.totalJam }} Jam/Minggu
                    </span>
                    <button
                        type="button"
                        @click="$emit('showToast', `Status plotting untuk ${g.guruName} valid.`)"
                        class="px-3 py-1.5 rounded-xl bg-charcoal text-white text-xs font-bold hover:opacity-90 active:scale-95 transition-all cursor-pointer shadow-2xs"
                    >
                        Validasi
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: TAMBAH PLOTTING GURU MAPEL -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isGuruMapelModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
                @click.self="isGuruMapelModalOpen = false"
            >
                <div class="bg-white w-full max-w-md rounded-t-[32px] sm:rounded-[32px] p-5 sm:p-6 shadow-2xl space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#ECEAE4]">
                        <h3 class="text-base font-extrabold text-charcoal">Plotting Pengampu Mata Pelajaran</h3>
                        <button
                            type="button"
                            @click="isGuruMapelModalOpen = false"
                            class="w-8 h-8 rounded-full bg-canvas text-charcoal flex items-center justify-center hover:bg-muted font-bold cursor-pointer"
                        >
                            <LmsIcon name="x" className="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Guru Pengampu</label>
                            <select
                                v-model="guruMapelForm.teacherId"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="g in allGuruList" :key="g.id" :value="g.id">
                                    {{ g.name }} ({{ g.bidang }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Mata Pelajaran</label>
                            <select
                                v-model="guruMapelForm.subjectId"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="m in masterMapelList" :key="m.code ?? m.id" :value="m.id">
                                    [{{ m.code }}] {{ m.name }} ({{ m.jurusan }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Target Rombel yang Diajar (Pilih minimal 1)</label>
                            <div class="grid grid-cols-2 gap-2 bg-canvas p-2.5 rounded-2xl border border-[#ECEAE4] max-h-36 overflow-y-auto no-scrollbar">
                                <label
                                    v-for="r in filteredRombelList"
                                    :key="r.code"
                                    class="flex items-center gap-2 p-1.5 rounded-xl hover:bg-white cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        :value="r.id"
                                        v-model="guruMapelForm.rombelIds"
                                        class="rounded text-charcoal focus:ring-0"
                                    />
                                    <span class="text-xs font-bold text-charcoal">{{ r.name }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-extrabold text-charcoal mb-1">Total Jam / Minggu</label>
                                <input
                                    type="number"
                                    v-model="guruMapelForm.totalJam"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                                />
                            </div>
                            <div>
                                <label class="block font-extrabold text-charcoal mb-1">Ruangan Praktek</label>
                                <select
                                    v-model="guruMapelForm.ruang"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                                >
                                    <option v-for="r in masterRuanganList" :key="r" :value="r">
                                        {{ r }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isGuruMapelModalOpen = false"
                            class="flex-1 py-2.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-muted active:scale-95 transition-all cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="saveGuruMapel"
                            class="flex-1 py-2.5 rounded-xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs"
                        >
                            Simpan Penugasan
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
