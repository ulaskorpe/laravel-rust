<script setup>
import { ApiError, apiGet, apiSend } from '@/http';
import { usePagedList } from '@/composables/usePagedList';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();

const search = ref('');
const customerId = ref(null);
const companyId = ref(null);
const websiteId = ref(null);
const start = ref(iso(daysAgo(30)));
const end = ref(iso(new Date()));

const customers = ref([]);
const companies = ref([]);
const websites = ref([]);

const dialog = ref(false);
const editingId = ref(null);
const saving = ref(false);
const fieldErrors = ref({});
const form = ref(emptyGenerateForm());

const companyOptions = computed(() => (customerId.value ? companies.value.filter((company) => company.customer_id === customerId.value) : companies.value));
const websiteOptions = computed(() => websitesFor(customerId.value, companyId.value));
const formCompanies = computed(() => (form.value.customer_id ? companies.value.filter((company) => company.customer_id === form.value.customer_id) : companies.value));
const formWebsites = computed(() => websitesFor(form.value.customer_id, form.value.company_id));

const { rows, total, loading, error, first, perPage, load, apply, onPage } = usePagedList(
    () => '/api/system/counters',
    () => ({
        search: search.value,
        customer_id: customerId.value,
        company_id: companyId.value,
        website_id: websiteId.value,
        start: start.value,
        end: end.value
    })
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

function websitesFor(customer, company) {
    if (company) {
        return websites.value.filter((site) => site.company_id === company);
    }

    if (!customer) {
        return websites.value;
    }

    const companyIds = new Set(companies.value.filter((item) => item.customer_id === customer).map((item) => item.id));

    return websites.value.filter((site) => companyIds.has(site.company_id));
}

function cell(row, path) {
    return path.split('.').reduce((value, key) => value?.[key], row) ?? '';
}

function emptyGenerateForm() {
    return {
        customer_id: customerId.value,
        company_id: companyId.value,
        website_id: websiteId.value,
        start: start.value || iso(daysAgo(30)),
        end: end.value || iso(new Date()),
        count_min: 1,
        count_max: 10
    };
}

function openCreate() {
    editingId.value = null;
    fieldErrors.value = {};
    form.value = emptyGenerateForm();
    dialog.value = true;
}

function openEdit(row) {
    editingId.value = row.id;
    fieldErrors.value = {};
    form.value = {
        company_id: row.company_id,
        website_id: row.website_id,
        ip_address: row.ip_address,
        country: row.country,
        city: row.city,
        count: row.count,
        date: row.date ? String(row.date).slice(0, 10) : null
    };
    dialog.value = true;
}

function onCustomerFilter() {
    companyId.value = null;
    websiteId.value = null;

    return apply();
}

function onCompanyFilter() {
    websiteId.value = null;

    return apply();
}

function onFormCustomer() {
    form.value.company_id = null;
    form.value.website_id = null;
}

function onFormCompany() {
    form.value.website_id = null;
}

async function save() {
    fieldErrors.value = {};

    if (!editingId.value && form.value.start && form.value.end && form.value.start > form.value.end) {
        fieldErrors.value = { end: [t('dashboard.rangeOrder')] };

        return;
    }

    saving.value = true;

    try {
        if (editingId.value) {
            await apiSend(`/api/system/counters/${editingId.value}`, 'PUT', {
                company_id: form.value.company_id,
                website_id: form.value.website_id,
                ip_address: form.value.ip_address,
                country: form.value.country,
                city: form.value.city,
                count: Number(form.value.count),
                date: form.value.date
            });
            toast.add({ severity: 'success', summary: t('system.saved'), life: 3000 });
        } else {
            const payload = await apiSend('/api/system/counters', 'POST', {
                customer_id: form.value.customer_id,
                company_id: form.value.company_id,
                website_id: form.value.website_id,
                start: form.value.start,
                end: form.value.end,
                count_min: Number(form.value.count_min),
                count_max: Number(form.value.count_max)
            });
            toast.add({ severity: 'success', summary: t('system.generated', { count: payload.created }), life: 3000 });
        }

        dialog.value = false;
        await load();
    } catch (exception) {
        fieldErrors.value = exception instanceof ApiError ? exception.errors : {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function confirmDelete(row) {
    confirm.require({
        message: t('confirm.delete', { name: row.ip_address || row.id }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: () => remove(row)
    });
}

async function remove(row) {
    try {
        await apiSend(`/api/system/counters/${row.id}`, 'DELETE');
        toast.add({ severity: 'success', summary: t('system.deleted'), life: 3000 });
        await load();
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

function applyDates() {
    if (start.value && end.value && start.value > end.value) {
        error.value = t('dashboard.rangeOrder');

        return;
    }

    return apply();
}

onMounted(async () => {
    const payload = await apiGet('/api/system/counters/options');
    customers.value = payload.customers;
    companies.value = payload.companies;
    websites.value = payload.websites;
    await load();
});
</script>

<template>
    <div class="card">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="font-semibold text-xl">{{ t('menu.counters') }}</div>
            <Button :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
        </div>
        <form class="mb-4 flex flex-wrap items-end gap-3" @submit.prevent="applyDates">
            <label class="flex flex-col gap-1 text-sm text-muted-color">
                {{ t('dashboard.start') }}
                <input v-model="start" type="date" class="p-inputtext w-full md:w-44" />
            </label>
            <label class="flex flex-col gap-1 text-sm text-muted-color">
                {{ t('dashboard.end') }}
                <input v-model="end" type="date" class="p-inputtext w-full md:w-44" />
            </label>
            <Select v-model="customerId" :options="customers" optionLabel="name" optionValue="id" :placeholder="t('fields.allCustomers')" showClear filter class="w-full md:w-52" @change="onCustomerFilter" />
            <Select v-model="companyId" :options="companyOptions" optionLabel="name" optionValue="id" :placeholder="t('fields.allCompanies')" showClear filter class="w-full md:w-52" @change="onCompanyFilter" />
            <Select v-model="websiteId" :options="websiteOptions" optionLabel="domain" optionValue="id" :placeholder="t('system.website')" showClear filter class="w-full md:w-52" @change="apply" />
            <InputText v-model="search" :placeholder="t('system.search')" class="w-full md:w-56" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('system.date')"><template #body="{ data }">{{ cell(data, 'date') }}</template></Column>
            <Column :header="t('system.ip')"><template #body="{ data }">{{ cell(data, 'ip_address') }}</template></Column>
            <Column :header="t('system.country')"><template #body="{ data }">{{ cell(data, 'country') }}</template></Column>
            <Column :header="t('system.city')"><template #body="{ data }">{{ cell(data, 'city') }}</template></Column>
            <Column :header="t('system.visits')"><template #body="{ data }">{{ cell(data, 'count') }}</template></Column>
            <Column :header="t('system.website')"><template #body="{ data }">{{ cell(data, 'website.domain') }}</template></Column>
            <Column :header="t('fields.company')"><template #body="{ data }">{{ cell(data, 'company.name') }}</template></Column>
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <Button icon="pi pi-pencil" text rounded :aria-label="t('actions.edit')" @click="openEdit(data)" />
                    <Button icon="pi pi-trash" text rounded severity="danger" :aria-label="t('actions.delete')" @click="confirmDelete(data)" />
                </template>
            </Column>
            <template #empty>{{ t('system.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="editingId ? t('actions.edit') : t('actions.new')" class="w-full md:w-[36rem]">
        <form v-if="editingId" class="grid gap-4 md:grid-cols-2" @submit.prevent="save">
            <div class="flex flex-col gap-2">
                <label for="counter-company">{{ t('fields.company') }}</label>
                <Select id="counter-company" v-model="form.company_id" :options="companies" optionLabel="name" optionValue="id" filter @change="onFormCompany" />
                <small v-if="fieldErrors.company_id" class="text-red-500">{{ fieldErrors.company_id[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="counter-website">{{ t('system.website') }}</label>
                <Select id="counter-website" v-model="form.website_id" :options="websites.filter((site) => site.company_id === form.company_id)" optionLabel="domain" optionValue="id" filter />
                <small v-if="fieldErrors.website_id" class="text-red-500">{{ fieldErrors.website_id[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="counter-ip">{{ t('system.ip') }}</label>
                <InputText id="counter-ip" v-model="form.ip_address" />
                <small v-if="fieldErrors.ip_address" class="text-red-500">{{ fieldErrors.ip_address[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="counter-count">{{ t('system.visits') }}</label>
                <InputText id="counter-count" v-model="form.count" type="number" />
                <small v-if="fieldErrors.count" class="text-red-500">{{ fieldErrors.count[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="counter-country">{{ t('system.country') }}</label>
                <InputText id="counter-country" v-model="form.country" />
            </div>
            <div class="flex flex-col gap-2">
                <label for="counter-city">{{ t('system.city') }}</label>
                <InputText id="counter-city" v-model="form.city" />
            </div>
            <div class="flex flex-col gap-2 md:col-span-2">
                <label for="counter-date">{{ t('system.date') }}</label>
                <InputText id="counter-date" v-model="form.date" type="date" />
                <small v-if="fieldErrors.date" class="text-red-500">{{ fieldErrors.date[0] }}</small>
            </div>
            <div class="flex justify-end gap-2 md:col-span-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
        <form v-else class="grid gap-4 md:grid-cols-2" @submit.prevent="save">
            <div class="flex flex-col gap-2">
                <label for="gen-customer">{{ t('fields.customer') }}</label>
                <Select id="gen-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" showClear filter @change="onFormCustomer" />
            </div>
            <div class="flex flex-col gap-2">
                <label for="gen-company">{{ t('fields.company') }}</label>
                <Select id="gen-company" v-model="form.company_id" :options="formCompanies" optionLabel="name" optionValue="id" showClear filter @change="onFormCompany" />
            </div>
            <div class="flex flex-col gap-2 md:col-span-2">
                <label for="gen-website">{{ t('system.website') }}</label>
                <Select id="gen-website" v-model="form.website_id" :options="formWebsites" optionLabel="domain" optionValue="id" showClear filter />
                <small v-if="fieldErrors.website_id" class="text-red-500">{{ fieldErrors.website_id[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="gen-start">{{ t('dashboard.start') }}</label>
                <InputText id="gen-start" v-model="form.start" type="date" />
                <small v-if="fieldErrors.start" class="text-red-500">{{ fieldErrors.start[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="gen-end">{{ t('dashboard.end') }}</label>
                <InputText id="gen-end" v-model="form.end" type="date" />
                <small v-if="fieldErrors.end" class="text-red-500">{{ fieldErrors.end[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="gen-min">{{ t('system.countFrom') }}</label>
                <InputText id="gen-min" v-model="form.count_min" type="number" min="1" max="500" />
                <small v-if="fieldErrors.count_min" class="text-red-500">{{ fieldErrors.count_min[0] }}</small>
            </div>
            <div class="flex flex-col gap-2">
                <label for="gen-max">{{ t('system.countTo') }}</label>
                <InputText id="gen-max" v-model="form.count_max" type="number" min="1" max="500" />
                <small v-if="fieldErrors.count_max" class="text-red-500">{{ fieldErrors.count_max[0] }}</small>
            </div>
            <p class="text-sm text-muted-color md:col-span-2">{{ t('system.visitHint') }}</p>
            <div class="flex justify-end gap-2 md:col-span-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>

<style scoped>
input[type='date'] {
    color-scheme: light;
}

:global(.app-dark) input[type='date'] {
    color-scheme: dark;
}
</style>
