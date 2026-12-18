<script setup>
import { ApiError, apiGet, apiSend } from '@/http';
import { usePagedList } from '@/composables/usePagedList';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    resource: { type: String, required: true }
});

const { t } = useI18n();
const toast = useToast();
const confirm = useConfirm();

const search = ref('');
const cityId = ref(null);
const townId = ref(null);
const districtId = ref(null);

const cities = ref([]);
const towns = ref([]);
const districts = ref([]);
const formTowns = ref([]);
const formDistricts = ref([]);

const dialog = ref(false);
const editingId = ref(null);
const saving = ref(false);
const hydrating = ref(false);
const fieldErrors = ref({});
const form = ref({});

const specs = {
    countries: {
        columns: [
            { field: 'name', label: 'fields.name' },
            { field: 'iso2', label: 'system.iso2' },
            { field: 'capital', label: 'system.capital' },
            { field: 'phonecode', label: 'system.phone' }
        ],
        fields: ['name', 'native', 'iso2', 'iso3', 'numeric_code', 'phonecode', 'capital', 'region', 'subregion', 'currency', 'currency_name', 'currency_symbol', 'tld', 'latitude', 'longitude', 'emoji', 'emojiU', 'wikiDataId', 'flag', 'timezones', 'translations']
    },
    cities: {
        columns: [{ field: 'name', label: 'fields.name' }],
        fields: ['name']
    },
    towns: {
        filter: 'city',
        columns: [
            { field: 'name', label: 'fields.name' },
            { field: 'city.name', label: 'system.city' }
        ],
        fields: ['city_id', 'name']
    },
    districts: {
        filter: 'town',
        columns: [
            { field: 'name', label: 'fields.name' },
            { field: 'town.name', label: 'system.town' }
        ],
        fields: ['city_id', 'town_id', 'name']
    },
    neighborhoods: {
        filter: 'district',
        columns: [
            { field: 'name', label: 'fields.name' },
            { field: 'postal_code', label: 'system.postalCode' },
            { field: 'district.name', label: 'system.district' }
        ],
        fields: ['city_id', 'town_id', 'district_id', 'name', 'postal_code']
    }
};

const cascadeOnly = {
    districts: ['city_id'],
    neighborhoods: ['city_id', 'town_id']
};

const spec = computed(() => specs[props.resource]);
const title = computed(() => t(`menu.${props.resource}`));
const storedFields = computed(() => spec.value.fields.filter((field) => !(cascadeOnly[props.resource] ?? []).includes(field)));

const { rows, total, loading, error, first, perPage, load, apply, onPage } = usePagedList(
    () => `/api/system/${props.resource}`,
    () => ({
        search: search.value,
        city_id: cityId.value,
        town_id: townId.value,
        district_id: districtId.value
    })
);

function cell(row, path) {
    return path.split('.').reduce((value, key) => value?.[key], row) ?? '';
}

function labelFor(field) {
    const labels = {
        name: 'fields.name',
        native: 'system.native',
        iso2: 'system.iso2',
        iso3: 'system.iso3',
        numeric_code: 'system.iso3',
        phonecode: 'system.phone',
        capital: 'system.capital',
        region: 'system.region',
        subregion: 'system.region',
        currency: 'system.currency',
        currency_name: 'system.currency',
        currency_symbol: 'system.currency',
        tld: 'TLD',
        latitude: 'Lat',
        longitude: 'Lng',
        emoji: 'system.flag',
        emojiU: 'system.flag',
        wikiDataId: 'Wiki',
        flag: 'system.flag',
        timezones: 'Timezones',
        translations: 'Translations',
        city_id: 'system.city',
        town_id: 'system.town',
        district_id: 'system.district',
        postal_code: 'system.postalCode',
        company_id: 'fields.company',
        website_id: 'system.website',
        ip_address: 'system.ip',
        country: 'system.country',
        city: 'system.city',
        count: 'system.visits',
        date: 'system.date'
    };

    const key = labels[field];

    return key?.includes('.') ? t(key) : key;
}

