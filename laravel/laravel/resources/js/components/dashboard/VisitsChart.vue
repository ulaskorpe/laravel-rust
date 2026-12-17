<script setup>
import { apiGet } from '@/http';
import { useLayout } from '@/layout/composables/layout';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const emit = defineEmits(['loaded']);
const { t, locale } = useI18n();
const { layoutConfig, isDarkTheme } = useLayout();

const payload = ref(null);
const loading = ref(false);
const error = ref('');
const customerId = ref(null);
const companyId = ref(null);
const websiteId = ref(null);
const country = ref(null);
const city = ref(null);
const defaultStart = iso(daysAgo(30));
const defaultEnd = iso(new Date());
const start = ref(defaultStart);
const end = ref(defaultEnd);
const chartData = ref(null);
const chartOptions = ref(null);

const showCustomer = computed(() => payload.value?.scopes?.customer === true);
const showCompany = computed(() => payload.value?.scopes?.company === true);
const companyOptions = computed(() => {
    const companies = payload.value?.companies ?? [];

    if (!customerId.value) {
        return companies;
    }

    return companies.filter((company) => company.customer_id === customerId.value);
});
const websiteOptions = computed(() => {
    const websites = payload.value?.websites ?? [];

    if (companyId.value) {
        return websites.filter((website) => website.company_id === companyId.value);
    }

    if (!customerId.value) {
        return websites;
    }

    const companyIds = new Set(companyOptions.value.map((company) => company.id));

    return websites.filter((website) => companyIds.has(website.company_id));
});
const filtersActive = computed(
    () => Boolean(customerId.value || companyId.value || websiteId.value || country.value || city.value) || start.value !== defaultStart || end.value !== defaultEnd
);

function daysAgo(days) {
    const date = new Date();
    date.setDate(date.getDate() - days);

    return date;
}

function iso(date) {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

function query() {
    return {
        start: start.value,
        end: end.value,
        customer_id: customerId.value ?? '',
        company_id: companyId.value ?? '',
        website_id: websiteId.value ?? '',
        country: country.value ?? '',
        city: country.value ? (city.value ?? '') : ''
    };
}

function paint() {
    const documentStyle = getComputedStyle(document.documentElement);
    const series = payload.value?.series ?? [];

    chartData.value = {
        labels: series.map((point) => point.date),
        datasets: [
            {
                label: t('dashboard.visits'),
                data: series.map((point) => point.visits),
                borderColor: documentStyle.getPropertyValue('--p-primary-500'),
                backgroundColor: documentStyle.getPropertyValue('--p-primary-200'),
                tension: 0.3,
                fill: false
            },
            {
                label: t('dashboard.visitors'),
                data: series.map((point) => point.visitors),
                borderColor: documentStyle.getPropertyValue('--p-primary-300'),
                backgroundColor: 'transparent',
                tension: 0.3,
                fill: false
            }
        ]
    };

    const textMutedColor = documentStyle.getPropertyValue('--text-color-secondary');
    const borderColor = documentStyle.getPropertyValue('--surface-border');

    chartOptions.value = {
        maintainAspectRatio: false,
        aspectRatio: 0.6,
        plugins: {
            legend: {
                labels: { color: textMutedColor }
            }
        },
        scales: {
            x: {
                ticks: { color: textMutedColor },
                grid: { color: 'transparent', borderColor: 'transparent' }
            },
            y: {
                beginAtZero: true,
                ticks: { color: textMutedColor, precision: 0 },
                grid: { color: borderColor, borderColor: 'transparent', drawTicks: false }
            }
        }
    };
}

function clearPlace() {
    country.value = null;
    city.value = null;
}

async function load() {
    if (!start.value || !end.value) {
        return;
    }

    if (start.value > end.value) {
        error.value = t('dashboard.rangeOrder');

        return;
    }

    loading.value = true;
    error.value = '';

    try {
        payload.value = await apiGet('/api/dashboard/counters', query());
        paint();
        emit('loaded', payload.value);
    } catch (exception) {
        error.value = exception.message || t('errors.load');
    } finally {
        loading.value = false;
    }
}

function onCustomerChange() {
    companyId.value = null;
    websiteId.value = null;
    clearPlace();
    load();
}

function onCompanyChange() {
    websiteId.value = null;
    clearPlace();
    load();
}

function onWebsiteChange() {
    clearPlace();
    load();
}

function onDates() {
    clearPlace();
    load();
}

function onCountryChange() {
    city.value = null;
    load();
}

function clearFilters() {
    customerId.value = null;
    companyId.value = null;
    websiteId.value = null;
    country.value = null;
    city.value = null;
    start.value = defaultStart;
    end.value = defaultEnd;
    error.value = '';
    load();
}

function onRefresh() {
    load();
}

watch([() => layoutConfig.primary, () => layoutConfig.surface, isDarkTheme, locale], () => {
    if (payload.value) {
        paint();
    }
});

onMounted(() => {
    window.addEventListener('dashboard:refresh', onRefresh);
    load();
});

onUnmounted(() => {
    window.removeEventListener('dashboard:refresh', onRefresh);
});
</script>

<template>
    <div class="col-span-12">
        <div class="card">
            <div class="font-semibold text-xl mb-4">{{ t('dashboard.traffic') }}</div>
            <div class="flex flex-wrap gap-3 mb-4">
                <Button v-if="filtersActive" :label="t('dashboard.clearFilters')" icon="pi pi-filter-slash" severity="secondary" outlined class="self-end" @click="clearFilters" />
                <label class="flex flex-col gap-1 text-sm text-muted-color">
                    {{ t('dashboard.start') }}
                    <input v-model="start" type="date" class="p-inputtext w-full md:w-44" @change="onDates" />
                </label>
                <label class="flex flex-col gap-1 text-sm text-muted-color">
                    {{ t('dashboard.end') }}
                    <input v-model="end" type="date" class="p-inputtext w-full md:w-44" @change="onDates" />
                </label>
                <Select v-if="showCustomer" v-model="customerId" :options="payload?.customers ?? []" optionLabel="name" optionValue="id" :placeholder="t('fields.allCustomers')" showClear filter class="w-full self-end md:w-56" @change="onCustomerChange" />
                <Select v-if="showCompany" v-model="companyId" :options="companyOptions" optionLabel="name" optionValue="id" :placeholder="t('fields.allCompanies')" showClear filter class="w-full self-end md:w-56" @change="onCompanyChange" />
                <Select v-model="websiteId" :options="websiteOptions" optionLabel="domain" optionValue="id" :placeholder="t('contentTypes.allWebsites')" showClear filter class="w-full self-end md:w-56" @change="onWebsiteChange" />
                <Select v-model="country" :options="payload?.countries ?? []" :placeholder="t('dashboard.allCountries')" showClear filter class="w-full self-end md:w-48" @change="onCountryChange" />
                <Select v-if="country" v-model="city" :options="payload?.cities ?? []" :placeholder="t('dashboard.allCities')" showClear filter class="w-full self-end md:w-48" @change="load" />
            </div>
            <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
            <Chart v-if="chartData" type="line" :data="chartData" :options="chartOptions" class="h-80" />
        </div>
    </div>
</template>

<style scoped>
input[type='date'] {
    color-scheme: light;
}

:global(.app-dark) input[type='date'] {
    color-scheme: dark;
}
</style>
