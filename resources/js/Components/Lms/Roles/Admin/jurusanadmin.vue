<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import { useLmsStore } from '@/Stores/lmsStateStore';
import AdminEmptyState from './AdminEmptyState.vue';

const emit = defineEmits(['showToast']);

const { selectedAcademicYearId, selectedAcademicYearLabel, departmentsList, rombelList, teachersList } = useLmsStore();

const allGuruList = computed(() => teachersList.value);
const filteredJurusanList = computed(() => {
    return departmentsList.value.map((jurusan) => {
        const rombels = rombelList.value.filter(
            (rombel) =>
                rombel.academicYearId === selectedAcademicYearId.value && rombel.jurusan === jurusan.code
        );

        return {
            ...jurusan,
            rombelCount: rombels.length,
            siswaCount: rombels.reduce((total, rombel) => total + (rombel.terisi || 0), 0),
        };
    });
});

const isModalOpen = ref(false);
const isEditing = ref(false);
const jurusanForm = ref({
    code: '',
    name: '',
    tingkat: '3 Tingkat (X, XI, XII)',
    kepalaLab: 'Hendra Gunawan, S.T',
    rombelCount: 0,
    siswaCount: 0,
});

const openAddModal = () => {
    isEditing.value = false;
    jurusanForm.value = {
        code: '',
        name: '',
        tingkat: '3 Tingkat (X, XI, XII)',
        kepalaLab: allGuruList.value[0]?.name || '',
        rombelCount: 0,
        siswaCount: 0,
    };
    isModalOpen.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    jurusanForm.value = JSON.parse(JSON.stringify(item));
    isModalOpen.value = true;
};

const saveJurusan = () => {
    if (!jurusanForm.value.code.trim() || !jurusanForm.value.name.trim()) {
        emit('showToast', 'Lengkapi kode dan nama program keahlian.');
        return;
    }

    const onError = (errors) => {
        emit('showToast', Object.values(errors)[0] || 'Program keahlian gagal disimpan.');
    };

    if (isEditing.value && jurusanForm.value.id) {
        router.patch(route('admin.departments.update', jurusanForm.value.id), {
            code: jurusanForm.value.code,
            name: jurusanForm.value.name,
            kepalaLab: jurusanForm.value.kepalaLab,
        }, {
            preserveScroll: true,
            onError,
            onSuccess: () => {
                isModalOpen.value = false;
            },
        });
    } else {
        router.post(route('admin.departments.store'), {
            code: jurusanForm.value.code,
            name: jurusanForm.value.name,
            kepalaLab: jurusanForm.value.kepalaLab,
        }, {
            preserveScroll: true,
            onError,
            onSuccess: () => {
                isModalOpen.value = false;
            },
        });
    }
};

const deleteJurusan = (code) => {
    const target = departmentsList.value.find((j) => j.code === code);
    if (!target?.id) {
        emit('showToast', 'Program keahlian tidak ditemukan.');
        return;
    }
    if (!window.confirm('Hapus program keahlian [' + target.name + ']? Tindakan ini tidak dapat dibatalkan.')) {
        return;
    }
    router.delete(route('admin.departments.destroy', target.id), {
        preserveScroll: true,
        onError: (errors) => emit('showToast', Object.values(errors)[0] || 'Program keahlian gagal dihapus.'),
    });
};

</script>

