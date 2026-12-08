<script setup>
import { useAuth } from '@/auth';
import FlagIcon from '@/components/FlagIcon.vue';
import { ApiError, apiSend } from '@/http';
import { applyAccountSettings } from '@/preferences';
import { primaryColors, surfaces, themePresets } from '@/theme';
import { useToast } from 'primevue/usetoast';
import { computed, reactive, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const saving = ref(false);
const fieldErrors = ref({});

const form = reactive({
    lang: 'en',
    color: 'emerald',
    surface: '',
    preset: 'Aura',
    menu_mode: 'static',
    dark_light: 'light'
});

const languages = [
    { value: 'en', label: 'EN' },
    { value: 'tr', label: 'TR' }
];

const presetOptions = Object.keys(themePresets);

const surfaceOptions = computed(() => [{ name: '', label: t('settings.defaultSurface') }, ...surfaces.map((item) => ({ name: item.name, label: item.name }))]);

const menuOptions = computed(() => [
    { value: 'static', label: t('settings.static') },
    { value: 'overlay', label: t('settings.overlay') }
]);

const schemeOptions = computed(() => [
    { value: 'light', label: t('settings.light') },
    { value: 'dark', label: t('settings.dark') }
]);

function swatch(name, palette) {
    if (name === 'noir') {
        return 'var(--text-color)';
    }

    return palette?.['500'] ?? 'transparent';
}

function fillFromUser() {
    const settings = user.value?.settings;

    if (!settings) {
        return;
    }

    form.lang = settings.lang ?? 'en';
    form.color = settings.appearance?.color ?? 'emerald';
    form.surface = settings.appearance?.surface ?? '';
    form.preset = settings.appearance?.preset ?? 'Aura';
    form.menu_mode = settings.appearance?.menu_mode ?? 'static';
    form.dark_light = settings.appearance?.dark_light ?? 'light';
}

watch(() => user.value?.settings, fillFromUser, { immediate: true, deep: true });

async function save() {
    saving.value = true;
    fieldErrors.value = {};

    try {
        const payload = await apiSend('/api/settings', 'PATCH', {
            lang: form.lang,
            appearance: {
                color: form.color,
                surface: form.surface || null,
                preset: form.preset,
                menu_mode: form.menu_mode,
                dark_light: form.dark_light
            }
        });
        user.value = { ...user.value, settings: payload.settings };
        applyAccountSettings(user.value);
        toast.add({ severity: 'success', summary: t('settings.saved'), life: 3000 });
    } catch (exception) {
        fieldErrors.value = exception instanceof ApiError ? exception.errors : {};
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="card max-w-3xl">
        <div class="font-semibold text-xl mb-6">{{ t('topbar.settings') }}</div>
        <form class="grid grid-cols-12 gap-4" @submit.prevent="save">
            <div class="col-span-12 md:col-span-6 flex flex-col gap-2">
                <label for="settings-lang">{{ t('settings.language') }}</label>
                <Select inputId="settings-lang" v-model="form.lang" :options="languages" optionLabel="label" optionValue="value" class="w-full">
                    <template #value="{ value }">
                        <span v-if="value" class="flex items-center gap-2">
                            <FlagIcon :code="value" />
                            <span>{{ value.toUpperCase() }}</span>
                        </span>
                    </template>
                    <template #option="{ option }">
                        <span class="flex items-center gap-2">
                            <FlagIcon :code="option.value" />
                            <span>{{ option.label }}</span>
                        </span>
                    </template>
                </Select>
            </div>
            <div class="col-span-12 md:col-span-6 flex flex-col gap-2">
                <label for="settings-scheme">{{ t('settings.scheme') }}</label>
                <Select inputId="settings-scheme" v-model="form.dark_light" :options="schemeOptions" optionLabel="label" optionValue="value" class="w-full" />
            </div>
            <div class="col-span-12 md:col-span-6 flex flex-col gap-2">
                <label for="settings-color">{{ t('settings.color') }}</label>
                <Select inputId="settings-color" v-model="form.color" :options="primaryColors" optionLabel="name" optionValue="name" class="w-full">
                    <template #value="{ value }">
                        <span v-if="value" class="flex items-center gap-2 capitalize">
                            <span class="w-4 h-4 rounded-full border border-surface" :style="{ background: swatch(value, primaryColors.find((item) => item.name === value)?.palette) }"></span>
                            <span>{{ value }}</span>
                        </span>
                    </template>
                    <template #option="{ option }">
                        <span class="flex items-center gap-2 capitalize">
                            <span class="w-4 h-4 rounded-full border border-surface" :style="{ background: swatch(option.name, option.palette) }"></span>
                            <span>{{ option.name }}</span>
                        </span>
                    </template>
                </Select>
                <small v-if="fieldErrors['appearance.color']" class="text-red-500">{{ fieldErrors['appearance.color'][0] }}</small>
            </div>
            <div class="col-span-12 md:col-span-6 flex flex-col gap-2">
                <label for="settings-surface">{{ t('settings.surface') }}</label>
                <Select inputId="settings-surface" v-model="form.surface" :options="surfaceOptions" optionLabel="label" optionValue="name" class="w-full">
                    <template #value="{ value }">
                        <span class="flex items-center gap-2 capitalize">
                            <span
                                v-if="value"
                                class="w-4 h-4 rounded-full border border-surface"
                                :style="{ background: surfaces.find((item) => item.name === value)?.palette?.['500'] }"
                            ></span>
                            <span>{{ value || t('settings.defaultSurface') }}</span>
                        </span>
                    </template>
                    <template #option="{ option }">
                        <span class="flex items-center gap-2 capitalize">
                            <span v-if="option.name" class="w-4 h-4 rounded-full border border-surface" :style="{ background: surfaces.find((item) => item.name === option.name)?.palette?.['500'] }"></span>
                            <span>{{ option.label }}</span>
                        </span>
                    </template>
                </Select>
            </div>
            <div class="col-span-12 md:col-span-6 flex flex-col gap-2">
                <label for="settings-preset">{{ t('settings.preset') }}</label>
                <Select inputId="settings-preset" v-model="form.preset" :options="presetOptions" class="w-full" />
            </div>
            <div class="col-span-12 md:col-span-6 flex flex-col gap-2">
                <label for="settings-menu">{{ t('settings.menuMode') }}</label>
                <Select inputId="settings-menu" v-model="form.menu_mode" :options="menuOptions" optionLabel="label" optionValue="value" class="w-full" />
            </div>
            <div class="col-span-12">
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </div>
</template>