function emptyForm() {
    const next = {};

    spec.value.fields.forEach((field) => {
        next[field] = field === 'flag' ? true : field === 'count' ? 1 : null;
    });

    if (cityId.value) {
        next.city_id = cityId.value;
    }

    if (townId.value) {
        next.town_id = townId.value;
    }

    if (districtId.value) {
        next.district_id = districtId.value;
    }

    return next;
}

async function loadCities() {
    if (!['towns', 'districts', 'neighborhoods'].includes(props.resource)) {
        cities.value = [];

        return;
    }

    const payload = await apiGet('/api/system/cities/options');
    cities.value = payload.data;
}

async function loadTowns(target, city) {
    if (!city) {
        target.value = [];

        return;
    }

    const payload = await apiGet('/api/system/towns/options', { city_id: city });
    target.value = payload.data;
}

async function loadDistricts(target, town) {
    if (!town) {
        target.value = [];

        return;
    }

    const payload = await apiGet('/api/system/districts/options', { town_id: town });
    target.value = payload.data;
}

async function refreshOptions() {
    await loadCities();
    await loadTowns(towns, cityId.value);
    await loadDistricts(districts, townId.value);
}

function resetFilters() {
    search.value = '';
    cityId.value = null;
    townId.value = null;
    districtId.value = null;
    towns.value = [];
    districts.value = [];
}

async function onCityFilter() {
    townId.value = null;
    districtId.value = null;
    districts.value = [];
    await loadTowns(towns, cityId.value);

    return apply();
}

async function onTownFilter() {
    districtId.value = null;
    await loadDistricts(districts, townId.value);

    return apply();
}

function openCreate() {
    editingId.value = null;
    fieldErrors.value = {};
    form.value = emptyForm();
    formTowns.value = towns.value;
    formDistricts.value = districts.value;
    dialog.value = true;
}

async function openEdit(row) {
    fieldErrors.value = {};
    hydrating.value = true;

    try {
        const payload = await apiGet(`/api/system/${props.resource}/${row.id}`);
        const data = payload.data;
        editingId.value = data.id;
        form.value = {
            ...emptyForm(),
            ...data,
            flag: Boolean(data.flag),
            timezones: data.timezones ? JSON.stringify(data.timezones, null, 2) : '',
            translations: data.translations ? JSON.stringify(data.translations, null, 2) : '',
            date: data.date ? String(data.date).slice(0, 10) : null,
            city_id: data.city_id ?? data.town?.city_id ?? data.district?.town?.city_id ?? null,
            town_id: data.town_id ?? data.district?.town_id ?? null
        };
        await loadTowns(formTowns, form.value.city_id);
        await loadDistricts(formDistricts, form.value.town_id);
        dialog.value = true;
    } catch (exception) {
        error.value = exception.message || t('errors.load');
    } finally {
        hydrating.value = false;
    }
}

async function onFormCity() {
    if (hydrating.value) {
        return;
    }

    form.value.town_id = null;
    form.value.district_id = null;
    formDistricts.value = [];
    await loadTowns(formTowns, form.value.city_id);
}

async function onFormTown() {
    if (hydrating.value) {
        return;
    }

    form.value.district_id = null;
    await loadDistricts(formDistricts, form.value.town_id);
}

function payload() {
    const body = {};

    storedFields.value.forEach((field) => {
        body[field] = form.value[field] === '' ? null : form.value[field];
    });

    for (const field of ['timezones', 'translations']) {
        if (!spec.value.fields.includes(field)) {
            continue;
        }

        const value = form.value[field];

        if (value === null || value === '') {
            body[field] = null;
            continue;
        }

        try {
            body[field] = JSON.parse(value);
        } catch {
            fieldErrors.value = { ...fieldErrors.value, [field]: [t('system.invalidJson')] };

            return null;
        }
    }

    return body;
}

async function save() {
    fieldErrors.value = {};
    const body = payload();

    if (body === null) {
        return;
    }

    saving.value = true;

    try {
        const path = editingId.value ? `/api/system/${props.resource}/${editingId.value}` : `/api/system/${props.resource}`;
        await apiSend(path, editingId.value ? 'PUT' : 'POST', body);
        dialog.value = false;
        toast.add({ severity: 'success', summary: t('system.saved'), life: 3000 });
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
        message: t('confirm.delete', { name: row.name || row.ip_address || row.id }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: () => remove(row)
    });
}

