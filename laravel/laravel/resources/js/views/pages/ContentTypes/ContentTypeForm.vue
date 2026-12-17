<script setup>
import { isSuperAdmin, useAuth } from '@/auth';
import iconNames from '@/data/primeicons.json';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';

const primeIcons = iconNames.map((name) => ({
    name,
    className: `pi pi-fw pi-${name}`
}));

const props = defineProps({
    id: { type: [String, Number], default: null }
});

const router = useRouter();
const { user } = useAuth();
const { t, locale } = useI18n();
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
const catalog = ref([]);
const fieldName = ref('');
const fieldType = ref(null);
const fieldRequired = ref(false);
const fieldNameError = ref('');
const menuItems = ref([]);
const iconChoice = ref(null);
const iconSuggestions = ref([]);
const form = ref(emptyForm());

const creating = computed(() => props.id == null || props.id === '');
const companyLocked = computed(() => superAdmin.value && !form.value.customer_id);
const websiteLocked = computed(() => !form.value.company_id);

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

const typeOptions = computed(() => catalog.value.map((field) => ({
    type: field.type,
    label: t(`contentTypes.types.${field.type}`)
})));

const canAddField = computed(() => fieldName.value.trim() !== '' && Boolean(fieldType.value));

const menuOrders = computed(() => {
    const included = menuItems.value.some((item) => item.id === record.value?.id);
    const max = menuItems.value.length + (included ? 0 : 1);

    return Array.from({ length: Math.max(max, 1) }, (_, index) => ({
        value: index + 1,
        label: String(index + 1)
    }));
});

const linked = computed(() => (record.value?.contents_count ?? 0) > 0);
const linkedHint = computed(() => (linked.value ? t('contentTypes.linkedRecords', { count: record.value.contents_count }) : undefined));

const heading = computed(() => {
    if (creating.value || !record.value) {
        return t('contentTypes.create');
    }

    return record.value.title?.[locale.value] || record.value.title?.tr || t('contentTypes.edit');
});

function emptyForm() {
    return {
        customer_id: null,
        company_id: null,
        website_id: null,
        title: { tr: '', en: '' },
        fields: [],
        single: false,
        active: true,
        has_keywords: true,
        has_images: true,
        has_seo: true,
        has_lang: true,
        has_view_until: true,
        has_link: true,
        has_count: true,
        has_priority: false,
        resize_array: [],
        show_in_menu: true,
        count: 1,
        icon: '',
        share_sm: true
    };
}

function sectionError(prefix) {
    const entry = Object.entries(fieldErrors.value).find(([key]) => key === prefix || key.startsWith(`${prefix}.`));

    return entry?.[1]?.[0] ?? '';
}

function fill(data) {
    record.value = data;
    form.value = {
        customer_id: data.customer?.id ?? null,
        company_id: data.company?.id ?? null,
        website_id: data.website?.id ?? null,
        title: { tr: data.title?.tr ?? '', en: data.title?.en ?? '' },
        fields: (data.fields ?? []).map((field, index) => ({
            id: field.id ?? null,
            name: field.name ?? '',
            type: field.type,
            required: Boolean(field.required),
            sort: Number(field.sort ?? index + 1)
        })),
        single: Boolean(data.single),
        active: Boolean(data.active),
        has_keywords: Boolean(data.has_keywords),
        has_images: Boolean(data.has_images),
        has_seo: Boolean(data.has_seo),
        has_lang: Boolean(data.has_lang),
        has_view_until: Boolean(data.has_view_until),
        has_link: Boolean(data.has_link),
        has_count: data.single ? true : Boolean(data.has_count),
        has_priority: Boolean(data.has_priority),
        resize_array: (data.resize_array ?? []).map((size) => ({
            name: size.name,
            width: size.width,
            height: size.height
        })),
        show_in_menu: Boolean(data.show_in_menu),
        count: data.count ?? 1,
        icon: data.icon ?? '',
        share_sm: Boolean(data.share_sm)
    };
    iconChoice.value = primeIcons.find((icon) => icon.className === (data.icon ?? '')) ?? null;
}

