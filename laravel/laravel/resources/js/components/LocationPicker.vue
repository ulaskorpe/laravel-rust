<script setup>
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import iconRetina from 'leaflet/dist/images/marker-icon-2x.png';
import iconUrl from 'leaflet/dist/images/marker-icon.png';
import shadowUrl from 'leaflet/dist/images/marker-shadow.png';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    latitude: { type: [Number, String], default: null },
    longitude: { type: [Number, String], default: null }
});

const emit = defineEmits(['update:latitude', 'update:longitude']);

const { t } = useI18n();
const mapEl = ref(null);
const tilesReady = ref(false);
const tilesFailed = ref(false);
let map = null;
let marker = null;

const pin = L.icon({
    iconUrl,
    iconRetinaUrl: iconRetina,
    shadowUrl,
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    shadowSize: [41, 41]
});

function coordinate(value) {
    if (value === null || value === '' || Number.isNaN(Number(value))) {
        return null;
    }

    return Number(value);
}

function round(value) {
    return Math.round(value * 1e6) / 1e6;
}

function place(latitude, longitude) {
    const point = L.latLng(latitude, longitude);

    if (!marker) {
        marker = L.marker(point, { icon: pin, draggable: true }).addTo(map);
        marker.on('dragend', () => {
            const position = marker.getLatLng();
            emit('update:latitude', round(position.lat));
            emit('update:longitude', round(position.lng));
        });
    } else {
        marker.setLatLng(point);
    }
}

onMounted(async () => {
    await nextTick();

    const latitude = coordinate(props.latitude);
    const longitude = coordinate(props.longitude);
    const placed = latitude !== null && longitude !== null;

    map = L.map(mapEl.value, { scrollWheelZoom: true }).setView(placed ? [latitude, longitude] : [39, 35], placed ? 14 : 6);
    const tiles = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; OpenStreetMap &copy; CARTO',
        maxZoom: 20,
        subdomains: 'abcd'
    }).addTo(map);

    tiles.on('load', () => {
        tilesReady.value = true;
    });
    tiles.on('tileerror', () => {
        tilesFailed.value = true;
        tilesReady.value = true;
    });

    map.on('click', (event) => {
        place(event.latlng.lat, event.latlng.lng);
        emit('update:latitude', round(event.latlng.lat));
        emit('update:longitude', round(event.latlng.lng));
    });

    if (placed) {
        place(latitude, longitude);
    }

    requestAnimationFrame(() => map?.invalidateSize());
    setTimeout(() => map?.invalidateSize(), 150);
});

watch(
    () => [props.latitude, props.longitude],
    ([latitude, longitude]) => {
        const lat = coordinate(latitude);
        const lng = coordinate(longitude);

        if (!map || lat === null || lng === null) {
            return;
        }

        place(lat, lng);

        if (!map.getBounds().contains([lat, lng])) {
            map.setView([lat, lng], Math.max(map.getZoom(), 14));
        }
    }
);

onBeforeUnmount(() => {
    map?.remove();
    map = null;
    marker = null;
});
</script>

<template>
    <div class="relative h-[32rem] w-full overflow-hidden rounded-md border border-surface-300 dark:border-surface-600">
        <div ref="mapEl" class="location-map h-full w-full" />
        <p v-if="!tilesReady" class="pointer-events-none absolute left-2 top-2 z-[500] rounded bg-surface-0 px-2 py-1 text-sm text-muted-color dark:bg-surface-900">
            {{ t('websites.mapLoading') }}
        </p>
        <p v-else-if="tilesFailed" class="absolute bottom-2 left-2 z-[500] rounded bg-surface-0 px-2 py-1 text-sm text-red-500 dark:bg-surface-900">
            {{ t('websites.mapFailed') }}
        </p>
    </div>
</template>

<style scoped>
.location-map :deep(.leaflet-container),
.location-map.leaflet-container {
    z-index: 0;
    height: 100%;
    width: 100%;
    background: transparent;
}
</style>