async function remove(row) {
    try {
        await apiSend(`/api/system/${props.resource}/${row.id}`, 'DELETE');
        toast.add({ severity: 'success', summary: t('system.deleted'), life: 3000 });
        await load();
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

watch(
    () => props.resource,
    async () => {
        resetFilters();
        dialog.value = false;
        await refreshOptions();
        await apply();
    }
);

onMounted(async () => {
    await refreshOptions();
    await load();
});
</script>

<template>
    <div class="card">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="font-semibold text-xl">{{ title }}</div>
            <Button :label="t('actions.new')" icon="pi pi-plus" @click="openCreate" />
        </div>
        <form class="mb-4 flex flex-wrap gap-3" @submit.prevent="apply">
            <Select v-if="spec.filter === 'city' || spec.filter === 'town' || spec.filter === 'district'" v-model="cityId" :options="cities" optionLabel="name" optionValue="id" :placeholder="t('system.allCities')" showClear filter class="w-full md:w-52" @change="onCityFilter" />
            <Select v-if="spec.filter === 'town' || spec.filter === 'district'" v-model="townId" :options="towns" optionLabel="name" optionValue="id" :placeholder="t('system.allTowns')" showClear filter class="w-full md:w-52" @change="onTownFilter" />
            <Select v-if="spec.filter === 'district'" v-model="districtId" :options="districts" optionLabel="name" optionValue="id" :placeholder="t('system.allDistricts')" showClear filter class="w-full md:w-52" @change="apply" />
            <InputText v-model="search" :placeholder="t('system.search')" class="w-full md:w-64" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column v-for="column in spec.columns" :key="column.field" :header="t(column.label)">
                <template #body="{ data }">{{ cell(data, column.field) }}</template>
            </Column>
            <Column :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <Button icon="pi pi-pencil" text rounded :aria-label="t('actions.edit')" @click="openEdit(data)" />
                    <Button icon="pi pi-trash" text rounded severity="danger" :aria-label="t('actions.delete')" @click="confirmDelete(data)" />
                </template>
            </Column>
            <template #empty>{{ t('system.empty') }}</template>
        </DataTable>
    </div>

    <Dialog v-model:visible="dialog" modal :header="editingId ? t('actions.edit') : t('actions.new')" class="w-full md:w-[40rem]">
        <form class="grid gap-4 md:grid-cols-2" @submit.prevent="save">
            <div v-for="field in spec.fields" :key="field" class="flex flex-col gap-2" :class="{ 'md:col-span-2': field === 'timezones' || field === 'translations' }">
                <label :for="`system-${field}`">{{ labelFor(field) }}</label>
                <Select v-if="field === 'city_id'" :inputId="`system-${field}`" v-model="form.city_id" :options="cities" optionLabel="name" optionValue="id" filter @change="onFormCity" />
                <Select v-else-if="field === 'town_id'" :inputId="`system-${field}`" v-model="form.town_id" :options="formTowns" optionLabel="name" optionValue="id" filter @change="onFormTown" />
                <Select v-else-if="field === 'district_id'" :inputId="`system-${field}`" v-model="form.district_id" :options="formDistricts" optionLabel="name" optionValue="id" filter />
                <Checkbox v-else-if="field === 'flag'" v-model="form.flag" binary :inputId="`system-${field}`" />
                <Textarea v-else-if="field === 'timezones' || field === 'translations'" :id="`system-${field}`" v-model="form[field]" rows="4" autoResize />
                <InputText v-else-if="field === 'date'" :id="`system-${field}`" v-model="form[field]" type="date" />
                <InputText v-else-if="field === 'count' || field === 'latitude' || field === 'longitude'" :id="`system-${field}`" v-model="form[field]" type="number" />
                <InputText v-else :id="`system-${field}`" v-model="form[field]" />
                <small v-if="fieldErrors[field]" class="text-red-500">{{ fieldErrors[field][0] }}</small>
            </div>
            <div class="flex justify-end gap-2 md:col-span-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" @click="dialog = false" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </Dialog>
</template>
