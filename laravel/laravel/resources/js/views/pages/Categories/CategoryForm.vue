<script setup>
import { isStaff, useAuth } from '@/auth';
import ImagePreviewDialog from '@/components/ImagePreviewDialog.vue';
import MediaLibraryPicker from '@/components/MediaLibraryPicker.vue';
import { api, apiGet, apiSend, ApiError } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';

const props = defineProps({
    id: { type: [String, Number], default: null }
});

const route = useRoute();
const router = useRouter();
const { user } = useAuth();
const { t, locale } = useI18n();
const toast = useToast();
const confirm = useConfirm();
const staff = computed(() => isStaff(user.value));

const record = ref(null);
const loading = ref(true);
const missing = ref(false);
const saving = ref(false);
const error = ref('');
const fieldErrors = ref({});
const types = ref([]);
const tree = ref([]);
const parentChain = ref([]);
const form = ref(emptyForm());
const afterSave = ref(props.id == null || props.id === '' ? 'create' : 'list');
const tab = ref('info');
const gallery = ref([]);
const removedImageIds = ref([]);
const previewOpen = ref(false);
const previewSrc = ref('');
const libraryOpen = ref(false);
const tags = ref([]);
const tagQuery = ref('');
const tagSuggestions = ref([]);
const tagDialog = ref(false);
const tagName = ref('');
const tagSaving = ref(false);
const tagFieldErrors = ref({});

const creating = computed(() => props.id == null || props.id === '');
const selectedType = computed(() => types.value.find((type) => type.id === form.value.category_type_id) ?? null);
const languages = computed(() => selectedType.value?.languages ?? []);
const typeLocked = computed(() => !selectedType.value?.active);
const customerId = computed(() => selectedType.value?.customer?.id ?? null);
const websiteId = computed(() => selectedType.value?.website?.id ?? null);
const imageOrders = computed(() => gallery.value.map((_, index) => index + 1));
const linked = computed(() => (record.value?.children_count ?? 0) > 0 || (record.value?.product_count ?? 0) > 0);
const afterSaveOptions = computed(() => [
    { value: 'create', label: t('categories.addAnother') },
    { value: 'list', label: t('categories.backToList') },
    { value: 'edit', label: t('categories.stayOnUpdate') }
]);

const typeOptions = computed(() =>
    types.value.map((type) => ({
        ...type,
        label: type.website?.domain ? `${type.name} — ${type.website.domain}` : type.name
    }))
);

const parentLevels = computed(() => {
    const blocked = excludedIds();
    const levels = [
        {
            depth: 0,
            options: [
                { id: 0, label: t('categories.noParent') },
                ...tree.value
                    .filter((row) => Number(row.parent_id) === 0 && !blocked.has(row.id))
                    .map((row) => ({ id: row.id, label: labelOf(row) }))
            ]
        }
    ];

    for (let depth = 0; depth < parentChain.value.length; depth += 1) {
        const chosen = Number(parentChain.value[depth]);

        if (!chosen) {
            break;
        }

        const options = tree.value
            .filter((row) => Number(row.parent_id) === chosen && !blocked.has(row.id))
            .map((row) => ({ id: row.id, label: labelOf(row) }));

        if (options.length === 0) {
            break;
        }

        levels.push({ depth: depth + 1, options });
    }

    return levels;
});

const parentChosen = computed(() => form.value.parent_id !== null && form.value.parent_id !== '');
const orderLocked = computed(() => creating.value && !parentChosen.value);

const orderMax = computed(() => {
    if (!parentChosen.value) {
        return 0;
    }

    const parentId = Number(form.value.parent_id) || 0;
    const underParent = tree.value.filter((row) => Number(row.parent_id) === parentId);
    const includesSelf = underParent.some((row) => row.id === record.value?.id);

    return includesSelf ? Math.max(underParent.length, 1) : underParent.length + 1;
});

const orderOptions = computed(() => {
    const max = orderMax.value;

    return Array.from({ length: max }, (_, index) => {
        const value = max - index;

        return { value, label: String(value) };
    });
});

const heading = computed(() => {
    if (creating.value || !record.value) {
        return t('categories.create');
    }

    return labelOf(record.value) || t('categories.edit');
});

