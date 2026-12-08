<script setup>
import { useAuth } from '@/auth';
import FlagIcon from '@/components/FlagIcon.vue';
import { apiSend } from '@/http';
import { i18n } from '@/i18n';

const locale = i18n.global.locale;
const { user } = useAuth();

const options = [
    { value: 'en', label: 'EN' },
    { value: 'tr', label: 'TR' }
];

async function setLocale(value) {
    locale.value = value;
    localStorage.setItem('locale', value);
    document.documentElement.lang = value;

    if (!user.value) {
        return;
    }

    try {
        const payload = await apiSend('/api/settings', 'PATCH', { lang: value });
        user.value = { ...user.value, settings: payload.settings };
    } catch {
        // The language already changed on screen; the next load uses the last saved language.
    }
}
</script>

<template>
    <Select :modelValue="locale" :options="options" optionLabel="label" optionValue="value" class="lang-select" appendTo="body" @update:modelValue="setLocale">
        <template #value="{ value }">
            <span v-if="value" class="flex items-center gap-2">
                <FlagIcon :code="value" />
                <span class="font-semibold">{{ value.toUpperCase() }}</span>
            </span>
        </template>
        <template #option="{ option }">
            <span class="flex items-center gap-2">
                <FlagIcon :code="option.value" />
                <span>{{ option.label }}</span>
            </span>
        </template>
    </Select>
</template>

<style scoped>
.lang-select {
    width: 6.75rem;
}
</style>
