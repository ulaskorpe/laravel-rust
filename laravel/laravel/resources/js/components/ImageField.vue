<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

defineProps({
    inputId: { type: String, required: true },
    existingUrl: { type: String, default: '' },
    accept: { type: String, default: 'image/jpeg,image/png,image/webp,image/gif' }
});

const model = defineModel({ default: null });

const { t } = useI18n();
const input = ref(null);
const previewUrl = ref('');
const shown = computed(() => previewUrl.value || '');

watch(model, (file) => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = '';
    }

    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
});

function onChange(event) {
    model.value = event.target.files?.[0] ?? null;
}

onBeforeUnmount(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});
</script>

<template>
    <div class="flex flex-col gap-2">
        <div class="flex w-full items-center gap-3 rounded-md border border-surface-300 bg-surface-0 px-2 py-2 dark:border-surface-600 dark:bg-surface-900">
            <Button type="button" :label="t('websites.chooseFile')" icon="pi pi-upload" severity="secondary" size="small" @click="input?.click()" />
            <span class="min-w-0 flex-1 truncate text-muted-color">{{ model?.name || t('websites.noFile') }}</span>
        </div>
        <input :id="inputId" ref="input" type="file" class="hidden" :accept="accept" @change="onChange" />
        <img v-if="shown" :src="shown" alt="" class="h-auto w-auto max-w-[300px] rounded border border-surface object-contain" />
        <img v-else-if="existingUrl" :src="existingUrl" alt="" class="h-auto w-auto max-w-[300px] rounded border border-surface object-contain" />
    </div>
</template>
