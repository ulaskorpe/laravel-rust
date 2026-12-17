<script setup>
import { watch } from 'vue';
import { panelTitle, useAuth } from '@/auth';
import AppFooter from '@/layout/AppFooter.vue';

const { user } = useAuth();

watch(user, (account) => {
    document.title = panelTitle(account);
}, { immediate: true });
</script>

<template>
    <div class="app-shell">
        <router-view />
        <AppFooter />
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
