<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppMenuItem from './AppMenuItem.vue';

const { t } = useI18n();

const items = computed(() => [
    { label: t('menu.dashboard'), icon: 'pi pi-fw pi-home', to: '/' },
    { label: t('menu.users'), icon: 'pi pi-fw pi-users', to: '/users' },
    { label: t('menu.companies'), icon: 'pi pi-fw pi-building', to: '/companies' },
    { label: t('menu.customers'), icon: 'pi pi-fw pi-briefcase', to: '/customers' }
]);
</script>

<template>
    <ul class="layout-menu">
        <li>
            <ul>
                <app-menu-item v-for="item in items" :key="item.to" :item="item" :root="false" />
            </ul>
        </li>
    </ul>
</template>

<style lang="scss" scoped></style>
