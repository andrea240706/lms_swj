<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import LmsActionSheet from '@/Components/Lms/LmsActionSheet.vue';
import LmsBottomNav from '@/Components/Lms/LmsBottomNav.vue';
import LmsSidebar from '@/Components/Lms/LmsSidebar.vue';
import SiswaView from '@/Components/Lms/Roles/Siswa/SiswaView.vue';
import GuruView from '@/Components/Lms/Roles/Guru/GuruView.vue';
import WaliKelasView from '@/Components/Lms/Roles/WaliKelas/WaliKelasView.vue';
import KepsekView from '@/Components/Lms/Roles/Kepsek/KepsekView.vue';
import sidebaradmin from '@/Components/Lms/Roles/Admin/sidebaradmin.vue';
import dashboardadmin from '@/Components/Lms/Roles/Admin/dashboardadmin.vue';
import penggunaadmin from '@/Components/Lms/Roles/Admin/penggunaadmin.vue';
import tahunajaranadmin from '@/Components/Lms/Roles/Admin/tahunajaranadmin.vue';
import jurusanadmin from '@/Components/Lms/Roles/Admin/jurusanadmin.vue';
import rombeladmin from '@/Components/Lms/Roles/Admin/rombeladmin.vue';
import matapelajaranadmin from '@/Components/Lms/Roles/Admin/matapelajaranadmin.vue';
import jadwalpelajaranadmin from '@/Components/Lms/Roles/Admin/jadwalpelajaranadmin.vue';
import plottingguruadmin from '@/Components/Lms/Roles/Admin/plottingguruadmin.vue';
import walikelasadmin from '@/Components/Lms/Roles/Admin/walikelasadmin.vue';
import LmsTopBar from '@/Components/Lms/LmsTopBar.vue';
import LmsSettingsPage from '@/Components/Lms/LmsSettingsPage.vue';
import { useLmsStore } from '@/Stores/lmsStateStore';
import { notify } from '@/Utils/notify';

const props = defineProps({
    roles: {
        type: Object,
        required: true,
    },
    initialRole: {
        type: String,
        default: 'siswa',
    },
    days: {
        type: Array,
        default: () => [],
    },
    initialAssignments: {
        type: Array,
        default: () => [],
    },
    currentUser: {
        type: Object,
        default: null,
    },
    calendarEvents: {
        type: Object,
        default: () => ({}),
    },
    activeAcademicPeriod: {
        type: Object,
        default: null,
    },
    todayDate: {
        type: String,
        default: '',
    },
    todayDayNum: {
        type: Number,
        default: 0,
    },
    lmsData: {
        type: Object,
        default: null,
    },
});

// Active Role & Tab state
const currentRoleKey = ref(props.initialRole);
const activeTab = ref(props.roles[props.initialRole]?.tabs[0]?.id || 'home');
const previousTab = ref(null);

// Initialize selected day based on today or first day of current week
const todayInDays = props.days.find((d) => d.isToday);
const selectedDay = ref(todayInDays ? todayInDays.n : (props.days[0]?.n || 18));
const selectedDayDate = ref(todayInDays ? todayInDays.date : (props.days[0]?.date || ''));

// Desktop Sidebar state (Desktop only, hidden on mobile)
const isSidebarCollapsed = ref(false);

const toggleSidebar = () => {
    isSidebarCollapsed.value = !isSidebarCollapsed.value;
};

// Keyboard shortcut: Cmd+B / Ctrl+B to toggle sidebar
onMounted(() => {
    const handleKeydown = (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'b') {
            e.preventDefault();
            toggleSidebar();
        }
    };
    window.addEventListener('keydown', handleKeydown);
    onUnmounted(() => {
        window.removeEventListener('keydown', handleKeydown);
    });
});

// Interactive features state (Terpusat & Terhubung ke Seluruh Role)
const {
    initializeLmsData,
    academicYears,
    selectedAcademicYearId,
    setSelectedAcademicYear,
    materialsLock,
    assignments,
    submitStudentAssignment,
    gradeStudentAssignment,
    toggleMaterialLock,
} = useLmsStore();

// Sinkronkan data database ke seluruh modul data role SEBELUM komponen anak di-setup.
initializeLmsData(props.lmsData);

watch(
    () => props.lmsData,
    (lmsData) => {
        initializeLmsData(lmsData);
    },
    { deep: true }
);

// Modal / Action Sheet state
const actionSheet = ref({
    isOpen: false,
    type: '',
    data: {},
});

// Watch role change to reset activeTab
watch(currentRoleKey, (newRole) => {
    if (props.roles[newRole]?.tabs?.length) {
        activeTab.value = props.roles[newRole].tabs[0].id;
    }
});

