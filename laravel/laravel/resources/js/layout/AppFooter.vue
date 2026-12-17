<script setup>
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="app-footer">
        <img class="app-footer-logo" src="/images/krp-logo-dark.png" alt="KRP" />
        <p class="app-footer-copy">KRPWeb.online © {{ year }}</p>
        <p class="app-footer-connect">
            {{ t('footer.connect') }} :
            <a href="tel:+905066063000">+905066063000</a>
            <a href="mailto:ulaskorpe@gmail.com">ulaskorpe@gmail.com</a>
        </p>
    </footer>
</template>
