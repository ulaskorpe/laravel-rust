<script setup>
import { useLayout } from '@/layout/composables/layout';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    payload: {
        type: Object,
        default: null
    }
});

const { t, locale } = useI18n();
const { layoutConfig, isDarkTheme } = useLayout();
const chartData = ref(null);
const chartOptions = ref(null);

const slices = computed(() => (props.payload?.places ?? []).filter((place) => place.visits > 0));
const title = computed(() => (props.payload?.breakdown === 'city' ? t('dashboard.citiesChart') : t('dashboard.countriesChart')));

const palette = ['--p-primary-500', '--p-blue-500', '--p-green-500', '--p-orange-500', '--p-purple-500', '--p-cyan-500', '--p-pink-500', '--p-yellow-500', '--p-teal-500', '--p-indigo-500', '--p-red-400', '--p-primary-300'];

function paint() {
    const rows = slices.value;

    if (rows.length === 0) {
        chartData.value = null;

        return;
    }

    const documentStyle = getComputedStyle(document.documentElement);

    chartData.value = {
        labels: rows.map((place) => place.label),
        datasets: [
            {
                data: rows.map((place) => place.visits),
                backgroundColor: rows.map((_, index) => documentStyle.getPropertyValue(palette[index % palette.length]).trim() || '#6366f1'),
                hoverOffset: 6
            }
        ]
    };
    chartOptions.value = {
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        }
    };
}

watch([() => props.payload, () => layoutConfig.primary, () => layoutConfig.surface, isDarkTheme, locale], paint, { immediate: true });
</script>

<template>
    <div class="col-span-12 lg:col-span-4">
        <div class="card mb-0">
            <div class="font-semibold text-xl mb-4">{{ title }}</div>
            <Chart v-if="chartData" type="pie" :data="chartData" :options="chartOptions" class="h-80" />
            <p v-else class="text-muted-color m-0">{{ t('dashboard.noPlaces') }}</p>
        </div>
    </div>
</template>
