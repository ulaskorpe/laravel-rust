<script setup>
import { isStaff, isSuperAdmin, useAuth } from '@/auth';
import { usePagedList } from '@/composables/usePagedList';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';

const router = useRouter();
const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();
const superAdmin = computed(() => isSuperAdmin(user.value));
const staff = computed(() => isStaff(user.value));

const search = ref('');
const customerId = ref(null);
const companyId = ref(null);
const customers = ref([]);
const companies = ref([]);
const { rows, total, loading, error, first, perPage, load, apply, onPage } = usePagedList(
    () => '/api/websites',
    () => ({
        search: search.value,
        customer_id: superAdmin.value ? customerId.value : null,
        company_id: companyId.value
    })
);

const dialog = ref(false);
const saving = ref(false);
const fieldErrors = ref({});
const form = ref(emptyForm());
const companyUsers = ref([]);
const companyAdmins = ref([]);

const filterCompanies = computed(() => companies.value.filter((company) => !superAdmin.value || !customerId.value || company.customer?.id === customerId.value));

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

const statusBadge = {
    online: '!bg-green-500 !text-white',
    under_construction: '!bg-yellow-400 !text-black',
    maintenance_phase: '!bg-orange-500 !text-white',
    suspended: '!bg-red-500 !text-white'
};

function emptyForm() {
    return { domain: '', customer_id: null, company_id: null, languages: ['TR', 'EN'], allowed_users: [] };
}

function statusClass(status) {
    return statusBadge[status] ?? statusBadge.online;
}

async function loadCustomers() {
    if (!superAdmin.value) {
        return;
    }

    const payload = await apiGet('/api/customers', { per_page: 100 });
    customers.value = payload.data;
}

async function loadCompanies() {
    if (!staff.value) {
        return;
    }

    const payload = await apiGet('/api/companies', { per_page: 100 });
    companies.value = payload.data;
}

function onCustomerChange() {
    companyId.value = null;
    apply();
}

function openCreate() {
    form.value = { ...emptyForm(), customer_id: customerId.value, company_id: companyId.value };
    fieldErrors.value = {};
    dialog.value = true;
    loadAssignableUsers();
}

function onFormCustomerChange() {
    if (!formCompanies.value.some((company) => company.id === form.value.company_id)) {
        form.value.company_id = null;
    }

    loadAssignableUsers();
}

async function loadAssignableUsers() {
    if (!form.value.company_id) {
        companyUsers.value = [];
        companyAdmins.value = [];
        form.value.allowed_users = [];

        return;
    }

    const companyId = form.value.company_id;
    const [users, admins] = await Promise.all([
        apiGet(`/api/companies/${companyId}/users`, { role: 'user', per_page: 100 }),
        apiGet(`/api/companies/${companyId}/users`, { role: 'admin', per_page: 100 })
    ]);
    companyUsers.value = users.data;
    companyAdmins.value = admins.data;
    const ids = new Set(companyUsers.value.map((account) => account.id));
    form.value.allowed_users = form.value.allowed_users.filter((id) => ids.has(id));
}

function toggleLanguage(language, checked) {
    const current = new Set(form.value.languages);

    if (checked) {
        current.add(language);
    } else {
        current.delete(language);
    }

    form.value.languages = [...current];
}

