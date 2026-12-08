<script setup>
import { useAuth } from '@/auth';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';

const { user } = useAuth();
const menu = ref();
const router = useRouter();
const { t } = useI18n();

const items = computed(() => [
    {
        label: t('topbar.profile'),
        icon: 'pi pi-id-card',
        command: () => router.push({ name: 'profile' })
    },
    {
        label: t('topbar.settings'),
        icon: 'pi pi-cog',
        command: () => router.push({ name: 'settings' })
    }
]);

function toggle(event) {
    menu.value.toggle(event);
}
</script>

<template>
    <button type="button" class="layout-topbar-action overflow-hidden" @click="toggle">
        <img v-if="user?.settings?.avatar_url" :src="user.settings.avatar_url" alt="" class="w-full h-full object-cover" />
        <i v-else class="pi pi-user"></i>
        <span>{{ t('topbar.profile') }}</span>
    </button>
    <Menu ref="menu" :model="items" popup />
</template>
