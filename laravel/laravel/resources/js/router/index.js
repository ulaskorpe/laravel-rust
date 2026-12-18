import { canEnterPanel, isStaff, isSuperAdmin, useAuth } from '@/auth';
import AppLayout from '@/layout/AppLayout.vue';
import { createRouter, createWebHistory } from 'vue-router';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/',
            component: AppLayout,
            meta: { requiresStaff: true },
            children: [
                {
                    path: '/',
                    name: 'dashboard',
                    component: () => import('@/views/Dashboard.vue')
                },
                {
                    path: '/system/activity',
                    name: 'system.activity',
                    meta: { requiresSuperAdmin: true },
                    component: () => import('@/views/pages/SystemData/ActivityPage.vue')
                },
                {
                    path: '/system/login-logs',
                    name: 'system.loginLogs',
                    meta: { requiresSuperAdmin: true },
                    component: () => import('@/views/pages/SystemData/LoginLogPage.vue')
                },
                {
                    path: '/system/counters',
                    name: 'system.counters',
                    meta: { requiresSuperAdmin: true },
                    component: () => import('@/views/pages/SystemData/CounterPage.vue')
                },
                {
                    path: '/system/:resource(countries|cities|towns|districts|neighborhoods)',
                    name: 'system.records',
                    props: true,
                    meta: { requiresSuperAdmin: true },
                    component: () => import('@/views/pages/SystemData/RecordPage.vue')
                },
                {
                    path: '/customers',
                    name: 'customers.index',
                    component: () => import('@/views/pages/Customers/CustomerList.vue')
                },
                {
                    path: '/customers/:id(\\d+)/edit',
                    name: 'customers.edit',
                    props: true,
                    component: () => import('@/views/pages/Customers/CustomerUpdate.vue')
                },
                {
                    path: '/companies',
                    name: 'companies.index',
                    component: () => import('@/views/pages/Companies/CompanyList.vue')
                },
                {
                    path: '/companies/:id(\\d+)/edit',
                    name: 'companies.edit',
                    props: true,
                    component: () => import('@/views/pages/Companies/CompanyUpdate.vue')
                },
                {
                    path: '/websites',
                    name: 'websites.index',
                    component: () => import('@/views/pages/WebSites/WebsiteList.vue')
                },
                {
                    path: '/websites/:id(\\d+)/edit',
                    name: 'websites.edit',
                    props: true,
                    component: () => import('@/views/pages/WebSites/WebsiteUpdate.vue')
                },
                {
                    path: '/content-types',
                    name: 'content-types.index',
                    component: () => import('@/views/pages/ContentTypes/ContentTypeList.vue')
                },
                {
                    path: '/content-types/create',
                    name: 'content-types.create',
                    component: () => import('@/views/pages/ContentTypes/ContentTypeForm.vue')
                },
                {
                    path: '/content-types/:id(\\d+)/edit',
                    name: 'content-types.edit',
                    props: true,
                    component: () => import('@/views/pages/ContentTypes/ContentTypeForm.vue')
                },
                {
                    path: '/contents/:contentTypeId(\\d+)',
                    name: 'contents.index',
                    component: () => import('@/views/pages/Contents/ContentList.vue')
                },
                {
                    path: '/contents/:contentTypeId(\\d+)/create',
                    name: 'contents.create',
                    component: () => import('@/views/pages/Contents/ContentForm.vue')
                },
                {
                    path: '/contents/:contentTypeId(\\d+)/:id(\\d+)/edit',
                    name: 'contents.edit',
                    component: () => import('@/views/pages/Contents/ContentForm.vue')
                },
                {
                    path: '/category-types',
                    name: 'category-types.index',
                    component: () => import('@/views/pages/Categories/CategoryTypeList.vue')
                },
                {
                    path: '/category-types/create',
                    name: 'category-types.create',
                    component: () => import('@/views/pages/Categories/CategoryTypeForm.vue')
                },
                {
                    path: '/category-types/:id(\\d+)/edit',
                    name: 'category-types.edit',
                    props: true,
                    component: () => import('@/views/pages/Categories/CategoryTypeForm.vue')
                },
                {
                    path: '/categories',
                    name: 'categories.index',
                    component: () => import('@/views/pages/Categories/CategoryList.vue')
                },
                {
                    path: '/categories/create',
                    name: 'categories.create',
                    component: () => import('@/views/pages/Categories/CategoryForm.vue')
                },
                {
                    path: '/categories/:id(\\d+)/edit',
                    name: 'categories.edit',
                    props: true,
                    component: () => import('@/views/pages/Categories/CategoryForm.vue')
                },
                {
                    path: '/media-library',
                    name: 'media-library.index',
                    component: () => import('@/views/pages/MediaLibrary/MediaLibrary.vue')
                },
                {
                    path: '/tags',
                    name: 'tags.index',
                    component: () => import('@/views/pages/Keywords/KeywordList.vue')
                },
                {
                    path: '/users',
                    name: 'users.index',
                    component: () => import('@/views/pages/Users/UserList.vue')
                },
                {
                    path: '/users/:id(\\d+)/edit',
                    name: 'users.edit',
                    props: true,
                    component: () => import('@/views/pages/Users/UserUpdate.vue')
                },
                {
                    path: '/profile',
                    name: 'profile',
                    component: () => import('@/views/pages/Profile.vue')
                },
                {
                    path: '/settings',
                    name: 'settings',
                    component: () => import('@/views/pages/Settings.vue')
                },
                {
                    path: '/uikit/formlayout',
                    name: 'formlayout',
                    component: () => import('@/views/uikit/FormLayout.vue')
                },
                {
                    path: '/uikit/input',
                    name: 'input',
                    component: () => import('@/views/uikit/InputDoc.vue')
                },
                {
                    path: '/uikit/button',
                    name: 'button',
                    component: () => import('@/views/uikit/ButtonDoc.vue')
                },
                {
                    path: '/uikit/table',
                    name: 'table',
                    component: () => import('@/views/uikit/TableDoc.vue')
                },
                {
                    path: '/uikit/list',
                    name: 'list',
                    component: () => import('@/views/uikit/ListDoc.vue')
                },
                {
                    path: '/uikit/tree',
                    name: 'tree',
                    component: () => import('@/views/uikit/TreeDoc.vue')
                },
                {
                    path: '/uikit/panel',
                    name: 'panel',
                    component: () => import('@/views/uikit/PanelsDoc.vue')
                },

                {
                    path: '/uikit/overlay',
                    name: 'overlay',
                    component: () => import('@/views/uikit/OverlayDoc.vue')
                },
                {
                    path: '/uikit/media',
                    name: 'media',
                    component: () => import('@/views/uikit/MediaDoc.vue')
                },
                {
                    path: '/uikit/message',
                    name: 'message',
                    component: () => import('@/views/uikit/MessagesDoc.vue')
                },
                {
                    path: '/uikit/file',
                    name: 'file',
                    component: () => import('@/views/uikit/FileDoc.vue')
                },
                {
                    path: '/uikit/menu',
                    name: 'menu',
                    component: () => import('@/views/uikit/MenuDoc.vue')
                },
                {
                    path: '/uikit/charts',
                    name: 'charts',
                    component: () => import('@/views/uikit/ChartDoc.vue')
                },
                {
                    path: '/uikit/misc',
                    name: 'misc',
                    component: () => import('@/views/uikit/MiscDoc.vue')
                },
                {
                    path: '/uikit/timeline',
                    name: 'timeline',
                    component: () => import('@/views/uikit/TimelineDoc.vue')
                },
                {
                    path: '/blocks/free',
                    name: 'blocks',
                    meta: {
                        breadcrumb: ['Prime Blocks', 'Free Blocks']
                    },
                    component: () => import('@/views/utilities/Blocks.vue')
                },
                {
                    path: '/pages/empty',
                    name: 'empty',
                    component: () => import('@/views/pages/Empty.vue')
                },
                {
                    path: '/pages/crud',
                    name: 'crud',
                    component: () => import('@/views/pages/Crud.vue')
                },
                {
                    path: '/start/documentation',
                    name: 'documentation',
                    component: () => import('@/views/pages/Documentation.vue')
                }
            ]
        },
        {
            path: '/landing',
            name: 'landing',
            meta: { requiresStaff: true },
            component: () => import('@/views/pages/Landing.vue')
        },
        {
            path: '/pages/notfound',
            name: 'notfound',
            component: () => import('@/views/pages/NotFound.vue')
        },

        {
            path: '/auth/login',
            name: 'login',
            meta: { footer: false },
            component: () => import('@/views/pages/auth/Login.vue')
        },
        {
            path: '/auth/forgot-password',
            name: 'forgotPassword',
            meta: { footer: false },
            component: () => import('@/views/pages/auth/ForgotPassword.vue')
        },
        {
            path: '/auth/reset-password/:token',
            name: 'resetPassword',
            props: true,
            meta: { footer: false },
            component: () => import('@/views/pages/auth/ResetPassword.vue')
        },
        {
            path: '/auth/access',
            name: 'accessDenied',
            meta: { footer: false },
            component: () => import('@/views/pages/auth/Access.vue')
        },
        {
            path: '/auth/error',
            name: 'error',
            meta: { footer: false },
            component: () => import('@/views/pages/auth/Error.vue')
        },
        {
            path: '/:pathMatch(.*)*',
            redirect: { name: 'notfound' }
        }
    ]
});

