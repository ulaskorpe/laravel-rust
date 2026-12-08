<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const panel = ref();
const { t } = useI18n();

function toggle(event) {
    panel.value.toggle(event);
}
</script>

<template>
    <div class="relative">
        <button type="button" class="layout-topbar-action" :aria-label="t('topbar.notifications')" @click="toggle">
            <i class="pi pi-bell"></i>
            <span>{{ t('topbar.notifications') }}</span>
        </button>
        <span class="notification-count">6</span>
    </div>
    <Popover ref="panel">
        <div class="w-[22rem] max-w-[80vw] max-h-[70vh] overflow-auto">
            <div class="font-semibold text-lg mb-4">{{ t('dashboard.notifications') }}</div>

            <span class="block text-muted-color font-medium mb-3">{{ t('dashboard.today') }}</span>
            <ul class="p-0 m-0 list-none mb-4">
                <li class="flex items-center py-2 border-b border-surface">
                    <div class="w-10 h-10 flex items-center justify-center bg-blue-100 dark:bg-blue-400/10 rounded-full mr-3 shrink-0">
                        <i class="pi pi-dollar text-blue-500"></i>
                    </div>
                    <span class="leading-normal">{{ t('dashboard.purchasedShirt', { name: 'Richard Jones', amount: '$79.00' }) }}</span>
                </li>
                <li class="flex items-center py-2">
                    <div class="w-10 h-10 flex items-center justify-center bg-orange-100 dark:bg-orange-400/10 rounded-full mr-3 shrink-0">
                        <i class="pi pi-download text-orange-500"></i>
                    </div>
                    <span class="leading-normal">{{ t('dashboard.withdrawal', { amount: '$2500.00' }) }}</span>
                </li>
            </ul>

            <span class="block text-muted-color font-medium mb-3">{{ t('dashboard.yesterday') }}</span>
            <ul class="p-0 m-0 list-none mb-4">
                <li class="flex items-center py-2 border-b border-surface">
                    <div class="w-10 h-10 flex items-center justify-center bg-blue-100 dark:bg-blue-400/10 rounded-full mr-3 shrink-0">
                        <i class="pi pi-dollar text-blue-500"></i>
                    </div>
                    <span class="leading-normal">{{ t('dashboard.purchasedJacket', { name: 'Keyser Wick', amount: '$59.00' }) }}</span>
                </li>
                <li class="flex items-center py-2">
                    <div class="w-10 h-10 flex items-center justify-center bg-pink-100 dark:bg-pink-400/10 rounded-full mr-3 shrink-0">
                        <i class="pi pi-question text-pink-500"></i>
                    </div>
                    <span class="leading-normal">{{ t('dashboard.question', { name: 'Jane Davis' }) }}</span>
                </li>
            </ul>

            <span class="block text-muted-color font-medium mb-3">{{ t('dashboard.lastWeek') }}</span>
            <ul class="p-0 m-0 list-none">
                <li class="flex items-center py-2 border-b border-surface">
                    <div class="w-10 h-10 flex items-center justify-center bg-green-100 dark:bg-green-400/10 rounded-full mr-3 shrink-0">
                        <i class="pi pi-arrow-up text-green-500"></i>
                    </div>
                    <span class="leading-normal">{{ t('dashboard.revenueUp', { amount: '%25' }) }}</span>
                </li>
                <li class="flex items-center py-2">
                    <div class="w-10 h-10 flex items-center justify-center bg-purple-100 dark:bg-purple-400/10 rounded-full mr-3 shrink-0">
                        <i class="pi pi-heart text-purple-500"></i>
                    </div>
                    <span class="leading-normal">{{ t('dashboard.wishlist', { count: 12 }) }}</span>
                </li>
            </ul>
        </div>
    </Popover>
</template>

<style scoped>
.notification-count {
    position: absolute;
    top: 0.15rem;
    right: 0.1rem;
    min-width: 1rem;
    height: 1rem;
    padding: 0 0.25rem;
    border-radius: 999px;
    background: var(--p-red-500);
    color: #fff;
    font-size: 0.65rem;
    font-weight: 700;
    line-height: 1rem;
    text-align: center;
    pointer-events: none;
}
</style>
