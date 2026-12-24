<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: { type: String, default: 'Komposisi' },
    subtitle: { type: String, default: '' },
    items: { type: Array, default: () => [] },
    centerLabel: { type: String, default: 'Total' },
    emptyText: { type: String, default: 'Belum ada data untuk ditampilkan.' },
});

const palette = ['#5F836D', '#6B8FB5', '#9A86C2', '#D9A05B', '#CE7D7D', '#7FA6A0'];

const total = computed(() => {
    return props.items.reduce((acc, item) => acc + (Number(item.value) || 0), 0);
});

const segments = computed(() => {
    const sum = total.value;
    let offset = 0;

    return props.items
        .filter((item) => (Number(item.value) || 0) > 0)
        .map((item, index) => {
            const value = Number(item.value) || 0;
            const percent = sum > 0 ? (value / sum) * 100 : 0;
            const segment = {
                label: item.label,
                value,
                color: palette[index % palette.length],
                percent: Math.round(percent * 10) / 10,
                dash: Math.max(percent - 0.8, 0),
                offset: -offset,
            };
            offset += percent;
            return segment;
        });
});
</script>

<template>
    <div class="bg-white rounded-[24px] p-5 border border-[#ECEAE4] soft-shadow flex flex-col h-full">
        <div>
            <h3 class="text-sm font-black text-charcoal">{{ title }}</h3>
            <p v-if="subtitle" class="text-[11px] text-subtext mt-0.5">{{ subtitle }}</p>
        </div>

        <div v-if="total === 0" class="flex-1 flex items-center justify-center min-h-[230px]">
            <p class="text-xs text-subtext text-center leading-relaxed max-w-[220px]">{{ emptyText }}</p>
        </div>

        <div v-else class="mt-4 flex-1 flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center justify-center gap-5">
            <div class="relative w-[168px] h-[168px] shrink-0">
                <svg viewBox="0 0 140 140" class="w-full h-full -rotate-90" role="img" :aria-label="title">
                    <circle cx="70" cy="70" r="52" fill="none" stroke="#F2F0EC" stroke-width="18" />
                    <circle
                        v-for="segment in segments"
                        :key="segment.label"
                        cx="70"
                        cy="70"
                        r="52"
                        fill="none"
                        :stroke="segment.color"
                        stroke-width="18"
                        pathLength="100"
                        :stroke-dasharray="`${segment.dash} 100`"
                        :stroke-dashoffset="segment.offset"
                        class="transition-all duration-500"
                    >
                        <title>{{ segment.label }}: {{ segment.value }} ({{ segment.percent }}%)</title>
                    </circle>
                </svg>

                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-2xl font-black text-charcoal leading-none">{{ total }}</span>
                    <span class="text-[10px] font-bold text-subtext mt-1">{{ centerLabel }}</span>
                </div>
            </div>

            <div class="w-full space-y-2.5">
                <div
                    v-for="segment in segments"
                    :key="segment.label"
                    class="flex items-center justify-between gap-3"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: segment.color }"></span>
                        <span class="text-xs font-bold text-charcoal truncate">{{ segment.label }}</span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs font-black text-charcoal">{{ segment.value }}</span>
                        <span class="text-[10px] font-bold text-subtext w-10 text-right">{{ segment.percent }}%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