<template>
    <div class="space-y-4">
        <!-- Top Bar -->
        <div class="bg-white rounded-[26px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-charcoal">Program Keahlian</h3>
                <p class="text-xs text-subtext mt-0.5">Kelola program keahlian kejuruan, jenjang tingkat, dan kepala bengkel / laboratorium.</p>
                <p class="text-[11px] font-bold text-sky-dark mt-1">
                    Statistik Rombel &amp; Siswa: {{ selectedAcademicYearLabel }}
                </p>
            </div>

            <button
                type="button"
                @click="openAddModal"
                class="px-4 py-2 rounded-2xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs flex items-center gap-1.5 self-start sm:self-auto"
            >
                <span>+ Tambah Program Keahlian</span>
            </button>
        </div>

        <AdminEmptyState
            v-if="departmentsList.length === 0"
            title="Belum ada Program Keahlian"
            description="Tambahkan program keahlian agar rombel dan mata pelajaran dapat diatur sesuai bidang."
            icon="folder"
            action-label="+ Tambah Program Keahlian"
            @action="openAddModal"
        />

        <!-- Grid Cards -->
        <div v-if="departmentsList.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="j in filteredJurusanList"
                :key="j.code"
                class="bg-white rounded-[26px] p-5 border border-[#ECEAE4] soft-shadow flex flex-col justify-between hover:border-charcoal/30 transition-all"
            >
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-black px-2.5 py-1 rounded-xl bg-canvas border border-[#ECEAE4] text-charcoal">
                            Kode: {{ j.code }}
                        </span>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[11px] font-bold text-subtext mr-1">{{ j.tingkat }}</span>
                            <button
                                type="button"
                                @click="openEditModal(j)"
                                class="px-2.5 py-1 rounded-lg bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-white active:scale-95 transition-all cursor-pointer shadow-2xs"
                                title="Edit Program Keahlian"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                @click="deleteJurusan(j.code)"
                                class="px-2 py-1 rounded-lg bg-canvas border border-[#ECEAE4] text-[#D32F2F] hover:bg-blossom-light text-xs font-bold active:scale-95 transition-all cursor-pointer shadow-2xs"
                                title="Hapus Program Keahlian"
                            >
                                <LmsIcon name="trash" className="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                    <h4 class="text-base font-extrabold text-charcoal mt-1">{{ j.name }}</h4>
                    <p class="text-xs text-subtext mt-0.5">Kepala Bengkel / Lab: <strong>{{ j.kepalaLab }}</strong></p>
                </div>
                <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-[#F2F0EC] text-xs">
                    <div class="p-2.5 rounded-xl bg-canvas text-center">
                        <div class="font-black text-charcoal">{{ j.rombelCount }} Rombel</div>
                        <div class="text-[10px] text-subtext font-bold">Rombongan Belajar</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-canvas text-center">
                        <div class="font-black text-charcoal">{{ j.siswaCount }} Siswa</div>
                        <div class="text-[10px] text-subtext font-bold">Peserta Didik</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: TAMBAH / EDIT PROGRAM KEAHLIAN -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isModalOpen"
                class="fixed inset-0 bg-charcoal/50 backdrop-blur-xs z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
                @click.self="isModalOpen = false"
            >
                <div class="bg-white w-full max-w-lg rounded-t-[32px] sm:rounded-[32px] p-5 sm:p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto no-scrollbar">
                    <div class="flex items-center justify-between pb-3 border-b border-[#ECEAE4]">
                        <div>
                            <h3 class="text-base font-extrabold text-charcoal">
                                {{ isEditing ? 'Edit' : 'Tambah' }} Program Keahlian
                            </h3>
                            <p class="text-xs text-subtext mt-0.5">Konfigurasi program keahlian kejuruan.</p>
                        </div>
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="w-8 h-8 rounded-full bg-canvas text-charcoal flex items-center justify-center hover:bg-muted font-bold cursor-pointer"
                        >
                            <LmsIcon name="x" className="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-extrabold text-charcoal mb-1">Kode Program Keahlian</label>
                                <input
                                    v-model="jurusanForm.code"
                                    type="text"
                                    :disabled="isEditing"
                                    placeholder="Contoh: TBSM / RPL"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold disabled:opacity-60"
                                />
                            </div>
                            <div>
                                <label class="block font-extrabold text-charcoal mb-1">Jenjang Tingkat</label>
                                <input
                                    v-model="jurusanForm.tingkat"
                                    type="text"
                                    placeholder="3 Tingkat (X, XI, XII)"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                                />
                            </div>
                        </div>
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Nama Program Keahlian</label>
                            <input
                                v-model="jurusanForm.name"
                                type="text"
                                placeholder="Contoh: Teknik & Bisnis Sepeda Motor"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            />
                        </div>
                        <div>
                            <label class="block font-extrabold text-charcoal mb-1">Kepala Bengkel / Laboratorium</label>
                            <select
                                v-model="jurusanForm.kepalaLab"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option v-for="g in allGuruList" :key="g.nip" :value="g.name">
                                    {{ g.name }} ({{ g.bidang }})
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-2 pt-2">
                        <button
                            type="button"
                            @click="isModalOpen = false"
                            class="flex-1 py-2.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:bg-muted active:scale-95 transition-all cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="saveJurusan"
                            class="flex-1 py-2.5 rounded-xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs"
                        >
                            {{ isEditing ? 'Simpan Perubahan' : 'Tambahkan' }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
