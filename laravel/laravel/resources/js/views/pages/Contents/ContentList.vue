<script setup>
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();
const { t, locale } = useI18n();
const confirm = useConfirm();
const toast = useToast();
const rows = ref([]);
const total = ref(0);
const page = ref(1);
const perPage = 15;
const loading = ref(false);
const missing = ref(false);
const error = ref('');
const contentType = ref(null);
const search = ref('');
const lang = ref(null);
const first = computed(() => (page.value - 1) * perPage);
const languageOptions = computed(() => (contentType.value?.languages ?? []).map((code) => ({
    value: code,
    label: code.toUpperCase()
})));
const filtersActive = computed(() => search.value.trim() !== '' || lang.value !== null);

const heading = computed(() => {
    const title = contentType.value?.title;

    if (!title) {
        return t('menu.contents');
    }

    return title[locale.value] || title.tr || title.en;
});

async function load() {
    loading.value = true;
    error.value = '';
    missing.value = false;

    try {
        const payload = await apiGet('/api/contents', {
            content_type_id: route.params.contentTypeId,
            page: page.value,
            per_page: perPage,
            search: search.value.trim(),
            lang: lang.value
        });
        rows.value = payload.data;
        total.value = payload.meta.total;
        contentType.value = payload.content_type;
    } catch {
        rows.value = [];
        total.value = 0;
        contentType.value = null;
        missing.value = true;
        error.value = t('errors.notFound');
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    page.value = 1;
    load();
}

function clearFilters() {
    search.value = '';
    lang.value = null;
    applyFilters();
}

function onPage(event) {
    page.value = event.page + 1;
    load();
}

function confirmDelete(row) {
    confirm.require({
        message: t('confirm.delete', { name: row.title }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: async () => {
            try {
                await apiSend(`/api/contents/${row.id}`, 'DELETE');
                toast.add({ severity: 'success', summary: t('contents.deleted'), life: 3000 });
                await load();
            } catch (exception) {
                error.value = exception.message || t('errors.save');
            }
        }
    });
}

watch(
    () => route.params.contentTypeId,
    () => {
        page.value = 1;
        search.value = '';
        lang.value = null;
        load();
    },
    { immediate: true }
);
</script>

<template>
    <div class="card">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="font-semibold text-xl">{{ heading }}</div>
                <div v-if="contentType?.website?.domain" class="text-sm text-muted-color">{{ contentType.website.domain }}</div>
            </div>
            <Button v-if="contentType && !contentType.single" :label="t('contents.add', { name: heading })" icon="pi pi-plus" @click="router.push({ name: 'contents.create', params: { contentTypeId: route.params.contentTypeId } })" />
        </div>
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <InputText v-model="search" :placeholder="t('contents.searchTitle')" class="w-full md:w-64" @keyup.enter="applyFilters" />
            <Select v-model="lang" :options="languageOptions" optionLabel="label" optionValue="value" showClear :placeholder="t('contents.language')" class="w-full md:w-40" @change="applyFilters" />
            <Button v-if="filtersActive" type="button" :label="t('contents.clearFilters')" severity="secondary" outlined @click="clearFilters" />
        </div>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <DataTable v-if="!missing" :value="rows" lazy paginator :first="first" :rows="perPage" :totalRecords="total" :loading="loading" dataKey="id" @page="onPage">
            <Column field="title" :header="t('contentTypes.listTitle')" />
            <Column :header="t('contents.language')">
                <template #body="{ data }">{{ data.lang ? data.lang.toUpperCase() : '—' }}</template>
            </Column>
            <Column field="count" :header="t('contents.order')" />
            <Column field="view_count" :header="t('contents.views')" />
            <Column v-if="contentType && !contentType.single" :header="t('fields.actions')" style="width: 8rem">
                <template #body="{ data }">
                    <router-link :to="{ name: 'contents.edit', params: { contentTypeId: route.params.contentTypeId, id: data.id } }">
                        <Button icon="pi pi-pencil" text rounded as="span" :aria-label="t('actions.edit')" />
                    </router-link>
                    <Button icon="pi pi-trash" text rounded severity="danger" :aria-label="t('actions.delete')" @click="confirmDelete(data)" />
                </template>
            </Column>
            <template #empty>{{ t('contents.empty') }}</template>
        </DataTable>
    </div>
</template>