const linkedHint = computed(() => {
    if ((record.value?.children_count ?? 0) > 0) {
        return t('categories.linkedChildren');
    }

    if ((record.value?.product_count ?? 0) > 0) {
        return t('categories.linkedRecords', { count: record.value.product_count });
    }

    return undefined;
});

function emptyForm() {
    return {
        category_type_id: null,
        name: { tr: '', en: '' },
        active: true,
        description: '',
        count: null,
        parent_id: null
    };
}

function labelOf(row) {
    const name = row?.name ?? {};

    return name[locale.value] || name.tr || name.en || '';
}

function excludedIds() {
    if (!record.value?.id) {
        return new Set();
    }

    const blocked = new Set([record.value.id]);
    let grew = true;

    while (grew) {
        grew = false;

        for (const row of tree.value) {
            if (blocked.has(row.parent_id) && !blocked.has(row.id)) {
                blocked.add(row.id);
                grew = true;
            }
        }
    }

    return blocked;
}

function releaseGallery() {
    gallery.value.forEach((image) => {
        if (!image.saved && image.file && image.url) {
            URL.revokeObjectURL(image.url);
        }
    });
}

function fill(data) {
    releaseGallery();
    record.value = data;
    gallery.value = (data.images ?? []).map((image) => ({
        key: `saved-${image.id}`,
        id: image.id,
        saved: true,
        url: image.url
    }));
    removedImageIds.value = [];
    tags.value = data.tags ?? [];
    form.value = {
        category_type_id: data.category_type?.id ?? data.category_type_id ?? null,
        name: { tr: data.name?.tr ?? '', en: data.name?.en ?? '' },
        active: Boolean(data.active),
        description: data.description ?? '',
        count: data.count ?? 1,
        parent_id: data.parent_id > 0 ? data.parent_id : 0
    };
}

async function loadTypes() {
    const payload = await apiGet('/api/categories/types');
    types.value = payload.data;
}

function syncParentChain() {
    const parentId = form.value.parent_id;

    if (parentId === null || parentId === '') {
        parentChain.value = [];

        return;
    }

    if (Number(parentId) === 0) {
        parentChain.value = [0];

        return;
    }

    const chain = [];
    let current = Number(parentId);
    const seen = new Set();

    while (current > 0 && !seen.has(current)) {
        seen.add(current);
        const node = tree.value.find((row) => row.id === current);
        chain.unshift(current);
        current = node ? Number(node.parent_id) : 0;
    }

    parentChain.value = chain;
}

async function loadTypeContext() {
    tree.value = [];
    const type = selectedType.value;

    if (!type) {
        parentChain.value = [];

        return;
    }

    const treePayload = await apiGet('/api/categories/tree', { category_type_id: type.id });
    tree.value = treePayload.data ?? [];
    syncParentChain();
}

async function loadRecord() {
    if (creating.value) {
        record.value = null;
        missing.value = false;
        form.value = emptyForm();
        releaseGallery();
        gallery.value = [];
        removedImageIds.value = [];
        tags.value = [];
        parentChain.value = [];
        tree.value = [];
        const typeId = Number(route.query.category_type_id);
        const parentId = Number(route.query.parent_id);

        if (typeId) {
            form.value.category_type_id = typeId;
            form.value.active = selectedType.value?.active !== false;
            await loadTypeContext();
        }

        if (route.query.parent_id !== undefined && route.query.parent_id !== '') {
            form.value.parent_id = Number(route.query.parent_id) || 0;
            syncParentChain();
            form.value.count = orderMax.value || 1;
        }

        loading.value = false;

        return;
    }

    loading.value = true;
    missing.value = false;
    error.value = '';

    try {
        const payload = await apiGet(`/api/categories/${props.id}`);
        fill(payload.data);
        await loadTypeContext();
    } catch {
        record.value = null;
        missing.value = true;
    } finally {
        loading.value = false;
    }
}

function onParentChange() {
    const parentId = Number(form.value.parent_id) || 0;
    const sameParent = !creating.value && Number(record.value?.parent_id ?? 0) === parentId;

    form.value.count = sameParent ? (record.value?.count ?? orderMax.value) : orderMax.value || 1;
}

