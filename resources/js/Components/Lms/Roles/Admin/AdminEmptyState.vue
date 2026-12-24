<script setup>
import { computed } from 'vue';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';

defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    icon: {
        type: String,
        default: 'folder',
    },
    actionLabel: {
        type: String,
        default: '',
    },
    note: {
        type: String,
        default: '',
    },
});

defineEmits(['action']);
</script>

<template>
    <div
        class="rounded-[26px] border border-dashed border-[#DAD6CE] bg-white/70 px-5 py-8 text-center flex flex-col items-center justify-center gap-2"
    >
        <div class="w-11 h-11 rounded-2xl bg-canvas border border-[#ECEAE4] flex items-center justify-center text-subtext">
            <LmsIcon :name="icon" className="w-5 h-5" />
        </div>
        <h4 class="text-sm font-extrabold text-charcoal">{{ title }}</h4>
        <p v-if="description" class="text-xs text-subtext max-w-md leading-relaxed">{{ description }}</p>
        <p v-if="note" class="text-[11px] font-bold text-amberpastel-dark max-w-md leading-relaxed">{{ note }}</p>
        <button
            v-if="actionLabel"
            type="button"
            class="mt-1 px-4 py-2 rounded-2xl bg-charcoal text-white text-xs font-bold hover:bg-black active:scale-95 transition-all cursor-pointer shadow-xs"
            @click="$emit('action')"
        >
            {{ actionLabel }}
        </button>
    </div>
</template>
