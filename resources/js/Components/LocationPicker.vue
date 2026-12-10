<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { Crosshair } from 'lucide-vue-next';

interface Props {
    latitude: number;
    longitude: number;
    radiusMeter?: number;
    readonly?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    radiusMeter: 100,
    readonly: false,
});

const emit = defineEmits<{
    'update:latitude': [val: number];
    'update:longitude': [val: number];
}>();

const mapContainer = ref<HTMLElement | null>(null);
let map: L.Map | null = null;
let marker: L.Marker | null = null;
let circle: L.Circle | null = null;

// Input titik koordinat manual
const showManual = ref(false);
const manualLat = ref(String(props.latitude));
const manualLng = ref(String(props.longitude));
const manualError = ref('');

const pinIcon = L.divIcon({
    className: '',
    html: '<div style="width:18px;height:18px;border-radius:9999px;background:#059669;border:3px solid #ffffff;box-shadow:0 2px 6px rgba(0,0,0,0.35);"></div>',
    iconSize: [18, 18],
    iconAnchor: [9, 9],
});

const updatePosition = (lat: number, lng: number, recenter = false) => {
    const fixedLat = Number(lat.toFixed(8));
    const fixedLng = Number(lng.toFixed(8));
    marker?.setLatLng([fixedLat, fixedLng]);
    circle?.setLatLng([fixedLat, fixedLng]);
    if (recenter && map) {
        map.setView([fixedLat, fixedLng], Math.max(map.getZoom(), 16));
    }
    manualLat.value = String(fixedLat);
    manualLng.value = String(fixedLng);
    emit('update:latitude', fixedLat);
    emit('update:longitude', fixedLng);
};

const applyManualCoords = () => {
    manualError.value = '';
    let latStr = manualLat.value.trim();
    let lngStr = manualLng.value.trim();

    // Dukung paste langsung format "lat, lng" dari Google Maps ke field Latitude
    if (latStr.includes(',')) {
        const parts = latStr.split(',').map((s) => s.trim());
        if (parts.length >= 2) {
            latStr = parts[0];
            lngStr = parts[1];
            manualLat.value = latStr;
            manualLng.value = lngStr;
        }
    }

    const lat = Number(latStr);
    const lng = Number(lngStr);
    if (Number.isNaN(lat) || Number.isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
        manualError.value = 'Koordinat tidak valid. Contoh: -7.424500 dan 111.022100';
        return;
    }
    updatePosition(lat, lng, true);
    showManual.value = false;
};

onMounted(() => {
    if (!mapContainer.value) return;

    map = L.map(mapContainer.value).setView([props.latitude, props.longitude], 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
        maxZoom: 19,
    }).addTo(map);

    marker = L.marker([props.latitude, props.longitude], {
        icon: pinIcon,
        draggable: !props.readonly,
    }).addTo(map);

    circle = L.circle([props.latitude, props.longitude], {
        radius: props.radiusMeter,
        color: '#059669',
        fillColor: '#10b981',
        fillOpacity: 0.15,
        weight: 2,
    }).addTo(map);

    if (!props.readonly) {
        marker.on('dragend', () => {
            const pos = marker?.getLatLng();
            if (pos) updatePosition(pos.lat, pos.lng);
        });

        map.on('click', (e: L.LeafletMouseEvent) => {
            updatePosition(e.latlng.lat, e.latlng.lng);
        });
    }
});

watch(
    () => [props.latitude, props.longitude, props.radiusMeter],
    ([lat, lng, radius]) => {
        marker?.setLatLng([lat, lng]);
        circle?.setLatLng([lat, lng]);
        circle?.setRadius(radius);
        manualLat.value = String(lat);
        manualLng.value = String(lng);
    },
);

onBeforeUnmount(() => {
    map?.remove();
    map = null;
});
</script>

<template>
    <div class="space-y-2">
        <div v-if="!readonly" class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] text-slate-500">Klik peta, geser pin, atau input koordinat secara manual.</span>
                <button
                    type="button"
                    @click="showManual = !showManual"
                    class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-3 text-xs font-bold text-amber-800 hover:bg-amber-100 dark:border-amber-800/60 dark:bg-amber-950/50 dark:text-amber-300"
                >
                    <Crosshair class="h-3.5 w-3.5" />
                    Input Koordinat Manual
                </button>
            </div>

            <div v-if="showManual" class="space-y-2 rounded-xl border border-amber-200 bg-amber-50/70 p-3 dark:border-amber-800/60 dark:bg-amber-950/30">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <input
                        v-model="manualLat"
                        type="text"
                        placeholder="Latitude (atau paste lat, lng)"
                        class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-900"
                    />
                    <input
                        v-model="manualLng"
                        type="text"
                        placeholder="Longitude (cth: 111.0221)"
                        class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs dark:border-slate-700 dark:bg-slate-900"
                    />
                    <button
                        type="button"
                        @click="applyManualCoords"
                        class="h-9 rounded-lg bg-[#12372A] px-3 text-xs font-semibold text-[#A3E635] hover:bg-[#0C261D]"
                    >
                        Terapkan Koordinat
                    </button>
                </div>
                <p v-if="manualError" class="text-[11px] font-medium text-rose-600">{{ manualError }}</p>
            </div>
        </div>

        <div
            ref="mapContainer"
            class="h-64 w-full overflow-hidden rounded-lg border border-slate-200 dark:border-slate-700"
        />
        <p class="text-[11px] text-slate-500 dark:text-slate-400">
            Lat: {{ latitude.toFixed(6) }} • Lng: {{ longitude.toFixed(6) }} • Radius: {{ radiusMeter }}m
        </p>
    </div>
</template>
