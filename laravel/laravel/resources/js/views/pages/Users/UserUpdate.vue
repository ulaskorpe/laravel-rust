<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { useSuspension } from '@/composables/useSuspension';
import { formatDateTime } from '@/format';
import { apiGet, apiSend } from '@/http';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    id: { type: [String, Number], required: true }
});

const { user: account } = useAuth();
const { t } = useI18n();
const toast = useToast();
const superAdmin = computed(() => isSuperAdmin(account.value));

const record = ref(null);
const customers = ref([]);
const companies = ref([]);
const loading = ref(true);
const missing = ref(false);
const error = ref('');
const tab = ref('general');
const saving = ref(false);
const fieldErrors = ref({});
const form = ref(emptyForm());

const roles = computed(() => [
    { label: t('roles.admin'), value: 'admin' },
    { label: t('roles.user'), value: 'user' }
]);

const companyLocked = computed(() => superAdmin.value && !form.value.customer_id);

const formCompanies = computed(() => {
    if (!superAdmin.value) {
        return companies.value;
    }

    if (!form.value.customer_id) {
        return [];
    }

    return companies.value.filter((company) => company.customer?.id === form.value.customer_id);
});

const isSelf = computed(() => record.value?.id === account.value?.id);
const suspension = computed(() => record.value?.suspension ?? {});
const suspendedByParent = computed(() => !record.value?.suspended && Boolean(suspension.value.company || suspension.value.customer));
const settings = computed(() => record.value?.settings ?? null);
const appearance = computed(() => {
    const values = settings.value?.appearance;

    if (!values) {
        return [];
    }

    return [
        { label: t('settings.color'), value: values.color },
        { label: t('settings.surface'), value: values.surface ?? t('settings.defaultSurface') },
        { label: t('settings.preset'), value: values.preset },
        { label: t('settings.menuMode'), value: t(`settings.${values.menu_mode}`) },
        { label: t('settings.scheme'), value: t(`settings.${values.dark_light}`) }
    ];
});

function emptyForm() {
    return { name: '', email: '', password: '', customer_id: null, company_id: null, role: 'user' };
}

function fill(data) {
    record.value = data;
    form.value = {
        name: data.name,
        email: data.email,
        password: '',
        customer_id: data.customer?.id ?? null,
        company_id: data.company?.id ?? null,
        role: data.roles?.[0] === 'admin' ? 'admin' : 'user'
    };
}

function roleLabel(names) {
    return (names ?? []).map((name) => (name === 'admin' || name === 'user' ? t(`roles.${name}`) : name)).join(', ');
}

function languageLabel(lang) {
    return lang === 'tr' ? 'Türkçe' : 'English';
}

const { confirmSuspension } = useSuspension('users', load, (message) => (error.value = message));

async function load() {
    loading.value = true;
    missing.value = false;
    error.value = '';

    try {
        const payload = await apiGet(`/api/users/${props.id}`);
        fill(payload.data);
    } catch {
        record.value = null;
        missing.value = true;
    } finally {
        loading.value = false;
    }
}

async function loadOptions() {
    if (superAdmin.value) {
        const payload = await apiGet('/api/customers', { per_page: 100 });
        customers.value = payload.data;
    }

    const payload = await apiGet('/api/companies', { per_page: 100 });
    companies.value = payload.data;
}

function onCustomerChange() {
    if (!formCompanies.value.some((company) => company.id === form.value.company_id)) {
        form.value.company_id = null;
    }
}