async function save() {
    fieldErrors.value = {};

    if (!form.value.company_id) {
        fieldErrors.value = {
            company_id: [companyLocked.value ? t('users.pickCustomerFirst') : t('users.companyRequired')]
        };

        return;
    }

    saving.value = true;

    try {
        await apiSend('/api/websites', 'POST', {
            domain: form.value.domain,
            company_id: form.value.company_id,
            languages: form.value.languages,
            allowed_users: form.value.allowed_users
        });
        dialog.value = false;
        toast.add({ severity: 'success', summary: t('websites.saved'), life: 3000 });
        await load();
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function confirmSuspend(row) {
    confirm.require({
        message: t('confirm.suspend', { name: row.domain }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.suspend'),
        rejectLabel: t('actions.cancel'),
        accept: () => router.push({
            name: 'websites.edit',
            params: { id: row.id },
            query: { tab: 'status', suspend: '1' }
        })
    });
}

onMounted(async () => {
    await loadCustomers();
    await loadCompanies();
    await load();
});
</script>

<template>
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <div class="font-semibold text-xl">{{ t('websites.title') }}</div>
            <Button v-if="staff" :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
        </div>
        <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="apply">
            <Select v-if="superAdmin" v-model="customerId" :options="customers" optionLabel="name" optionValue="id" :placeholder="t('fields.allCustomers')" showClear filter class="w-full md:w-56" @change="onCustomerChange" />
            <Select v-if="staff" v-model="companyId" :options="filterCompanies" optionLabel="name" optionValue="id" :placeholder="t('fields.allCompanies')" showClear filter class="w-full md:w-56" @change="apply" />
            <InputText v-model="search" :placeholder="t('websites.searchDomain')" class="w-full md:w-72" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('fields.domain')">
                <template #body="{ data }">
                    <router-link :to="{ name: 'websites.edit', params: { id: data.id } }" class="font-medium hover:underline">{{ data.domain }}</router-link>
                </template>
            </Column>
            <Column v-if="superAdmin" :header="t('fields.customer')">
                <template #body="{ data }">{{ data.customer?.name }}</template>
            </Column>
            <Column :header="t('fields.company')">
                <template #body="{ data }">{{ data.company?.name }}</template>
            </Column>
            <Column :header="t('fields.status')">
                <template #body="{ data }">
                    <Tag :value="t(`websites.statuses.${data.status || 'online'}`)" :class="statusClass(data.status)" />
                </template>
            </Column>
            <Column :header="t('websites.languages')">
                <template #body="{ data }">{{ (data.languages ?? []).join(', ') }}</template>
            </Column>
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <router-link :to="{ name: 'websites.edit', params: { id: data.id } }">
                        <Button icon="pi pi-pencil" text rounded as="span" />
                    </router-link>
                    <Button v-if="superAdmin" icon="pi pi-ban" text rounded severity="warn" :aria-label="t('websites.suspendSite')" @click="confirmSuspend(data)" />
                </template>
            </Column>
            <template #empty>{{ t('websites.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="t('websites.create')" class="w-full md:w-[42rem]">
        <form class="flex flex-col gap-4" @submit.prevent="save">
            <div v-if="superAdmin" class="flex flex-col gap-2">
                <label for="website-customer">{{ t('fields.customer') }}</label>
                <Select id="website-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter showClear :placeholder="t('fields.customer')" @change="onFormCustomerChange" />
            </div>
            <div class="flex flex-col gap-2">
                <label for="website-company">{{ t('fields.company') }}</label>
                <Select id="website-company" v-model="form.company_id" :options="formCompanies" optionLabel="name" optionValue="id" filter :disabled="companyLocked" :placeholder="companyLocked ? t('users.pickCustomerFirst') : t('fields.company')" @change="loadAssignableUsers" />
                <small v-if="fieldErrors.company_id" class="text-red-500">{{ fieldErrors.company_id[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="website-domain">{{ t('fields.domain') }}</label>
                <InputText id="website-domain" v-model="form.domain" required />
                <small v-if="fieldErrors.domain" class="text-red-500">{{ fieldErrors.domain[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <span class="font-medium">{{ t('websites.languages') }}</span>
                <div class="flex gap-4">
                    <div class="flex items-center gap-2">
                        <Checkbox inputId="create-lang-tr" :modelValue="form.languages.includes('TR')" binary @update:modelValue="toggleLanguage('TR', $event)" />
                        <label for="create-lang-tr">TR</label>
                    </div>
                    <div class="flex items-center gap-2">
                        <Checkbox inputId="create-lang-en" :modelValue="form.languages.includes('EN')" binary @update:modelValue="toggleLanguage('EN', $event)" />
                        <label for="create-lang-en">EN</label>
                    </div>
                </div>
            </div>
            <div v-if="companyAdmins.length" class="flex flex-col gap-2">
                <span class="font-medium">{{ t('websites.companyAdmins') }}</span>
                <div class="flex flex-wrap gap-2">
                    <Tag v-for="account in companyAdmins" :key="account.id" :value="account.name" />
                </div>
                <small class="text-muted-color">{{ t('websites.companyAdminsHint') }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="website-users">{{ t('websites.allowedUsers') }}</label>
                <MultiSelect id="website-users" v-model="form.allowed_users" :options="companyUsers" optionLabel="name" optionValue="id" filter display="chip" class="w-full" :disabled="!form.company_id" :placeholder="t('websites.allowedUsers')" />
                <small class="text-muted-color">{{ t('websites.allowedUsersHint') }}</small>
                <small v-if="fieldErrors.allowed_users" class="text-red-500">{{ fieldErrors.allowed_users[0] }}</small>
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>
