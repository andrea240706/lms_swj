<script setup>
import { computed } from 'vue';
import LmsIcon from '@/Components/Lms/LmsIcon.vue';

const props = defineProps({
    title: { type: String, default: 'Grafik' },
    subtitle: { type: String, default: '' },
    items: { type: Array, default: () => [] },
    emptyText: { type: String, default: 'Belum ada data untuk ditampilkan.' },
});

const maxValue = computed(() => {
    const values = props.items.map((item) => Number(item.value) || 0);
    return Math.max(...values, 0);
});

const chartItems = computed(() => {
    const max = maxValue.value;
    return props.items.map((item) => {
        const value = Number(item.value) || 0;
        return {
            ...item,
            value,
            heightPct: max > 0 ? Math.max((value / max) * 100, value > 0 ? 4 : 0) : 0,
        };
    });
});
</script>

<template>
    <div class="bg-white rounded-[24px] p-5 border border-[#ECEAE4] soft-shadow flex flex-col h-full">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-sm font-black text-charcoal">{{ title }}</h3>
                <p v-if="subtitle" class="text-[11px] text-subtext mt-0.5">{{ subtitle }}</p>
            </div>
            <span class="w-8 h-8 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center shrink-0">
                <LmsIcon name="chart" className="w-4 h-4" />
            </span>
        </div>

        <div v-if="!chartItems.length" class="flex-1 flex items-center justify-center min-h-[230px]">
            <p class="text-xs text-subtext text-center leading-relaxed max-w-[240px]">{{ emptyText }}</p>
        </div>

        <div v-else class="mt-5 flex-1 flex flex-col">
            <div class="flex gap-2 flex-1">
                <div class="flex flex-col justify-between py-1 text-[10px] font-bold text-subtext/70 w-7 shrink-0">
                    <span>{{ maxValue }}</span>
                    <span>{{ Math.round(maxValue / 2) }}</span>
                    <span>0</span>
                </div>

                <div class="relative flex-1 overflow-x-auto">
                    <div class="absolute inset-x-0 top-1 bottom-6 flex flex-col justify-between pointer-events-none">
                        <span class="border-t border-dashed border-[#ECEAE4]"></span>
                        <span class="border-t border-dashed border-[#ECEAE4]"></span>
                        <span class="border-t border-[#ECEAE4]"></span>
                    </div>

                    <div class="relative h-[190px] min-w-[280px] flex items-end gap-2 sm:gap-3 px-1">
                        <div
                            v-for="item in chartItems"
                            :key="item.label"
                            class="flex-1 min-w-[40px] h-full flex flex-col items-center justify-end group"
                            :title="`${item.label}: ${item.value}`"
                        >
                            <span class="text-[11px] font-black text-charcoal mb-1.5">{{ item.value }}</span>
                            <div class="w-full max-w-[42px] flex-1 flex items-end">
                                <div
                                    class="w-full rounded-t-xl bg-gradient-to-t from-[#6F907B] via-[#94B29F] to-[#C7DCCB] transition-all duration-500 group-hover:from-charcoal group-hover:to-[#94B29F]"
                                    :style="{ height: `${item.heightPct}%` }"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <div class="min-w-[280px] flex gap-2 sm:gap-3 px-1 pt-2">
                        <div
                            v-for="item in chartItems"
                            :key="item.label"
                            class="flex-1 min-w-[40px] text-center"
                        >
                            <span class="block text-[10px] font-bold text-subtext truncate" :title="item.label">
                                {{ item.label }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
