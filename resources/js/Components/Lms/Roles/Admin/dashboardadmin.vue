<script setup>
import { computed } from 'vue';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';
import { useLmsStore } from '@/Stores/lmsStateStore';
import AdminSetupGuide from './AdminSetupGuide.vue';

const emit = defineEmits(['selectTab', 'showToast']);

const {
    selectedAcademicYearId,
    selectedAcademicYearLabel,
    usersList: userList,
    rombelList: masterRombelList,
    jadwalList: jadwalMingguan,
} = useLmsStore();

const totalSiswa = computed(() => userList.value.filter((user) => user.role === 'siswa').length);
const totalGuru = computed(() => userList.value.filter((user) => ['guru', 'wali'].includes(user.role)).length);
const filteredRombelList = computed(() => {
    return masterRombelList.value.filter((rombel) => rombel.academicYearId === selectedAcademicYearId.value);
});
const filteredJadwal = computed(() => {
    return jadwalMingguan.value.filter((jadwal) => jadwal.academicYearId === selectedAcademicYearId.value);
});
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

        <AdminSetupGuide @selectTab="emit('selectTab', $event)" />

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
                    <div class="text-[11px] font-medium text-subtext mt-0.5">{{ userList.filter(u => u.role === 'wali').length }} Wali Kelas Terplot</div>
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

    </div>
</template>
