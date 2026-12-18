<script setup>
import { isStaff, isSuperAdmin, useAuth } from '@/auth';
import ImagePreviewDialog from '@/components/ImagePreviewDialog.vue';
import { formatDateTime } from '@/format';
import { ApiError, api, apiGet } from '@/http';
import { useToast } from 'primevue/usetoast';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const superAdmin = computed(() => isSuperAdmin(user.value));
const staff = computed(() => isStaff(user.value));

const search = ref('');
const customerId = ref(null);
const websiteId = ref(null);
const customers = ref([]);
const websites = ref([]);
const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const error = ref('');
const page = ref(1);
const perPage = 24;
const first = computed(() => (page.value - 1) * perPage);
const previewOpen = ref(false);
const previewSrc = ref('');
const previewAlt = ref('');

const dialog = ref(false);
const saving = ref(false);
const formWebsiteId = ref(null);
const websiteLocked = ref(false);
const pending = ref([]);
const fieldErrors = ref({});

const filterWebsites = computed(() =>
    websites.value.filter((site) => {
        if (superAdmin.value && customerId.value) {
            return site.customer?.id === customerId.value;
        }

        if (staff.value && !superAdmin.value && user.value?.company?.id) {
            return site.company?.id === user.value.company.id;
        }

        return true;
    })
);

const uploadWebsites = computed(() => filterWebsites.value);
const canSubmit = computed(() => formWebsiteId.value != null && pending.value.length > 0);
const filtersActive = computed(() => search.value.trim() !== '' || customerId.value != null || websiteId.value != null);

function ownerLabel(row) {
    if (row.model === 'Content') {
        return t('menu.contents');
    }

    if (row.model === 'Category') {
        return t('menu.categories');
    }

    return t('menu.websites');
}

function formatSize(bytes) {
    const size = Number(bytes) || 0;

    if (size < 1024) {
        return `${size} B`;
    }

    return `${(size / 1024).toFixed(1)} KB`;
}

