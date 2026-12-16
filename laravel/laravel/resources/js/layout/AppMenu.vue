<script setup>
import { isStaff, useAuth } from '@/auth';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppMenuItem from './AppMenuItem.vue';

const { t } = useI18n();
const { user } = useAuth();
const staff = computed(() => isStaff(user.value));

const items = computed(() =>
    [
        { label: t('menu.dashboard'), icon: 'pi pi-fw pi-home', to: '/', staff: true },
        { label: t('menu.customers'), icon: 'pi pi-fw pi-briefcase', to: '/customers', staff: true },
        { label: t('menu.companies'), icon: 'pi pi-fw pi-building', to: '/companies', staff: true },
        { label: t('menu.websites'), icon: 'pi pi-fw pi-globe', to: '/websites', staff: false },
        { label: t('menu.users'), icon: 'pi pi-fw pi-users', to: '/users', staff: true }
    ].filter((item) => staff.value || !item.staff)
);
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