function setParentLevel(depth, value) {
    const next = parentChain.value.slice(0, depth);

    if (value !== null && value !== undefined && value !== '') {
        next.push(Number(value));
    }

    parentChain.value = next;
    form.value.parent_id = next.length ? next[next.length - 1] : null;

    if (form.value.parent_id === null) {
        form.value.count = null;

        return;
    }

    onParentChange();
}

async function onTypeChange() {
    form.value.parent_id = null;
    form.value.count = null;
    parentChain.value = [];

    if (creating.value) {
        tags.value = [];
    }

    if (selectedType.value && !selectedType.value.active) {
        form.value.active = false;
    }

    await loadTypeContext();
}

function requestBody() {
    const body = new FormData();

    body.append('category_type_id', String(form.value.category_type_id));

    for (const code of languages.value) {
        body.append(`name[${code}]`, form.value.name[code] ?? '');
    }

    body.append('active', !typeLocked.value && form.value.active ? '1' : '0');
    body.append('description', form.value.description ?? '');
    body.append('count', String(Number(form.value.count) || 1));
    body.append('parent_id', String(form.value.parent_id || 0));

    if (!creating.value) {
        removedImageIds.value.forEach((id) => body.append('remove_images[]', String(id)));
    } else {
        tags.value.forEach((tag) => body.append('tag_ids[]', String(tag.id)));
    }

    let fileIndex = 0;
    const useSlots = !creating.value || gallery.value.some((image) => image.libraryId || image.saved);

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

    return body;
}

