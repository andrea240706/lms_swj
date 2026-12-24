<script setup>
import { computed } from 'vue';
import LmsBarChart from '@/Components/Lms/LmsBarChart.vue';
import LmsDonutChart from '@/Components/Lms/LmsDonutChart.vue';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import { useLmsStore } from '@/Stores/lmsStateStore';

const emit = defineEmits(['selectTab', 'showToast']);

const {
    selectedAcademicYearId,
    selectedAcademicYearLabel,
    usersList: userList,
    rombelList: masterRombelList,
    jadwalList: jadwalMingguan,
    mapelList,
    plottingGuruList,
    recentActivities,
} = useLmsStore();

const totalSiswa = computed(() => userList.value.filter((user) => user.role === 'siswa').length);
const totalGuru = computed(() => userList.value.filter((user) => user.role === 'guru').length);
const filteredRombelList = computed(() => {
    return masterRombelList.value.filter((rombel) => rombel.academicYearId === selectedAcademicYearId.value);
});
const totalWaliKelasTerplot = computed(() => new Set(
    filteredRombelList.value.map((rombel) => rombel.homeroomTeacherId).filter(Boolean)
).size);
const filteredJadwal = computed(() => {
    return jadwalMingguan.value.filter((jadwal) => jadwal.academicYearId === selectedAcademicYearId.value);
});

const studentsByRombel = computed(() => {
    return filteredRombelList.value.map((rombel) => ({
        label: rombel.name,
        value: Number(rombel.terisi) || 0,
    }));
});

const accountsByRole = computed(() => {
    const roles = [
        ['siswa', 'Siswa'],
        ['guru', 'Guru'],
        ['kepsek', 'Kepala Sekolah'],
        ['admin', 'Admin'],
    ];

    return roles
        .map(([role, label]) => ({
            label,
            value: userList.value.filter((user) => user.role === role).length,
        }))
        .filter((item) => item.value > 0);
});

const dataCompleteness = computed(() => {
    const activeSubjectNames = new Set(
        plottingGuruList.value
            .filter((assignment) => assignment.academicYearId === selectedAcademicYearId.value)
            .flatMap((assignment) => assignment.mapel.split(',').map((name) => name.trim()))
    );

    return [
        {
            label: 'Rombel tanpa wali kelas',
            count: filteredRombelList.value.filter((rombel) => !rombel.homeroomTeacherId && (!rombel.wali || rombel.wali === '-')).length,
            tab: 'walikelas',
        },
        {
            label: 'Mapel tanpa guru',
            count: mapelList.value.filter((subject) => !activeSubjectNames.has(subject.name)).length,
            tab: 'plottingguru',
        },
        {
            label: 'Siswa belum terdaftar di rombel',
            count: userList.value.filter((user) => user.role === 'siswa' && !user.rombelId && (!user.rombel || user.rombel === '-')).length,
            tab: 'pengguna',
        },
    ];
});

const formatActivityDate = (date) => {
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(date));
};
</script>

