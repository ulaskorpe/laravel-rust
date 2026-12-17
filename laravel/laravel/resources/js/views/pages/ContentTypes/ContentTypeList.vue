<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { usePagedList } from '@/composables/usePagedList';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t, locale } = useI18n();
const toast = useToast();
const confirm = useConfirm();
const superAdmin = computed(() => isSuperAdmin(user.value));

const search = ref('');
const customerId = ref(null);
const companyId = ref(null);
const websiteId = ref(null);
const customers = ref([]);
const companies = ref([]);
const websites = ref([]);
const { rows, total, loading, error, first, perPage, load, apply, onPage } = usePagedList(
    () => '/api/content-types',
    () => ({
        search: search.value,
        customer_id: superAdmin.value ? customerId.value : null,
        company_id: companyId.value,
        website_id: websiteId.value
    })
);

const filterCompanies = computed(() => companies.value.filter((company) => !superAdmin.value || !customerId.value || company.customer?.id === customerId.value));

const filterWebsites = computed(() =>
    websites.value.filter((site) => {
        if (companyId.value) {
            return site.company?.id === companyId.value;
        }

        if (superAdmin.value && customerId.value) {
            return site.customer?.id === customerId.value;
        }

        return true;
    })
);

function titleOf(row) {
    return row?.title?.[locale.value] || row?.title?.tr || row?.title?.en || '';
}

function isPrimeIcon(icon) {
    return typeof icon === 'string' && /^pi(\s+pi-[\w-]+)+$/.test(icon.trim());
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

async function loadWebsites() {
    const payload = await apiGet('/api/websites', { per_page: 100 });
    websites.value = payload.data;
}

function onCustomerChange() {
    if (!filterCompanies.value.some((company) => company.id === companyId.value)) {
        companyId.value = null;
    }

    onCompanyChange();
}

function onCompanyChange() {
    if (!filterWebsites.value.some((site) => site.id === websiteId.value)) {
        websiteId.value = null;
    }

    apply();
}

function confirmDelete(row) {
    confirm.require({
        message: t('confirm.delete', { name: titleOf(row) }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: async () => {
            try {
                await apiSend(`/api/content-types/${row.id}`, 'DELETE');
                toast.add({ severity: 'success', summary: t('contentTypes.deleted'), life: 3000 });
                await load();
            } catch (exception) {
                error.value = exception.message || t('errors.save');
            }
        }
    });
}

onMounted(async () => {
    await loadCustomers();
    await loadCompanies();
    await loadWebsites();
    await load();
});
</script>

<template>
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <div class="font-semibold text-xl">{{ t('contentTypes.title') }}</div>
            <router-link :to="{ name: 'content-types.create' }">
                <Button :label="t('actions.new')" icon="pi pi-plus" as="span" />
            </router-link>
        </div>
        <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="apply">
            <Select v-if="superAdmin" v-model="customerId" :options="customers" optionLabel="name" optionValue="id" :placeholder="t('fields.allCustomers')" showClear filter class="w-full md:w-56" @change="onCustomerChange" />
            <Select v-model="companyId" :options="filterCompanies" optionLabel="name" optionValue="id" :placeholder="t('fields.allCompanies')" showClear filter class="w-full md:w-56" @change="onCompanyChange" />
            <Select v-model="websiteId" :options="filterWebsites" optionLabel="domain" optionValue="id" :placeholder="t('contentTypes.allWebsites')" showClear filter class="w-full md:w-56" @change="apply" />
            <InputText v-model="search" :placeholder="t('contentTypes.search')" class="w-full md:w-72" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column :header="t('contentTypes.listTitle')">
                <template #body="{ data }">
                    <router-link :to="{ name: 'content-types.edit', params: { id: data.id } }" class="font-medium hover:underline">{{ titleOf(data) }}</router-link>
                    <div class="text-sm text-muted-color">{{ data.slug }}</div>
                </template>
            </Column>
            <Column v-if="superAdmin" :header="t('fields.customer')">
                <template #body="{ data }">{{ data.customer?.name }}</template>
            </Column>
            <Column :header="t('fields.company')">
                <template #body="{ data }">{{ data.company?.name }}</template>
            </Column>
            <Column :header="t('contentTypes.website')">
                <template #body="{ data }">{{ data.website?.domain }}</template>
            </Column>
            <Column :header="t('contentTypes.single')">
                <template #body="{ data }">
                    <Tag :value="t(data.single ? 'contentTypes.single' : 'contentTypes.collection')" :severity="data.single ? 'info' : 'secondary'" />
                </template>
            </Column>
            <Column :header="t('contentTypes.active')">
                <template #body="{ data }">
                    <Tag :value="t(data.active ? 'status.active' : 'contentTypes.inactive')" :severity="data.active ? 'success' : 'danger'" />
                </template>
            </Column>
            <Column :header="t('contentTypes.menuColumn')">
                <template #body="{ data }">
                    <span v-if="data.show_in_menu" class="inline-flex items-center gap-2">
                        <i v-if="isPrimeIcon(data.icon)" :class="data.icon" />
                        <span>{{ data.count }}</span>
                    </span>
                    <span v-else class="text-muted-color">—</span>
                </template>
            </Column>
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <router-link :to="{ name: 'content-types.edit', params: { id: data.id } }">
                        <Button icon="pi pi-pencil" text rounded as="span" />
                    </router-link>
                    <span :title="data.contents_count > 0 ? t('contentTypes.linkedRecords', { count: data.contents_count }) : undefined">
                        <Button icon="pi pi-trash" text rounded severity="danger" :disabled="data.contents_count > 0" :aria-label="t('actions.delete')" @click="confirmDelete(data)" />
                    </span>
                </template>
            </Column>
            <template #empty>{{ t('contentTypes.empty') }}</template>
        </DataTable>
    </div>
</template>