async function save() {
    fieldErrors.value = {};
    error.value = '';

    if (!form.value.category_type_id) {
        fieldErrors.value = { category_type_id: [t('categories.typeRequired')] };

        return;
    }

    if (form.value.parent_id === null || form.value.parent_id === '') {
        fieldErrors.value = { parent_id: [t('categories.parentRequired')] };

        return;
    }

    saving.value = true;

    try {
        const path = creating.value ? '/api/categories' : `/api/categories/${props.id}`;
        const response = await api(path, { method: 'POST', body: requestBody() });
        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            const first = Object.values(payload.errors ?? {}).flat()[0];
            throw new ApiError(first || payload.message || t('errors.save'), payload.errors ?? {});
        }

        const wasCreating = creating.value;
        const next = afterSave.value;
        toast.add({ severity: 'success', summary: t('categories.saved'), life: 3000 });

        if (next === 'list') {
            await router.push({ name: 'categories.index' });

            return;
        }

        if (next === 'create') {
            if (wasCreating) {
                resetForAnother();
                await loadTypeContext();
                form.value.count = orderMax.value || 1;
            } else {
                await router.push({
                    name: 'categories.create',
                    query: {
                        category_type_id: form.value.category_type_id || undefined,
                        parent_id: form.value.parent_id === null ? undefined : form.value.parent_id
                    }
                });
            }

            return;
        }

        fill(payload.data);
        await loadTypeContext();

        if (wasCreating) {
            await router.replace({ name: 'categories.edit', params: { id: payload.data.id } });
        }
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function resetForAnother() {
    const typeId = form.value.category_type_id;
    const parentId = form.value.parent_id;
    record.value = null;
    releaseGallery();
    gallery.value = [];
    removedImageIds.value = [];
    tags.value = [];
    fieldErrors.value = {};
    error.value = '';
    form.value = {
        ...emptyForm(),
        category_type_id: typeId,
        parent_id: parentId,
        count: null,
        active: selectedType.value?.active !== false
    };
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
                await apiSend(`/api/categories/${props.id}`, 'DELETE');
                toast.add({ severity: 'success', summary: t('categories.deleted'), life: 3000 });
                await router.push({ name: 'categories.index' });
            } catch (exception) {
                error.value = exception.message || t('errors.save');
            }
        }
    });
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
        tab.value = 'images';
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

    if (query === '' || !customerId.value) {
        tagSuggestions.value = [];

        return;
    }

    try {
        const payload = await apiGet('/api/keywords/suggest', {
            q: query,
            customer_id: customerId.value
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

    if (creating.value) {
        rememberTag(tag);

        return;
    }

    const payload = await apiSend(`/api/categories/${props.id}/keywords`, 'POST', { keyword_id: tag.id });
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

    if (!creating.value) {
        const payload = await apiSend(`/api/categories/${props.id}/keywords`, 'POST', { name: label });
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
        customer_id: customerId.value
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
            customer_id: customerId.value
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
    if (creating.value) {
        tags.value = tags.value.filter((item) => item.id !== tag.id);

        return;
    }

    try {
        await apiSend(`/api/categories/${props.id}/keywords/${tag.id}`, 'DELETE');
        tags.value = tags.value.filter((item) => item.id !== tag.id);
        toast.add({ severity: 'success', summary: t('tags.detached'), life: 2000 });
    } catch (exception) {
        error.value = exception.message || t('errors.save');
    }
}

onBeforeUnmount(releaseGallery);

watch(
    () => props.id,
    (id) => {
        afterSave.value = id == null || id === '' ? 'create' : 'list';

        if (!creating.value && String(record.value?.id ?? '') === String(id)) {
            return;
        }

        loadRecord();
    }
);

onMounted(async () => {
    try {
        await loadTypes();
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
                <router-link :to="{ name: 'categories.index' }">
                    <Button icon="pi pi-arrow-left" text rounded as="span" :aria-label="t('actions.back')" />
                </router-link>
                <div>
                    <div class="font-semibold text-xl">{{ heading }}</div>
                    <div v-if="record?.slug" class="text-sm text-muted-color">
                        <span v-for="code in languages" :key="code" class="mr-3">{{ code }}: {{ record.slug[code] }}</span>
                    </div>
                </div>
            </div>
            <div class="flex w-full max-w-xs shrink-0 flex-col items-stretch gap-2">
                <router-link :to="{ name: 'categories.index' }" class="text-right text-sm text-primary">{{ t('categories.backToList') }}</router-link>
                <Select v-model="afterSave" :options="afterSaveOptions" optionLabel="label" optionValue="value" class="w-full" />
                <span v-if="staff && !creating && record" class="self-end" :title="linkedHint">
                    <Button :label="t('actions.delete')" icon="pi pi-trash" severity="danger" outlined :disabled="linked" @click="confirmDelete" />
                </span>
            </div>
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading && !record && !creating" class="text-muted-color">…</p>
        <form v-else class="flex flex-col gap-4" @submit.prevent="save">
            <p v-if="error" class="text-red-500">{{ error }}</p>
            <Tabs v-model:value="tab">
                <TabList>
                    <Tab value="info">{{ t('contents.info') }}</Tab>
                    <Tab value="images">{{ t('contents.images') }}</Tab>
                    <Tab value="keywords">{{ t('contents.keywords') }}</Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="info">
                        <div class="flex max-w-3xl flex-col gap-4">
                            <div class="flex flex-col gap-2">
                                <label for="category-type">{{ t('categories.type') }}</label>
                                <Select id="category-type" v-model="form.category_type_id" :options="typeOptions" optionLabel="label" optionValue="id" filter :placeholder="t('categories.pickType')" @change="onTypeChange" />
                                <small v-if="fieldErrors.category_type_id" class="text-red-500">{{ fieldErrors.category_type_id[0] }}</small>
                                <small v-if="selectedType && !selectedType.active" class="text-muted-color">{{ t('categories.typeInactive') }}</small>
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="category-parent">{{ t('categories.parent') }}</label>
                                <Select
                                    v-for="level in parentLevels"
                                    :id="level.depth === 0 ? 'category-parent' : undefined"
                                    :key="level.depth"
                                    :modelValue="parentChain[level.depth] ?? null"
                                    :options="level.options"
                                    optionLabel="label"
                                    optionValue="id"
                                    filter
                                    :showClear="level.depth > 0"
                                    :disabled="!selectedType"
                                    :placeholder="level.depth === 0 ? t('categories.pickParent') : t('categories.deeperParent')"
                                    @update:modelValue="(value) => setParentLevel(level.depth, value)"
                                />
                                <small v-if="fieldErrors.parent_id" class="text-red-500">{{ fieldErrors.parent_id[0] }}</small>
                            </div>
                            <template v-if="languages.length">
                                <div>
                                    <div class="font-medium">{{ t('categories.names') }}</div>
                                    <p class="text-sm text-muted-color">{{ t('categories.slugHint') }}</p>
                                </div>
                                <div v-for="code in languages" :key="code" class="flex flex-col gap-2">
                                    <label :for="`category-name-${code}`">{{ t('categories.nameLang', { lang: code.toUpperCase() }) }}</label>
                                    <InputText :id="`category-name-${code}`" v-model="form.name[code]" required maxlength="255" />
                                    <small v-if="fieldErrors[`name.${code}`]" class="text-red-500">{{ fieldErrors[`name.${code}`][0] }}</small>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <label for="category-active" class="font-medium">{{ t('categories.active') }}</label>
                                    <ToggleSwitch v-model="form.active" inputId="category-active" :disabled="typeLocked" />
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label for="category-description">{{ t('categories.description') }}</label>
                                    <Textarea id="category-description" v-model="form.description" rows="3" autoResize />
                                    <small v-if="fieldErrors.description" class="text-red-500">{{ fieldErrors.description[0] }}</small>
                                </div>
                            </template>
                            <div class="flex flex-col gap-2">
                                <label for="category-count">{{ t('categories.count') }}</label>
                                <Select id="category-count" v-model="form.count" :options="orderOptions" optionLabel="label" optionValue="value" :disabled="orderLocked || !selectedType" :placeholder="t('categories.pickParent')" />
                                <small class="text-muted-color">{{ t('categories.countHint') }}</small>
                                <small v-if="fieldErrors.count" class="text-red-500">{{ fieldErrors.count[0] }}</small>
                            </div>
                            <p v-if="record && !creating" class="text-sm text-muted-color">{{ t('categories.productCount') }}: {{ record.product_count }}</p>
                        </div>
                    </TabPanel>
                    <TabPanel value="images">
                        <div class="rounded-border border border-dashed border-surface p-8 text-center" @dragover.prevent @drop.prevent="onDropImages">
                            <p class="mb-3 text-muted-color">{{ t('contents.dropImages') }}</p>
                            <input id="category-images" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple class="hidden" @change="onPickImages" />
                            <label for="category-images" class="p-button">{{ t('contents.selectImages') }}</label>
                            <div class="mt-3">
                                <Button type="button" :label="t('menu.mediaLibrary')" icon="pi pi-images" severity="secondary" :disabled="!websiteId" @click="libraryOpen = true" />
                            </div>
                        </div>
                        <div v-if="gallery.length" class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div v-for="(image, index) in gallery" :key="image.key" class="relative rounded-border border border-surface p-2 text-center">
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
                            <label for="category-tags">{{ t('tags.name') }}</label>
                            <div class="flex w-full items-center gap-3">
                                <div class="tag-field min-w-0 flex-1">
                                    <AutoComplete
                                        inputId="category-tags"
                                        v-model="tagQuery"
                                        :suggestions="tagSuggestions"
                                        optionLabel="name"
                                        :placeholder="t('tags.type')"
                                        :disabled="!customerId"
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
                                <Button v-if="staff" type="button" class="shrink-0" :label="t('tags.add')" icon="pi pi-plus" :disabled="!customerId" @click="openTagDialog" />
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
                                    <label for="category-tag-name">{{ t('tags.name') }}</label>
                                    <InputText id="category-tag-name" v-model="tagName" required autofocus />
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
            <div>
                <Button type="submit" :label="t('actions.save')" icon="pi pi-check" :loading="saving" :disabled="!selectedType" />
            </div>
        </form>
        <ImagePreviewDialog v-model:visible="previewOpen" :src="previewSrc" :alt="t('contents.image')" />
        <MediaLibraryPicker v-model:visible="libraryOpen" :website-id="websiteId" @select="addLibraryImages" />
    </div>
</template>

<style scoped>
.tag-field :deep(.p-autocomplete),
.tag-field :deep(.p-autocomplete-input) {
    width: 100%;
}
</style>
