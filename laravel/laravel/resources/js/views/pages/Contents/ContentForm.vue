<script setup>
import 'quill/dist/quill.snow.css';
import { isStaff, panelTitle, useAuth } from '@/auth';
import ImagePreviewDialog from '@/components/ImagePreviewDialog.vue';
import MediaLibraryPicker from '@/components/MediaLibraryPicker.vue';
import { ApiError, api, apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';

const route = useRoute();
const router = useRouter();
const { user } = useAuth();
const { t, locale } = useI18n();
const confirm = useConfirm();
const toast = useToast();
const editing = computed(() => Boolean(route.params.id));

const meta = ref(null);
const loading = ref(true);
const missing = ref(false);
const saving = ref(false);
const error = ref('');
const fieldErrors = ref({});
const tab = ref('info');
const title = ref('');
const values = ref({});
const keywords = ref('');
const description = ref('');
const link = ref('');
const lang = ref(null);
const viewUntil = ref('');
const position = ref(1);
const videoErrors = ref({});
const videoEmbeds = ref({});
const gallery = ref([]);
const removedImageIds = ref([]);
const previewOpen = ref(false);
const previewSrc = ref('');
const libraryOpen = ref(false);
const tags = ref([]);
const tagQuery = ref('');
const tagSuggestions = ref([]);
const tagDialog = ref(false);
const tagSaving = ref(false);
const tagName = ref('');
const tagFieldErrors = ref({});
const staff = computed(() => isStaff(user.value));
const afterCreate = ref('edit');
const websiteId = computed(() => meta.value?.website_id ?? null);
const minimumDate = tomorrow();

const heading = computed(() => {
    if (editing.value) {
        return title.value || t('menu.contents');
    }

    const titles = meta.value?.title;

    if (!titles) {
        return t('menu.contents');
    }

    return titles[locale.value] || titles.tr || titles.en;
});

const typeTitle = computed(() => {
    const titles = meta.value?.title;

    if (!titles) {
        return '';
    }

    return titles[locale.value] || titles.tr || titles.en || '';
});

const afterCreateOptions = computed(() => [
    ...(meta.value?.single ? [] : [{ value: 'create', label: t('contents.addAnother') }]),
    { value: 'list', label: t('contents.backToNamedList', { name: typeTitle.value || t('menu.contents') }) },
    { value: 'edit', label: t('contents.stayOnUpdate') }
]);

const listRoute = computed(() => ({
    name: 'contents.index',
    params: { contentTypeId: route.params.contentTypeId }
}));

const identityPrefix = computed(() => {
    const chain = meta.value?.identity;

    if (!chain) {
        return '';
    }

    return [chain.customer, chain.company, chain.website].filter(Boolean).join(' > ');
});

watch([editing, title, user], () => {
    document.title = editing.value && title.value
        ? `${title.value} — ${panelTitle(user.value)}`
        : panelTitle(user.value);
}, { immediate: true });

onBeforeUnmount(() => {
    document.title = panelTitle(user.value);
});

function countForLanguage(code) {
    const counts = meta.value?.record_counts ?? {};
    const key = meta.value?.has_lang ? (code || '') : '';

    return Number(counts[key] ?? 0);
}

const positions = computed(() => {
    const records = countForLanguage(lang.value);
    const total = editing.value ? Math.max(records, 1) : records + 1;

    return Array.from({ length: total }, (_, index) => total - index);
});

watch(lang, (value) => {
    if (loading.value || editing.value || !meta.value?.has_lang) {
        return;
    }

    position.value = countForLanguage(value) + 1;
});

const dateMin = computed(() => {
    if (editing.value && viewUntil.value && viewUntil.value < minimumDate) {
        return viewUntil.value;
    }

    return minimumDate;
});

const imageOrders = computed(() => gallery.value.map((_, index) => index + 1));

const formFields = computed(() => (meta.value?.fields ?? []).filter((field) => !isRecordTitle(field.name)));

const languageOptions = computed(() => (meta.value?.languages ?? []).map((code) => ({
    value: code,
    label: code.toUpperCase()
})));

watch(() => route.fullPath, load, { immediate: true });

function preferredLanguage(languages) {
    const preferred = String(user.value?.settings?.lang || locale.value || '').toLowerCase();

    if (languages.includes(preferred)) {
        return preferred;
    }

    if (languages.length === 1) {
        return languages[0];
    }

    return null;
}

function isRecordTitle(name) {
    return ['title', 'başlık', 'baslik'].includes(String(name ?? '').trim().toLocaleLowerCase('tr'));
}

function fieldText(value) {
    return String(value ?? '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/&nbsp;/gi, ' ')
        .trim();
}

function releaseGallery() {
    gallery.value.forEach((image) => {
        if (!image.saved && image.file && image.url) {
            URL.revokeObjectURL(image.url);
        }
    });
}

async function load() {
    const firstVisit = meta.value === null;
    if (firstVisit) {
        loading.value = true;
    }
    missing.value = false;

    try {
        if (editing.value) {
            const payload = await apiGet(`/api/contents/${route.params.id}`);
            releaseGallery();
            values.value = {};
            removedImageIds.value = [];
            meta.value = payload.form;
            title.value = payload.data.title ?? '';
            keywords.value = payload.data.keywords ?? '';
            description.value = payload.data.description ?? '';
            link.value = payload.data.link ?? '';
            lang.value = payload.data.lang;
            viewUntil.value = payload.data.view_until ?? '';
            position.value = payload.data.count || 1;
            gallery.value = (payload.data.images ?? []).map((image) => ({
                key: `saved-${image.id}`,
                saved: true,
                id: image.id,
                url: image.url
            }));
            tags.value = payload.data.tags ?? [];
            tagQuery.value = '';
            tagSuggestions.value = [];
            (payload.data.items ?? []).forEach((item) => {
                values.value[item.field_id] = item.content ?? '';
            });
        } else {
            releaseGallery();
            gallery.value = [];
            removedImageIds.value = [];
            title.value = '';
            values.value = {};
            keywords.value = '';
            tags.value = [];
            tagQuery.value = '';
            tagSuggestions.value = [];
            description.value = '';
            link.value = '';
            viewUntil.value = '';
            const payload = await apiGet('/api/contents/form', {
                content_type_id: route.params.contentTypeId
            });
            meta.value = payload.data;
            lang.value = preferredLanguage(payload.data.languages ?? []);
            position.value = countForLanguage(lang.value) + 1;
        }
    } catch {
        missing.value = true;
    } finally {
        loading.value = false;
    }
}

function tomorrow() {
    const date = new Date();
    date.setDate(date.getDate() + 1);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

async function checkVideo(field) {
    const id = (values.value[field.id] ?? '').trim();
    videoErrors.value = { ...videoErrors.value, [field.id]: '' };
    videoEmbeds.value = { ...videoEmbeds.value, [field.id]: '' };

    if (id === '') {
        return;
    }

    const response = await api(`/api/contents/youtube?id=${encodeURIComponent(id)}`);
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        videoErrors.value = { ...videoErrors.value, [field.id]: data.errors?.id?.[0] || t('contents.videoInvalid') };

        return;
    }

    videoEmbeds.value = { ...videoEmbeds.value, [field.id]: data.data.embed };
}

function isPhoto(file) {
    const type = String(file.type || '').toLowerCase();
    const name = String(file.name || '').toLowerCase();

    return type === 'image/jpeg' || type === 'image/png' || /\.(jpe?g|png)$/.test(name);
}

function addImages(fileList) {
    const next = [...gallery.value];
    let rejected = false;

    Array.from(fileList ?? []).forEach((file) => {
        if (!isPhoto(file)) {
            rejected = true;

            return;
        }

        const url = URL.createObjectURL(file);
        next.push({ key: url, saved: false, file, url });
    });

    gallery.value = next;

    if (rejected) {
        fieldErrors.value = { ...fieldErrors.value, images: [t('contents.imageFormat')] };
    }
}

function onPickImages(event) {
    addImages(event.target.files);
    event.target.value = '';
}

function onDropImages(event) {
    addImages(event.dataTransfer?.files);
}

function moveImage(from, to) {
    if (from === to || to < 0 || to >= gallery.value.length) {
        return;
    }

    const next = gallery.value.slice();
    const [item] = next.splice(from, 1);
    next.splice(to, 0, item);
    gallery.value = next;
}

function removeImage(index) {
    const [removed] = gallery.value.splice(index, 1);

    if (removed?.saved) {
        removedImageIds.value.push(removed.id);
    }

    if (removed?.file && removed?.url) {
        URL.revokeObjectURL(removed.url);
    }
}

function addLibraryImages(images) {
    const used = new Set(gallery.value.map((image) => image.libraryId).filter(Boolean));
    const next = [...gallery.value];

    images.forEach((image) => {
        if (used.has(image.id)) {
            return;
        }

        used.add(image.id);
        next.push({
            key: `lib-${image.id}-${next.length}`,
            saved: false,
            libraryId: image.id,
            url: image.url
        });
    });

    gallery.value = next;
}

function appendGallery(body, withSlots) {
    let fileIndex = 0;
    const useSlots = withSlots || gallery.value.some((image) => image.libraryId || image.saved);

    gallery.value.forEach((image) => {
        if (image.saved) {
            body.append('image_slots[]', `id:${image.id}`);

            return;
        }

        if (image.libraryId) {
            body.append('image_slots[]', `lib:${image.libraryId}`);

            return;
        }

        if (useSlots) {
            body.append('image_slots[]', `new:${fileIndex}`);
        }

        body.append('images[]', image.file);
        fileIndex += 1;
    });
}

function confirmRemove(index) {
    confirm.require({
        message: t('confirm.delete', { name: t('contents.image') }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: () => removeImage(index)
    });
}

function previewImage(image) {
    previewSrc.value = image.url;
    previewOpen.value = true;
}

async function searchTags(event) {
    const query = String(event.query ?? '').trim();

    if (query === '' || !meta.value?.customer_id) {
        tagSuggestions.value = [];

        return;
    }

    try {
        const payload = await apiGet('/api/keywords/suggest', {
            q: query,
            customer_id: meta.value.customer_id
        });
        const taken = new Set(tags.value.map((tag) => tag.id));
        tagSuggestions.value = (payload.data ?? []).filter((tag) => !taken.has(tag.id));
    } catch {
        tagSuggestions.value = [];
    }
}

function rememberTag(tag) {
    if (!tag?.id || tags.value.some((item) => item.id === tag.id)) {
        return;
    }

    tags.value = [...tags.value, tag];
}

async function addTag(tag, quiet = false) {
    if (!tag?.id || tags.value.some((item) => item.id === tag.id)) {
        return;
    }

    if (!editing.value) {
        rememberTag(tag);

        return;
    }

    const payload = await apiSend(`/api/contents/${route.params.id}/keywords`, 'POST', { keyword_id: tag.id });
    rememberTag(payload.data);

    if (!quiet) {
        toast.add({ severity: 'success', summary: t('tags.attached'), life: 2000 });
    }
}

async function createTag(name) {
    const label = name.trim();

    if (label === '') {
        return;
    }

    const match = tagSuggestions.value.find((item) => item.name.toLocaleLowerCase('tr') === label.toLocaleLowerCase('tr'));

    if (match) {
        await addTag(match);

        return;
    }

    if (editing.value) {
        const payload = await apiSend(`/api/contents/${route.params.id}/keywords`, 'POST', { name: label });
        rememberTag(payload.data);
        toast.add({
            severity: payload.data.approved ? 'success' : 'info',
            summary: payload.data.approved ? t('tags.attached') : t('tags.pendingSaved'),
            life: 2500
        });

        return;
    }

    const payload = await apiSend('/api/keywords', 'POST', {
        name: label,
        customer_id: meta.value?.customer_id
    });
    rememberTag(payload.data);

    if (!payload.data.approved) {
        toast.add({ severity: 'info', summary: t('tags.pendingSaved'), life: 2500 });
    }
}

async function onPickTag(event) {
    tagQuery.value = '';
    tagSuggestions.value = [];

    try {
        await addTag(event.value);
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

function onTagEnter() {
    window.setTimeout(async () => {
        const name = tagQuery.value.trim();

        if (name === '') {
            return;
        }

        tagQuery.value = '';
        tagSuggestions.value = [];

        try {
            await createTag(name);
        } catch (exception) {
            error.value = exception.message || t('errors.save');
        }
    }, 0);
}

function confirmDetach(tag) {
    confirm.require({
        message: t('confirm.delete', { name: tag.name }),
        header: t('confirm.header'),
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: t('actions.delete'),
        rejectLabel: t('actions.cancel'),
        accept: () => detachTag(tag)
    });
}

function openTagDialog() {
    tagName.value = '';
    tagFieldErrors.value = {};
    tagDialog.value = true;
}

async function saveNewTag() {
    tagFieldErrors.value = {};
    tagSaving.value = true;

    try {
        const payload = await apiSend('/api/keywords', 'POST', {
            name: tagName.value,
            customer_id: meta.value?.customer_id
        });
        await addTag(payload.data, true);
        tagDialog.value = false;
        tagName.value = '';
        const summary = !payload.created ? t('tags.exists') : t('tags.saved');
        toast.add({ severity: 'success', summary, life: 3000 });
    } catch (exception) {
        tagFieldErrors.value = exception instanceof ApiError ? exception.errors : {};
        error.value = exception.message || t('errors.save');
    } finally {
        tagSaving.value = false;
    }
}

async function detachTag(tag) {
    if (!editing.value) {
        tags.value = tags.value.filter((item) => item.id !== tag.id);

        return;
    }

    try {
        await apiSend(`/api/contents/${route.params.id}/keywords/${tag.id}`, 'DELETE');
        tags.value = tags.value.filter((item) => item.id !== tag.id);
        toast.add({ severity: 'success', summary: t('tags.detached'), life: 2000 });
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

async function save() {
    if (!meta.value || saving.value || (meta.value.single && !editing.value)) {
        return;
    }

    if (!editing.value && meta.value.has_lang && !lang.value) {
        fieldErrors.value = { lang: [t('contents.langRequired')] };
        error.value = t('contents.langRequired');
        tab.value = 'info';

        return;
    }

    const missingField = formFields.value.findIndex((field) => field.required && fieldText(values.value[field.id]) === '');

    if (missingField !== -1) {
        const field = formFields.value[missingField];
        const message = t('contents.fieldRequired', { name: field.name });
        fieldErrors.value = { [`items.${missingField}.content`]: [message] };
        error.value = message;
        tab.value = 'info';

        return;
    }

    saving.value = true;
    error.value = '';
    fieldErrors.value = {};

    const body = new FormData();
    body.append('title', title.value);

    if (meta.value.has_count) {
        body.append('count', String(position.value));
    }

    if (!editing.value) {
        body.append('content_type_id', String(route.params.contentTypeId));
    } else {
        body.append('_method', 'PUT');
        removedImageIds.value.forEach((id) => body.append('remove_images[]', String(id)));
    }

    if (meta.value.has_seo) {
        body.append('keywords', keywords.value);
        body.append('description', description.value);
    }

    if (!editing.value && meta.value.has_lang && lang.value) {
        body.append('lang', lang.value);
    }

    if (meta.value.has_link) {
        body.append('link', link.value);
    }

    if (meta.value.has_view_until && viewUntil.value) {
        body.append('view_until', viewUntil.value);
    }

    formFields.value.forEach((field, index) => {
        body.append(`items[${index}][field_id]`, field.id);
        body.append(`items[${index}][content]`, values.value[field.id] ?? '');
    });

    if (!editing.value && meta.value.has_keywords) {
        tags.value.forEach((tag) => body.append('tag_ids[]', String(tag.id)));
    }

    if (meta.value.has_images) {
        appendGallery(body, editing.value);
    }

    try {
        const path = editing.value ? `/api/contents/${route.params.id}` : '/api/contents';
        const response = await api(path, { method: 'POST', body });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const first = Object.values(data.errors ?? {}).flat()[0];
            throw new ApiError(first || data.message || t('errors.save'), data.errors ?? {});
        }

        const created = !editing.value;
        const next = afterCreate.value;
        toast.add({ severity: 'success', summary: t(created ? 'contents.saved' : 'contents.updated'), life: 3000 });

        if (next === 'list') {
            await router.push(listRoute.value);
        } else if (next === 'create') {
            if (route.name === 'contents.create') {
                await load();
            } else {
                await router.push({ name: 'contents.create', params: { contentTypeId: route.params.contentTypeId } });
            }
        } else if (created) {
            await router.replace({
                name: 'contents.edit',
                params: { contentTypeId: route.params.contentTypeId, id: data.data.id }
            });
        } else {
            await load();
        }
    } catch (exception) {
        fieldErrors.value = exception instanceof ApiError ? exception.errors : {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="card">
        <div class="mb-4 flex items-start justify-between gap-4">
            <div>
                <div class="font-semibold text-xl">{{ heading }}</div>
                <div v-if="identityPrefix || typeTitle" class="text-sm text-muted-color">
                    <span v-if="identityPrefix">{{ identityPrefix }}</span>
                    <template v-if="typeTitle">
                        <span v-if="identityPrefix"> > </span>
                        <router-link :to="listRoute" class="text-primary">{{ typeTitle }}</router-link>
                    </template>
                </div>
            </div>
            <div class="flex w-full max-w-xs shrink-0 flex-col items-end gap-2">
                <router-link :to="listRoute" class="text-sm text-primary">{{ t('contents.backToList') }}</router-link>
                <Select v-model="afterCreate" :options="afterCreateOptions" optionLabel="label" optionValue="value" class="w-full" />
            </div>
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading" class="text-muted-color">…</p>
        <p v-else-if="meta?.single && !editing" class="text-muted-color">{{ t('contents.singleLocked') }}</p>

        <form v-else-if="meta" class="flex flex-col gap-4" @submit.prevent="save">
            <p v-if="error" class="text-red-500">{{ error }}</p>
            <Tabs v-model:value="tab">
                <TabList>
                    <Tab value="info">{{ t('contents.info') }}</Tab>
                    <Tab value="images" :disabled="!meta.has_images">{{ t('contents.images') }}</Tab>
                    <Tab value="keywords" :disabled="!meta.has_keywords">{{ t('contents.keywords') }}</Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="info">
                        <div class="flex flex-col gap-4">
                            <div class="flex max-w-3xl flex-col gap-2">
                                <label for="content-title">{{ t('contents.title') }}</label>
                                <InputText id="content-title" v-model="title" required />
                                <small v-if="fieldErrors.title" class="text-red-500">{{ fieldErrors.title[0] }}</small>
                            </div>

                            <div v-for="(field, index) in formFields" :key="field.id" class="flex flex-col gap-2" :class="field.type === 'text' ? 'content-text-field w-full' : 'max-w-3xl'">
                                <label :for="`content-field-${field.id}`">{{ field.name }}<span v-if="field.required" class="text-red-500"> *</span></label>
                                <Editor v-if="field.type === 'text'" :id="`content-field-${field.id}`" v-model="values[field.id]" class="w-full" editorStyle="height: 200px" />
                                <InputText v-else-if="field.type === 'input'" :id="`content-field-${field.id}`" v-model="values[field.id]" :required="field.required" />
                                <template v-else-if="field.type === 'video'">
                                    <InputText :id="`content-field-${field.id}`" v-model="values[field.id]" :placeholder="t('contents.youtubeId')" :required="field.required" @change="checkVideo(field)" />
                                    <small v-if="videoErrors[field.id]" class="text-red-500">{{ videoErrors[field.id] }}</small>
                                    <iframe v-if="videoEmbeds[field.id]" :src="videoEmbeds[field.id]" class="aspect-video w-full max-w-md rounded-border" title="YouTube" allowfullscreen />
                                </template>
                                <small v-if="fieldErrors[`items.${index}.content`]" class="text-red-500">{{ fieldErrors[`items.${index}.content`][0] }}</small>
                            </div>

                            <div v-if="meta.has_seo" class="flex max-w-3xl flex-col gap-4">
                                <div class="flex flex-col gap-2">
                                    <label for="content-keywords">{{ t('contents.keywordsField') }}</label>
                                <InputText id="content-keywords" v-model="keywords" />
                                <small class="text-muted-color">{{ t('contents.keywordsHint') }}</small>
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="content-description">{{ t('contents.description') }}</label>
                                <Textarea id="content-description" v-model="description" rows="4" autoResize maxlength="255" />
                                <small class="text-muted-color">{{ t('contents.descriptionHint') }}</small>
                                <small v-if="fieldErrors.description" class="text-red-500">{{ fieldErrors.description[0] }}</small>
                            </div>
                            </div>

                            <div v-if="meta.has_lang" class="flex max-w-3xl flex-col gap-2">
                                <label for="content-lang">{{ t('contents.language') }}</label>
                                <Select id="content-lang" v-model="lang" :options="languageOptions" optionLabel="label" optionValue="value" class="w-full md:w-56" :disabled="editing" />
                                <small v-if="fieldErrors.lang" class="text-red-500">{{ fieldErrors.lang[0] }}</small>
                            </div>

                            <div v-if="meta.has_link" class="flex max-w-3xl flex-col gap-2">
                                <label for="content-link">{{ t('contents.link') }}</label>
                                <InputText id="content-link" v-model="link" type="url" />
                                <small v-if="fieldErrors.link" class="text-red-500">{{ fieldErrors.link[0] }}</small>
                            </div>

                            <div v-if="meta.has_view_until" class="flex max-w-3xl flex-col gap-2">
                                <label for="content-until">{{ t('contents.viewUntil') }}</label>
                                <input id="content-until" v-model="viewUntil" type="date" :min="dateMin" class="p-inputtext w-full md:w-56" />
                                <small class="text-muted-color">{{ t('contents.viewUntilHint') }}</small>
                                <small v-if="fieldErrors.view_until" class="text-red-500">{{ fieldErrors.view_until[0] }}</small>
                            </div>

                            <div v-if="meta.has_count" class="flex max-w-3xl flex-col gap-2">
                                <label for="content-order">{{ t('contents.order') }}</label>
                                <Select id="content-order" v-model="position" :options="positions" class="w-full md:w-40" />
                                <small v-if="fieldErrors.count" class="text-red-500">{{ fieldErrors.count[0] }}</small>
                            </div>
                        </div>
                    </TabPanel>
                    <TabPanel value="images">
                        <div
                            class="rounded-border border border-dashed border-surface p-8 text-center"
                            @dragover.prevent
                            @drop.prevent="onDropImages"
                        >
                            <p class="mb-3 text-muted-color">{{ t('contents.dropImages') }}</p>
                            <input id="content-images" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple class="hidden" @change="onPickImages" />
                            <label for="content-images" class="p-button">{{ t('contents.selectImages') }}</label>
                            <div class="mt-3">
                                <Button type="button" :label="t('menu.mediaLibrary')" icon="pi pi-images" severity="secondary" :disabled="!websiteId" @click="libraryOpen = true" />
                            </div>
                        </div>
                        <div v-if="gallery.length" class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div
                                v-for="(image, index) in gallery"
                                :key="image.key"
                                class="relative rounded-border border border-surface p-2 text-center"
                            >
                                <Tag v-if="index === 0" :value="t('contents.primary')" severity="success" class="absolute top-2 right-2 z-10" />
                                <button type="button" class="block w-full cursor-pointer" :aria-label="t('contents.previewImage')" @click="previewImage(image)">
                                    <img :src="image.url" alt="" class="mx-auto max-h-40 w-full object-contain" />
                                </button>
                                <Select :modelValue="index + 1" :options="imageOrders" class="mt-2 w-full" :aria-label="t('contents.order')" @update:modelValue="(value) => moveImage(index, Number(value) - 1)" />
                                <Button type="button" class="mt-2" icon="pi pi-trash" rounded text severity="danger" :aria-label="t('actions.delete')" @click="confirmRemove(index)" />
                            </div>
                        </div>
                        <small v-if="fieldErrors.images" class="mt-2 block text-red-500">{{ fieldErrors.images[0] }}</small>
                    </TabPanel>
                    <TabPanel value="keywords">
                        <div class="flex w-full flex-col gap-3">
                            <label for="content-tags">{{ t('tags.name') }}</label>
                            <div class="flex w-full items-center gap-3">
                                <div class="tag-field min-w-0 flex-1">
                                <AutoComplete
                                    inputId="content-tags"
                                    v-model="tagQuery"
                                    :suggestions="tagSuggestions"
                                    optionLabel="name"
                                    :placeholder="t('tags.type')"
                                    fluid
                                    class="w-full"
                                    @complete="searchTags"
                                    @item-select="onPickTag"
                                    @keydown.enter.stop.prevent="onTagEnter"
                                >
                                    <template #option="{ option }">
                                        <span>{{ option.name }}</span>
                                        <span v-if="staff && !option.approved" class="ml-2 text-sm text-muted-color">{{ t('tags.waiting') }}</span>
                                    </template>
                                </AutoComplete>
                                </div>
                                <Button v-if="staff" type="button" class="shrink-0" :label="t('tags.add')" icon="pi pi-plus" @click="openTagDialog" />
                            </div>
                            <small class="text-muted-color">{{ t('tags.hint') }}</small>
                            <div v-if="tags.length" class="flex flex-wrap gap-2">
                                <div v-for="tag in tags" :key="tag.id" class="flex items-center gap-1 rounded-border border border-surface px-2 py-1">
                                    <span>{{ tag.name }}</span>
                                    <Tag v-if="!tag.approved" :value="t('tags.waiting')" severity="warn" />
                                    <Button type="button" icon="pi pi-times" text rounded severity="danger" :aria-label="t('tags.remove')" @click="confirmDetach(tag)" />
                                </div>
                            </div>
                        </div>
                        <Dialog v-model:visible="tagDialog" modal :header="t('tags.create')" class="w-full md:w-[28rem]">
                            <form class="flex flex-col gap-4" @submit.prevent="saveNewTag">
                                <div class="flex flex-col gap-2">
                                    <label for="content-tag-name">{{ t('tags.name') }}</label>
                                    <InputText id="content-tag-name" v-model="tagName" required autofocus />
                                    <small v-if="tagFieldErrors.name" class="text-red-500">{{ tagFieldErrors.name[0] }}</small>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <Button type="button" :label="t('actions.cancel')" severity="secondary" text @click="tagDialog = false" />
                                    <Button type="submit" :label="t('actions.save')" :loading="tagSaving" />
                                </div>
                            </form>
                        </Dialog>
                    </TabPanel>
                </TabPanels>
            </Tabs>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="t('actions.cancel')" severity="secondary" text @click="router.push({ name: 'contents.index', params: { contentTypeId: route.params.contentTypeId } })" />
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
        <ImagePreviewDialog v-model:visible="previewOpen" :src="previewSrc" :alt="t('contents.image')" />
        <MediaLibraryPicker v-model:visible="libraryOpen" :website-id="websiteId" @select="addLibraryImages" />
    </div>
</template>

<style scoped>
.content-text-field :deep(.p-editor) {
    width: 100%;
}

.tag-field :deep(.p-autocomplete),
.tag-field :deep(.p-autocomplete-input) {
    width: 100%;
}

input[type='date'] {
    color-scheme: light;
}

:global(.app-dark) input[type='date'] {
    color-scheme: dark;
}
</style>