async function load() {
    loading.value = true;
    error.value = '';

    try {
        const payload = await apiGet('/api/media-library', {
            page: page.value,
            per_page: perPage,
            search: search.value.trim(),
            customer_id: superAdmin.value ? customerId.value : null,
            website_id: websiteId.value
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

    return load();
}

function onPage(event) {
    page.value = event.page + 1;

    return load();
}

function onCustomerChange() {
    if (!filterWebsites.value.some((site) => site.id === websiteId.value)) {
        websiteId.value = null;
    }

    return apply();
}

function clearFilters() {
    search.value = '';
    customerId.value = null;
    websiteId.value = null;

    return apply();
}

function preview(row) {
    previewSrc.value = row.url;
    previewAlt.value = row.filename || t('contents.image');
    previewOpen.value = true;
}

function previewPending(image) {
    previewSrc.value = image.url;
    previewAlt.value = image.file?.name || t('contents.image');
    previewOpen.value = true;
}

function isPhoto(file) {
    const type = String(file.type || '').toLowerCase();
    const name = String(file.name || '').toLowerCase();

    return type === 'image/jpeg' || type === 'image/png' || /\.(jpe?g|png)$/.test(name);
}

function releasePending() {
    pending.value.forEach((image) => {
        if (image.url) {
            URL.revokeObjectURL(image.url);
        }
    });
    pending.value = [];
}

function openUpload() {
    releasePending();
    fieldErrors.value = {};
    const selected = websiteId.value != null && uploadWebsites.value.some((site) => site.id === websiteId.value);
    formWebsiteId.value = selected ? websiteId.value : null;
    websiteLocked.value = selected;
    dialog.value = true;
}

function closeUpload() {
    dialog.value = false;
    releasePending();
    fieldErrors.value = {};
    formWebsiteId.value = null;
    websiteLocked.value = false;
}

function addImages(fileList) {
    const next = [...pending.value];
    let rejected = false;

    Array.from(fileList ?? []).forEach((file) => {
        if (!isPhoto(file)) {
            rejected = true;

            return;
        }

        const url = URL.createObjectURL(file);
        next.push({ key: url, file, url });
    });

    pending.value = next;

    if (rejected) {
        fieldErrors.value = { ...fieldErrors.value, images: [t('contents.imageFormat')] };
    } else {
        const rest = { ...fieldErrors.value };
        delete rest.images;
        fieldErrors.value = rest;
    }
}

function onPickImages(event) {
    addImages(event.target.files);
    event.target.value = '';
}

function onDropImages(event) {
    addImages(event.dataTransfer?.files);
}

function removePending(index) {
    const [removed] = pending.value.splice(index, 1);

    if (removed?.url) {
        URL.revokeObjectURL(removed.url);
    }
}

async function upload() {
    if (!canSubmit.value) {
        return;
    }

    saving.value = true;
    fieldErrors.value = {};
    error.value = '';

    const body = new FormData();
    body.append('website_id', String(formWebsiteId.value));
    pending.value.forEach((image) => body.append('images[]', image.file));

    try {
        const response = await api('/api/media-library', { method: 'POST', body });
        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            const first = Object.values(payload.errors ?? {}).flat()[0];
            throw new ApiError(first || payload.message || t('errors.save'), payload.errors ?? {});
        }

        toast.add({ severity: 'success', summary: t('mediaLibrary.uploaded'), life: 3000 });
        closeUpload();
        page.value = 1;
        await load();
    } catch (exception) {
        fieldErrors.value = exception instanceof ApiError ? exception.errors : {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

async function loadCustomers() {
    if (!superAdmin.value) {
        return;
    }

    const payload = await apiGet('/api/customers', { per_page: 100 });
    customers.value = payload.data;
}

async function loadWebsites() {
    const payload = await apiGet('/api/websites', { per_page: 100 });
    websites.value = payload.data;
}

onMounted(async () => {
    await Promise.all([loadCustomers(), loadWebsites()]);
    await load();
});

onBeforeUnmount(releasePending);
</script>

<template>
    <div class="card">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="font-semibold text-xl">{{ t('menu.mediaLibrary') }}</div>
                <div class="text-sm text-muted-color">{{ t('mediaLibrary.hint') }}</div>
            </div>
            <Button :label="t('mediaLibrary.addImages')" icon="pi pi-plus" @click="openUpload" />
        </div>
        <form class="mb-4 flex flex-wrap items-center gap-2" @submit.prevent="apply">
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
                v-model="websiteId"
                :options="filterWebsites"
                optionLabel="domain"
                optionValue="id"
                :placeholder="t('mediaLibrary.allWebsites')"
                showClear
                filter
                class="w-full md:w-56"
                @change="apply"
            />
            <InputText v-model="search" :placeholder="t('mediaLibrary.search')" class="w-full md:w-64" />
            <Button type="submit" :label="t('actions.filter')" icon="pi pi-search" />
            <Button v-if="filtersActive" type="button" :label="t('contents.clearFilters')" severity="secondary" outlined @click="clearFilters" />
        </form>
        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
        <div v-if="loading && rows.length === 0" class="py-12 text-center text-muted-color">{{ t('mediaLibrary.loading') }}</div>
        <div v-else-if="rows.length === 0" class="rounded-border border border-dashed border-surface p-8 text-center text-muted-color">
            {{ t('mediaLibrary.empty') }}
        </div>
        <div v-else class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <button
                v-for="row in rows"
                :key="row.id"
                type="button"
                class="rounded-border border border-surface p-2 text-left transition-colors hover:border-primary"
                @click="preview(row)"
            >
                <img :src="row.thumb_url" :alt="row.filename" class="mx-auto h-40 w-full cursor-pointer object-contain" />
                <div class="mt-2 truncate text-sm font-medium" :title="row.filename">{{ row.filename }}</div>
                <div class="mt-1 text-xs text-muted-color">{{ row.website?.domain || '—' }}</div>
                <div v-if="superAdmin && row.customer?.name" class="text-xs text-muted-color">{{ row.customer.name }}</div>
                <div class="mt-1 flex flex-wrap items-center gap-1 text-xs text-muted-color">
                    <Tag :value="ownerLabel(row)" severity="secondary" />
                    <span>{{ formatSize(row.size) }}</span>
                </div>
                <div class="mt-1 text-xs text-muted-color">{{ formatDateTime(row.created_at) }}</div>
            </button>
        </div>
        <Paginator
            v-if="total > perPage"
            class="mt-4"
            :rows="perPage"
            :totalRecords="total"
            :first="first"
            :loading="loading"
            @page="onPage"
        />
        <ImagePreviewDialog v-model:visible="previewOpen" :src="previewSrc" :alt="previewAlt" />

        <Dialog v-model:visible="dialog" modal :header="t('mediaLibrary.addImages')" class="w-full md:w-[40rem]" @hide="closeUpload">
            <form class="flex flex-col gap-4" @submit.prevent="upload">
                <div class="flex flex-col gap-2">
                    <label for="media-website">{{ t('mediaLibrary.website') }}</label>
                    <Select
                        id="media-website"
                        v-model="formWebsiteId"
                        :options="uploadWebsites"
                        optionLabel="domain"
                        optionValue="id"
                        :placeholder="t('mediaLibrary.pickWebsite')"
                        :disabled="websiteLocked"
                        filter
                    />
                    <small v-if="fieldErrors.website_id" class="text-red-500">{{ fieldErrors.website_id[0] }}</small>
                </div>
                <div v-if="formWebsiteId" class="flex flex-col gap-3">
                    <div class="rounded-border border border-dashed border-surface p-8 text-center" @dragover.prevent @drop.prevent="onDropImages">
                        <p class="mb-3 text-muted-color">{{ t('contents.dropImages') }}</p>
                        <input id="media-library-images" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple class="hidden" @change="onPickImages" />
                        <label for="media-library-images" class="p-button">{{ t('contents.selectImages') }}</label>
                    </div>
                    <div v-if="pending.length" class="grid grid-cols-2 gap-4 md:grid-cols-3">
                        <div v-for="(image, index) in pending" :key="image.key" class="relative rounded-border border border-surface p-2 text-center">
                            <button type="button" class="block w-full cursor-pointer" :aria-label="t('contents.previewImage')" @click="previewPending(image)">
                                <img :src="image.url" alt="" class="mx-auto max-h-32 w-full object-contain" />
                            </button>
                            <div class="mt-2 truncate text-xs" :title="image.file?.name">{{ image.file?.name }}</div>
                            <Button type="button" class="mt-1" icon="pi pi-times" rounded text severity="danger" :aria-label="t('actions.remove')" @click="removePending(index)" />
                        </div>
                    </div>
                    <small v-if="fieldErrors.images" class="text-red-500">{{ fieldErrors.images[0] }}</small>
                </div>
                <div class="flex justify-end gap-2">
                    <Button type="button" :label="t('actions.cancel')" severity="secondary" text @click="closeUpload" />
                    <Button type="submit" :label="t('mediaLibrary.upload')" :disabled="!canSubmit || saving" :loading="saving" />
                </div>
            </form>
        </Dialog>
    </div>
</template>
