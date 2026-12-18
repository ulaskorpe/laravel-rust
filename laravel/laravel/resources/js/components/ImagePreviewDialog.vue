<script setup>
const visible = defineModel('visible', { type: Boolean, default: false });

defineProps({
    src: { type: String, default: '' },
    alt: { type: String, default: '' }
});
</script>

<template>
    <Dialog
        v-model:visible="visible"
        modal
        dismissableMask
        closable
        :header="alt || undefined"
        :showHeader="Boolean(alt)"
        class="image-preview-dialog w-auto max-w-[96vw]"
        :pt="{ content: { class: 'flex max-h-[85vh] items-center justify-center overflow-hidden p-3' } }"
    >
        <img v-if="src" :src="src" :alt="alt" class="block h-auto w-auto max-h-[80vh] max-w-[92vw] object-contain" />
    </Dialog>
</template>