const currentRole = computed(() => {
    return props.roles[currentRoleKey.value] || props.roles.siswa;
});

const selectRole = (roleKey) => {
    if (props.roles[roleKey]) {
        currentRoleKey.value = roleKey;
    }
    closeActionSheet();
};

// Guard against deprecated presensi tab
watch(
    () => activeTab.value,
    (tab) => {
        if (tab === 'presensi') {
            activeTab.value = 'home';
        }
    },
    { immediate: true }
);

const selectTab = (tabId) => {
    if (tabId === 'presensi') {
        activeTab.value = 'home';
        return;
    }
    activeTab.value = tabId === 'materi' ? 'mapel' : tabId;
};

const selectDay = (dayNum, dayDate = null) => {
    selectedDay.value = dayNum;
    if (dayDate) {
        selectedDayDate.value = dayDate;
    } else {
        const found = props.days.find((d) => d.n === dayNum);
        selectedDayDate.value = found ? found.date : '';
    }
};

// Action Sheet triggers
const openActionSheet = (type, data = {}) => {
    if (type === 'settings') {
        if (activeTab.value !== 'settings') {
            previousTab.value = activeTab.value;
        }
        activeTab.value = 'settings';
        actionSheet.value.isOpen = false;
        return;
    }

    actionSheet.value = {
        isOpen: true,
        type,
        data,
    };
};

const closeActionSheet = () => {
    actionSheet.value.isOpen = false;
};

const closeSettingsContent = () => {
    activeTab.value = previousTab.value || props.roles[currentRoleKey.value]?.tabs?.[0]?.id || 'home';
};

const handleLessonSheet = (title, subject) => {
    openActionSheet('lesson', { title, subject });
};

const handleUploadModal = (assignmentId) => {
    openActionSheet('upload_assignment', { assignmentId });
};

const handleSubmitAssignment = (assignmentId) => {
    submitStudentAssignment(assignmentId);
    handleShowToast('Tugas praktikum berhasil dikumpulkan ke guru pengampu.');
    closeActionSheet();
};

const handleGradeModal = (studentName) => {
    openActionSheet('teacher_grade', {
        studentName,
        score: 90,
        feedback: 'Pengerjaan modul sangat rapi dan struktur endpoint konsisten.',
    });
};

const handleSubmitGrade = (sheetData) => {
    const item = assignments.value[0];
    if (item) {
        gradeStudentAssignment(item.id, sheetData.score, sheetData.feedback);
        handleShowToast(`Nilai ${sheetData.score} berhasil disimpan & disinkronkan ke Leger Rombel.`);
    }
    closeActionSheet();
};

const handleShowToast = (message, title = 'Berhasil', type = 'success') => {
    notify.show({ message, title, type, model: 'toast' });
};

const handleLogout = () => {
    router.post(route('logout'));
};

const adminPageTitle = computed(() => {
    const map = {
        dashboard: 'Dashboard • Operasional Akademik Sekolah',
        home: 'Dashboard • Operasional Akademik Sekolah',
        settings: 'Pengaturan LMS',
        pengguna: 'Data Sekolah • Pengguna & Akun',
        tahunajaran: 'Data Sekolah • Tahun Ajaran',
        master_ta: 'Data Sekolah • Tahun Ajaran',
        jurusan: 'Data Sekolah • Program Keahlian',
        master_jurusan: 'Data Sekolah • Program Keahlian',
        master: 'Data Sekolah • Program Keahlian',
        rombel: 'Data Sekolah • Rombel / Kelas',
        master_rombel: 'Data Sekolah • Rombel / Kelas',
        matapelajaran: 'Data Sekolah • Mata Pelajaran',
        master_mapel: 'Data Sekolah • Mata Pelajaran',
        jadwalpelajaran: 'Penugasan • Jadwal Pelajaran Mingguan',
        penugasan_jadwal: 'Penugasan • Jadwal Pelajaran Mingguan',
        penugasan: 'Penugasan • Jadwal Pelajaran Mingguan',
        plottingguru: 'Penugasan • Guru & Mata Pelajaran',
        penugasan_guru: 'Penugasan • Guru & Mata Pelajaran',
        walikelas: 'Penugasan • Wali Kelas',
        penugasan_wali: 'Penugasan • Wali Kelas',
    };
    return map[activeTab.value] || 'Operasional Akademik Sekolah';
});
</script>

