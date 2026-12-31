<script setup>
import LmsIcon from '@/Components/Lms/LmsIcon.vue';

defineProps({
    isOpen: {
        type: Boolean,
        default: false,
    },
    sheetType: {
        type: String,
        default: '',
    },
    sheetData: {
        type: Object,
        default: () => ({}),
    },
    roles: {
        type: Object,
        default: () => ({}),
    },
    demoRoles: {
        type: Array,
        default: () => [],
    },
    activeRole: {
        type: String,
        default: 'siswa',
    },
});

defineEmits([
    'close',
    'selectRole',
    'openRoleSwitcher',
    'openSettings',
    'logout',
]);
</script>

<template>
    <!-- Modal / Bottom Sheet Backdrop -->
    <div
        v-if="isOpen"
        @click="$emit('close')"
        class="fixed inset-0 bg-charcoal/40 backdrop-blur-xs flex items-end sm:items-center justify-center z-50 p-0 sm:p-4"
    >
        <div
            @click.stop
            class="w-full max-w-[400px] bg-white shadow-2xl transition-all overflow-hidden rounded-t-[32px] sm:rounded-[32px] p-6 max-h-[90vh] overflow-y-auto no-scrollbar"
        >
            <!-- 5. ROLE SWITCHER SHEET -->
            <div v-if="sheetType === 'role_switcher'">
                <h3 class="text-base font-extrabold text-charcoal mb-1">
                    Ganti Role Cepat (Demo)
                </h3>
                <p class="text-[11px] text-subtext mb-3.5">
                    Langsung berpindah ke akun demo role lain tanpa keluar.
                </p>
                <div v-if="demoRoles.length > 0" class="space-y-2">
                    <button
                        v-for="r in demoRoles"
                        :key="r.key"
                        type="button"
                        @click="$emit('selectRole', r.key)"
                        class="w-full p-3 rounded-2xl border text-left cursor-pointer transition-all flex items-center justify-between gap-3"
                        :class="
                            activeRole === r.key
                                ? 'bg-charcoal text-white border-charcoal shadow-xs'
                                : 'bg-canvas text-charcoal border-[#E6E4DF] hover:border-charcoal/40 hover:bg-white'
                        "
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold">{{ r.label }}</span>
                                <span
                                    class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                    :class="activeRole === r.key ? 'bg-white/20 text-white' : 'bg-white border border-[#ECEAE4] text-subtext'"
                                >
                                    {{ r.badge }}
                                </span>
                            </div>
                            <div
                                class="text-[11px] mt-1 truncate"
                                :class="activeRole === r.key ? 'text-white/80' : 'text-subtext'"
                            >
                                {{ r.name }} • {{ r.email }}
                            </div>
                        </div>
                        <span
                            class="text-[10px] font-bold shrink-0 px-2 py-1 rounded-full"
                            :class="activeRole === r.key ? 'bg-[#B9E2A7] text-charcoal' : 'text-subtext'"
                        >
                            {{ activeRole === r.key ? 'Aktif' : 'Pilih →' }}
                        </span>
                    </button>
                </div>
                <div v-else class="grid grid-cols-2 gap-2">
                    <button
                        v-for="r in Object.values(roles)"
                        :key="r.id"
                        type="button"
                        @click="$emit('selectRole', r.id)"
                        class="p-3 rounded-2xl border text-left cursor-pointer transition-all"
                        :class="
                            activeRole === r.id
                                ? 'bg-charcoal text-white border-charcoal shadow-xs'
                                : 'bg-canvas text-charcoal border-[#E6E4DF] hover:border-charcoal/40'
                        "
                    >
                        <div class="text-xs font-bold">{{ r.label }}</div>
                        <div class="text-[10px]" :class="activeRole === r.id ? 'opacity-75' : 'text-subtext'">
                            {{ r.badge }}
                        </div>
                    </button>
                </div>
            </div>

            <!-- 6. PROFILE & ACCOUNT OPTIONS -->
            <div v-else-if="sheetType === 'profile'">
                <div class="text-center">
                    <img
                        :src="sheetData.avatar"
                        :alt="sheetData.userName"
                        class="w-16 h-16 rounded-full mx-auto object-cover border-2 border-[#E6E4DF] shadow-xs"
                    />
                    <h3 class="text-base font-extrabold text-charcoal mt-2">
                        {{ sheetData.userName }}
                    </h3>
                    <p class="text-xs text-subtext mt-0.5">
                        {{ sheetData.userSub }}
                    </p>
                </div>

                <div class="mt-5 space-y-2">
                    <button
                        v-if="demoRoles.length > 0"
                        type="button"
                        @click="$emit('openRoleSwitcher')"
                        class="w-full py-3 px-4 rounded-2xl bg-charcoal text-white font-bold text-xs hover:bg-black flex items-center justify-center gap-2 transition-colors cursor-pointer shadow-xs"
                    >
                        <LmsIcon name="user" className="w-4 h-4 text-white" />
                        <span>Ganti Role Cepat (Demo)</span>
                    </button>
                    <button
                        type="button"
                        @click="$emit('openSettings')"
                        class="w-full py-3 px-4 rounded-2xl bg-canvas border border-[#ECEAE4] text-charcoal font-bold text-xs hover:bg-white flex items-center justify-center gap-2 transition-colors cursor-pointer shadow-2xs"
                    >
                        <LmsIcon name="settings" className="w-4 h-4 text-charcoal" />
                        <span>Pengaturan Akun & Preferensi</span>
                    </button>
                    <button
                        type="button"
                        @click="$emit('logout')"
                        class="w-full py-3 rounded-2xl bg-rose-50 text-rose-700 font-bold text-xs hover:bg-rose-100 transition-colors cursor-pointer"
                    >
                        Keluar dari Akun (Logout)
                    </button>
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="w-full py-3 rounded-2xl bg-canvas border border-[#ECEAE4] text-charcoal font-bold text-xs hover:bg-muted transition-colors cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
