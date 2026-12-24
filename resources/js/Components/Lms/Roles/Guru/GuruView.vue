<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import LmsCapsuleCalendar from '@/Components/Lms/LmsCapsuleCalendar.vue';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import LmsSkeletonLoader from '@/Components/Lms/LmsSkeletonLoader.vue';
import LmsTopBar from '@/Components/Lms/LmsTopBar.vue';
import MapelGuruView from '@/Components/Lms/Roles/Guru/MapelGuruView.vue';
import RekapNilaiGuruView from '@/Components/Lms/Roles/Guru/RekapNilaiGuruView.vue';

const props = defineProps({
    role: { type: Object, required: true },
    activeTab: { type: String, default: 'home' },
    selectedDay: { type: Number, default: 18 },
    selectedDayDate: { type: String, default: '' },
    days: { type: Array, default: () => [] },
    calendarEvents: { type: Object, default: () => ({}) },
    activeAcademicPeriod: { type: Object, default: null },
    materialsLock: { type: Object, default: () => ({ 1: false, 2: false, 3: true, 4: true }) },
    isSidebarCollapsed: { type: Boolean, default: false },
});

const emit = defineEmits([
    'selectTab', 'selectDay', 'toggleLock',
    'openGradeModal', 'openMenu', 'openProfile', 'openSettings', 'toggleSidebar',
]);

const page = usePage();
const guruCourses = computed(() => {
    const value = page.props.guruCourses;
    return Array.isArray(value) ? value : [];
});

// ===== SKELETON LOADER =====
const isLoading = ref(true);
const triggerLoading = (ms = 450) => {
    isLoading.value = true;
    setTimeout(() => {
        isLoading.value = false;
    }, ms);
};
onMounted(() => {
    triggerLoading(350);
});
watch(() => props.activeTab, () => {
    triggerLoading(250);
});

const getDayLabel = (n) => {
    const found = props.days.find((d) => d.n === n);
    if (found) return found.full;
    const map = { 18: 'Senin', 19: 'Selasa', 20: 'Rabu', 21: 'Kamis', 22: 'Jumat', 23: 'Sabtu' };
    return map[n] || 'Senin';
};

const currentDayEvents = computed(() => {
    const found = props.days.find((d) => d.n === props.selectedDay);
    const dateStr = found ? found.date : props.selectedDayDate;
    return props.calendarEvents[dateStr] || null;
});

// Hanya hari libur resmi atau ujian yang ditampilkan langsung di bawah jadwal
const isCrucialScheduleEvent = computed(() => {
    return (
        currentDayEvents.value &&
        (currentDayEvents.value.type === 'holiday' ||
            currentDayEvents.value.type === 'leave' ||
            currentDayEvents.value.type === 'exam')
    );
});

// Peringatan hari nasional / agenda sekolah lainnya ditempatkan terpisah
const isGeneralNationalEvent = computed(() => {
    return currentDayEvents.value && !isCrucialScheduleEvent.value;
});

const jadwalHariIni = computed(() => {
    const dayName = getDayLabel(props.selectedDay).toLowerCase();
    const list = [];

    guruCourses.value.forEach((course) => {
        (course.schedules ?? []).forEach((schedule) => {
            if (String(schedule.day ?? '').toLowerCase() === dayName) {
                list.push({
                    id: `${course.id}-${schedule.id}`,
                    mapelId: course.id,
                    nama: course.name,
                    shortName: course.shortName,
                    rombel: course.rombel_name,
                    jam: schedule.time_slot,
                    ruang: schedule.room || course.room,
                    sesi: course.completedMeetings,
                    totalSesi: course.totalMeetings,
                    siswa: course.totalStudents,
                    status: schedule.status === 'Selesai' ? 'selesai' : schedule.status === 'Sedang Berlangsung' ? 'sedang' : 'mendatang',
                    heroBg: course.heroBg,
                    badgeColor: course.badgeColor,
                });
            }
        });
    });

    return list;
});

const sesiAktif = computed(() => jadwalHariIni.value.find(j => j.status === 'sedang') || jadwalHariIni.value[0] || null);

