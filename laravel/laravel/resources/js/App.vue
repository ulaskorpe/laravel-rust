<script setup>
import { computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import { panelTitle, useAuth } from '@/auth';
import AppFooter from '@/layout/AppFooter.vue';

const { user } = useAuth();
const route = useRoute();
const showFooter = computed(() => route.meta.footer !== false);

watch(user, (account) => {
    document.title = panelTitle(account);
}, { immediate: true });
</script>

<template>
    <div class="app-shell">
        <router-view />
        <AppFooter v-if="showFooter" />
    </div>
</template>

<style>
.app-shell {
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    min-height: 100%;
}
</style>
