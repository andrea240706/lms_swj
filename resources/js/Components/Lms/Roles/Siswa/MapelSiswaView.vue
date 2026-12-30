<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import LmsTopBar from '@/Components/Lms/LmsTopBar.vue';
import LmsVideoEmbed from '@/Components/Lms/Shared/LmsVideoEmbed.vue';
import LmsCountdownBadge from '@/Components/Lms/Shared/LmsCountdownBadge.vue';
import LmsUploadProgress from '@/Components/Lms/Shared/LmsUploadProgress.vue';
import { notify } from '@/Utils/notify';

const props = defineProps({
    role: {
        type: Object,
        required: true,
    },
    isSidebarCollapsed: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['openMenu', 'openProfile', 'toggleSidebar', 'openSettings']);

const page = usePage();

// ===== REAL COURSES FROM DATABASE =====
const mapelList = computed(() => {
    const value = page.props.siswaCourses;
    return Array.isArray(value) ? value : [];
});

// Navigation views: 'list' | 'mapel_detail' | 'meeting_detail'
const currentView = ref('list');
const selectedMapelId = ref(null);
const selectedMeetingId = ref(null);
const searchQuery = ref('');

const showToast = (msg, type = 'success', title = 'Berhasil') => {
    notify.show({ message: msg, type, title, model: 'toast' });
};

const selectedMapel = computed(() =>
    mapelList.value.find((m) => m.id === selectedMapelId.value) || null
);

const selectedMeeting = computed(() => {
    if (!selectedMapel.value) return null;
    return selectedMapel.value.meetings?.find((mt) => mt.id === selectedMeetingId.value) || null;
});

const filteredMapelList = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    return mapelList.value.filter((m) => {
        return (
            !query ||
            m.name.toLowerCase().includes(query) ||
            m.teacher.toLowerCase().includes(query) ||
            m.code.toLowerCase().includes(query)
        );
    });
});

// ===== NAVIGATION =====
const openMapel = (mapelId) => {
    selectedMapelId.value = mapelId;
    currentView.value = 'mapel_detail';
};

const openMeeting = (meeting) => {
    if (meeting.is_locked) {
        showToast('Pertemuan ini masih dikunci oleh guru pengampu.', 'error', 'Terkunci');
        return;
    }
    selectedMeetingId.value = meeting.id;
    currentView.value = 'meeting_detail';
};

const backToMapelList = () => {
    currentView.value = 'list';
    selectedMapelId.value = null;
    selectedMeetingId.value = null;
};

const backToMeetingList = () => {
    currentView.value = 'mapel_detail';
    selectedMeetingId.value = null;
};

// ===== HELPERS =====
const fileTone = (extension) => {
    const value = String(extension ?? '').toLowerCase();

    if (value === 'pdf') return 'bg-red-100 text-red-600';
    if (['doc', 'docx', 'odt', 'rtf', 'txt', 'md'].includes(value)) return 'bg-sky-light text-sky-dark';
    if (['xls', 'xlsx', 'csv', 'ods'].includes(value)) return 'bg-sage-light text-sage-dark';
    if (['ppt', 'pptx', 'odp'].includes(value)) return 'bg-[#FFF3E0] text-[#E65100]';
    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(value)) return 'bg-blossom-light text-blossom-dark';
    if (['mp3', 'wav', 'ogg', 'mp4', 'webm', 'mov'].includes(value)) return 'bg-[#EDE7F6] text-[#5E35B1]';

    return 'bg-muted text-charcoal';
};

const materialTypeInfo = (material) => {
    if (material.content_html) {
        return { label: 'Halaman Teks', icon: 'text', tone: 'bg-lavender-light text-lavender-dark' };
    }
    if (material.link_url) {
        return { label: 'Tautan URL', icon: 'link', tone: 'bg-sage-light text-sage-dark' };
    }
    return { label: 'File Materi', icon: 'book', tone: 'bg-sky-light text-sky-dark' };
};

const providerLabel = (provider) => {
    const map = {
        youtube: 'YouTube',
        tiktok: 'TikTok',
        instagram: 'Instagram',
        drive: 'Google Drive',
    };
    return map[provider] || 'Video Pembelajaran';
};

const formatDateTime = (value) => {
    if (!value) return '-';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return String(value);
    return (
        d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        }) +
        ', ' +
        d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) +
        ' WIB'
    );
};

const gradeFromScore = (score) => {
    if (score === null || score === undefined || score === '') return '-';
    const n = Number(score);
    return n >= 90 ? 'A' : n >= 80 ? 'B' : n >= 70 ? 'C' : n >= 60 ? 'D' : 'E';
};

// ===== UPLOAD ASSIGNMENT MODAL =====
const isUploadModalOpen = ref(false);
const uploadTarget = ref({ assignment: null });
const droppedFile = ref(null);
const rawUploadFile = ref(null);
const uploadLinkUrl = ref('');
const uploadNote = ref('');
const uploadProgress = ref(0);
const isUploading = ref(false);
const uploadError = ref('');
const isDragOver = ref(false);
const fileInputRef = ref(null);

const openUpload = (assignment) => {
    uploadTarget.value = { assignment };
    droppedFile.value = null;
    rawUploadFile.value = null;
    uploadLinkUrl.value = assignment.user_submission?.link_url ?? '';
    uploadNote.value = assignment.user_submission?.note ?? '';
    uploadProgress.value = 0;
    isUploading.value = false;
    uploadError.value = '';
    isDragOver.value = false;
    isUploadModalOpen.value = true;
};

