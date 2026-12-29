<script setup lang="ts">
import 'leaflet/dist/leaflet.css';
import * as L from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

export type MapMarker = {
    id: number | string;
    lat: number;
    lng: number;
    title: string;
    colour: string;
    subtitle?: string;
    url?: string | null;
};

const props = withDefaults(
    defineProps<{
        markers?: MapMarker[];
        center?: [number, number];
        zoom?: number;
        picker?: boolean;
        pickLat?: number | null;
        pickLng?: number | null;
        height?: string;
    }>(),
    {
        markers: () => [],
        center: () => [23.685, 90.356],
        zoom: 7,
        picker: false,
        pickLat: null,
        pickLng: null,
        height: '420px',
    },
);

const emit = defineEmits<{
    'update:pickLat': [value: number];
    'update:pickLng': [value: number];
}>();

const container = ref<HTMLElement | null>(null);
let map: L.Map | null = null;
let markerLayer: L.LayerGroup | null = null;
let pin: L.CircleMarker | null = null;

function escape(value: string): string {
    return value.replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
}

function renderMarkers(): void {
    if (!map || !markerLayer) {
        return;
    }

    markerLayer.clearLayers();

    for (const m of props.markers) {
        const popup = [
            `<strong>${escape(m.title)}</strong>`,
            m.subtitle
                ? `<div class="text-xs">${escape(m.subtitle)}</div>`
                : '',
            m.url
                ? `<a href="${escape(m.url)}" style="color:#B91C1C;text-decoration:underline">View details</a>`
                : '',
        ].join('');

        L.circleMarker([m.lat, m.lng], {
            radius: 8,
            color: '#ffffff',
            weight: 2,
            fillColor: m.colour,
            fillOpacity: 0.95,
        })
            .bindPopup(popup)
            .addTo(markerLayer);
    }
}

function placePin(lat: number, lng: number): void {
    if (!map) {
        return;
    }

    if (!pin) {
        pin = L.circleMarker([lat, lng], {
            radius: 10,
            color: '#7F1D1D',
            weight: 3,
            fillColor: '#DC2626',
            fillOpacity: 0.9,
        }).addTo(map);
    } else {
        pin.setLatLng([lat, lng]);
    }
}

onMounted(() => {
    if (!container.value) {
        return;
    }

    map = L.map(container.value, { scrollWheelZoom: false }).setView(
        props.center,
        props.zoom,
    );

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    markerLayer = L.layerGroup().addTo(map);
    renderMarkers();

    if (props.pickLat !== null && props.pickLng !== null) {
        placePin(props.pickLat, props.pickLng);
    }

    if (props.picker) {
        map.on('click', (e: L.LeafletMouseEvent) => {
            const lat = Number(e.latlng.lat.toFixed(6));
            const lng = Number(e.latlng.lng.toFixed(6));
            placePin(lat, lng);
            emit('update:pickLat', lat);
            emit('update:pickLng', lng);
        });
    }
});

watch(() => props.markers, renderMarkers, { deep: true });

watch(
    () => [props.pickLat, props.pickLng],
    ([lat, lng]) => {
        if (
            lat !== null &&
            lng !== null &&
            lat !== undefined &&
            lng !== undefined
        ) {
            placePin(lat, lng);
        }
    },
);

onBeforeUnmount(() => {
    map?.remove();
    map = null;
    pin = null;
});
</script>

<template>
    <div
        ref="container"
        :style="{ height }"
        class="z-0 w-full overflow-hidden rounded-xl border"
    />
</template>