<template>
    <Head :title="`LMS SMK — ${currentRole.label} (${currentRole.userName})`" />

    <!-- Outer Page Container: Horizontal Shell on Desktop -->
    <div
        class="h-screen h-dvh max-h-screen bg-canvas flex flex-row relative font-sans text-charcoal select-none overflow-hidden"
    >
        <!-- Warm Ambient Top-Right Radial Glow -->
        <div
            class="pointer-events-none fixed -top-24 -right-24 w-96 h-96 rounded-full bg-[#FFE8D6] opacity-60 blur-3xl z-0"
        ></div>

        <!-- Desktop Sidebar (Hidden on mobile, visible on lg screens) -->
        <sidebaradmin
            v-if="currentRoleKey === 'admin'"
            class="hidden lg:flex"
            :role="currentRole"
            :activeTab="activeTab"
            :isCollapsed="isSidebarCollapsed"
            @selectTab="selectTab"
            @toggleCollapse="toggleSidebar"
            @openProfile="openActionSheet('profile', currentRole)"
            @openMenu="openActionSheet('role_switcher')"
            @openSettings="openActionSheet('settings', currentRole)"
            @logout="handleLogout"
        />
        <LmsSidebar
            v-else
            class="hidden lg:flex"
            :role="currentRole"
            :activeTab="activeTab"
            :isCollapsed="isSidebarCollapsed"
            @selectTab="selectTab"
            @toggleCollapse="toggleSidebar"
            @openProfile="openActionSheet('profile', currentRole)"
            @openMenu="openActionSheet('role_switcher')"
            @openSettings="openActionSheet('settings', currentRole)"
            @logout="handleLogout"
        />

        <!-- Main Responsive Application Container: Expands across desktop screen -->
        <main class="flex-1 flex flex-col h-full overflow-hidden min-w-0 relative z-10 w-full">
            <!-- Dynamic Role Viewport -->
            <div class="flex-1 flex flex-col h-full overflow-hidden w-full">
                <div v-if="activeTab === 'settings'" class="flex-1 flex flex-col overflow-hidden">
                    <LmsTopBar
                        :role="currentRole"
                        :isSidebarCollapsed="isSidebarCollapsed"
                        title="Pengaturan LMS"
                        :academicYears="academicYears"
                        :selectedAcademicYearId="selectedAcademicYearId"
                        :showAcademicYearSelector="currentRoleKey === 'admin'"
                        @update:selectedAcademicYearId="setSelectedAcademicYear"
                        @openMenu="openActionSheet('role_switcher')"
                        @openProfile="openActionSheet('profile', currentRole)"
                        @openSettings="openActionSheet('settings', currentRole)"
                        @toggleSidebar="toggleSidebar"
                    />
                    <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                        <div class="w-full max-w-[1800px] mx-auto">
                            <LmsSettingsPage
                                :role="currentRole"
                                :currentUser="currentUser"
                                @back="closeSettingsContent"
                                @logout="handleLogout"
                            />
                        </div>
                    </div>
                </div>

                <template v-else>
                <!-- 1. SISWA -->
                <SiswaView
                    v-if="currentRoleKey === 'siswa'"
                    :role="currentRole"
                    :activeTab="activeTab"
                    :selectedDay="selectedDay"
                    :selectedDayDate="selectedDayDate"
                    :days="days"
                    :calendarEvents="calendarEvents"
                    :activeAcademicPeriod="activeAcademicPeriod"
                    :assignments="props.initialAssignments"
                    :materialsLock="materialsLock"
                    :isSidebarCollapsed="isSidebarCollapsed"
                    @selectTab="selectTab"
                    @selectDay="selectDay"
                    @toggleSidebar="toggleSidebar"
                    @openLessonSheet="handleLessonSheet"
                    @openUploadModal="handleUploadModal"
                    @openMenu="openActionSheet('role_switcher')"
                    @openProfile="openActionSheet('profile', currentRole)"
                    @openSettings="openActionSheet('settings', currentRole)"
                />

                <!-- 2. GURU -->
                <GuruView
                    v-else-if="currentRoleKey === 'guru'"
                    :role="currentRole"
                    :activeTab="activeTab"
                    :selectedDay="selectedDay"
                    :selectedDayDate="selectedDayDate"
                    :days="days"
                    :calendarEvents="calendarEvents"
                    :activeAcademicPeriod="activeAcademicPeriod"
                    :materialsLock="materialsLock"
                    :isSidebarCollapsed="isSidebarCollapsed"
                    @selectTab="selectTab"
                    @selectDay="selectDay"
                    @toggleLock="toggleMaterialLock"
                    @toggleSidebar="toggleSidebar"
                    @openGradeModal="handleGradeModal"
                    @openMenu="openActionSheet('role_switcher')"
                    @openProfile="openActionSheet('profile', currentRole)"
                    @openSettings="openActionSheet('settings', currentRole)"
                />

                <!-- 3. WALI KELAS -->
                <WaliKelasView
                    v-else-if="currentRoleKey === 'wali_kelas'"
                    :role="currentRole"
                    :activeTab="activeTab"
                    :isSidebarCollapsed="isSidebarCollapsed"
                    @selectTab="selectTab"
                    @toggleSidebar="toggleSidebar"
                    @openMenu="openActionSheet('role_switcher')"
                    @openProfile="openActionSheet('profile', currentRole)"
                    @openSettings="openActionSheet('settings', currentRole)"
                    @showToast="handleShowToast"
                />

                <!-- 4. KEPALA SEKOLAH -->
                <KepsekView
                    v-else-if="currentRoleKey === 'kepsek'"
                    :role="currentRole"
                    :activeTab="activeTab"
                    :isSidebarCollapsed="isSidebarCollapsed"
                    @selectTab="selectTab"
                    @toggleSidebar="toggleSidebar"
                    @openMenu="openActionSheet('role_switcher')"
                    @openProfile="openActionSheet('profile', currentRole)"
                    @openSettings="openActionSheet('settings', currentRole)"
                    @showToast="handleShowToast"
                />

                <!-- 5. ADMINISTRATOR -->
                <div
                    v-else-if="currentRoleKey === 'admin'"
                    class="flex-1 flex flex-col overflow-hidden"
                >
                    <LmsTopBar
                        :role="currentRole"
                        :isSidebarCollapsed="isSidebarCollapsed"
                        :title="adminPageTitle"
                        :academicYears="academicYears"
                        :selectedAcademicYearId="selectedAcademicYearId"
                        :showAcademicYearSelector="true"
                        @update:selectedAcademicYearId="setSelectedAcademicYear"
                        @openMenu="openActionSheet('role_switcher')"
                        @openProfile="openActionSheet('profile', currentRole)"
                        @openSettings="openActionSheet('settings', currentRole)"
                        @toggleSidebar="toggleSidebar"
                    />

                    <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                        <div class="w-full max-w-[1800px] mx-auto">
                            <dashboardadmin
                                v-if="activeTab === 'dashboard' || activeTab === 'home'"
                                @selectTab="selectTab"
                                @showToast="handleShowToast"
                            />
                            <penggunaadmin
                                v-else-if="activeTab === 'pengguna'"
                                @showToast="handleShowToast"
                            />
                            <tahunajaranadmin
                                v-else-if="activeTab === 'tahunajaran' || activeTab === 'master_ta'"
                                @showToast="handleShowToast"
                            />
                            <jurusanadmin
                                v-else-if="activeTab === 'jurusan' || activeTab === 'master_jurusan' || activeTab === 'master'"
                                @showToast="handleShowToast"
                            />
                            <rombeladmin
                                v-else-if="activeTab === 'rombel' || activeTab === 'master_rombel'"
                                @selectTab="selectTab"
                                @showToast="handleShowToast"
                            />
                            <matapelajaranadmin
                                v-else-if="activeTab === 'matapelajaran' || activeTab === 'master_mapel'"
                                @showToast="handleShowToast"
                            />
                            <jadwalpelajaranadmin
                                v-else-if="activeTab === 'jadwalpelajaran' || activeTab === 'penugasan_jadwal' || activeTab === 'penugasan'"
                                @selectTab="selectTab"
                                @showToast="handleShowToast"
                            />
                            <plottingguruadmin
                                v-else-if="activeTab === 'plottingguru' || activeTab === 'penugasan_guru'"
                                @selectTab="selectTab"
                                @showToast="handleShowToast"
                            />
                            <walikelasadmin
                                v-else-if="activeTab === 'walikelas' || activeTab === 'penugasan_wali'"
                                @selectTab="selectTab"
                                @showToast="handleShowToast"
                            />
                        </div>
                    </div>
                </div>
                </template>

                <!-- Floating Pill Bottom Navigation Bar (Mobile / Tablet only, hidden on lg screens where Sidebar is active) -->
                <LmsBottomNav
                    class="lg:hidden"
                    :tabs="currentRole.tabs"
                    :activeTab="activeTab"
                    @selectTab="selectTab"
                />
            </div>
        </main>

        <!-- Dynamic Action Sheet / Bottom Modal -->
        <LmsActionSheet
            :isOpen="actionSheet.isOpen"
            :sheetType="actionSheet.type"
            :sheetData="actionSheet.data"
            :roles="roles"
            :activeRole="currentRoleKey"
            @close="closeActionSheet"
            @submitAssignment="handleSubmitAssignment"
            @submitGrade="handleSubmitGrade"
            @selectRole="selectRole"
            @openSettings="openActionSheet('settings', currentRole)"
            @logout="handleLogout"
        />
    </div>
</template>
