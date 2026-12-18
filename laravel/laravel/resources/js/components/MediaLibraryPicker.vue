<script setup>
import { apiGet } from '@/http';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const visible = defineModel('visible', { type: Boolean, default: false });

const props = defineProps({
    websiteId: { type: [Number, String], default: null }
});

const emit = defineEmits(['select']);

const { t } = useI18n();
const rows = ref([]);
const total = ref(0);
const loading = ref(false);
const error = ref('');
const page = ref(1);
const perPage = 24;
const selected = ref({});
const first = computed(() => (page.value - 1) * perPage);
const selectedRows = computed(() => rows.value.filter((row) => selected.value[row.id]));
const canAdd = computed(() => selectedRows.value.length > 0);

async function load() {
    if (!props.websiteId) {
        rows.value = [];
        total.value = 0;

        return;
    }

    loading.value = true;
    error.value = '';

    try {
        const payload = await apiGet('/api/media-library', {
            website_id: props.websiteId,
            page: page.value,
            per_page: perPage
        });
        rows.value = payload.data;
        total.value = payload.meta.total;
    } catch {
        error.value = t('errors.load');
    } finally {
        loading.value = false;
    }
}

function toggle(row) {
    selected.value = { ...selected.value, [row.id]: !selected.value[row.id] };
}

function onPage(event) {
    page.value = event.page + 1;

    return load();
}

function confirm() {
    if (!canAdd.value) {
        return;
    }

    emit('select', selectedRows.value);
    visible.value = false;
}

watch(visible, (open) => {
    if (!open) {
        return;
    }

    selected.value = {};
    page.value = 1;
    load();
});
</script>

<template>
    <Dialog v-model:visible="visible" modal :header="t('menu.mediaLibrary')" class="w-full md:w-[48rem]">
        <p v-if="error" class="mb-3 text-red-500">{{ error }}</p>
        <div v-if="loading && rows.length === 0" class="py-8 text-center text-muted-color">{{ t('mediaLibrary.loading') }}</div>
        <div v-else-if="rows.length === 0" class="rounded-border border border-dashed border-surface p-8 text-center text-muted-color">
            {{ t('mediaLibrary.empty') }}
        </div>
        <div v-else class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <button
                v-for="row in rows"
                :key="row.id"
                type="button"
                class="rounded-border border p-2 text-left transition-colors"
                :class="selected[row.id] ? 'border-primary' : 'border-surface'"
                @click="toggle(row)"
            >
                <img :src="row.thumb_url" :alt="row.filename" class="mx-auto h-28 w-full object-contain" />
                <div class="mt-2 truncate text-xs" :title="row.filename">{{ row.filename }}</div>
            </button>
        </div>
        <Paginator
            v-if="total > perPage"
            class="mt-3"
            :rows="perPage"
            :totalRecords="total"
            :first="first"
            @page="onPage"
        />
        <template #footer>
            <Button type="button" :label="t('actions.cancel')" severity="secondary" text @click="visible = false" />
            <Button type="button" :label="t('mediaLibrary.addSelected')" :disabled="!canAdd" @click="confirm" />
        </template>
    </Dialog>
</template>