const onDragOver = (e) => {
    e.preventDefault();
    isDragOver.value = true;
};
const onDragLeave = () => {
    isDragOver.value = false;
};
const onDrop = (e) => {
    e.preventDefault();
    isDragOver.value = false;
    const files = e.dataTransfer?.files;
    if (files && files.length > 0) {
        rawUploadFile.value = files[0];
        droppedFile.value = { name: files[0].name, size: files[0].size, type: files[0].type };
    }
};
const onFileInputChange = (e) => {
    const files = e.target.files;
    if (files && files.length > 0) {
        rawUploadFile.value = files[0];
        droppedFile.value = { name: files[0].name, size: files[0].size, type: files[0].type };
    }
};
const cancelUpload = () => {
    isUploading.value = false;
    uploadProgress.value = 0;
};

const formatFileSize = (bytes) => {
    if (!bytes || bytes <= 0) return '0 KB';
    if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

const submitHomework = async () => {
    const assignment = uploadTarget.value.assignment;
    if (!assignment) return;

    const assignmentMode = assignment.submission_mode ?? 'both';

    if (assignmentMode === 'file' && !rawUploadFile.value) {
        showToast('Guru mewajibkan pengumpulan berkas tugas.', 'error', 'Perhatian');
        return;
    }
    if (assignmentMode === 'link' && !uploadLinkUrl.value.trim()) {
        showToast('Guru mewajibkan pengumpulan tautan tugas.', 'error', 'Perhatian');
        return;
    }
    if (assignmentMode === 'both' && !rawUploadFile.value && !uploadLinkUrl.value.trim()) {
        showToast('Harap sertakan berkas file atau isi tautan tugas.', 'error', 'Perhatian');
        return;
    }

    isUploading.value = true;
    uploadError.value = '';
    uploadProgress.value = 15;

    try {
        const formData = new FormData();
        if (rawUploadFile.value) {
            formData.append('file', rawUploadFile.value);
        }
        if (uploadLinkUrl.value.trim()) {
            formData.append('link_url', uploadLinkUrl.value.trim());
        }
        if (uploadNote.value.trim()) {
            formData.append('note', uploadNote.value.trim());
        }

        const response = await axios.post(route('assignments.submit', assignment.id), formData, {
            headers: { 'Content-Type': 'multipart/form-data', Accept: 'application/json' },
            onUploadProgress: (progressEvent) => {
                if (progressEvent.total) {
                    uploadProgress.value = Math.max(15, Math.round((progressEvent.loaded * 100) / progressEvent.total));
                }
            },
        });

        uploadProgress.value = 100;
        showToast(response.data?.message || 'Tugas berhasil dikirim ke guru!');

        router.reload({
            only: ['siswaCourses', 'initialAssignments'],
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                isUploadModalOpen.value = false;
                isUploading.value = false;
                uploadProgress.value = 0;
                droppedFile.value = null;
                rawUploadFile.value = null;
                uploadLinkUrl.value = '';
                uploadNote.value = '';
            },
        });
    } catch (err) {
        uploadError.value = err.response?.data?.message || 'Gagal mengirim tugas. Periksa kembali isian Anda.';
        isUploading.value = false;
        showToast(uploadError.value, 'error', 'Gagal');
    }
};
</script>

