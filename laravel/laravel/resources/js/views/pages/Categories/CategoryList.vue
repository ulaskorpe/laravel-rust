<script setup>
import { isStaff, isSuperAdmin, useAuth } from '@/auth';
import { usePagedList } from '@/composables/usePagedList';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CategoryNodes from './CategoryNodes.vue';

const { user } = useAuth();
const { t, locale } = useI18n();
const toast = useToast();
const confirm = useConfirm();
const superAdmin = computed(() => isSuperAdmin(user.value));
const staff = computed(() => isStaff(user.value));

const search = ref('');
const customerId = ref(null);
const companyId = ref(null);
const websiteId = ref(null);
const categoryTypeId = ref(null);
const customers = ref([]);
const companies = ref([]);
const websites = ref([]);
const types = ref([]);
const expanded = ref({});
const appliedSearch = ref('');
const treeMode = computed(() => appliedSearch.value === '');
const filtersActive = computed(() => appliedSearch.value !== '' || customerId.value != null || companyId.value != null || websiteId.value != null || categoryTypeId.value != null);
const listFilters = computed(() => ({
    customer_id: superAdmin.value ? customerId.value : null,
    company_id: staff.value ? companyId.value : null,
    website_id: websiteId.value,
    category_type_id: categoryTypeId.value
}));
const { rows, total, loading, error, first, perPage, load, apply, onPage } = usePagedList(
    () => '/api/categories',
    () => ({
        search: appliedSearch.value,
        parent_id: treeMode.value ? 0 : null,
        ...listFilters.value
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

const typeOptions = computed(() =>
    types.value.filter((type) => {
        if (websiteId.value) {
            return type.website?.id === websiteId.value;
        }

        if (staff.value && companyId.value) {
            return type.company?.id === companyId.value;
        }

        if (superAdmin.value && customerId.value) {
            return type.customer?.id === customerId.value;
        }

        return true;
    })
);

function labelOf(row) {
    const name = row?.name ?? {};

    return name[locale.value] || name.tr || name.en || '';
}

function slugOf(row) {
    const slug = row?.slug ?? {};

    return slug[locale.value] || slug.tr || slug.en || '';
}

function linkedTitle(row) {
    if (row.children_count > 0) {
        return t('categories.linkedChildren');
    }

    if (row.product_count > 0) {
        return t('categories.linkedRecords', { count: row.product_count });
    }

    return undefined;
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

async function loadWebsites() {
    const payload = await apiGet('/api/websites', { per_page: 100 });
    websites.value = payload.data;
}

async function loadTypes() {
    const payload = await apiGet('/api/categories/types');
    types.value = payload.data;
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

    onWebsiteChange();
}

let searchTimer = 0;

function resetTree() {
    window.clearTimeout(searchTimer);
    appliedSearch.value = search.value.trim();
    expanded.value = {};

    return apply();
}

function clearFilters() {
    search.value = '';
    customerId.value = null;
    companyId.value = null;
    websiteId.value = null;
    categoryTypeId.value = null;
    window.clearTimeout(searchTimer);
    appliedSearch.value = '';
    expanded.value = {};

    return apply();
}

function onWebsiteChange() {
    if (!typeOptions.value.some((type) => type.id === categoryTypeId.value)) {
        categoryTypeId.value = null;
    }

    resetTree();
}

function isExpanded(row) {
    return Boolean(expanded.value[row.id]);
}

function toggleRow(row) {
    expanded.value = expanded.value[row.id] ? {} : { [row.id]: true };
}

function onChildCount(row, count) {
    row.children_count = count;

    if (count === 0) {
        const next = { ...expanded.value };
        delete next[row.id];
        expanded.value = next;
    }
}

function confirmDelete(row) {
    confirm.require({
        message: t('confirm.delete', { name: labelOf(row) }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: async () => {
            try {
                await apiSend(`/api/categories/${row.id}`, 'DELETE');
                toast.add({ severity: 'success', summary: t('categories.deleted'), life: 3000 });
                await load();
            } catch (exception) {
                error.value = exception.message || t('errors.save');
            }
        }
    });
}

watch(search, () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => resetTree(), 300);
});

onMounted(async () => {
    await Promise.all([loadCustomers(), loadCompanies(), loadWebsites(), loadTypes()]);
    await load();
});
</script>

<template>
    <div class="card">
        <div class="flex items-center justify-between mb-4">
            <div class="font-semibold text-xl">{{ t('categories.title') }}</div>
            <router-link :to="{ name: 'categories.create' }">
                <Button :label="t('actions.new')" icon="pi pi-plus" as="span" />
            </router-link>
        </div>
        <form class="flex flex-wrap gap-3 mb-4" @submit.prevent="resetTree">
            <Select v-if="superAdmin" v-model="customerId" :options="customers" optionLabel="name" optionValue="id" :placeholder="t('fields.allCustomers')" showClear filter class="w-full md:w-56" @change="onCustomerChange" />
            <Select v-if="staff" v-model="companyId" :options="filterCompanies" optionLabel="name" optionValue="id" :placeholder="t('fields.allCompanies')" showClear filter class="w-full md:w-56" @change="onCompanyChange" />
            <Select v-model="websiteId" :options="filterWebsites" optionLabel="domain" optionValue="id" :placeholder="t('categories.allWebsites')" showClear filter class="w-full md:w-56" @change="onWebsiteChange" />
            <Select v-model="categoryTypeId" :options="typeOptions" optionLabel="name" optionValue="id" :placeholder="t('categories.allTypes')" showClear filter class="w-full md:w-56" @change="resetTree" />
            <InputText v-model="search" :placeholder="t('categories.search')" class="w-full md:w-72" />
            <Button v-if="filtersActive" type="button" :label="t('categories.clearFilters')" severity="secondary" outlined icon="pi pi-filter-slash" @click="clearFilters" />
            <Button v-else type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable v-model:expandedRows="expanded" :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column v-if="treeMode" style="width: 3rem">
                <template #body="{ data }">
                    <Button
                        v-if="data.children_count > 0"
                        :icon="isExpanded(data) ? 'pi pi-chevron-down' : 'pi pi-chevron-right'"
                        text
                        rounded
                        :aria-expanded="isExpanded(data)"
                        :aria-label="t(isExpanded(data) ? 'categories.collapse' : 'categories.expand')"
                        @click="toggleRow(data)"
                    />
                </template>
            </Column>
            <Column :header="t('categories.name')">
                <template #body="{ data }">
                    <router-link :to="{ name: 'categories.edit', params: { id: data.id } }" class="font-medium hover:underline">{{ labelOf(data) }}</router-link>
                    <div class="text-sm text-muted-color">{{ slugOf(data) }}</div>
                </template>
            </Column>
            <Column :header="t('categories.type')">
                <template #body="{ data }">{{ data.category_type?.name }}</template>
            </Column>
            <Column v-if="superAdmin" :header="t('fields.customer')">
                <template #body="{ data }">{{ data.category_type?.customer?.name }}</template>
            </Column>
            <Column :header="t('categoryTypes.website')">
                <template #body="{ data }">{{ data.category_type?.website?.domain }}</template>
            </Column>
            <Column v-if="!treeMode" :header="t('categories.parent')">
                <template #body="{ data }">{{ data.parent ? labelOf(data.parent) : '—' }}</template>
            </Column>
            <Column :header="t('categories.count')" style="width: 6rem">
                <template #body="{ data }">{{ data.count }}</template>
            </Column>
            <Column :header="t('categories.active')">
                <template #body="{ data }">
                    <Tag :value="t(data.active ? 'status.active' : 'categories.inactive')" :severity="data.active ? 'success' : 'danger'" />
                </template>
            </Column>
            <Column :header="t('categories.productCount')" style="width: 7rem">
                <template #body="{ data }">{{ data.product_count }}</template>
            </Column>
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <router-link :to="{ name: 'categories.edit', params: { id: data.id } }">
                        <Button icon="pi pi-pencil" text rounded as="span" />
                    </router-link>
                    <span v-if="staff" :title="linkedTitle(data)">
                        <Button icon="pi pi-trash" text rounded severity="danger" :disabled="data.children_count > 0 || data.product_count > 0" :aria-label="t('actions.delete')" @click="confirmDelete(data)" />
                    </span>
                </template>
            </Column>
            <template v-if="treeMode" #expansion="{ data }">
                <CategoryNodes :parent-id="data.id" :filters="listFilters" @count="(count) => onChildCount(data, count)" />
            </template>
            <template #empty>{{ t('categories.empty') }}</template>
        </DataTable>
    </div>
</template>