// Antrean penilaian nyata dari DB (tugas yang sudah dikumpulkan namun belum diberi nilai)
const pendingNilai = computed(() => {
    const queue = [];

    guruCourses.value.forEach((course) => {
        (course.meetings ?? []).forEach((meeting) => {
            const assignment = meeting.assignment;
            if (!assignment) return;

            const submissions = Array.isArray(assignment.submissions) ? assignment.submissions : [];
            const belumDinilai = submissions.filter((s) => s.score === null || s.score === undefined).length;
            if (belumDinilai > 0) {
                queue.push({
                    id: assignment.id,
                    mapel: course.name,
                    rombel: course.rombel_name,
                    nama: assignment.title,
                    totalKumpul: submissions.length,
                    belumDinilai,
                });
            }
        });
    });

    return queue;
});

const statusSesiColor = (status) => {
    if (status === 'sedang') return 'bg-[#E8F5E9] text-[#2E7D32]';
    if (status === 'selesai') return 'bg-sage-light text-sage-dark';
    return 'bg-muted text-subtext';
};
const statusSesiLabel = (status) => {
    if (status === 'sedang') return '● Sedang Berlangsung';
    if (status === 'selesai') return '✓ Selesai';
    return '○ Mendatang';
};
</script>

<template>
    <div class="flex-1 flex flex-col overflow-hidden">
        <Transition name="tab-view" mode="out-in">

            <!-- ==========================================
                 TAB 1: HOME — DASHBOARD JADWAL MENGAJAR
                 ========================================== -->
            <div
                v-if="activeTab === 'home'"
                key="home"
                class="flex-1 flex flex-col h-full overflow-hidden"
            >
                <LmsTopBar
                    :role="role"
                    :isSidebarCollapsed="isSidebarCollapsed"
                    @openMenu="$emit('openMenu')"
                    @openProfile="$emit('openProfile')"
                    @openSettings="$emit('openSettings')"
                    @toggleSidebar="$emit('toggleSidebar')"
                />

                <div class="flex-1 overflow-y-auto no-scrollbar px-4 sm:px-6 lg:px-8 xl:px-10 pb-28 lg:pb-8">
                    <div class="w-full max-w-[1800px] mx-auto space-y-5">

                        <!-- SKELETON -->
                        <LmsSkeletonLoader v-if="isLoading" type="dashboard" />

                        <!-- CONTENT -->
                        <template v-else>

                        <!-- 1. HERO: Sesi Aktif / Sesi Terdekat (Ukuran Konsisten & Tidak Mengecil Saat Kosong) -->
                        <div
                            v-if="sesiAktif"
                            class="rounded-[28px] p-5 relative overflow-hidden soft-shadow min-h-[224px] flex flex-col justify-between"
                            :class="sesiAktif.heroBg"
                        >
                            <!-- Top row -->
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-[11px] font-bold text-charcoal/80">
                                    <span
                                        class="w-2 h-2 rounded-full"
                                        :class="sesiAktif.status === 'sedang' ? 'bg-[#2E7D32] live-dot' : 'bg-subtext'"
                                    ></span>
                                    <span>{{ sesiAktif.status === 'sedang' ? 'Sesi Aktif' : 'Sesi Terdekat' }} • {{ sesiAktif.ruang }}</span>
                                </div>
                                <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-white/90 text-charcoal border border-white/60 shadow-2xs">
                                    {{ getDayLabel(selectedDay) }}, {{ selectedDay }} Okt
                                </span>
                            </div>

                            <!-- Mapel & Rombel -->
                            <div>
                                <h3 class="text-[22px] font-extrabold text-charcoal mt-2 leading-tight">
                                    {{ sesiAktif.shortName }}
                                </h3>
                                <p class="text-xs font-semibold text-charcoal/75 mt-0.5">
                                    {{ sesiAktif.rombel }} • {{ sesiAktif.jam }}
                                </p>
                            </div>

                            <!-- Stats row -->
                            <div class="flex items-center gap-3 mt-4">
                                <div class="flex-1 bg-white/80 rounded-2xl px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold text-charcoal/60 uppercase tracking-wider">Total Siswa</div>
                                    <div class="text-base font-extrabold text-charcoal mt-0.5">{{ sesiAktif.siswa }} Siswa</div>
                                </div>
                                <div class="flex-1 bg-white/80 rounded-2xl px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold text-charcoal/60 uppercase tracking-wider">Progress Sesi</div>
                                    <div class="text-base font-extrabold text-charcoal mt-0.5">Pertemuan {{ sesiAktif.sesi }}/{{ sesiAktif.totalSesi }}</div>
                                </div>
                                <div class="flex-1 bg-white/80 rounded-2xl px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold text-charcoal/60 uppercase tracking-wider">Ruang Kelas</div>
                                    <div class="text-base font-extrabold text-charcoal mt-0.5">{{ sesiAktif.ruang }}</div>
                                </div>
                            </div>

                            <!-- CTA Buttons -->
                            <div class="flex items-center gap-2 mt-4">
                                <button
                                    type="button"
                                    @click="$emit('selectTab', 'mapel')"
                                    class="px-4 py-2.5 rounded-full bg-charcoal text-white text-xs font-extrabold shadow-sm active:scale-95 transition-transform cursor-pointer flex items-center gap-1.5"
                                >
                                    <span>Kelola Materi &amp; Tugas</span>
                                    <LmsIcon name="chevronRight" className="w-3.5 h-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click="$emit('selectTab', 'rekapNilai')"
                                    class="px-3.5 py-2.5 rounded-full bg-white/90 text-charcoal text-xs font-bold cursor-pointer hover:bg-white border border-white/60 transition-colors shadow-2xs"
                                >
                                    Rekap Nilai
                                </button>
                            </div>

                            <!-- Decorative blobs -->
                            <div class="absolute -right-6 -bottom-6 w-28 h-28 rounded-full bg-white/15 pointer-events-none"></div>
                            <div class="absolute right-10 -bottom-10 w-16 h-16 rounded-full bg-white/10 pointer-events-none"></div>
                        </div>

                        <!-- Empty state hari tanpa jadwal: Ukuran & layout tetap sama konsisten -->
                        <div
                            v-else
                            class="rounded-[28px] p-5 relative overflow-hidden soft-shadow bg-hero-sage min-h-[224px] flex flex-col justify-between"
                        >
                            <!-- Top row -->
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-[11px] font-bold text-charcoal/80">
                                    <span class="w-2 h-2 rounded-full bg-subtext"></span>
                                    <span>Jadwal Mengajar • Bebas Jam Mengajar / Mandiri</span>
                                </div>
                                <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-white/90 text-charcoal border border-white/60 shadow-2xs">
                                    {{ getDayLabel(selectedDay) }}, {{ selectedDay }} Okt
                                </span>
                            </div>

                            <!-- Title & Subtitle -->
                            <div>
                                <h3 class="text-[22px] font-extrabold text-charcoal mt-2 leading-tight">
                                    Tidak Ada Sesi Mengajar Aktif
                                </h3>
                                <p class="text-xs font-semibold text-charcoal/75 mt-0.5">
                                    Hari {{ getDayLabel(selectedDay) }} tidak ada sesi mengajar terjadwal • Alokasi persiapan pembelajaran &amp; administrasi
                                </p>
                            </div>

                            <!-- Stats row (3 kartu dengan dimensi & struktur yang persis sama) -->
                            <div class="flex items-center gap-3 mt-4">
                                <div class="flex-1 bg-white/80 rounded-2xl px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold text-charcoal/60 uppercase tracking-wider">Status KBM</div>
                                    <div class="text-base font-extrabold text-charcoal mt-0.5">Bebas Mengajar</div>
                                </div>
                                <div class="flex-1 bg-white/80 rounded-2xl px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold text-charcoal/60 uppercase tracking-wider">Aktivitas Guru</div>
                                    <div class="text-base font-extrabold text-charcoal mt-0.5">Penyusunan Modul</div>
                                </div>
                                <div class="flex-1 bg-white/80 rounded-2xl px-3.5 py-2.5">
                                    <div class="text-[10px] font-bold text-charcoal/60 uppercase tracking-wider">Ruang Kerja</div>
                                    <div class="text-base font-extrabold text-charcoal mt-0.5">Ruang Guru SWJ</div>
                                </div>
                            </div>

                            <!-- CTA Buttons (Tetap ada tombol navigasi sehingga tinggi dan posisi tombol persis sama) -->
                            <div class="flex items-center gap-2 mt-4">
                                <button
                                    type="button"
                                    @click="$emit('selectTab', 'mapel')"
                                    class="px-4 py-2.5 rounded-full bg-charcoal text-white text-xs font-extrabold shadow-sm active:scale-95 transition-transform cursor-pointer flex items-center gap-1.5"
                                >
                                    <span>Kelola Perangkat Ajar</span>
                                    <LmsIcon name="chevronRight" className="w-3.5 h-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click="$emit('selectTab', 'rekapNilai')"
                                    class="px-3.5 py-2.5 rounded-full bg-white/90 text-charcoal text-xs font-bold cursor-pointer hover:bg-white border border-white/60 transition-colors shadow-2xs"
                                >
                                    Rekap Nilai Guru
                                </button>
                            </div>

                            <!-- Decorative blobs -->
                            <div class="absolute -right-6 -bottom-6 w-28 h-28 rounded-full bg-white/15 pointer-events-none"></div>
                            <div class="absolute right-10 -bottom-10 w-16 h-16 rounded-full bg-white/10 pointer-events-none"></div>
                        </div>

                        <!-- 2. KAPSUL KALENDER JADWAL MINGGUAN -->
                        <LmsCapsuleCalendar
                            title="Jadwal Mengajar Mingguan"
                            :days="days"
                            :selectedDay="selectedDay"
                            :events="calendarEvents"
                            :activeAcademicPeriod="activeAcademicPeriod"
                            @selectDay="(d, date) => $emit('selectDay', d, date)"
                        />

                        <!-- Academic Notice Banner in Guru View (HANYA untuk Hari Libur Resmi atau Pekan Ujian UTS/UAS) -->
                        <div
                            v-if="isCrucialScheduleEvent"
                            class="rounded-[22px] p-4 mt-4 border flex items-center gap-3.5"
                            :class="
                                currentDayEvents.type === 'holiday' || currentDayEvents.type === 'leave'
                                    ? 'bg-rose-50/80 border-rose-200'
                                    : 'bg-purple-50/80 border-purple-200'
                            "
                        >
                            <span class="w-9 h-9 rounded-2xl flex items-center justify-center shrink-0" :class="currentDayEvents.type === 'holiday' || currentDayEvents.type === 'leave' ? 'bg-rose-100 text-rose-700' : 'bg-purple-100 text-purple-700'">
                                <LmsIcon :name="currentDayEvents.type === 'holiday' || currentDayEvents.type === 'leave' ? 'clock' : 'task'" className="w-4 h-4" />
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-charcoal/70">
                                    {{ currentDayEvents.type === 'holiday' || currentDayEvents.type === 'leave' ? 'Libur Resmi (SKB 3 Menteri)' : 'Agenda Ujian Kejuruan' }}
                                </div>
                                <h4 class="text-xs font-extrabold text-charcoal mt-0.5">{{ currentDayEvents.name }}</h4>
                                <p class="text-[11px] text-subtext mt-0.5">{{ currentDayEvents.description }}</p>
                            </div>
                        </div>

                        <!-- 3. JADWAL SESI MENGAJAR HARI INI (Konsisten & Tetap Berspace Saat Kosong) -->
                        <div class="mt-5">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-[15px] font-extrabold text-charcoal">
                                    Jadwal Sesi Mengajar — {{ getDayLabel(selectedDay) }}
                                </h3>
                                <span class="text-[11px] font-bold text-subtext">
                                    {{ jadwalHariIni.length > 0 ? `${jadwalHariIni.length} Sesi` : 'Jadwal Kosong' }}
                                </span>
                            </div>

                            <!-- Jika Ada Jadwal -->
                            <div v-if="jadwalHariIni.length > 0" class="space-y-2.5">
                                <div
                                    v-for="sesi in jadwalHariIni"
                                    :key="sesi.id"
                                    @click="$emit('selectTab', 'mapel')"
                                    class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow cursor-pointer hover:border-charcoal/25 active:scale-[0.99] transition-all flex items-center gap-3.5 group"
                                >
                                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 font-extrabold text-xs" :class="sesi.badgeColor">
                                        <LmsIcon name="book" className="w-5 h-5" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-0.5">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="statusSesiColor(sesi.status)">
                                                {{ statusSesiLabel(sesi.status) }}
                                            </span>
                                        </div>
                                        <h4 class="text-sm font-extrabold text-charcoal group-hover:text-black truncate">{{ sesi.shortName }}</h4>
                                        <p class="text-[11px] text-subtext mt-0.5">{{ sesi.rombel }} • {{ sesi.jam }} • {{ sesi.ruang }}</p>
                                    </div>
                                    <LmsIcon name="chevronRight" className="w-4 h-4 text-subtext shrink-0" />
                                </div>
                            </div>

                            <!-- Jika Tidak Ada Jadwal: Space yang setara & keterangan kosong yang rapi -->
                            <div
                                v-else
                                class="bg-white rounded-[24px] p-6 border border-[#ECEAE4] soft-shadow flex flex-col items-center justify-center min-h-[160px] text-center"
                            >
                                <div class="w-10 h-10 rounded-full bg-canvas border border-[#ECEAE4] flex items-center justify-center mb-2.5 text-subtext">
                                    <LmsIcon name="clock" className="w-4 h-4 text-subtext" />
                                </div>
                                <div class="text-xs font-bold text-charcoal">Tidak Ada Jadwal Mengajar</div>
                                <p class="text-[11px] text-subtext mt-0.5">Jadwal kosong pada hari {{ getDayLabel(selectedDay) }}.</p>
                            </div>
                        </div>

                        <!-- 4. TWO-COLUMN BOTTOM: Antrean Nilai + Mapel Diampu -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <!-- Antrean Penilaian Cepat -->
                            <div class="bg-white rounded-[28px] p-5 border border-[#ECEAE4] soft-shadow">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center gap-2">
                                        <span class="w-7 h-7 rounded-full bg-blossom-light text-blossom-dark flex items-center justify-center">
                                            <LmsIcon name="task" className="w-3.5 h-3.5" />
                                        </span>
                                        <h3 class="text-sm font-extrabold text-charcoal">Antrean Penilaian</h3>
                                    </div>
                                    <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-[#FFF3E0] text-[#E65100]">
                                        {{ pendingNilai.reduce((a, b) => a + b.belumDinilai, 0) }} Belum Dinilai
                                    </span>
                                </div>
                                <div class="space-y-2.5">
                                    <div
                                        v-for="(item, i) in pendingNilai"
                                        :key="i"
                                        @click="$emit('selectTab', 'mapel')"
                                        class="bg-canvas rounded-[20px] p-3.5 border border-[#ECEAE4] cursor-pointer hover:border-charcoal/25 transition-all group flex items-center gap-3"
                                    >
                                        <div class="flex-1 min-w-0">
                                            <div class="text-[10px] font-bold text-subtext">{{ item.mapel }} • {{ item.rombel }}</div>
                                            <div class="text-xs font-extrabold text-charcoal group-hover:text-black truncate mt-0.5">{{ item.nama }}</div>
                                            <div class="text-[10px] text-subtext mt-0.5">{{ item.totalKumpul }} Mengumpulkan • {{ item.belumDinilai }} Belum Dinilai</div>
                                        </div>
                                        <span class="px-3 py-1.5 rounded-full bg-charcoal text-white text-[11px] font-extrabold shrink-0 group-hover:opacity-80 transition">Nilai</span>
                                    </div>
                                </div>
                                <div v-if="pendingNilai.length === 0" class="text-center py-6 text-subtext text-xs">
                                    Semua tugas sudah dinilai 🎉
                                </div>
                            </div>

                            <!-- Mapel Diampu -->
                            <div class="bg-white rounded-[28px] p-5 border border-[#ECEAE4] soft-shadow">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center gap-2">
                                        <span class="w-7 h-7 rounded-full bg-sage-light text-sage-dark flex items-center justify-center">
                                            <LmsIcon name="book" className="w-3.5 h-3.5" />
                                        </span>
                                        <h3 class="text-sm font-extrabold text-charcoal">Mata Pelajaran</h3>
                                    </div>
                                    <button type="button" @click="$emit('selectTab', 'mapel')" class="text-xs font-bold text-blossom-dark hover:underline cursor-pointer">
                                        Kelola Semua →
                                    </button>
                                </div>
                                <div v-if="guruCourses.length" class="space-y-2.5">
                                    <div
                                        v-for="m in guruCourses"
                                        :key="m.id"
                                        @click="$emit('selectTab', 'mapel')"
                                        class="bg-canvas rounded-[20px] p-3.5 border border-[#ECEAE4] cursor-pointer hover:border-charcoal/25 active:scale-[0.99] transition-all group flex items-center gap-3"
                                    >
                                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-xs" :class="m.badgeColor">
                                            <LmsIcon name="book" className="w-4 h-4" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-[10px] font-bold text-subtext">{{ m.code }} • {{ m.rombel.join(', ') }}</div>
                                            <h4 class="text-xs font-extrabold text-charcoal group-hover:text-black truncate">{{ m.name }}</h4>
                                            <div class="flex items-center gap-2 mt-1">
                                                <div class="flex-1 h-1 bg-muted rounded-full overflow-hidden">
                                                    <div
                                                        class="h-full bg-charcoal rounded-full"
                                                        :style="`width:${m.totalMeetings ? (m.completedMeetings / m.totalMeetings) * 100 : 0}%`"
                                                    ></div>
                                                </div>
                                                <span class="text-[10px] font-bold text-charcoal shrink-0">{{ m.completedMeetings }}/{{ m.totalMeetings }}</span>
                                            </div>
                                        </div>
                                        <LmsIcon name="chevronRight" className="w-4 h-4 text-subtext shrink-0" />
                                    </div>
                                </div>
                                <div v-else class="text-center py-6 text-subtext text-xs">
                                    Belum ada mata pelajaran terplotting.
                                </div>
                            </div>
                        </div>

                        <!-- Agenda & Peringatan Nasional (Ditempatkan di bagian terpisah agar tidak mengganggu alur jadwal) -->
                        <div
                            v-if="isGeneralNationalEvent"
                            class="mt-5 bg-sky-50/70 rounded-[24px] p-4 sm:p-5 border border-sky-200 soft-shadow flex items-center gap-3.5"
                        >
                            <div class="w-10 h-10 rounded-2xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                                <LmsIcon name="book" className="w-5 h-5" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-sky-800">
                                    Agenda / Peringatan Nasional
                                </div>
                                <h4 class="text-xs sm:text-sm font-extrabold text-charcoal mt-0.5">{{ currentDayEvents.name }}</h4>
                                <p class="text-[11px] text-subtext mt-0.5">{{ currentDayEvents.description }}</p>
                            </div>
                        </div>
                        </template>

                    </div>
                </div>
            </div>

            <!-- ==========================================
                 TAB 2: MAPEL (Materi, Tugas)
                 ========================================== -->
            <MapelGuruView
                v-else-if="activeTab === 'mapel' || activeTab === 'materi'"
                key="mapel"
                :role="role"
                :isSidebarCollapsed="isSidebarCollapsed"
                @openMenu="$emit('openMenu')"
                @openProfile="$emit('openProfile')"
                @openSettings="$emit('openSettings')"
                @toggleSidebar="$emit('toggleSidebar')"
            />

            <!-- ==========================================
                 TAB 3: REKAP NILAI MAPEL
                 ========================================== -->
            <RekapNilaiGuruView
                v-else-if="activeTab === 'rekapNilai'"
                key="rekapNilai"
                :role="role"
                :isSidebarCollapsed="isSidebarCollapsed"
                @openMenu="$emit('openMenu')"
                @openProfile="$emit('openProfile')"
                @openSettings="$emit('openSettings')"
                @toggleSidebar="$emit('toggleSidebar')"
            />

        </Transition>
    </div>
</template>

<style scoped>
.tab-view-enter-active,
.tab-view-leave-active {
    transition: opacity 0.22s cubic-bezier(0.16, 1, 0.3, 1), transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
.tab-view-enter-from {
    opacity: 0;
    transform: translateY(6px) scale(0.995);
}
.tab-view-leave-to {
    opacity: 0;
    transform: translateY(-6px) scale(0.995);
}
.live-dot {
    animation: pulse-dot 2s ease-in-out infinite;
}
@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(0.7); }
}
</style>
