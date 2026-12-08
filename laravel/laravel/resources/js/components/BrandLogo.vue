<script setup>
import { useLayout } from '@/layout/composables/layout';

const { isDarkTheme } = useLayout();
</script>

<template>
    <img :src="isDarkTheme ? '/images/krp-logo-dark.png' : '/images/krp-logo-light.png'" alt="KRP Online" />
</template>
