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

const company = ref(null);
const customers = ref([]);
const loading = ref(true);
const missing = ref(false);
const error = ref('');
const tab = ref('general');
const saving = ref(false);
const fieldErrors = ref({});
const form = ref({ name: '', customer_id: null });

const search = ref('');
const users = usePagedList(
    () => `/api/companies/${props.id}/users`,
    () => ({ search: search.value }),
    10
);

function fill(data) {
    company.value = data;
    form.value = { name: data.name, customer_id: data.customer?.id ?? null };
}

const { confirmSuspension } = useSuspension('companies', load, (message) => (error.value = message));

async function load() {
    loading.value = true;
    missing.value = false;
    error.value = '';

    try {
        const payload = await apiGet(`/api/companies/${props.id}`);
        fill(payload.data);
    } catch {
        company.value = null;
        missing.value = true;
    } finally {
        loading.value = false;
    }
}

async function loadCustomers() {
    if (!superAdmin.value) {
        return;
    }

    const payload = await apiGet('/api/customers', { per_page: 100 });
    customers.value = payload.data;
}

async function save() {
    saving.value = true;
    fieldErrors.value = {};
    error.value = '';

    const payload = { name: form.value.name };

    if (superAdmin.value) {
        payload.customer_id = form.value.customer_id;
    }

    try {
        const response = await apiSend(`/api/companies/${props.id}`, 'PUT', payload);
        fill(response.data);
        toast.add({ severity: 'success', summary: t('companies.saved'), life: 3000 });
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

async function loadAll() {
    await load();
    users.page.value = 1;

    if (company.value) {
        await users.load();
    }
}

function roleLabel(names) {
    return (names ?? []).map((name) => (name === 'admin' || name === 'user' ? t(`roles.${name}`) : name)).join(', ');
}

watch(() => props.id, loadAll);
onMounted(async () => {
    await loadCustomers();
    await loadAll();
});
</script>

<template>
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <router-link :to="{ name: 'companies.index' }">
                    <Button icon="pi pi-arrow-left" text rounded as="span" :aria-label="t('actions.back')" />
                </router-link>
                <div class="font-semibold text-xl">{{ company?.name ?? t('companies.title') }}</div>
                <Tag v-if="company?.suspended" :value="t('status.suspended')" severity="danger" />
            </div>
            <Button
                v-if="company"
                :label="t(company.suspended ? 'actions.unsuspend' : 'actions.suspend')"
                :icon="company.suspended ? 'pi pi-lock-open' : 'pi pi-ban'"
                :severity="company.suspended ? 'success' : 'danger'"
                outlined
                @click="confirmSuspension(company)"
            />
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading && !company" class="text-muted-color">…</p>
        <Tabs v-else-if="company" v-model:value="tab">
            <TabList>
                <Tab value="general">{{ t('tabs.general') }}</Tab>
                <Tab value="users">{{ t('tabs.users') }} ({{ company.users_count }})</Tab>
                <Tab value="customer">{{ t('tabs.customer') }}</Tab>
            </TabList>
            <TabPanels>
                <TabPanel value="general">
                    <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
                    <form class="flex flex-col gap-4 max-w-xl" @submit.prevent="save">
                        <div class="flex flex-col gap-2">
                            <label for="company-name">{{ t('fields.name') }}</label>
                            <InputText id="company-name" v-model="form.name" required />
                            <small v-if="fieldErrors.name" class="text-red-500">{{ fieldErrors.name[0] }}</small>
                        </div>
                        <div v-if="superAdmin" class="flex flex-col gap-2">
                            <label for="company-customer">{{ t('fields.customer') }}</label>
                            <Select id="company-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter :placeholder="t('fields.customer')" />
                            <small v-if="fieldErrors.customer_id" class="text-red-500">{{ fieldErrors.customer_id[0] }}</small>
                        </div>
                        <dl class="grid grid-cols-2 gap-y-2 gap-x-4">
                            <dt class="text-muted-color">{{ t('fields.status') }}</dt>
                            <dd>{{ company.suspended ? t('status.suspended') : t('status.active') }}</dd>
                            <template v-if="company.suspended">
                                <dt class="text-muted-color">{{ t('fields.suspendedSince') }}</dt>
                                <dd>{{ formatDateTime(company.suspended) }}</dd>
                            </template>
                            <dt class="text-muted-color">{{ t('fields.users') }}</dt>
                            <dd>{{ company.users_count }}</dd>
                            <dt class="text-muted-color">{{ t('fields.createdAt') }}</dt>
                            <dd>{{ formatDateTime(company.created_at) }}</dd>
                        </dl>
                        <div class="flex justify-end gap-2">
                            <Button type="submit" :label="t('actions.save')" :loading="saving" />
                        </div>
                    </form>
                </TabPanel>

                <TabPanel value="users">
                    <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="users.apply">
                        <InputText v-model="search" :placeholder="t('fields.searchNameOrEmail')" class="w-full md:w-80" />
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
                        <template #empty>{{ t('users.empty') }}</template>
                    </DataTable>
                </TabPanel>

                <TabPanel value="customer">
                    <dl v-if="company.customer" class="grid grid-cols-2 gap-y-2 gap-x-4 max-w-xl">
                        <dt class="text-muted-color">{{ t('fields.customer') }}</dt>
                        <dd>
                            <router-link :to="{ name: 'customers.edit', params: { id: company.customer.id } }" class="font-medium hover:underline">{{ company.customer.name }}</router-link>
                        </dd>
                        <dt class="text-muted-color">{{ t('fields.status') }}</dt>
                        <dd>
                            <Tag v-if="company.customer.suspended" :value="t('status.suspended')" severity="danger" />
                            <span v-else>{{ t('status.active') }}</span>
                        </dd>
                        <template v-if="company.customer.suspended">
                            <dt class="text-muted-color">{{ t('fields.suspendedSince') }}</dt>
                            <dd>{{ formatDateTime(company.customer.suspended) }}</dd>
                        </template>
                    </dl>
                </TabPanel>
            </TabPanels>
        </Tabs>
    </div>
</template>
