<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';

const props = defineProps({
    id: { type: [String, Number], default: null }
});

const router = useRouter();
const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();
const superAdmin = computed(() => isSuperAdmin(user.value));

const record = ref(null);
const loading = ref(true);
const missing = ref(false);
const saving = ref(false);
const error = ref('');
const fieldErrors = ref({});
const customers = ref([]);
const companies = ref([]);
const websites = ref([]);
const form = ref(emptyForm());

const creating = computed(() => props.id == null || props.id === '');
const companyLocked = computed(() => superAdmin.value && !form.value.customer_id);
const websiteLocked = computed(() => !form.value.company_id);
const linked = computed(() => (record.value?.categories_count ?? 0) > 0);
const linkedHint = computed(() => (linked.value ? t('categoryTypes.linkedRecords', { count: record.value.categories_count }) : undefined));

const formCompanies = computed(() => {
    if (!superAdmin.value) {
        return companies.value;
    }

    if (!form.value.customer_id) {
        return [];
    }

    return companies.value.filter((company) => company.customer?.id === form.value.customer_id);
});

const websiteOptions = computed(() => {
    if (!form.value.company_id) {
        return [];
    }

    return websites.value.filter((site) => site.company?.id === form.value.company_id);
});

const selectedWebsite = computed(() => websiteOptions.value.find((site) => site.id === form.value.website_id) ?? null);

const heading = computed(() => (creating.value || !record.value ? t('categoryTypes.create') : record.value.name || t('categoryTypes.edit')));

function emptyForm() {
    return {
        customer_id: null,
        company_id: null,
        website_id: null,
        name: '',
        active: true
    };
}

function fill(data) {
    record.value = data;
    form.value = {
        customer_id: data.customer?.id ?? null,
        company_id: data.company?.id ?? null,
        website_id: data.website?.id ?? null,
        name: data.name ?? '',
        active: Boolean(data.active)
    };
}

async function loadOptions() {
    const requests = [apiGet('/api/websites', { per_page: 100 }), apiGet('/api/companies', { per_page: 100 })];

    if (superAdmin.value) {
        requests.push(apiGet('/api/customers', { per_page: 100 }));
    }

    const [websitePayload, companyPayload, customerPayload] = await Promise.all(requests);
    websites.value = websitePayload.data;
    companies.value = companyPayload.data;
    customers.value = customerPayload?.data ?? [];
}

async function loadRecord() {
    if (creating.value) {
        record.value = null;
        missing.value = false;
        form.value = emptyForm();
        loading.value = false;

        return;
    }

    loading.value = true;
    missing.value = false;
    error.value = '';

    try {
        const payload = await apiGet(`/api/category-types/${props.id}`);
        fill(payload.data);
    } catch {
        record.value = null;
        missing.value = true;
    } finally {
        loading.value = false;
    }
}

function onCustomerChange() {
    if (!formCompanies.value.some((company) => company.id === form.value.company_id)) {
        form.value.company_id = null;
    }

    onCompanyChange();
}

function onCompanyChange() {
    if (!websiteOptions.value.some((site) => site.id === form.value.website_id)) {
        form.value.website_id = null;
    }
}

async function save() {
    fieldErrors.value = {};
    error.value = '';

    if (!form.value.website_id) {
        fieldErrors.value = { website_id: [t('categoryTypes.websiteRequired')] };

        return;
    }

    saving.value = true;

    try {
        const path = creating.value ? '/api/category-types' : `/api/category-types/${props.id}`;
        const method = creating.value ? 'POST' : 'PUT';
        const response = await apiSend(path, method, {
            website_id: form.value.website_id,
            name: form.value.name,
            active: form.value.active
        });
        const wasCreating = creating.value;
        fill(response.data);
        toast.add({ severity: 'success', summary: t('categoryTypes.saved'), life: 3000 });

        if (wasCreating) {
            await router.replace({ name: 'category-types.edit', params: { id: response.data.id } });
        }
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function confirmDelete() {
    confirm.require({
        message: t('confirm.delete', { name: heading.value }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: async () => {
            try {
                await apiSend(`/api/category-types/${props.id}`, 'DELETE');
                toast.add({ severity: 'success', summary: t('categoryTypes.deleted'), life: 3000 });
                await router.push({ name: 'category-types.index' });
            } catch (exception) {
                error.value = exception.message || t('errors.save');
            }
        }
    });
}

watch(
    () => props.id,
    () => {
        loadRecord();
    }
);

onMounted(async () => {
    try {
        await loadOptions();
        await loadRecord();
    } catch {
        error.value = t('errors.load');
        loading.value = false;
    }
});
</script>

<template>
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <router-link :to="{ name: 'category-types.index' }">
                    <Button icon="pi pi-arrow-left" text rounded as="span" :aria-label="t('actions.back')" />
                </router-link>
                <div class="font-semibold text-xl">{{ heading }}</div>
            </div>
            <span v-if="!creating && record" :title="linkedHint">
                <Button :label="t('actions.delete')" icon="pi pi-trash" severity="danger" outlined :disabled="linked" @click="confirmDelete" />
            </span>
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading && !record && !creating" class="text-muted-color">…</p>
        <form v-else class="flex max-w-3xl flex-col gap-8" @submit.prevent="save">
            <p v-if="error" class="text-red-500">{{ error }}</p>
            <p class="text-sm text-muted-color">{{ t('categoryTypes.accessHint') }}</p>

            <section class="flex flex-col gap-4">
                <div v-if="superAdmin" class="flex flex-col gap-2">
                    <label for="category-type-customer">{{ t('fields.customer') }}</label>
                    <Select id="category-type-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter showClear :placeholder="t('fields.customer')" @change="onCustomerChange" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="category-type-company">{{ t('fields.company') }}</label>
                    <Select id="category-type-company" v-model="form.company_id" :options="formCompanies" optionLabel="name" optionValue="id" filter showClear :disabled="companyLocked" :placeholder="companyLocked ? t('users.pickCustomerFirst') : t('fields.company')" @change="onCompanyChange" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="category-type-website">{{ t('categoryTypes.website') }}</label>
                    <Select id="category-type-website" v-model="form.website_id" :options="websiteOptions" optionLabel="domain" optionValue="id" filter :disabled="websiteLocked" :placeholder="websiteLocked ? t('categoryTypes.pickCompanyFirst') : t('categoryTypes.website')" />
                    <small v-if="selectedWebsite" class="text-muted-color">{{ t('categoryTypes.languages') }}: {{ (selectedWebsite.languages ?? []).join(', ') }}</small>
                    <small v-if="fieldErrors.website_id" class="text-red-500">{{ fieldErrors.website_id[0] }}</small>
                </div>
                <div class="flex flex-col gap-2">
                    <label for="category-type-name">{{ t('fields.name') }}</label>
                    <InputText id="category-type-name" v-model="form.name" required maxlength="255" />
                    <small v-if="fieldErrors.name" class="text-red-500">{{ fieldErrors.name[0] }}</small>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <label for="category-type-active" class="font-medium">{{ t('categoryTypes.active') }}</label>
                        <p class="text-sm text-muted-color">{{ t('categoryTypes.activeHint') }}</p>
                    </div>
                    <ToggleSwitch v-model="form.active" inputId="category-type-active" />
                </div>
            </section>

            <div>
                <Button type="submit" :label="t('actions.save')" icon="pi pi-check" :loading="saving" />
            </div>
        </form>
    </div>
</template>
