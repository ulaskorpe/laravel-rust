<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t } = useI18n();
const confirm = useConfirm();
const toast = useToast();
const superAdmin = computed(() => isSuperAdmin(user.value));

const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const error = ref('');
const page = ref(1);
const search = ref('');
const customerId = ref(null);
const companyId = ref(null);
const role = ref(null);
const customers = ref([]);
const companies = ref([]);
const dialog = ref(false);
const saving = ref(false);
const editingId = ref(null);
const fieldErrors = ref({});
const form = ref(emptyForm());

const roles = computed(() => [
    { label: t('roles.admin'), value: 'admin' },
    { label: t('roles.user'), value: 'user' }
]);

const dialogTitle = computed(() => (editingId.value ? t('users.edit') : t('users.create')));

const formCompanies = computed(() => {
    if (!superAdmin.value || !form.value.customer_id) {
        return companies.value;
    }

    return companies.value.filter((company) => company.customer?.id === form.value.customer_id);
});

function emptyForm() {
    return {
        name: '',
        email: '',
        password: '',
        customer_id: null,
        company_id: null,
        role: 'user'
    };
}

function roleLabel(names) {
    return (names ?? []).map((name) => (name === 'admin' || name === 'user' ? t(`roles.${name}`) : name)).join(', ');
}

async function loadCustomers() {
    if (!superAdmin.value) {
        return;
    }

    const payload = await apiGet('/api/customers', { per_page: 100 });
    customers.value = payload.data;
}

async function loadCompanies() {
    const payload = await apiGet('/api/companies', { per_page: 100 });
    companies.value = payload.data;
}

async function load() {
    loading.value = true;
    error.value = '';

    try {
        const payload = await apiGet('/api/users', {
            page: page.value,
            per_page: 15,
            search: search.value,
            customer_id: superAdmin.value ? customerId.value : null,
            company_id: companyId.value,
            role: role.value
        });
        rows.value = payload.data;
        total.value = payload.meta.total;
    } catch {
        error.value = t('errors.load');
    } finally {
        loading.value = false;
    }
}

function apply() {
    page.value = 1;
    load();
}

async function onCustomerChange() {
    companyId.value = null;
    apply();
}

function onPage(event) {
    page.value = event.page + 1;
    load();
}

function openCreate() {
    editingId.value = null;
    form.value = { ...emptyForm(), customer_id: customerId.value, company_id: companyId.value };
    fieldErrors.value = {};
    dialog.value = true;
}

function openEdit(row) {
    editingId.value = row.id;
    form.value = {
        name: row.name,
        email: row.email,
        password: '',
        customer_id: row.customer?.id ?? null,
        company_id: row.company?.id ?? null,
        role: row.roles?.[0] === 'admin' ? 'admin' : 'user'
    };
    fieldErrors.value = {};
    dialog.value = true;
}

function onFormCustomerChange() {
    if (!formCompanies.value.some((company) => company.id === form.value.company_id)) {
        form.value.company_id = null;
    }
}

async function save() {
    saving.value = true;
    fieldErrors.value = {};

    const payload = {
        name: form.value.name,
        email: form.value.email,
        company_id: form.value.company_id,
        role: form.value.role
    };

    if (!editingId.value || form.value.password) {
        payload.password = form.value.password;
    }

    try {
        if (editingId.value) {
            await apiSend(`/api/users/${editingId.value}`, 'PUT', payload);
        } else {
            await apiSend('/api/users', 'POST', payload);
        }

        dialog.value = false;
        toast.add({ severity: 'success', summary: t('users.saved'), life: 3000 });
        await load();
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function confirmSuspension(row) {
    const suspended = Boolean(row.suspended);

    confirm.require({
        message: t(suspended ? 'confirm.unsuspend' : 'confirm.suspend', { name: row.name }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t(suspended ? 'actions.unsuspend' : 'actions.suspend'),
        rejectLabel: t('actions.cancel'),
        accept: () => toggleSuspension(row)
    });
}

async function toggleSuspension(row) {
    const suspended = Boolean(row.suspended);

    try {
        await apiSend(`/api/users/${row.id}/${suspended ? 'unsuspend' : 'suspend'}`, 'POST');
        toast.add({ severity: 'success', summary: t(suspended ? 'users.unsuspended' : 'users.suspended'), life: 3000 });
        await load();
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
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
            <div class="font-semibold text-xl">{{ t('users.title') }}</div>
            <Button :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
        </div>
        <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="apply">
            <Select
                v-if="superAdmin"
                v-model="customerId"
                :options="customers"
                optionLabel="name"
                optionValue="id"
                :placeholder="t('fields.allCustomers')"
                showClear
                filter
                class="w-full md:w-56"
                @change="onCustomerChange"
            />
            <Select
                v-model="companyId"
                :options="companies.filter((company) => !superAdmin || !customerId || company.customer?.id === customerId)"
                optionLabel="name"
                optionValue="id"
                :placeholder="t('fields.allCompanies')"
                showClear
                filter
                class="w-full md:w-56"
            />
            <Select v-model="role" :options="roles" optionLabel="label" optionValue="value" :placeholder="t('fields.allRoles')" showClear class="w-full md:w-44" />
            <InputText v-model="search" :placeholder="t('fields.searchNameOrEmail')" class="w-full md:w-72" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :rows="15" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('fields.name')">
                <template #body="{ data }">
                    <span>{{ data.name }}</span>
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
            <Column v-if="superAdmin" :header="t('fields.customer')">
                <template #body="{ data }">{{ data.customer?.name }}</template>
            </Column>
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <Button icon="pi pi-pencil" text rounded @click="openEdit(data)" />
                    <Button :icon="data.suspended ? 'pi pi-lock-open' : 'pi pi-ban'" text rounded :severity="data.suspended ? 'success' : 'danger'" @click="confirmSuspension(data)" />
                </template>
            </Column>
            <template #empty>{{ t('users.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="dialogTitle" class="w-full md:w-[32rem]">
        <form class="flex flex-col gap-4" @submit.prevent="save">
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
                <Password id="user-password" v-model="form.password" :feedback="false" toggleMask fluid :inputProps="{ autocomplete: 'new-password' }" :required="!editingId" />
                <small v-if="editingId" class="text-muted-color">{{ t('users.passwordHint') }}</small>
                <small v-if="fieldErrors.password" class="text-red-500">{{ fieldErrors.password[0] }}</small>
            </div>
            <div v-if="superAdmin" class="flex flex-col gap-2">
                <label for="user-customer">{{ t('fields.customer') }}</label>
                <Select id="user-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter showClear :placeholder="t('fields.customer')" @change="onFormCustomerChange" />
            </div>
            <div class="flex flex-col gap-2">
                <label for="user-company">{{ t('fields.company') }}</label>
                <Select id="user-company" v-model="form.company_id" :options="formCompanies" optionLabel="name" optionValue="id" filter :placeholder="t('fields.company')" />
                <small v-if="fieldErrors.company_id" class="text-red-500">{{ fieldErrors.company_id[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="user-role">{{ t('fields.role') }}</label>
                <Select id="user-role" v-model="form.role" :options="roles" optionLabel="label" optionValue="value" />
                <small v-if="fieldErrors.role" class="text-red-500">{{ fieldErrors.role[0] }}</small>
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>