<template>
    <div class="flex-1 flex flex-col h-full overflow-hidden relative">
        <!-- ======================================================== -->
        <!-- LEVEL 1: DAFTAR MATA PELAJARAN                           -->
        <!-- ======================================================== -->
        <template v-if="currentView === 'list'">
            <div class="flex-1 flex flex-col h-full overflow-hidden">
                <LmsTopBar
                    :role="role"
                    title="Mata Pelajaran"
                    :isSidebarCollapsed="isSidebarCollapsed"
                    @toggleSidebar="$emit('toggleSidebar')"
                    @openMenu="$emit('openMenu')"
                    @openProfile="$emit('openProfile')"
                    @openSettings="$emit('openSettings')"
                    class="shrink-0"
                />

                <div class="px-4 sm:px-6 lg:px-8 xl:px-10 shrink-0">
                    <div class="w-full max-w-[1800px] mx-auto">
                        <div class="hero-sage rounded-[28px] py-7 px-6 sm:py-8 sm:px-8 soft-shadow mb-3 relative overflow-hidden flex flex-col justify-center min-h-[115px]">
                            <div class="relative z-10">
                                <h2 class="text-[20px] sm:text-[23px] font-black text-charcoal leading-tight">
                                    Mata Pelajaran &amp; Pembelajaran
                                </h2>
                                <p class="text-xs sm:text-[13px] text-charcoal/80 mt-1.5 max-w-xl leading-relaxed">
                                    Pilih mata pelajaran untuk mengakses materi, video, dan aktivitas pembelajaran yang disiapkan guru.
                                </p>
                            </div>
                            <div class="absolute -right-3 -bottom-3 w-20 h-20 rounded-full bg-white/30 pointer-events-none"></div>
                        </div>

                        <!-- Search Input -->
                        <div class="mb-3 flex flex-col sm:flex-row sm:items-center">
                            <div class="relative w-full sm:max-w-xs">
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Cari mapel atau guru pengampu..."
                                    class="w-full bg-white rounded-2xl px-4 py-2 text-xs text-charcoal placeholder:text-subtext/70 border border-[#ECEAE4] soft-shadow focus:outline-none focus:border-charcoal/40 transition-colors"
                                />
                                <span
                                    v-if="searchQuery"
                                    @click="searchQuery = ''"
                                    class="absolute right-3.5 top-2 text-subtext text-xs cursor-pointer font-bold"
                                >
                                    ✕
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8 pt-1">
                    <div class="w-full max-w-[1800px] mx-auto">
                        <div v-if="filteredMapelList.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                            <div
                                v-for="mapel in filteredMapelList"
                                :key="mapel.id"
                                @click="openMapel(mapel.id)"
                                class="bg-white rounded-[26px] p-4 sm:p-5 border border-[#ECEAE4] soft-shadow cursor-pointer hover:border-charcoal/30 active:scale-[0.99] transition-all relative overflow-hidden group flex flex-col justify-between"
                            >
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full border" :class="mapel.badgeColor">
                                            {{ mapel.code }}
                                        </span>
                                        <span class="text-[11px] font-bold text-subtext">
                                            {{ mapel.totalMeetings }} Pertemuan
                                        </span>
                                    </div>
                                    <h3 class="text-[16px] font-extrabold text-charcoal leading-snug group-hover:text-black">
                                        {{ mapel.name }}
                                    </h3>
                                </div>

                                <div class="mt-4">
                                    <div class="flex items-center gap-2.5 pt-2.5 border-t border-[#F2F0EC]">
                                        <div class="w-8 h-8 rounded-full bg-canvas border border-[#E6E4DF] flex items-center justify-center font-extrabold text-xs text-charcoal shrink-0">
                                            {{ mapel.teacher.charAt(0).toUpperCase() }}
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-xs font-bold text-charcoal truncate">{{ mapel.teacher }}</div>
                                            <div class="text-[10px] text-subtext truncate">{{ mapel.dayTime }} • {{ mapel.room }}</div>
                                        </div>
                                        <div class="w-7 h-7 rounded-full bg-canvas flex items-center justify-center text-charcoal group-hover:bg-charcoal group-hover:text-white transition-colors shrink-0">
                                            <LmsIcon name="arrowUpRight" className="w-3.5 h-3.5" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="text-center py-10 bg-white rounded-3xl border border-dashed border-[#ECEAE4] p-6"
                        >
                            <p class="text-xs font-bold text-charcoal">
                                {{ mapelList.length ? 'Tidak ada mata pelajaran yang cocok dengan pencarian.' : 'Belum ada mata pelajaran terdaftar untuk rombel Anda.' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ======================================================== -->
        <!-- LEVEL 2: DETAIL MAPEL & DAFTAR PERTEMUAN                 -->
        <!-- ======================================================== -->
        <template v-else-if="currentView === 'mapel_detail' && selectedMapel">
            <header class="px-4 sm:px-6 lg:px-8 xl:px-10 pt-3 pb-3 shrink-0">
                <div class="w-full max-w-[1800px] mx-auto flex items-center justify-between">
                    <button
                        type="button"
                        @click="backToMapelList"
                        class="flex items-center gap-1.5 text-xs font-bold text-charcoal px-3 py-1.5 rounded-full bg-white border border-[#ECEAE4] soft-shadow hover:bg-canvas transition-colors cursor-pointer"
                    >
                        <LmsIcon name="back" className="w-3.5 h-3.5" />
                        <span>Daftar Mapel</span>
                    </button>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                <div class="w-full max-w-[1800px] mx-auto">
                    <div
                        class="rounded-[28px] p-5 relative overflow-hidden soft-shadow mb-5"
                        :class="selectedMapel.heroBg"
                    >
                        <div class="flex items-center justify-between">
                            <span class="inline-block bg-white/95 px-3 py-1 rounded-full text-[10px] font-extrabold text-charcoal shadow-2xs">
                                {{ selectedMapel.semester }}
                            </span>
                            <span class="text-[11px] font-bold text-charcoal/80">
                                {{ selectedMapel.totalMeetings }} Pertemuan
                            </span>
                        </div>

                        <h2 class="text-[20px] font-extrabold text-charcoal mt-3 leading-tight">
                            {{ selectedMapel.name }}
                        </h2>
                        <p class="text-xs font-semibold text-charcoal/75 mt-1">
                            {{ selectedMapel.room }} • {{ selectedMapel.rombel_name }}
                        </p>

                        <div class="mt-3 pt-3 border-t border-charcoal/10 flex items-center justify-between text-[11px] font-semibold text-charcoal/80 flex-wrap gap-2">
                            <span class="flex items-center gap-1.5">
                                <LmsIcon name="user" className="w-3.5 h-3.5 text-charcoal/70" />
                                <span>{{ selectedMapel.teacher }}</span>
                            </span>
                            <span class="flex items-center gap-1.5">
                                <LmsIcon name="clock" className="w-3.5 h-3.5 text-charcoal/70" />
                                <span>{{ selectedMapel.dayTime }}</span>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-[16px] font-extrabold text-charcoal">Daftar Pertemuan</h3>
                        <span class="text-xs font-bold text-subtext">{{ selectedMapel.meetings.length }} Sesi</span>
                    </div>

                    <div v-if="selectedMapel.meetings.length" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div
                            v-for="mt in selectedMapel.meetings"
                            :key="mt.id"
                            @click="openMeeting(mt)"
                            class="bg-white rounded-[24px] p-4 sm:p-5 border border-[#ECEAE4] soft-shadow cursor-pointer hover:border-charcoal/30 active:scale-[0.99] transition-all flex flex-col justify-between"
                            :class="mt.is_locked ? 'opacity-70' : ''"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-xs font-extrabold text-charcoal">
                                        Pertemuan {{ mt.number }} • {{ mt.date_label }}
                                    </span>
                                    <span v-if="mt.is_locked" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-muted text-subtext">
                                        🔒 Terkunci
                                    </span>
                                </div>

                                <h4 class="text-[14px] font-extrabold text-charcoal leading-snug">
                                    {{ mt.title }}
                                </h4>

                                <p v-if="mt.summary" class="text-xs text-subtext mt-1.5 line-clamp-2 leading-relaxed">
                                    {{ mt.summary }}
                                </p>
                            </div>

                            <!-- Hanya tampilkan pill untuk aktivitas yang benar-benar ada di DB -->
                            <div class="mt-4 pt-3 border-t border-[#F2F0EC] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        v-if="mt.materials?.length"
                                        class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-light text-sky-dark border border-[#C2E0E8] flex items-center gap-1"
                                    >
                                        <LmsIcon name="file" className="w-3 h-3" />
                                        <span>{{ mt.materials.length }} Materi</span>
                                    </span>
                                    <span
                                        v-if="mt.assignment"
                                        class="text-[10px] font-bold px-2 py-0.5 rounded-full border flex items-center gap-1"
                                        :class="mt.assignment.user_submission ? 'bg-sage-light text-sage-dark border-[#C8DFCD]' : 'bg-blossom-light text-blossom-dark border-[#F3C6C6]'"
                                    >
                                        <LmsIcon name="task" className="w-3 h-3" />
                                        <span>{{ mt.assignment.user_submission ? 'Tugas Terkirim' : 'Tugas' }}</span>
                                    </span>
                                    <span
                                        v-if="mt.videos?.length"
                                        class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FF0000]/10 text-[#CC0000] border border-[#FF0000]/20 flex items-center gap-1"
                                    >
                                        <LmsIcon name="play" className="w-2.5 h-2.5 fill-current" />
                                        <span>Video</span>
                                    </span>
                                </div>

                                <span class="text-xs font-extrabold text-charcoal flex items-center gap-0.5 shrink-0">
                                    {{ mt.is_locked ? 'Terkunci' : 'Buka' }}
                                    <LmsIcon v-if="!mt.is_locked" name="arrowUpRight" className="w-3 h-3 text-subtext" />
                                </span>
                            </div>
                        </div>
                    </div>

                    <div v-else class="bg-white rounded-[24px] border border-dashed border-[#ECEAE4] p-8 text-center">
                        <p class="text-xs font-bold text-charcoal">Belum ada pertemuan pada mata pelajaran ini.</p>
                    </div>
                </div>
            </div>
        </template>

        <!-- ======================================================== -->
        <!-- LEVEL 3: DETAIL PERTEMUAN (HANYA AKTIVITAS YANG ADA)     -->
        <!-- ======================================================== -->
        <template v-else-if="currentView === 'meeting_detail' && selectedMapel && selectedMeeting">
            <header class="px-4 sm:px-6 lg:px-8 xl:px-10 pt-3 pb-3 shrink-0">
                <div class="w-full max-w-[1800px] mx-auto flex items-center justify-between">
                    <button
                        type="button"
                        @click="backToMeetingList"
                        class="flex items-center gap-1.5 text-xs font-bold text-charcoal px-3 py-1.5 rounded-full bg-white border border-[#ECEAE4] soft-shadow hover:bg-canvas transition-colors cursor-pointer"
                    >
                        <LmsIcon name="back" className="w-3.5 h-3.5" />
                        <span>Pertemuan {{ selectedMapel.name }}</span>
                    </button>
                    <span class="text-xs font-extrabold text-subtext">
                        {{ selectedMeeting.time }}
                    </span>
                </div>
            </header>

            <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                <div class="w-full max-w-[1800px] mx-auto space-y-4">
                    <!-- TOP CARD UI -->
                    <div
                        class="rounded-[28px] p-5 relative overflow-hidden soft-shadow"
                        :class="selectedMapel.heroBg"
                    >
                        <div class="flex items-center justify-between">
                            <span class="inline-block bg-white/95 px-3 py-1 rounded-full text-[11px] font-extrabold text-charcoal shadow-2xs">
                                Pertemuan {{ selectedMeeting.number }} • {{ selectedMeeting.date_label }}
                            </span>
                        </div>

                        <h2 class="text-[18px] font-extrabold text-charcoal mt-3 leading-tight">
                            {{ selectedMeeting.title }}
                        </h2>
                        <p v-if="selectedMeeting.summary" class="text-xs font-medium text-charcoal/80 mt-1 leading-relaxed">
                            {{ selectedMeeting.summary }}
                        </p>

                        <div class="mt-3 pt-3 border-t border-charcoal/10 flex items-center justify-between text-[11px] font-semibold text-charcoal/80">
                            <span class="flex items-center gap-1.5">
                                <LmsIcon name="user" className="w-3.5 h-3.5 text-charcoal/70" />
                                <span>{{ selectedMapel.teacher }}</span>
                            </span>
                            <span class="flex items-center gap-1.5">
                                <LmsIcon name="home" className="w-3.5 h-3.5 text-charcoal/70" />
                                <span>{{ selectedMapel.room }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- DYNAMIC ACTIVITY FEED (TANPA JEJAK AKTIVITAS KOSONG) -->
                    <div class="bg-white rounded-[26px] border border-[#ECEAE4] soft-shadow divide-y divide-[#ECEAE4] overflow-hidden">
                        <div class="px-5 sm:px-6 py-3.5 bg-[#FAF9F6] flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-charcoal"></span>
                                <span class="text-xs font-extrabold text-charcoal uppercase tracking-wider">Aktivitas &amp; Sumber Pembelajaran</span>
                            </div>
                            <span class="text-[11px] font-bold text-subtext">Pertemuan {{ selectedMeeting.number }}</span>
                        </div>

                        <!-- Empty state jika guru belum menambahkan materi/aktivitas apapun -->
                        <div v-if="!selectedMeeting.activities?.length" class="p-8 text-center">
                            <div class="w-11 h-11 rounded-full bg-canvas border border-[#ECEAE4] text-subtext flex items-center justify-center mx-auto mb-2.5">
                                <LmsIcon name="book" className="w-5 h-5" />
                            </div>
                            <p class="text-xs font-extrabold text-charcoal">Belum ada materi atau aktivitas</p>
                            <p class="text-[11px] text-subtext mt-0.5">Guru pengampu belum menambahkan materi pembelajaran untuk pertemuan ini.</p>
                        </div>

                        <template v-else>
                            <div
                                v-for="activity in selectedMeeting.activities"
                                :key="activity.uid"
                                class="p-5 sm:p-6 hover:bg-[#FAF9F6]/50 transition-colors"
                            >
                                <!-- 1. MATERIAL -->
                                <div v-if="activity.kind === 'material'" class="flex items-start gap-3 sm:gap-4">
                                    <div
                                        class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 mt-0.5"
                                        :class="materialTypeInfo(activity.data).tone"
                                    >
                                        <LmsIcon :name="materialTypeInfo(activity.data).icon" className="w-4 h-4" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2 flex-wrap">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h3 class="text-sm font-extrabold text-charcoal leading-snug">{{ activity.data.title }}</h3>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-canvas text-subtext border border-[#ECEAE4]">
                                                    {{ materialTypeInfo(activity.data).label }}
                                                </span>
                                            </div>
                                            <LmsCountdownBadge
                                                v-if="activity.data.available_from"
                                                :targetDate="activity.data.available_from"
                                                mode="release"
                                            />
                                        </div>

                                        <p v-if="activity.data.description" class="text-xs text-charcoal/80 mt-1.5 leading-relaxed">
                                            {{ activity.data.description }}
                                        </p>

                                        <!-- Countdown Lock -->
                                        <div
                                            v-if="activity.data.available_from && new Date(activity.data.available_from) > new Date()"
                                            class="mt-3 p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200 flex items-center justify-between gap-2 flex-wrap"
                                        >
                                            <div class="flex items-center gap-2">
                                                <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                                    <LmsIcon name="lock" className="w-3.5 h-3.5" />
                                                </span>
                                                <div>
                                                    <div class="text-xs font-bold text-amber-900">Materi Terkunci Sementara</div>
                                                    <div class="text-[10px] text-amber-700">Materi ini belum dapat diakses sebelum waktu rilis tiba.</div>
                                                </div>
                                            </div>
                                            <LmsCountdownBadge :targetDate="activity.data.available_from" mode="release" />
                                        </div>

                                        <template v-else>
                                            <div v-if="activity.data.content_html" class="mt-2.5 p-3.5 bg-canvas/60 rounded-xl border border-[#ECEAE4] prose prose-sm max-w-none text-charcoal leading-relaxed" v-html="activity.data.content_html"></div>

                                            <div v-if="activity.data.link_url" class="mt-2.5">
                                                <a
                                                    :href="activity.data.link_url"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-[#ECEAE4] rounded-xl text-xs font-bold text-sky-dark hover:bg-canvas transition-colors shadow-2xs"
                                                >
                                                    <LmsIcon name="link" className="w-3.5 h-3.5 text-sky-dark" />
                                                    <span>Buka Tautan: {{ activity.data.link_url }}</span>
                                                    <span class="text-xs">↗</span>
                                                </a>
                                            </div>

                                            <div
                                                v-if="activity.data.files?.length || (activity.data.files_count ?? 0) > 0"
                                                class="mt-3 space-y-2 border-t border-[#ECEAE4] pt-3"
                                            >
                                                <p class="text-[10px] font-extrabold uppercase tracking-wide text-subtext">Berkas materi</p>
                                                <a
                                                    v-for="file in activity.data.files"
                                                    :key="file.id"
                                                    :href="file.download_url"
                                                    :download="file.original_name"
                                                    class="flex w-full items-center gap-3 rounded-xl bg-white border border-[#ECEAE4] px-3 py-2.5 text-left hover:border-charcoal/40 hover:bg-canvas/50 transition-colors shadow-2xs"
                                                >
                                                    <span
                                                        class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-[9px] shrink-0"
                                                        :class="fileTone(file.extension)"
                                                    >
                                                        {{ file.extension }}
                                                    </span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block text-xs font-bold text-charcoal break-all">{{ file.original_name }}</span>
                                                        <span class="block text-[10px] text-subtext">{{ file.human_size }}</span>
                                                    </span>
                                                    <span class="flex items-center gap-1 text-[10px] font-bold text-sky-dark shrink-0">
                                                        <LmsIcon name="download" className="w-3.5 h-3.5" />
                                                        Unduh
                                                    </span>
                                                </a>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- 2. VIDEO -->
                                <div v-else-if="activity.kind === 'video'" class="flex items-start gap-3 sm:gap-4">
                                    <div class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0 mt-0.5">
                                        <LmsIcon name="play" className="w-4 h-4 fill-current ml-0.5" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2 flex-wrap">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <h3 class="text-sm font-extrabold text-charcoal leading-snug">{{ activity.data.title }}</h3>
                                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">
                                                    {{ providerLabel(activity.data.provider) }}
                                                </span>
                                            </div>
                                            <LmsCountdownBadge
                                                v-if="activity.data.available_from"
                                                :targetDate="activity.data.available_from"
                                                mode="release"
                                            />
                                        </div>

                                        <div
                                            v-if="activity.data.available_from && new Date(activity.data.available_from) > new Date()"
                                            class="mt-3 p-3.5 rounded-2xl bg-amber-50/80 border border-amber-200 flex items-center justify-between gap-3 flex-wrap"
                                        >
                                            <div class="flex items-center gap-2.5">
                                                <span class="w-7 h-7 rounded-full bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                                    <LmsIcon name="lock" className="w-3.5 h-3.5" />
                                                </span>
                                                <div>
                                                    <div class="text-xs font-bold text-amber-900">Video Terkunci Sementara</div>
                                                    <div class="text-[10px] text-amber-700">Video ini baru dapat diputar setelah hitung mundur selesai.</div>
                                                </div>
                                            </div>
                                            <LmsCountdownBadge :targetDate="activity.data.available_from" mode="release" />
                                        </div>

                                        <div v-else class="mt-3.5 max-w-2xl rounded-2xl overflow-hidden border border-[#ECEAE4] bg-black shadow-sm">
                                            <LmsVideoEmbed :url="activity.data.url" :title="activity.data.title" />
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. ASSIGNMENT + SUBMISSION (HANYA TAMPIL JIKA GURU MENAMBAHKAN TUGAS) -->
                                <div v-else-if="activity.kind === 'assignment'" class="flex items-start gap-3 sm:gap-4">
                                    <div class="w-9 h-9 rounded-xl bg-blossom-light text-blossom-dark flex items-center justify-center shrink-0 mt-0.5">
                                        <LmsIcon name="task" className="w-4 h-4" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-sm font-extrabold text-charcoal leading-snug">
                                                {{ activity.data.title }}
                                            </h3>
                                            <span
                                                class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full"
                                                :class="activity.data.user_submission ? 'bg-sage-light text-sage-dark border border-[#C8DFCD]' : 'bg-[#FFF3E0] text-[#E65100] border border-[#FFE0B2]'"
                                            >
                                                {{ activity.data.user_submission ? (activity.data.user_submission.score !== null ? 'Sudah Dinilai' : 'Sudah Mengumpulkan') : 'Belum Mengumpulkan' }}
                                            </span>
                                            <LmsCountdownBadge
                                                v-if="activity.data.submission_due_at"
                                                :targetDate="activity.data.submission_due_at"
                                                mode="deadline"
                                            />
                                        </div>

                                        <!-- Metadata & Instructions -->
                                        <div class="mt-2.5 text-xs space-y-1.5 text-charcoal/80">
                                            <div v-if="activity.data.submission_due_at" class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold text-charcoal">Batas Waktu:</span>
                                                <span class="font-semibold">{{ formatDateTime(activity.data.submission_due_at) }}</span>
                                            </div>

                                            <div class="flex items-center gap-2 text-[11px] font-medium text-subtext">
                                                <span class="font-bold text-charcoal">Format yang Diizinkan:</span>
                                                <span class="px-2 py-0.5 rounded bg-muted text-charcoal font-semibold">
                                                    {{ activity.data.submission_mode === 'file' ? '📁 Berkas File Saja' : activity.data.submission_mode === 'link' ? '🔗 Tautan Link Saja' : '📂 Berkas File atau Tautan' }}
                                                </span>
                                            </div>

                                            <div v-if="activity.data.instructions_html" class="mt-1.5 p-3.5 bg-canvas/60 rounded-xl border border-[#ECEAE4] prose prose-sm max-w-none text-charcoal" v-html="activity.data.instructions_html"></div>

                                            <div v-if="activity.data.attachment_link_url" class="mt-2">
                                                <a
                                                    :href="activity.data.attachment_link_url"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-[#ECEAE4] rounded-xl text-xs font-bold text-sky-dark hover:bg-canvas transition-colors"
                                                >
                                                    <LmsIcon name="link" className="w-3.5 h-3.5 text-sky-dark" />
                                                    <span>Tautan Referensi Tugas ↗</span>
                                                </a>
                                            </div>

                                            <div v-if="activity.data.files?.length" class="mt-2 flex flex-wrap gap-2">
                                                <a
                                                    v-for="file in activity.data.files"
                                                    :key="file.id"
                                                    :href="file.download_url"
                                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-canvas border border-[#ECEAE4] text-xs font-bold text-charcoal hover:border-charcoal/40"
                                                >
                                                    <LmsIcon name="file" className="w-3.5 h-3.5 text-subtext" />
                                                    <span>{{ file.original_name }}</span>
                                                    <LmsIcon name="download" className="w-3 h-3 text-charcoal ml-1" />
                                                </a>
                                            </div>
                                        </div>

                                        <!-- Locked before available_from -->
                                        <div
                                            v-if="activity.data.available_from && new Date(activity.data.available_from) > new Date()"
                                            class="mt-3 p-3.5 rounded-2xl bg-amber-50/80 border border-amber-200 flex items-center justify-between gap-3 flex-wrap"
                                        >
                                            <div class="flex items-center gap-2.5">
                                                <span class="w-7 h-7 rounded-full bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                                    <LmsIcon name="lock" className="w-3.5 h-3.5" />
                                                </span>
                                                <div>
                                                    <div class="text-xs font-bold text-amber-900">Tugas Belum Dapat Diunggah</div>
                                                    <div class="text-[10px] text-amber-700">Tugas dijadwalkan oleh guru dan baru dapat dikumpulkan setelah waktu rilis tiba.</div>
                                                </div>
                                            </div>
                                            <LmsCountdownBadge :targetDate="activity.data.available_from" mode="release" />
                                        </div>

                                        <!-- Submission Box -->
                                        <div
                                            v-else
                                            class="mt-3.5 rounded-2xl border p-4 bg-canvas/70"
                                            :class="activity.data.user_submission ? 'border-[#C8DFCD]' : 'border-[#ECEAE4]'"
                                        >
                                            <template v-if="activity.data.user_submission">
                                                <div class="flex items-start justify-between gap-3 flex-wrap">
                                                    <div>
                                                        <div class="flex items-center gap-2 flex-wrap">
                                                            <span class="w-5 h-5 rounded-full bg-[#2E7D32] text-white flex items-center justify-center shrink-0">
                                                                <LmsIcon name="check" className="w-3 h-3" />
                                                            </span>
                                                            <span class="text-xs font-extrabold text-[#2E7D32]">Tugas Berhasil Terkirim</span>
                                                            <span class="text-[10px] text-subtext font-semibold">• {{ formatDateTime(activity.data.user_submission.submitted_at) }}</span>
                                                            <span v-if="activity.data.user_submission.is_late" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FFF3E0] text-[#E65100]">
                                                                Terlambat
                                                            </span>
                                                        </div>

                                                        <div v-if="activity.data.user_submission.files?.length" class="mt-2 pl-7 flex flex-wrap gap-2">
                                                            <a
                                                                v-for="file in activity.data.user_submission.files"
                                                                :key="file.id"
                                                                :href="file.download_url"
                                                                class="text-xs font-bold text-charcoal underline"
                                                            >
                                                                📎 {{ file.original_name }}
                                                            </a>
                                                        </div>
                                                        <div v-if="activity.data.user_submission.link_url" class="mt-1 pl-7">
                                                            <a
                                                                :href="activity.data.user_submission.link_url"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="text-xs font-bold text-sky-dark underline break-all"
                                                            >
                                                                🔗 {{ activity.data.user_submission.link_url }} ↗
                                                            </a>
                                                        </div>
                                                    </div>

                                                    <button
                                                        v-if="activity.data.allow_revision && activity.data.is_open && activity.data.user_submission.score === null"
                                                        type="button"
                                                        @click="openUpload(activity.data)"
                                                        class="px-3 py-1.5 rounded-full bg-white text-charcoal border border-[#D5D2C9] text-xs font-bold hover:bg-canvas transition-colors cursor-pointer"
                                                    >
                                                        Kirim Ulang / Ganti
                                                    </button>
                                                </div>

                                                <!-- Nilai & Feedback Guru -->
                                                <div v-if="activity.data.user_submission.score !== null" class="mt-3.5 pt-3 border-t border-[#E8E6E0] flex items-start gap-4">
                                                    <div class="text-center px-3 py-1.5 bg-white rounded-xl border border-[#ECEAE4] shrink-0">
                                                        <div class="text-[9px] font-bold text-subtext uppercase">Nilai</div>
                                                        <div class="text-xl font-black text-charcoal leading-none mt-0.5">{{ activity.data.user_submission.score }}</div>
                                                        <div class="text-[9px] font-bold text-[#2E7D32] mt-0.5">Grade {{ gradeFromScore(activity.data.user_submission.score) }}</div>
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <div class="text-[10px] font-bold text-subtext uppercase tracking-wide flex items-center justify-between">
                                                            <span>Umpan Balik Guru</span>
                                                            <span v-if="activity.data.user_submission.graded_at">{{ formatDateTime(activity.data.user_submission.graded_at) }}</span>
                                                        </div>
                                                        <p class="text-xs font-semibold text-charcoal mt-1 italic leading-relaxed">
                                                            {{ activity.data.user_submission.feedback ? `"${activity.data.user_submission.feedback}"` : 'Tugas sudah dinilai oleh guru.' }}
                                                        </p>
                                                    </div>
                                                </div>

                                                <div v-else class="mt-3 pt-2 border-t border-[#E8E6E0] text-[11px] font-medium text-subtext flex items-center gap-1.5">
                                                    <LmsIcon name="clock" className="w-3.5 h-3.5 text-subtext" />
                                                    <span>Menunggu koreksi dan penilaian dari guru mata pelajaran</span>
                                                </div>
                                            </template>

                                            <template v-else>
                                                <div class="flex items-center justify-between gap-3 flex-wrap">
                                                    <div>
                                                        <div class="text-xs font-extrabold text-[#E65100]">
                                                            {{ activity.data.is_open ? 'Belum Ada Pengumpulan' : 'Pengumpulan Ditutup' }}
                                                        </div>
                                                        <div class="text-[11px] text-subtext mt-0.5">
                                                            {{ activity.data.is_open ? 'Silakan unggah jawaban Anda sebelum batas tenggat berakhir.' : 'Batas waktu pengumpulan tugas telah berakhir.' }}
                                                        </div>
                                                    </div>
                                                    <button
                                                        v-if="activity.data.is_open"
                                                        type="button"
                                                        @click="openUpload(activity.data)"
                                                        class="px-4 py-2 rounded-full bg-charcoal text-white text-xs font-bold hover:opacity-90 active:scale-[0.99] transition-all flex items-center gap-1.5 cursor-pointer shadow-xs"
                                                    >
                                                        <LmsIcon name="upload" className="w-3.5 h-3.5" />
                                                        <span>Kumpulkan Tugas</span>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- ======================================================== -->
        <!-- MODAL: PENGUMPULAN BERKAS TUGAS SISWA                    -->
        <!-- ======================================================== -->
        <div
            v-if="isUploadModalOpen && uploadTarget.assignment"
            @click="isUploadModalOpen = false"
            class="fixed inset-0 bg-charcoal/40 backdrop-blur-xs flex items-end sm:items-center justify-center z-50 p-0 sm:p-4"
        >
            <div
                @click.stop
                class="w-full max-w-[480px] bg-white rounded-t-[32px] sm:rounded-[32px] shadow-2xl transition-all overflow-hidden flex flex-col"
            >
                <div class="px-6 pt-6 pb-4 shrink-0">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-blossom-light text-blossom-dark">
                            Unggah Jawaban Tugas
                        </span>
                        <button
                            type="button"
                            @click="isUploadModalOpen = false"
                            class="w-8 h-8 rounded-full bg-muted text-charcoal flex items-center justify-center hover:bg-canvas cursor-pointer text-xs font-bold"
                        >
                            ✕
                        </button>
                    </div>
                    <h3 class="text-[15px] font-extrabold text-charcoal leading-snug line-clamp-2">
                        {{ uploadTarget.assignment.title }}
                    </h3>
                    <p class="text-xs text-subtext mt-1">
                        Pilih berkas dari perangkat Anda atau seret berkas ke kotak di bawah.
                    </p>
                </div>

                <div class="px-6 pb-6 space-y-3.5">
                    <div v-if="uploadTarget.assignment.submission_due_at" class="flex items-center justify-between text-xs pb-1 border-b border-[#F2F0EC]">
                        <span class="font-bold text-subtext">Sisa Waktu Pengumpulan:</span>
                        <LmsCountdownBadge :targetDate="uploadTarget.assignment.submission_due_at" mode="deadline" />
                    </div>

                    <!-- File Drag & Drop -->
                    <div v-if="['file', 'both'].includes(uploadTarget.assignment.submission_mode ?? 'both')">
                        <label class="block text-xs font-extrabold text-charcoal mb-1.5">
                            Berkas Tugas (File)
                            <span v-if="uploadTarget.assignment.submission_mode === 'file'" class="text-rose-500">*</span>
                        </label>
                        <input ref="fileInputRef" type="file" class="hidden" @change="onFileInputChange" />

                        <div
                            @dragover="onDragOver"
                            @dragleave="onDragLeave"
                            @drop="onDrop"
                            @click="fileInputRef?.click()"
                            class="rounded-2xl border-2 border-dashed transition-all cursor-pointer"
                            :class="isDragOver
                                ? 'border-charcoal bg-charcoal/5 scale-[1.01]'
                                : droppedFile
                                    ? 'border-[#C8DFCD] bg-[#E8F5E9]/40'
                                    : 'border-[#D5D2C9] bg-canvas hover:border-charcoal/40'"
                        >
                            <div v-if="droppedFile" class="p-3.5 flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center shrink-0">
                                    <LmsIcon name="file" className="w-4 h-4" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs font-extrabold text-charcoal truncate">{{ droppedFile.name }}</div>
                                    <div class="text-[10px] text-subtext mt-0.5">{{ formatFileSize(droppedFile.size) }} • Siap dikirim</div>
                                </div>
                                <button
                                    type="button"
                                    @click.stop="droppedFile = null; rawUploadFile = null"
                                    class="w-7 h-7 rounded-full bg-white border border-[#ECEAE4] text-charcoal flex items-center justify-center hover:bg-muted shrink-0"
                                >
                                    <LmsIcon name="x" className="w-3 h-3" />
                                </button>
                            </div>
                            <div v-else class="p-5 text-center">
                                <div class="w-10 h-10 rounded-full bg-white mx-auto flex items-center justify-center text-charcoal shadow-xs mb-2">
                                    <LmsIcon name="upload" className="w-5 h-5" />
                                </div>
                                <div class="text-xs font-extrabold text-charcoal">
                                    {{ isDragOver ? 'Lepaskan berkas di sini...' : 'Pilih atau Seret Berkas' }}
                                </div>
                                <div class="text-[10px] text-subtext mt-0.5">Format didukung: PDF, DOCX, ZIP, gambar, dsb.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Link URL Input -->
                    <div v-if="['link', 'both'].includes(uploadTarget.assignment.submission_mode ?? 'both')">
                        <label class="block text-xs font-extrabold text-charcoal mb-1.5">
                            Tautan / Link Tugas
                            <span v-if="uploadTarget.assignment.submission_mode === 'link'" class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="uploadLinkUrl"
                            type="url"
                            placeholder="https://docs.google.com/... atau link GitHub / Figma"
                            class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-3 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-charcoal mb-1.5">Catatan Siswa (Opsional)</label>
                        <textarea
                            v-model="uploadNote"
                            rows="2"
                            placeholder="Tuliskan catatan atau keterangan tugas..."
                            class="w-full bg-canvas border border-[#ECEAE4] rounded-2xl px-4 py-2 text-xs font-medium text-charcoal focus:outline-none focus:border-charcoal/50 resize-none"
                        ></textarea>
                    </div>

                    <LmsUploadProgress
                        v-if="isUploading || uploadProgress > 0 || uploadError"
                        :progress="uploadProgress"
                        :isUploading="isUploading"
                        :fileName="droppedFile?.name || 'Tugas Siswa'"
                        :error="uploadError"
                        @cancel="cancelUpload"
                    />
                </div>

                <div class="px-6 pb-6 pt-3 shrink-0 border-t border-[#F2F0EC]">
                    <button
                        type="button"
                        @click="submitHomework"
                        :disabled="isUploading"
                        class="w-full py-3.5 rounded-full bg-charcoal text-white text-xs font-bold hover:opacity-90 active:scale-[0.99] transition-all cursor-pointer shadow-sm disabled:opacity-60 flex items-center justify-center gap-2"
                    >
                        <span>{{ isUploading ? 'Mengirim Tugas...' : 'Konfirmasi & Kirim Tugas' }}</span>
                    </button>
                    <button
                        type="button"
                        @click="isUploadModalOpen = false"
                        class="mt-2 w-full py-2.5 rounded-full text-xs font-bold text-subtext hover:text-charcoal cursor-pointer"
                    >
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