async function save() {
    fieldErrors.value = {};
    error.value = '';

    if (!form.value.company_id) {
        fieldErrors.value = {
            company_id: [companyLocked.value ? t('users.pickCustomerFirst') : t('users.companyRequired')]
        };

        return;
    }

    saving.value = true;

    const payload = {
        name: form.value.name,
        email: form.value.email,
        company_id: form.value.company_id,
        role: form.value.role
    };

    if (form.value.password) {
        payload.password = form.value.password;
    }

    try {
        await apiSend(`/api/users/${props.id}`, 'PUT', payload);
        // The update response has no settings or suspension sources, so read the record again.
        await load();
        toast.add({ severity: 'success', summary: t('users.saved'), life: 3000 });
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

watch(() => props.id, load);
onMounted(async () => {
    await Promise.all([load(), loadOptions()]);
});
</script>

<template>
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <router-link :to="{ name: 'users.index' }">
                    <Button icon="pi pi-arrow-left" text rounded as="span" :aria-label="t('actions.back')" />
                </router-link>
                <div class="font-semibold text-xl">{{ record?.name ?? t('users.title') }}</div>
                <Tag v-if="record?.suspended" :value="t('status.suspended')" severity="danger" />
            </div>
            <Button
                v-if="record && !isSelf"
                :label="t(record.suspended ? 'actions.unsuspend' : 'actions.suspend')"
                :icon="record.suspended ? 'pi pi-lock-open' : 'pi pi-ban'"
                :severity="record.suspended ? 'success' : 'danger'"
                outlined
                @click="confirmSuspension(record)"
            />
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading && !record" class="text-muted-color">…</p>
        <Tabs v-else-if="record" v-model:value="tab">
            <TabList>
                <Tab value="general">{{ t('tabs.general') }}</Tab>
                <Tab value="company">{{ t('tabs.company') }}</Tab>
                <Tab value="settings">{{ t('tabs.settings') }}</Tab>
                <Tab value="status">{{ t('tabs.status') }}</Tab>
            </TabList>
            <TabPanels>
                <TabPanel value="general">
                    <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
                    <form class="flex flex-col gap-4 max-w-xl" @submit.prevent="save">
                        <div class="flex flex-col gap-2">
                            <label for="user-name">{{ t('fields.name') }}</label>
                            <InputText id="user-name" v-model="form.name" required />
                            <small v-if="fieldErrors.name" class="text-red-500">{{ fieldErrors.name[0] }}</small>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="user-email">{{ t('fields.email') }}</label>
                            <InputText id="user-email" v-model="form.email" type="email" autocomplete="off" required />
                            <small v-if="fieldErrors.email" class="text-red-500">{{ fieldErrors.email[0] }}</small>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="user-password">{{ t('fields.password') }}</label>
                            <Password inputId="user-password" v-model="form.password" :feedback="false" toggleMask fluid :inputProps="{ autocomplete: 'new-password' }" />
                            <small class="text-muted-color">{{ t('users.passwordHint') }}</small>
                            <small v-if="fieldErrors.password" class="text-red-500">{{ fieldErrors.password[0] }}</small>
                        </div>
                        <div v-if="superAdmin" class="flex flex-col gap-2">
                            <label for="user-customer">{{ t('fields.customer') }}</label>
                            <Select id="user-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter showClear :placeholder="t('fields.customer')" @change="onCustomerChange" />
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="user-company">{{ t('fields.company') }}</label>
                            <Select id="user-company" v-model="form.company_id" :options="formCompanies" optionLabel="name" optionValue="id" filter :disabled="companyLocked" :placeholder="companyLocked ? t('users.pickCustomerFirst') : t('fields.company')" />
                            <small v-if="fieldErrors.company_id" class="text-red-500">{{ fieldErrors.company_id[0] }}</small>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="user-role">{{ t('fields.role') }}</label>
                            <Select id="user-role" v-model="form.role" :options="roles" optionLabel="label" optionValue="value" />
                            <small v-if="fieldErrors.role" class="text-red-500">{{ fieldErrors.role[0] }}</small>
                        </div>
                        <div class="flex justify-end gap-2">
                            <Button type="submit" :label="t('actions.save')" :loading="saving" />
                        </div>
                    </form>
                </TabPanel>

                <TabPanel value="company">
                    <p v-if="!record.company" class="text-muted-color">{{ t('users.noCompany') }}</p>
                    <dl v-else class="grid grid-cols-2 gap-y-2 gap-x-4 max-w-xl">
                        <dt class="text-muted-color">{{ t('fields.customer') }}</dt>
                        <dd>
                            <router-link v-if="record.customer" :to="{ name: 'customers.edit', params: { id: record.customer.id } }" class="font-medium hover:underline">{{ record.customer.name }}</router-link>
                            <Tag v-if="suspension.customer" class="ml-2" :value="t('status.suspended')" severity="danger" />
                        </dd>
                        <dt class="text-muted-color">{{ t('fields.company') }}</dt>
                        <dd>
                            <router-link :to="{ name: 'companies.edit', params: { id: record.company.id } }" class="font-medium hover:underline">{{ record.company.name }}</router-link>
                            <Tag v-if="suspension.company" class="ml-2" :value="t('status.suspended')" severity="danger" />
                        </dd>
                    </dl>
                </TabPanel>

                <TabPanel value="settings">
                    <p class="mb-4 text-muted-color">{{ t('users.settingsInfo') }}</p>
                    <div v-if="settings" class="flex flex-wrap items-start gap-8">
                        <div class="flex flex-col items-center gap-2">
                            <img v-if="settings.avatar_url" :src="settings.avatar_url" alt="" class="w-24 h-24 rounded-full object-cover" />
                            <div v-else class="w-24 h-24 rounded-full bg-surface-200 dark:bg-surface-700 flex items-center justify-center">
                                <i class="pi pi-user text-4xl text-muted-color"></i>
                            </div>
                            <small class="text-muted-color">{{ settings.avatar_url ? t('fields.avatar') : t('fields.noAvatar') }}</small>
                        </div>
                        <dl class="grid grid-cols-2 gap-y-2 gap-x-4">
                            <dt class="text-muted-color">{{ t('settings.language') }}</dt>
                            <dd>{{ languageLabel(settings.lang) }}</dd>
                            <template v-for="item in appearance" :key="item.label">
                                <dt class="text-muted-color">{{ item.label }}</dt>
                                <dd>{{ item.value }}</dd>
                            </template>
                        </dl>
                    </div>
                </TabPanel>

                <TabPanel value="status">
                    <dl class="grid grid-cols-2 gap-y-2 gap-x-4 max-w-xl mb-4">
                        <dt class="text-muted-color">{{ t('fields.accountStatus') }}</dt>
                        <dd>
                            <Tag v-if="record.suspended || suspendedByParent" :value="t('status.suspended')" severity="danger" />
                            <Tag v-else :value="t('status.active')" severity="success" />
                        </dd>
                        <dt class="text-muted-color">{{ t('fields.role') }}</dt>
                        <dd>{{ roleLabel(record.roles) }}</dd>
                        <dt class="text-muted-color">{{ t('fields.account') }}</dt>
                        <dd>{{ suspension.user ? `${t('status.suspended')} · ${formatDateTime(suspension.user)}` : t('status.notSuspended') }}</dd>
                        <dt class="text-muted-color">{{ t('fields.customer') }}</dt>
                        <dd>{{ suspension.customer ? `${t('status.suspended')} · ${formatDateTime(suspension.customer)}` : t('status.notSuspended') }}</dd>
                        <dt class="text-muted-color">{{ t('fields.company') }}</dt>
                        <dd>{{ suspension.company ? `${t('status.suspended')} · ${formatDateTime(suspension.company)}` : t('status.notSuspended') }}</dd>
                        <dt class="text-muted-color">{{ t('fields.createdAt') }}</dt>
                        <dd>{{ formatDateTime(record.created_at) }}</dd>
                        <dt class="text-muted-color">{{ t('fields.emailVerifiedAt') }}</dt>
                        <dd>{{ record.email_verified_at ? formatDateTime(record.email_verified_at) : t('fields.notVerified') }}</dd>
                    </dl>
                    <p class="text-muted-color">{{ t('users.statusInfo') }}</p>
                    <p v-if="suspendedByParent" class="mt-2 text-orange-500">{{ t('users.suspendedViaParent') }}</p>
                </TabPanel>
            </TabPanels>
        </Tabs>
    </div>
</template>
