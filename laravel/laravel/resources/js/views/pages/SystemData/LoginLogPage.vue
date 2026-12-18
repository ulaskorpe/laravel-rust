<script setup>
import { apiGet } from '@/http';
import { usePagedList } from '@/composables/usePagedList';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const search = ref('');
const eventName = ref(null);
const userId = ref(null);
const start = ref('');
const end = ref('');

const events = ref([]);
const users = ref([]);

const eventOptions = computed(() => events.value.map((value) => ({ value, label: t(`system.loginEvents.${value}`) })));

const severities = {
    login: 'success',
    logout: 'secondary',
    failed: 'danger',
    suspended: 'warn'
};

const filters = () => ({
    search: search.value,
    event: eventName.value,
    user_id: userId.value,
    start: start.value,
    end: end.value
});

const { rows, total, loading, error, first, perPage, load, apply: applyList, onPage } = usePagedList(() => '/api/system/login-logs', filters);

async function loadUsers() {
    const payload = await apiGet('/api/system/login-logs/users', filters());
    users.value = payload.data;
}

function apply() {
    return Promise.all([applyList(), loadUsers()]);
}

function applyDates() {
    if (start.value && end.value && start.value > end.value) {
        error.value = t('dashboard.rangeOrder');

        return;
    }

    return apply();
}

onMounted(async () => {
    const payload = await apiGet('/api/system/login-logs/options');
    events.value = payload.events;
    await Promise.all([load(), loadUsers()]);
});
</script>

<template>
    <div class="card">
        <div class="mb-4 font-semibold text-xl">{{ t('menu.loginLogs') }}</div>
        <form class="mb-4 flex flex-wrap items-end gap-3" @submit.prevent="applyDates">
            <label class="flex flex-col gap-1 text-sm text-muted-color">
                {{ t('dashboard.start') }}
                <input v-model="start" type="date" class="p-inputtext w-full md:w-44" />
            </label>
            <label class="flex flex-col gap-1 text-sm text-muted-color">
                {{ t('dashboard.end') }}
                <input v-model="end" type="date" class="p-inputtext w-full md:w-44" />
            </label>
            <Select v-model="eventName" :options="eventOptions" optionLabel="label" optionValue="value" :placeholder="t('system.allEvents')" showClear class="w-full md:w-48" @change="apply" />
            <Select v-model="userId" :options="users" optionLabel="name" optionValue="id" :placeholder="t('system.allUsers')" showClear filter class="w-full md:w-52" @change="apply" />
            <InputText v-model="search" :placeholder="t('system.search')" class="w-full md:w-56" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('fields.createdAt')"><template #body="{ data }">{{ data.created_at }}</template></Column>
            <Column :header="t('system.event')">
                <template #body="{ data }"><Tag :value="t(`system.loginEvents.${data.event}`)" :severity="severities[data.event]" /></template>
            </Column>
            <Column :header="t('fields.name')"><template #body="{ data }">{{ data.user?.name }}</template></Column>
            <Column :header="t('fields.email')"><template #body="{ data }">{{ data.email }}</template></Column>
            <Column :header="t('system.ip')"><template #body="{ data }">{{ data.ip_address }}</template></Column>
            <Column :header="t('system.userAgent')">
                <template #body="{ data }"><span class="block max-w-md truncate" :title="data.user_agent">{{ data.user_agent }}</span></template>
            </Column>
            <template #empty>{{ t('system.empty') }}</template>
        </DataTable>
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
