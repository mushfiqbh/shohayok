<script setup lang="ts">
import { Chart, registerables } from 'chart.js';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

Chart.register(...registerables);

type Dataset = { label: string; data: number[]; colors?: string[] };

const props = defineProps<{
    type: 'bar' | 'doughnut' | 'line';
    labels: string[];
    datasets: Dataset[];
    height?: string;
}>();

const palette = [
    '#B91C1C',
    '#D97706',
    '#15803D',
    '#0369A1',
    '#7C3AED',
    '#0F766E',
    '#DB2777',
    '#475569',
];
const canvas = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

function build(): void {
    if (!canvas.value) {
        return;
    }

    const isCircle = props.type === 'doughnut';

    chart?.destroy();
    chart = new Chart(canvas.value, {
        type: props.type,
        data: {
            labels: props.labels,
            datasets: props.datasets.map((d, i) => ({
                label: d.label,
                data: d.data,
                backgroundColor:
                    d.colors ??
                    (isCircle ? palette : palette[i % palette.length]),
                borderColor: palette[i % palette.length],
                borderWidth: props.type === 'line' ? 2 : 0,
                tension: 0.35,
                fill: props.type === 'line',
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: isCircle || props.datasets.length > 1,
                    position: 'bottom',
                },
            },
            scales: isCircle
                ? {}
                : { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

onMounted(build);
watch(() => [props.labels, props.datasets], build, { deep: true });
onBeforeUnmount(() => chart?.destroy());
</script>

<template>
    <div :style="{ height: height ?? '260px' }" class="relative w-full">
        <canvas ref="canvas" />
    </div>
</template>
