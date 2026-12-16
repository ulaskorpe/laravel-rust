<script setup>
import { watch } from 'vue';
import { panelTitle, useAuth } from '@/auth';

const { user } = useAuth();

watch(user, (account) => {
    document.title = panelTitle(account);
}, { immediate: true });
</script>

<template>
    <router-view />
</template>

<style scoped></style>
