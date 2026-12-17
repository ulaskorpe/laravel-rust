<script setup>
import BrandLogo from '@/components/BrandLogo.vue';
import { saveAppearance } from '@/appearance';
import { panelTitle, useAuth } from '@/auth';
import { api } from '@/http';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import NotificationsMenu from '@/components/NotificationsMenu.vue';
import UserMenu from '@/components/UserMenu.vue';
import { useLayout } from '@/layout/composables/layout';
import Tooltip from 'primevue/tooltip';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import AppConfigurator from './AppConfigurator.vue';

const vTooltip = Tooltip;

const { t } = useI18n();

const { toggleMenu, toggleDarkMode, isDarkTheme } = useLayout();
const { user, logout } = useAuth();
const heading = computed(() => panelTitle(user.value));
const router = useRouter();
const refreshing = ref(false);

function onDarkMode() {
    toggleDarkMode();
    saveAppearance();
}

async function refreshDashboard() {
    if (refreshing.value) {
        return;
    }

    refreshing.value = true;

    try {
        await api('/api/dashboard/refresh', { method: 'POST' });
        window.dispatchEvent(new CustomEvent('dashboard:refresh'));
    } finally {
        refreshing.value = false;
    }
}

async function signOut() {
    await logout();
    await router.push({ name: 'login' });
}
</script>

<template>
    <div class="layout-topbar">
        <div class="layout-topbar-logo-container">
            <button class="layout-menu-button layout-topbar-action" @click="toggleMenu">
                <i class="pi pi-bars"></i>
            </button>
            <router-link to="/" class="layout-topbar-logo">
                <BrandLogo />
                <span class="layout-topbar-title">{{ heading }}</span>
            </router-link>
        </div>

        <div class="layout-topbar-actions">
            <div class="layout-config-menu">
                <button type="button" class="layout-topbar-action" :aria-label="t('dashboard.reloadHint')" :disabled="refreshing" v-tooltip.bottom="t('dashboard.reloadHint')" @click="refreshDashboard">
                    <i :class="['pi pi-refresh', { 'pi-spin': refreshing }]"></i>
                </button>
                <button type="button" class="layout-topbar-action" @click="onDarkMode">
                    <i :class="['pi', { 'pi-moon': isDarkTheme, 'pi-sun': !isDarkTheme }]"></i>
                </button>
                <div class="relative">
                    <button
                        v-styleclass="{ selector: '@next', enterFromClass: 'hidden', enterActiveClass: 'p-anchored-overlay-enter-active', leaveToClass: 'hidden', leaveActiveClass: 'p-anchored-overlay-leave-active', hideOnOutsideClick: true }"
                        type="button"
                        class="layout-topbar-action layout-topbar-action-highlight"
                    >
                        <i class="pi pi-palette"></i>
                    </button>
                    <AppConfigurator />
                </div>
            </div>

            <button
                class="layout-topbar-menu-button layout-topbar-action"
                v-styleclass="{ selector: '@next', enterFromClass: 'hidden', enterActiveClass: 'p-anchored-overlay-enter-active', leaveToClass: 'hidden', leaveActiveClass: 'p-anchored-overlay-leave-active', hideOnOutsideClick: true }"
            >
                <i class="pi pi-ellipsis-v"></i>
            </button>

            <div class="layout-topbar-menu hidden lg:block">
                <div class="layout-topbar-menu-content items-center">
                    <NotificationsMenu />
                    <UserMenu />
                    <LanguageSwitch />
                    <button type="button" class="layout-topbar-action" @click="signOut">
                        <i class="pi pi-sign-out"></i>
                        <span>{{ t('topbar.logout') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
