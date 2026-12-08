<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { useSuspension } from '@/composables/useSuspension';
import { usePagedList } from '@/composables/usePagedList';
import { formatDateTime } from '@/format';
import { apiGet, apiSend } from '@/http';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    id: { type: [String, Number], required: true }
});

const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const superAdmin = computed(() => isSuperAdmin(user.value));

const customer = ref(null);
const loading = ref(true);
const missing = ref(false);
const error = ref('');
const tab = ref('general');
const saving = ref(false);
const fieldErrors = ref({});
const form = ref({ name: '' });

const companySearch = ref('');
const companies = usePagedList(
    () => `/api/customers/${props.id}/companies`,
    () => ({ search: companySearch.value }),
    10
);

const userSearch = ref('');
const users = usePagedList(
    () => `/api/customers/${props.id}/users`,
    () => ({ search: userSearch.value }),
    10
);

function fill(data) {
    customer.value = data;
    form.value = { name: data.name };
}

const { confirmSuspension } = useSuspension('customers', load, (message) => (error.value = message));

async function load() {
    loading.value = true;
    missing.value = false;
    error.value = '';

    try {
        const payload = await apiGet(`/api/customers/${props.id}`);
        fill(payload.data);
    } catch {
        customer.value = null;
        missing.value = true;
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    fieldErrors.value = {};
    error.value = '';

    try {
        const payload = await apiSend(`/api/customers/${props.id}`, 'PUT', { name: form.value.name });
        fill(payload.data);
        toast.add({ severity: 'success', summary: t('customers.saved'), life: 3000 });
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

async function loadAll() {
    await load();
    companies.page.value = 1;
    users.page.value = 1;

    if (customer.value) {
        await Promise.all([companies.load(), users.load()]);
    }
}

function roleLabel(names) {
    return (names ?? []).map((name) => (name === 'admin' || name === 'user' ? t(`roles.${name}`) : name)).join(', ');
}

watch(() => props.id, loadAll);
onMounted(loadAll);
</script>

<template>
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <router-link :to="{ name: 'customers.index' }">
                    <Button icon="pi pi-arrow-left" text rounded as="span" :aria-label="t('actions.back')" />
                </router-link>
                <div class="font-semibold text-xl">{{ customer?.name ?? t('customers.title') }}</div>
                <Tag v-if="customer?.suspended" :value="t('status.suspended')" severity="danger" />
            </div>
            <Button
                v-if="customer"
                :label="t(customer.suspended ? 'actions.unsuspend' : 'actions.suspend')"
                :icon="customer.suspended ? 'pi pi-lock-open' : 'pi pi-ban'"
                :severity="customer.suspended ? 'success' : 'danger'"
                outlined
                @click="confirmSuspension(customer)"
            />
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading && !customer" class="text-muted-color">…</p>
        <Tabs v-else-if="customer" v-model:value="tab">
            <TabList>
                <Tab value="general">{{ t('tabs.general') }}</Tab>
                <Tab value="companies">{{ t('tabs.companies') }} ({{ customer.companies_count }})</Tab>
                <Tab value="users">{{ t('tabs.users') }} ({{ customer.users_count }})</Tab>
            </TabList>
            <TabPanels>
                <TabPanel value="general">
                    <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
                    <form class="flex flex-col gap-4 max-w-xl" @submit.prevent="save">
                        <div class="flex flex-col gap-2">
                            <label for="customer-name">{{ t('fields.name') }}</label>
                            <InputText id="customer-name" v-model="form.name" :disabled="!superAdmin" required />
                            <small v-if="fieldErrors.name" class="text-red-500">{{ fieldErrors.name[0] }}</small>
                        </div>
                        <dl class="grid grid-cols-2 gap-y-2 gap-x-4">
                            <dt class="text-muted-color">{{ t('fields.status') }}</dt>
                            <dd>{{ customer.suspended ? t('status.suspended') : t('status.active') }}</dd>
                            <template v-if="customer.suspended">
                                <dt class="text-muted-color">{{ t('fields.suspendedSince') }}</dt>
                                <dd>{{ formatDateTime(customer.suspended) }}</dd>
                            </template>
                            <dt class="text-muted-color">{{ t('fields.createdAt') }}</dt>
                            <dd>{{ formatDateTime(customer.created_at) }}</dd>
                        </dl>
                        <small v-if="!superAdmin" class="text-muted-color">{{ t('customers.readOnly') }}</small>
                        <div v-if="superAdmin" class="flex justify-end gap-2">
                            <Button type="submit" :label="t('actions.save')" :loading="saving" />
                        </div>
                    </form>
                </TabPanel>

                <TabPanel value="companies">
                    <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="companies.apply">
                        <InputText v-model="companySearch" :placeholder="t('fields.searchName')" class="w-full md:w-80" />
                        <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
                    </form>
                    <p v-if="companies.error.value" class="mb-4 text-red-500">{{ companies.error.value }}</p>
                    <DataTable :value="companies.rows.value" lazy paginator :first="companies.first.value" :rows="companies.perPage" :totalRecords="companies.total.value" :loading="companies.loading.value" dataKey="id" @page="companies.onPage">
                        <Column :header="t('fields.name')">
                            <template #body="{ data }">
                                <router-link :to="{ name: 'companies.edit', params: { id: data.id } }" class="font-medium hover:underline">{{ data.name }}</router-link>
                                <Tag v-if="data.suspended" class="ml-2" :value="t('status.suspended')" severity="danger" />
                            </template>
                        </Column>
                        <Column field="users_count" :header="t('fields.users')" />
                        <template #empty>{{ t('companies.empty') }}</template>
                    </DataTable>
                </TabPanel>

                <TabPanel value="users">
                    <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="users.apply">
                        <InputText v-model="userSearch" :placeholder="t('fields.searchNameOrEmail')" class="w-full md:w-80" />
                        <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
                    </form>
                    <p v-if="users.error.value" class="mb-4 text-red-500">{{ users.error.value }}</p>
                    <DataTable :value="users.rows.value" lazy paginator :first="users.first.value" :rows="users.perPage" :totalRecords="users.total.value" :loading="users.loading.value" dataKey="id" @page="users.onPage">
                        <Column :header="t('fields.name')">
                            <template #body="{ data }">
                                <router-link :to="{ name: 'users.edit', params: { id: data.id } }" class="font-medium hover:underline">{{ data.name }}</router-link>
                                <Tag v-if="data.suspended" class="ml-2" :value="t('status.suspended')" severity="danger" />
                            </template>
                        </Column>
                        <Column field="email" :header="t('fields.email')" />
                        <Column :header="t('fields.role')">
                            <template #body="{ data }">{{ roleLabel(data.roles) }}</template>
                        </Column>
                        <Column :header="t('fields.company')">
                            <template #body="{ data }">{{ data.company?.name }}</template>
                        </Column>
                        <template #empty>{{ t('users.empty') }}</template>
                    </DataTable>
                </TabPanel>
            </TabPanels>
        </Tabs>
    </div>
</template>
