<script setup>
import { useLayout } from '@/layout/composables/layout';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AppMenu from './AppMenu.vue';

const { layoutConfig, layoutState, isDesktop, hasOpenOverlay } = useLayout();
const route = useRoute();
const sidebarRef = ref(null);
let outsideClickListener = null;
let resizeObserver = null;
let fitFrame = 0;

const fitSidebar = () => {
    const sidebar = sidebarRef.value;

    if (!sidebar) {
        return;
    }

    const floating = isDesktop() && layoutConfig.menuMode === 'static';

    if (!floating) {
        sidebar.style.height = '';
        return;
    }

    const rootFont = parseFloat(getComputedStyle(document.documentElement).fontSize);
    const top = 6 * rootFont;
    const naturalBottom = window.innerHeight - 2 * rootFont;
    const footer = document.querySelector('.app-footer');
    const footerTop = footer ? footer.getBoundingClientRect().top : naturalBottom;
    const bottom = Math.min(naturalBottom, footerTop - 1.5 * rootFont);
    const height = `${Math.max(Math.round(bottom - top), 0)}px`;

    if (sidebar.style.height !== height) {
        sidebar.style.height = height;
    }
};

const scheduleFit = () => {
    cancelAnimationFrame(fitFrame);
    fitFrame = requestAnimationFrame(fitSidebar);
};

watch(
    () => route.path,
    (newPath) => {
        if (isDesktop()) layoutState.activePath = null;
        else layoutState.activePath = newPath;

        layoutState.overlayMenuActive = false;
        layoutState.mobileMenuActive = false;
        layoutState.menuHoverActive = false;
    },
    { immediate: true }
);

watch(hasOpenOverlay, (newVal) => {
    if (isDesktop()) {
        if (newVal) bindOutsideClickListener();
        else unbindOutsideClickListener();
    }
});

const bindOutsideClickListener = () => {
    if (!outsideClickListener) {
        outsideClickListener = (event) => {
            if (isOutsideClicked(event)) {
                layoutState.overlayMenuActive = false;
            }
        };

        document.addEventListener('click', outsideClickListener);
    }
};

const unbindOutsideClickListener = () => {
    if (outsideClickListener) {
        document.removeEventListener('click', outsideClickListener);
        outsideClickListener = null;
    }
};

const isOutsideClicked = (event) => {
    const topbarButtonEl = document.querySelector('.layout-menu-button');

    return !(sidebarRef.value.isSameNode(event.target) || sidebarRef.value.contains(event.target) || topbarButtonEl?.isSameNode(event.target) || topbarButtonEl?.contains(event.target));
};

watch(() => layoutConfig.menuMode, scheduleFit);

onMounted(() => {
    scheduleFit();
    window.addEventListener('scroll', scheduleFit, { passive: true });
    window.addEventListener('resize', scheduleFit);
    resizeObserver = new ResizeObserver(scheduleFit);
    resizeObserver.observe(document.body);
});

onBeforeUnmount(() => {
    unbindOutsideClickListener();
    cancelAnimationFrame(fitFrame);
    window.removeEventListener('scroll', scheduleFit);
    window.removeEventListener('resize', scheduleFit);
    resizeObserver?.disconnect();
});
</script>

<template>
    <div ref="sidebarRef" class="layout-sidebar">
        <AppMenu />
    </div>
</template>
