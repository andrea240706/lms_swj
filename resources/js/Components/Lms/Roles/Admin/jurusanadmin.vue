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
const fieldErrors = ref({});
const jurusanForm = ref({
    code: '',
    name: '',
    kepalaLab: '',
    rombelCount: 0,
    siswaCount: 0,
});

const openAddModal = () => {
    isEditing.value = false;
    fieldErrors.value = {};
    jurusanForm.value = {
        code: '',
        name: '',
        kepalaLab: '',
        rombelCount: 0,
        siswaCount: 0,
    };
    isModalOpen.value = true;
};

const openEditModal = (item) => {
    isEditing.value = true;
    fieldErrors.value = {};
    jurusanForm.value = {
        ...JSON.parse(JSON.stringify(item)),
        kepalaLab: item.kepalaLab === '-' ? '' : item.kepalaLab,
    };
    isModalOpen.value = true;
};

const clearFieldError = (field) => {
    delete fieldErrors.value[field];
};

const saveJurusan = () => {
    fieldErrors.value = {};
    const code = jurusanForm.value.code.trim();
    const name = jurusanForm.value.name.trim();

    if (!code) {
        fieldErrors.value.code = 'Kode program wajib diisi.';
    } else if (code.length > 20) {
        fieldErrors.value.code = 'Kode maksimal 20 karakter.';
    }

    if (!name) {
        fieldErrors.value.name = 'Nama program wajib diisi.';
    }

    if (Object.keys(fieldErrors.value).length > 0) {
        return;
    }

    const onError = (errors) => {
        fieldErrors.value = {
            code: errors.code,
            name: errors.name,
            kepalaLab: errors.kepalaLab || errors.head_of_department_id,
        };
        emit('showToast', Object.values(errors)[0] || 'Program keahlian gagal disimpan.');
    };

    if (isEditing.value && jurusanForm.value.id) {
        router.patch(route('admin.departments.update', jurusanForm.value.id), {
            code,
            name,
            kepalaLab: jurusanForm.value.kepalaLab,
        }, {
            preserveScroll: true,
            onError,
            onSuccess: () => {
                isModalOpen.value = false;
                fieldErrors.value = {};
            },
        });
    } else {
        router.post(route('admin.departments.store'), {
            code,
            name,
            kepalaLab: jurusanForm.value.kepalaLab,
        }, {
            preserveScroll: true,
            onError,
            onSuccess: () => {
                isModalOpen.value = false;
                fieldErrors.value = {};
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
                <p class="text-xs text-subtext mt-0.5">Kelola program keahlian dan ketuanya. Tingkat kelas ditentukan saat membuat rombel.</p>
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
                    <p class="text-xs text-subtext mt-0.5">Ketua Program Keahlian: <strong>{{ j.kepalaLab === '-' ? 'Belum ditetapkan' : j.kepalaLab }}</strong></p>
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
                            <p class="text-xs text-subtext mt-0.5">Isi kode dan nama program. Ketua program bersifat opsional.</p>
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
                        <div class="grid grid-cols-1 gap-3">
                            <div>
                                <label for="department-code" class="block font-extrabold text-charcoal mb-1">
                                    Kode Program Keahlian <span class="text-blossom-dark">Wajib</span>
                                </label>
                                <input
                                    id="department-code"
                                    v-model="jurusanForm.code"
                                    type="text"
                                    :disabled="isEditing"
                                    maxlength="20"
                                    placeholder="Contoh: TBSM"
                                    @input="clearFieldError('code')"
                                    class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold disabled:opacity-60"
                                />
                                <p v-if="isEditing" class="text-[10px] text-subtext mt-1">Kode tidak dapat diubah setelah program dibuat.</p>
                                <p v-if="fieldErrors.code" class="text-[10px] font-bold text-blossom-dark mt-1">{{ fieldErrors.code }}</p>
                            </div>
                        </div>
                        <div>
                            <label for="department-name" class="block font-extrabold text-charcoal mb-1">
                                Nama Program Keahlian <span class="text-blossom-dark">Wajib</span>
                            </label>
                            <input
                                id="department-name"
                                v-model="jurusanForm.name"
                                type="text"
                                placeholder="Contoh: Teknik & Bisnis Sepeda Motor"
                                @input="clearFieldError('name')"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            />
                            <p v-if="fieldErrors.name" class="text-[10px] font-bold text-blossom-dark mt-1">{{ fieldErrors.name }}</p>
                        </div>
                        <div>
                            <label for="department-head" class="block font-extrabold text-charcoal mb-1">Ketua Program Keahlian <span class="font-medium text-subtext">(opsional)</span></label>
                            <select
                                id="department-head"
                                v-model="jurusanForm.kepalaLab"
                                @change="clearFieldError('kepalaLab')"
                                class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-3 py-2.5 text-xs text-charcoal focus:outline-none focus:border-charcoal/40 font-bold"
                            >
                                <option value="">Belum ditetapkan</option>
                                <option v-for="g in allGuruList" :key="g.nip" :value="g.name">
                                    {{ g.name }} ({{ g.bidang }})
                                </option>
                            </select>
                            <p v-if="fieldErrors.kepalaLab" class="text-[10px] font-bold text-blossom-dark mt-1">{{ fieldErrors.kepalaLab }}</p>
                            <p v-else class="text-[10px] text-subtext mt-1">Bisa ditetapkan nanti setelah akun guru tersedia.</p>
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
                            Simpan Program
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