<template>
    <div class="space-y-5">
        <!-- Hero Banner: Operational Overview -->
        <div class="hero-lavender rounded-[28px] py-7 px-6 sm:py-8 sm:px-8 soft-shadow relative overflow-hidden flex flex-col justify-center min-h-[115px]">
            <div class="relative z-10">
                <h2 class="text-[22px] sm:text-[25px] font-black text-charcoal leading-tight">
                    Pusat Operasional Akademik
                </h2>
                <p class="text-xs sm:text-[13px] text-charcoal/80 mt-1.5 max-w-xl leading-relaxed">
                    Tahun Ajaran {{ selectedAcademicYearLabel }} • Pengelolaan {{ totalSiswa }} Siswa, {{ totalGuru }} Tenaga Pendidik, &amp; {{ filteredRombelList.length }} Rombel
                </p>
            </div>
        </div>

        <!-- 4 Operational KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- KPI 1: Siswa -->
            <div
                @click="$emit('selectTab', 'pengguna')"
                class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col justify-between cursor-pointer hover:border-charcoal/30 transition-colors"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-subtext">Total Siswa Terdata</span>
                    <span class="w-8 h-8 rounded-full bg-sky-light text-sky-dark flex items-center justify-center font-bold text-xs">
                        <LmsIcon name="user" className="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2">
                    <div class="text-2xl font-black text-charcoal">{{ totalSiswa }} Akun</div>
                    <div class="text-[11px] font-medium text-subtext mt-0.5">{{ filteredRombelList.length }} Rombel Aktif</div>
                </div>
            </div>

            <!-- KPI 2: Guru & Pendidik -->
            <div
                @click="$emit('selectTab', 'pengguna')"
                class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col justify-between cursor-pointer hover:border-charcoal/30 transition-colors"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-subtext">Guru &amp; Pendidik</span>
                    <span class="w-8 h-8 rounded-full bg-sage-light text-sage-dark flex items-center justify-center font-bold text-xs">
                        <LmsIcon name="book" className="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2">
                    <div class="text-2xl font-black text-charcoal">{{ totalGuru }} Guru</div>
                    <div class="text-[11px] font-medium text-subtext mt-0.5">{{ totalWaliKelasTerplot }} guru ditetapkan sebagai wali kelas</div>
                </div>
            </div>

            <!-- KPI 3: Plotting Jadwal -->
            <div
                @click="$emit('selectTab', 'jadwalpelajaran')"
                class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col justify-between cursor-pointer hover:border-charcoal/30 transition-colors"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-subtext">Jadwal Mingguan</span>
                    <span class="w-8 h-8 rounded-full bg-lavender-light text-lavender-dark flex items-center justify-center font-bold text-xs">
                        <LmsIcon name="clock" className="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2">
                    <div class="text-2xl font-black text-charcoal">{{ filteredJadwal.length }} Sesi</div>
                    <div class="text-[11px] font-medium text-subtext mt-0.5">Tahun Ajaran {{ selectedAcademicYearLabel }}</div>
                </div>
            </div>

            <!-- KPI 4: Konflik Jadwal -->
            <div class="bg-white rounded-[24px] p-4 border border-[#ECEAE4] soft-shadow flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-subtext">Status Konflik</span>
                    <span class="w-8 h-8 rounded-full bg-[#E8F5E9] text-[#2E7D32] flex items-center justify-center font-black text-xs">
                        <LmsIcon name="check" className="w-4 h-4" />
                    </span>
                </div>
                <div class="mt-2">
                    <div class="text-2xl font-black text-[#2E7D32]">0 Konflik</div>
                    <div class="text-[11px] font-medium text-subtext mt-0.5">Bebas bentrok ruang &amp; guru</div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-4">
            <div class="lg:col-span-6 h-full">
                <LmsBarChart
                    title="Jumlah Siswa per Rombel"
                    :subtitle="`Tahun Ajaran ${selectedAcademicYearLabel} - jumlah siswa terdaftar di setiap rombel`"
                    :items="studentsByRombel"
                    emptyText="Belum ada rombel pada tahun ajaran ini. Tambahkan rombel untuk melihat sebaran siswa."
                />
            </div>
            <div class="lg:col-span-6 h-full">
                <LmsDonutChart
                    title="Komposisi Pengguna"
                    subtitle="Jumlah akun berdasarkan peran"
                    :items="accountsByRole"
                    centerLabel="Akun"
                    emptyText="Belum ada akun pengguna yang terdata."
                />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4">
            <section class="bg-white rounded-[24px] p-5 border border-[#ECEAE4] soft-shadow">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-sm font-black text-charcoal">Aktivitas Terbaru</h3>
                        <p class="text-[11px] text-subtext mt-0.5">Perubahan data akun, rombel, dan penugasan guru</p>
                    </div>
                    <span class="w-8 h-8 rounded-xl bg-lavender-light text-lavender-dark flex items-center justify-center shrink-0">
                        <LmsIcon name="clock" className="w-4 h-4" />
                    </span>
                </div>
                <div v-if="recentActivities.length" class="space-y-3">
                    <div v-for="(activity, index) in recentActivities.slice(0, 5)" :key="`${activity.title}-${activity.timestamp}-${index}`" class="flex items-start gap-3">
                        <span class="mt-1.5 w-2 h-2 rounded-full bg-sage-dark shrink-0"></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-charcoal">{{ activity.title }} <span class="font-medium">· {{ activity.detail }}</span></p>
                            <p class="text-[10px] text-subtext mt-0.5">{{ formatActivityDate(activity.date) }}</p>
                        </div>
                    </div>
                </div>
                <p v-else class="text-xs text-subtext py-4">Belum ada aktivitas yang tercatat.</p>
            </section>

            <section class="bg-white rounded-[24px] p-5 border border-[#ECEAE4] soft-shadow">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-sm font-black text-charcoal">Kelengkapan Data</h3>
                        <p class="text-[11px] text-subtext mt-0.5">Data yang masih perlu dilengkapi</p>
                    </div>
                    <span class="w-8 h-8 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center shrink-0">
                        <LmsIcon name="check" className="w-4 h-4" />
                    </span>
                </div>
                <div class="space-y-2.5">
                    <button v-for="item in dataCompleteness" :key="item.label" type="button" class="w-full flex items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left hover:bg-canvas transition-colors" @click="$emit('selectTab', item.tab)">
                        <span class="text-xs font-semibold text-charcoal">{{ item.label }}</span>
                        <span class="text-xs font-black" :class="item.count ? 'text-amber-700' : 'text-sage-dark'">{{ item.count }}</span>
                    </button>
                </div>
            </section>
        </div>

    </div>
</template>
