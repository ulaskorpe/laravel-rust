<script setup>
defineProps({
    code: {
        type: String,
        required: true
    }
});
</script>

<template>
    <span class="inline-flex w-5 h-3.5 overflow-hidden rounded-sm shrink-0" aria-hidden="true">
        <svg v-if="code === 'tr'" class="w-full h-full" viewBox="0 0 300 200" xmlns="http://www.w3.org/2000/svg">
            <rect width="300" height="200" fill="#E30A17" />
            <circle cx="120" cy="100" r="48" fill="#fff" />
            <circle cx="136" cy="100" r="38" fill="#E30A17" />
            <polygon fill="#fff" points="188,100 176,112 180,96 166,88 182,88 188,72 194,88 210,88 196,96 200,112" />
        </svg>
        <svg v-else class="w-full h-full" viewBox="0 0 60 30" xmlns="http://www.w3.org/2000/svg">
            <rect width="60" height="30" fill="#012169" />
            <path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6" />
            <path d="M0,0 L60,30 M60,0 L0,30" stroke="#C8102E" stroke-width="3" />
            <path d="M30,0 V30 M0,15 H60" stroke="#fff" stroke-width="10" />
            <path d="M30,0 V30 M0,15 H60" stroke="#C8102E" stroke-width="6" />
        </svg>
    </span>
</template>