async function loadOptions() {
    const requests = [apiGet('/api/content-types/catalog'), apiGet('/api/websites', { per_page: 100 }), apiGet('/api/companies', { per_page: 100 })];

    if (superAdmin.value) {
        requests.push(apiGet('/api/customers', { per_page: 100 }));
    }

    const [catalogPayload, websitePayload, companyPayload, customerPayload] = await Promise.all(requests);
    catalog.value = catalogPayload.data;
    websites.value = websitePayload.data;
    companies.value = companyPayload.data;
    customers.value = customerPayload?.data ?? [];
}

async function loadRecord() {
    if (creating.value) {
        record.value = null;
        missing.value = false;
        form.value = emptyForm();
        iconChoice.value = null;
        fieldRequired.value = false;
        loading.value = false;

        return;
    }

    loading.value = true;
    missing.value = false;
    error.value = '';

    try {
        const payload = await apiGet(`/api/content-types/${props.id}`);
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

async function loadMenuOrders(preferEnd) {
    if (!form.value.website_id) {
        menuItems.value = [];
        form.value.count = 1;

        return;
    }

    const payload = await apiGet('/api/content-types/menu-orders', { website_id: form.value.website_id });
    menuItems.value = payload.data ?? [];
    const allowed = menuOrders.value.map((option) => option.value);
    const current = Number(form.value.count);

    if (preferEnd || !allowed.includes(current)) {
        form.value.count = allowed[allowed.length - 1];
    }
}

function searchIcons(event) {
    const query = event.query.trim().toLowerCase();
    iconSuggestions.value = primeIcons.filter((icon) => query === '' || icon.name.includes(query));
}

function numbered(rows) {
    return rows.map((field, index) => ({ ...field, sort: index + 1 }));
}

function addField() {
    const name = fieldName.value.trim();

    if (name === '' || !fieldType.value) {
        fieldNameError.value = t('contentTypes.fieldNameRequired');

        return;
    }

    const taken = form.value.fields.some((field) => field.name.localeCompare(name, undefined, { sensitivity: 'accent' }) === 0);

    if (taken) {
        fieldNameError.value = t('contentTypes.fieldNameTaken');

        return;
    }

    form.value.fields = numbered([
        ...form.value.fields,
        { name, type: fieldType.value, required: fieldRequired.value, sort: form.value.fields.length + 1 }
    ]);
    fieldName.value = '';
    fieldType.value = null;
    fieldRequired.value = false;
    fieldNameError.value = '';
}

function moveField(index, direction) {
    const next = index + direction;

    if (next < 0 || next >= form.value.fields.length) {
        return;
    }

    const rows = [...form.value.fields];
    const [row] = rows.splice(index, 1);
    rows.splice(next, 0, row);
    form.value.fields = numbered(rows);
}

function removeField(index) {
    form.value.fields = numbered(form.value.fields.filter((_, rowIndex) => rowIndex !== index));
}

function addSize() {
    form.value.resize_array.push({ name: '', width: 400, height: 300 });
}

function removeSize(index) {
    form.value.resize_array.splice(index, 1);
}

function requestBody() {
    return {
        website_id: form.value.website_id,
        title: form.value.title,
        fields: form.value.fields.map((field, index) => ({
            ...(field.id ? { id: field.id } : {}),
            name: field.name.trim(),
            type: field.type,
            required: field.required,
            sort: index + 1
        })),
        single: form.value.single,
        active: form.value.active,
        has_keywords: form.value.has_keywords,
        has_images: form.value.has_images,
        has_seo: form.value.has_seo,
        has_lang: form.value.has_lang,
        has_view_until: form.value.has_view_until,
        has_link: form.value.has_link,
        has_count: form.value.single ? true : form.value.has_count,
        has_priority: form.value.single ? false : form.value.has_priority,
        resize_array: form.value.has_images
            ? form.value.resize_array.map((size) => ({
                  name: size.name,
                  width: Number(size.width),
                  height: Number(size.height)
              }))
            : null,
        show_in_menu: form.value.show_in_menu,
        count: form.value.show_in_menu ? Number(form.value.count) : null,
        icon: form.value.show_in_menu ? (iconChoice.value?.className ?? '') : null,
        share_sm: form.value.share_sm
    };
}

async function save() {
    fieldErrors.value = {};
    error.value = '';

    if (!form.value.website_id) {
        fieldErrors.value = { website_id: [t('contentTypes.websiteRequired')] };

        return;
    }

    saving.value = true;

    try {
        const path = creating.value ? '/api/content-types' : `/api/content-types/${props.id}`;
        const method = creating.value ? 'POST' : 'PUT';
        const response = await apiSend(path, method, requestBody());
        const wasCreating = creating.value;
        fill(response.data);
        await loadMenuOrders(false);
        toast.add({ severity: 'success', summary: t('contentTypes.saved'), life: 3000 });

        if (wasCreating) {
            await router.replace({ name: 'content-types.edit', params: { id: response.data.id } });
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
                await apiSend(`/api/content-types/${props.id}`, 'DELETE');
                toast.add({ severity: 'success', summary: t('contentTypes.deleted'), life: 3000 });
                await router.push({ name: 'content-types.index' });
            } catch (exception) {
                error.value = exception.message || t('errors.save');
            }
        }
    });
}