function safeRedirect(value) {
    if (typeof value !== 'string' || !value.startsWith('/') || value.startsWith('//')) {
        return '/';
    }

    return value;
}

router.beforeEach(async (to) => {
    const { ensureUser } = useAuth();
    const account = await ensureUser();

    if (to.name === 'login' || to.name === 'forgotPassword') {
        if (!account) {
            return true;
        }

        if (!canEnterPanel(account)) {
            return { name: 'accessDenied' };
        }

        return isStaff(account) ? { name: 'dashboard' } : { name: 'websites.index' };
    }

    if (to.name === 'accessDenied' && account && canEnterPanel(account)) {
        return isStaff(account) ? { name: 'dashboard' } : { name: 'websites.index' };
    }

    if (!to.meta.requiresStaff) {
        return true;
    }

    if (!account) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (!canEnterPanel(account)) {
        return { name: 'accessDenied' };
    }

    if (!isStaff(account) && !['dashboard', 'websites.index', 'websites.edit', 'contents.index', 'contents.create', 'contents.edit', 'categories.index', 'categories.create', 'categories.edit', 'media-library.index', 'tags.index', 'profile', 'settings'].includes(to.name)) {
        return { name: 'websites.index' };
    }

    if (to.meta.requiresSuperAdmin && !isSuperAdmin(account)) {
        return { name: 'companies.index' };
    }

    return true;
});

export { safeRedirect };
export default router;
