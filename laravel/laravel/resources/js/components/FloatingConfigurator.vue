<script setup>
import { saveAppearance } from '@/appearance';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import AppConfigurator from '@/layout/AppConfigurator.vue';
import { useLayout } from '@/layout/composables/layout';

const { toggleDarkMode, isDarkTheme } = useLayout();

function onDarkMode() {
    toggleDarkMode();
    saveAppearance();
}
</script>

<template>
    <div class="fixed flex gap-4 top-8 right-8">
        <LanguageSwitch />
        <Button type="button" @click="onDarkMode" rounded :icon="isDarkTheme ? 'pi pi-moon' : 'pi pi-sun'" severity="secondary" />
        <div class="relative">
            <Button
                icon="pi pi-palette"
                v-styleclass="{ selector: '@next', enterFromClass: 'hidden', enterActiveClass: 'animate-scalein', leaveToClass: 'hidden', leaveActiveClass: 'animate-fadeout', hideOnOutsideClick: true }"
                type="button"
                rounded
            />
            <AppConfigurator />
        </div>
    </div>
</template>