watch(
    () => form.value.website_id,
    (websiteId, previous) => {
        const websiteChanged = typeof previous === 'number' && websiteId !== previous;
        loadMenuOrders(creating.value || websiteChanged);
    }
);

watch(
    () => form.value.single,
    (single) => {
        if (single) {
            form.value.has_count = true;
            form.value.has_priority = false;
        }
    }
);

watch(
    () => props.id,
    (id) => {
        if (!creating.value && String(record.value?.id ?? '') === String(id)) {
            return;
        }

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
                <router-link :to="{ name: 'content-types.index' }">
                    <Button icon="pi pi-arrow-left" text rounded as="span" :aria-label="t('actions.back')" />
                </router-link>
                <div>
                    <div class="font-semibold text-xl">{{ heading }}</div>
                    <div v-if="record?.slug" class="text-sm text-muted-color">{{ t('contentTypes.slug') }}: {{ record.slug }}</div>
                </div>
            </div>
            <span v-if="!creating && record" :title="linkedHint">
                <Button :label="t('actions.delete')" icon="pi pi-trash" severity="danger" outlined :disabled="linked" @click="confirmDelete" />
            </span>
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading && !record && !creating" class="text-muted-color">…</p>
        <form v-else class="flex max-w-3xl flex-col gap-8" @submit.prevent="save">
            <p v-if="error" class="text-red-500">{{ error }}</p>

            <section class="flex flex-col gap-4">
                <div v-if="superAdmin" class="flex flex-col gap-2">
                    <label for="content-type-customer">{{ t('fields.customer') }}</label>
                    <Select id="content-type-customer" v-model="form.customer_id" :options="customers" optionLabel="name" optionValue="id" filter showClear :placeholder="t('fields.customer')" @change="onCustomerChange" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="content-type-company">{{ t('fields.company') }}</label>
                    <Select id="content-type-company" v-model="form.company_id" :options="formCompanies" optionLabel="name" optionValue="id" filter showClear :disabled="companyLocked" :placeholder="companyLocked ? t('users.pickCustomerFirst') : t('fields.company')" @change="onCompanyChange" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="content-type-website">{{ t('contentTypes.website') }}</label>
                    <Select id="content-type-website" v-model="form.website_id" :options="websiteOptions" optionLabel="domain" optionValue="id" filter :disabled="websiteLocked" :placeholder="websiteLocked ? t('contentTypes.pickCompanyFirst') : t('contentTypes.website')" />
                    <small v-if="fieldErrors.website_id" class="text-red-500">{{ fieldErrors.website_id[0] }}</small>
                </div>
            </section>

            <section class="flex flex-col gap-4">
                <div class="font-medium">{{ t('contentTypes.titles') }}</div>
                <div class="flex flex-col gap-2">
                    <label for="content-type-title-tr">{{ t('contentTypes.titleTr') }}</label>
                    <InputText id="content-type-title-tr" v-model="form.title.tr" required />
                    <small v-if="fieldErrors['title.tr']" class="text-red-500">{{ fieldErrors['title.tr'][0] }}</small>
                </div>
                <div class="flex flex-col gap-2">
                    <label for="content-type-title-en">{{ t('contentTypes.titleEn') }}</label>
                    <InputText id="content-type-title-en" v-model="form.title.en" required />
                    <small v-if="fieldErrors['title.en']" class="text-red-500">{{ fieldErrors['title.en'][0] }}</small>
                </div>
            </section>

            <section class="flex flex-col gap-4">
                <div class="font-medium">{{ t('contentTypes.properties') }}</div>
                <div class="grid gap-4 md:grid-cols-2">
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.single" inputId="content-type-single" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-single">{{ t('contentTypes.single') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.singleHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.active" inputId="content-type-active" class="shrink-0" />
                    <label for="content-type-active" class="min-w-0">{{ t('contentTypes.active') }}</label>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.has_keywords" inputId="content-type-keywords" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-keywords">{{ t('contentTypes.keywords') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.keywordsHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.has_images" inputId="content-type-images" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-images">{{ t('contentTypes.images') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.imagesHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.share_sm" inputId="content-type-share" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-share">{{ t('contentTypes.share') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.shareHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.has_seo" inputId="content-type-seo" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-seo">{{ t('contentTypes.seo') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.seoHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.has_lang" inputId="content-type-lang" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-lang">{{ t('contentTypes.languages') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.languagesHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.has_view_until" inputId="content-type-view-until" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-view-until">{{ t('contentTypes.viewUntil') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.viewUntilHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.has_link" inputId="content-type-link" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-link">{{ t('contentTypes.link') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.linkHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.has_count" inputId="content-type-count" class="shrink-0" :disabled="form.single" />
                    <div class="min-w-0">
                        <label for="content-type-count">{{ t('contentTypes.count') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.countHint') }}</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ToggleSwitch v-model="form.show_in_menu" inputId="content-type-menu" class="shrink-0" />
                    <div class="min-w-0">
                        <label for="content-type-menu">{{ t('contentTypes.menu') }}</label>
                        <div class="text-sm text-muted-color">{{ t('contentTypes.menuHint') }}</div>
                    </div>
                </div>
                </div>
            </section>

            <section v-if="form.show_in_menu" class="grid gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <label for="content-type-count">{{ t('contentTypes.order') }}</label>
                    <Select id="content-type-count" v-model="form.count" :options="menuOrders" optionLabel="label" optionValue="value" :disabled="!form.website_id" :placeholder="t('contentTypes.order')" />
                    <small class="text-muted-color">{{ t('contentTypes.orderHint') }}</small>
                    <small v-if="fieldErrors.count" class="text-red-500">{{ fieldErrors.count[0] }}</small>
                </div>
                <div class="flex flex-col gap-2">
                    <label for="content-type-icon">{{ t('contentTypes.icon') }}</label>
                    <div class="flex items-center gap-2">
                        <i v-if="iconChoice?.className" :class="[iconChoice.className, 'text-xl']" />
                        <AutoComplete
                            inputId="content-type-icon"
                            v-model="iconChoice"
                            :suggestions="iconSuggestions"
                            optionLabel="name"
                            dropdown
                            forceSelection
                            completeOnFocus
                            :virtualScrollerOptions="{ itemSize: 36 }"
                            :placeholder="t('contentTypes.iconSearch')"
                            class="min-w-0 flex-1"
                            @complete="searchIcons"
                        >
                            <template #option="{ option }">
                                <span class="flex items-center gap-2">
                                    <i :class="option.className" />
                                    <span>{{ option.name }}</span>
                                </span>
                            </template>
                        </AutoComplete>
                    </div>
                    <small class="text-muted-color">{{ t('contentTypes.iconHint') }}</small>
                    <small v-if="fieldErrors.icon" class="text-red-500">{{ fieldErrors.icon[0] }}</small>
                </div>
            </section>

            <section v-if="form.has_images" class="flex flex-col gap-3">
                <div class="font-medium">{{ t('contentTypes.sizes') }}</div>
                <small class="text-muted-color">{{ t('contentTypes.sizesHint') }}</small>
                <div v-for="(size, index) in form.resize_array" :key="index" class="flex items-center gap-2">
                    <InputText v-model="size.name" :placeholder="t('contentTypes.sizeName')" class="flex-1" />
                    <InputText v-model="size.width" type="number" min="1" max="4000" class="w-24" />
                    <InputText v-model="size.height" type="number" min="1" max="4000" class="w-24" />
                    <Button icon="pi pi-times" text rounded type="button" @click="removeSize(index)" />
                </div>
                <div>
                    <Button type="button" :label="t('contentTypes.addSize')" severity="secondary" @click="addSize" />
                </div>
                <small v-if="sectionError('resize_array')" class="text-red-500">{{ sectionError('resize_array') }}</small>
            </section>

            <section class="flex flex-col gap-3">
                <div class="font-medium">{{ t('contentTypes.formFields') }}</div>
                <small class="text-muted-color">{{ t('contentTypes.formFieldsHint') }}</small>
                <div class="flex flex-wrap items-end gap-2">
                    <div class="flex w-40 flex-col gap-2">
                        <label for="content-field-name">{{ t('contentTypes.fieldName') }}</label>
                        <InputText id="content-field-name" v-model="fieldName" :placeholder="t('contentTypes.fieldName')" aria-required="true" @keydown.enter.prevent="addField" />
                    </div>
                    <div class="flex w-36 flex-col gap-2">
                        <label for="content-field-type">{{ t('contentTypes.fieldType') }}</label>
                        <Select id="content-field-type" v-model="fieldType" :options="typeOptions" optionLabel="label" optionValue="type" :placeholder="t('contentTypes.fieldType')" />
                    </div>
                    <div class="mb-2 flex items-center gap-2">
                        <Checkbox v-model="fieldRequired" binary inputId="content-field-required" />
                        <label for="content-field-required">{{ t('contentTypes.required') }}</label>
                    </div>
                    <Button type="button" icon="pi pi-plus" :label="t('contentTypes.addField')" :disabled="!canAddField" @click="addField" />
                </div>
                <small v-if="fieldNameError" class="text-red-500">{{ fieldNameError }}</small>
                <p v-if="form.fields.length === 0" class="text-sm text-muted-color">{{ t('contentTypes.noFields') }}</p>
                <div v-for="(field, index) in form.fields" :key="`${field.sort}-${field.name}`" class="flex flex-wrap items-center gap-3 rounded border border-surface-200 px-3 py-2 dark:border-surface-700">
                    <div class="min-w-40 flex-1">
                        <div class="font-medium">{{ field.sort }}. {{ field.name }}</div>
                        <div class="text-sm text-muted-color">{{ t(`contentTypes.types.${field.type}`) }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Checkbox v-model="field.required" binary :inputId="`field-required-${index}`" />
                        <label :for="`field-required-${index}`">{{ t('contentTypes.required') }}</label>
                    </div>
                    <Button icon="pi pi-arrow-up" text rounded type="button" :disabled="index === 0" :aria-label="t('contentTypes.moveUp')" @click="moveField(index, -1)" />
                    <Button icon="pi pi-arrow-down" text rounded type="button" :disabled="index === form.fields.length - 1" :aria-label="t('contentTypes.moveDown')" @click="moveField(index, 1)" />
                    <Button icon="pi pi-times" text rounded type="button" :aria-label="t('actions.remove')" @click="removeField(index)" />
                </div>
                <small v-if="sectionError('fields')" class="text-red-500">{{ sectionError('fields') }}</small>
            </section>

            <div class="flex justify-end">
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </div>
</template>
