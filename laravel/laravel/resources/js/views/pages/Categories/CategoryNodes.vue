<script setup>
import { isStaff, isSuperAdmin, useAuth } from '@/auth';
import { apiGet, apiSend } from '@/http';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CategoryNodes from './CategoryNodes.vue';

const props = defineProps({
    parentId: { type: Number, required: true },
    filters: { type: Object, required: true },
    depth: { type: Number, default: 0 }
});

const emit = defineEmits(['count']);

const { user } = useAuth();
const { t, locale } = useI18n();
const toast = useToast();
const confirm = useConfirm();
const staff = computed(() => isStaff(user.value));
const superAdmin = computed(() => isSuperAdmin(user.value));

const rows = ref([]);
const loading = ref(true);
const error = ref('');
const open = ref({});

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

async function loadChildren() {
    loading.value = true;
    error.value = '';
    const collected = [];
    let page = 1;
    let last = 1;

    try {
        do {
            const payload = await apiGet('/api/categories', {
                ...props.filters,
                parent_id: props.parentId,
                page,
                per_page: 100
            });
            collected.push(...(payload.data ?? []));
            last = payload.meta?.last_page ?? 1;
            page += 1;
        } while (page <= last && page <= 20);

        rows.value = collected;
        emit('count', collected.length);
    } catch {
        error.value = t('errors.load');
    } finally {
        loading.value = false;
    }
}

function toggle(row) {
    open.value = open.value[row.id] ? {} : { [row.id]: true };
}

function onChildCount(row, count) {
    row.children_count = count;

    if (count === 0) {
        open.value = { ...open.value, [row.id]: false };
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
                await loadChildren();
            } catch (exception) {
                error.value = exception.message || t('errors.save');
            }
        }
    });
}

onMounted(loadChildren);
</script>

<template>
    <div class="border-l-2 border-surface-200 py-2 pl-4" :style="{ marginLeft: `${depth * 0.75}rem` }">
        <p v-if="loading" class="text-sm text-muted-color">…</p>
        <p v-else-if="error" class="text-sm text-red-500">{{ error }}</p>
        <p v-else-if="rows.length === 0" class="text-sm text-muted-color">{{ t('categories.empty') }}</p>
        <div v-else class="flex flex-col">
            <div v-for="row in rows" :key="row.id" class="border-b border-surface-100 py-2 last:border-b-0">
                <div class="flex flex-wrap items-center gap-3">
                    <Button
                        v-if="row.children_count > 0"
                        :icon="open[row.id] ? 'pi pi-chevron-down' : 'pi pi-chevron-right'"
                        text
                        rounded
                        :aria-expanded="Boolean(open[row.id])"
                        :aria-label="t(open[row.id] ? 'categories.collapse' : 'categories.expand')"
                        @click="toggle(row)"
                    />
                    <span v-else class="inline-block w-10" />
                    <div class="min-w-40 flex-1">
                        <router-link :to="{ name: 'categories.edit', params: { id: row.id } }" class="font-medium hover:underline">{{ labelOf(row) }}</router-link>
                        <div class="text-sm text-muted-color">{{ slugOf(row) }}</div>
                    </div>
                    <span class="text-sm text-muted-color">{{ row.category_type?.name }}</span>
                    <span v-if="superAdmin" class="text-sm">{{ row.category_type?.customer?.name }}</span>
                    <span class="text-sm">{{ row.category_type?.website?.domain }}</span>
                    <span class="w-12 text-sm">{{ row.count }}</span>
                    <Tag :value="t(row.active ? 'status.active' : 'categories.inactive')" :severity="row.active ? 'success' : 'danger'" />
                    <span class="w-12 text-sm">{{ row.product_count }}</span>
                    <span class="inline-flex">
                        <router-link :to="{ name: 'categories.edit', params: { id: row.id } }">
                            <Button icon="pi pi-pencil" text rounded as="span" />
                        </router-link>
                        <span v-if="staff" :title="linkedTitle(row)">
                            <Button icon="pi pi-trash" text rounded severity="danger" :disabled="row.children_count > 0 || row.product_count > 0" :aria-label="t('actions.delete')" @click="confirmDelete(row)" />
                        </span>
                    </span>
                </div>
                <CategoryNodes v-if="open[row.id]" :parent-id="row.id" :filters="filters" :depth="depth + 1" @count="(count) => onChildCount(row, count)" />
            </div>
        </div>
    </div>
</template>
