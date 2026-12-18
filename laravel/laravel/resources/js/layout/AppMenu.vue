<script setup>
import { isStaff, isSuperAdmin, useAuth } from '@/auth';
import { apiGet } from '@/http';
import { useLayout } from '@/layout/composables/layout';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute } from 'vue-router';
import AppMenuItem from './AppMenuItem.vue';

const { t, locale } = useI18n();
const { user } = useAuth();
const route = useRoute();
const { layoutState } = useLayout();
const staff = computed(() => isStaff(user.value));
const superAdmin = computed(() => isSuperAdmin(user.value));
const navigation = ref(null);

const contentsItem = computed(() => {
    const tree = navigation.value;
    const websites = tree?.websites ?? [];

    if (websites.length === 0 || !websites.some((site) => site.content_types.length > 0)) {
        return null;
    }

    const typeItem = (type, path) => ({
        label: type.title?.[locale.value] || type.title?.tr || type.title?.en || '',
        icon: type.icon || 'pi pi-fw pi-file',
        path,
        to: { name: 'contents.index', params: { contentTypeId: type.id } }
    });

    return {
        label: t('menu.contents'),
        icon: 'pi pi-fw pi-folder',
        path: '/contents',
        staff: false,
        items: tree.grouped
            ? websites.map((site) => ({
                  label: site.domain,
                  icon: 'pi pi-fw pi-globe',
                  path: `/w/${site.id}/`,
                  items: site.content_types.map((type) => typeItem(type, `t/${type.id}`))
              }))
            : websites.flatMap((site) => site.content_types.map((type) => typeItem(type, `/t/${type.id}`)))
    };
});

function allowed(item) {
    if (item.superAdmin && !superAdmin.value) {
        return false;
    }

    return staff.value || !item.staff;
}

const items = computed(() =>
    [
        { label: t('menu.dashboard'), icon: 'pi pi-fw pi-home', to: '/', staff: false },
        {
            label: t('menu.systemData'),
            icon: 'pi pi-fw pi-database',
            path: '/system',
            superAdmin: true,
            items: [
                {
                    label: t('menu.locations'),
                    icon: 'pi pi-fw pi-map',
                    path: '/locations',
                    items: [
                        { label: t('menu.countries'), icon: 'pi pi-fw pi-flag', to: '/system/countries', path: '/countries' },
                        { label: t('menu.cities'), icon: 'pi pi-fw pi-building', to: '/system/cities', path: '/cities' },
                        { label: t('menu.towns'), icon: 'pi pi-fw pi-map-marker', to: '/system/towns', path: '/towns' },
                        { label: t('menu.districts'), icon: 'pi pi-fw pi-compass', to: '/system/districts', path: '/districts' },
                        { label: t('menu.neighborhoods'), icon: 'pi pi-fw pi-home', to: '/system/neighborhoods', path: '/neighborhoods' }
                    ]
                },
                { label: t('menu.counters'), icon: 'pi pi-fw pi-chart-bar', to: '/system/counters', path: '/counters' },
                { label: t('menu.activity'), icon: 'pi pi-fw pi-history', to: '/system/activity', path: '/activity' },
                { label: t('menu.loginLogs'), icon: 'pi pi-fw pi-sign-in', to: '/system/login-logs', path: '/login-logs' }
            ]
        },
        { label: t('menu.customers'), icon: 'pi pi-fw pi-briefcase', to: '/customers', staff: true },
        { label: t('menu.companies'), icon: 'pi pi-fw pi-building', to: '/companies', staff: true },
        { label: t('menu.users'), icon: 'pi pi-fw pi-users', to: '/users', staff: true },
        { label: t('menu.websites'), icon: 'pi pi-fw pi-globe', to: '/websites', staff: false },
        { label: t('menu.contentTypes'), icon: 'pi pi-fw pi-th-large', to: '/content-types', staff: true },
        contentsItem.value,
        {
            label: t('menu.categories'),
            icon: 'pi pi-fw pi-sitemap',
            path: '/categories',
            staff: false,
            items: [
                { label: t('menu.categoryTypes'), icon: 'pi pi-fw pi-tags', to: '/category-types', path: '/types', staff: true },
                { label: t('menu.categoryRecords'), icon: 'pi pi-fw pi-list', to: '/categories', path: '/list', staff: false }
            ]
        },
        { label: t('menu.mediaLibrary'), icon: 'pi pi-fw pi-images', to: '/media-library', staff: false },
        { label: t('menu.tags'), icon: 'pi pi-fw pi-tag', to: '/tags', staff: false }
    ]
        .filter((item) => item && allowed(item))
        .map((item) =>
            item.items
                ? {
                      ...item,
                      items: item.items.filter(allowed).map((child) => (child.items ? { ...child, items: child.items.filter(allowed) } : child))
                  }
                : item
        )
);

function syncActivePath() {
    if (['/system/countries', '/system/cities', '/system/towns', '/system/districts', '/system/neighborhoods'].some((path) => route.path.startsWith(path))) {
        layoutState.activePath = '/system/locations';

        return;
    }

    if (['/system/counters', '/system/activity', '/system/login-logs'].some((path) => route.path.startsWith(path))) {
        layoutState.activePath = '/system';

        return;
    }

    if (route.path.startsWith('/category-types') || route.path.startsWith('/categories')) {
        layoutState.activePath = '/categories';

        return;
    }

    const onContent = ['contents.index', 'contents.create', 'contents.edit'].includes(route.name);

    if (!onContent) {
        if (typeof layoutState.activePath === 'string' && layoutState.activePath.startsWith('/contents')) {
            layoutState.activePath = null;
        }

        return;
    }

    const id = Number(route.params.contentTypeId);
    const tree = navigation.value;

    if (!tree) {
        return;
    }

    for (const site of tree.websites) {
        if (!site.content_types.some((type) => type.id === id)) {
            continue;
        }

        layoutState.activePath = tree.grouped ? `/contents/w/${site.id}/t/${id}` : `/contents/t/${id}`;

        return;
    }
}

async function loadNavigation() {
    try {
        const payload = await apiGet('/api/contents/navigation');
        navigation.value = payload.data;
    } catch {
        navigation.value = { grouped: false, websites: [] };
    }
}

onMounted(loadNavigation);
watch(() => route.fullPath, loadNavigation);
watch([() => route.fullPath, navigation], syncActivePath);
</script>

<template>
    <ul class="layout-menu">
        <li>
            <ul>
                <app-menu-item v-for="item in items" :key="item.path || item.to" :item="item" :root="false" />
            </ul>
        </li>
    </ul>
</template>

<style lang="scss" scoped></style>
