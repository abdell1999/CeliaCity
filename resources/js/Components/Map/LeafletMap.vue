<script setup lang="ts">
import AppButton from '@/Components/UI/AppButton.vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import type { SharedPageProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import L from 'leaflet';
import markerIcon2xUrl from 'leaflet/dist/images/marker-icon-2x.png';
import markerIconUrl from 'leaflet/dist/images/marker-icon.png';
import markerShadowUrl from 'leaflet/dist/images/marker-shadow.png';
import { MapPin } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

export interface MapMarker {
    id: string;
    lat: number;
    lng: number;
    title: string;
    subtitle?: string;
}

export interface LeafletMapProps {
    center: [number, number];
    zoom?: number;
    markers?: MapMarker[];
    polyline?: [number, number][];
    selectedId?: string | null;
    picker?: boolean;
    heightClass?: string;
    ariaLabel?: string;
}

const DEFAULT_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const DEFAULT_TILE_ATTRIBUTION = '&copy; OpenStreetMap contributors';

const props = withDefaults(defineProps<LeafletMapProps>(), {
    zoom: 14,
    markers: () => [],
    polyline: () => [],
    selectedId: null,
    picker: false,
    heightClass: 'h-[420px]',
    ariaLabel: 'Mapa interactivo',
});

const emit = defineEmits<{
    select: [id: string];
    'update:position': [coords: { lat: number; lng: number }];
}>();

const page = usePage<SharedPageProps>();
const { t } = useI18n();
const { allowsExternalMaps, setExternalMaps, openSettings } = useCookieConsent();
const containerRef = ref<HTMLElement | null>(null);
const canRenderMap = computed(() => props.picker || allowsExternalMaps.value);

const tileUrl = computed(() => {
    const configured = page.props.mapConfig?.tileUrl;
    return configured && configured.trim() !== '' ? configured : DEFAULT_TILE_URL;
});

const tileAttribution = computed(() => {
    const configured = page.props.mapConfig?.tileAttribution;
    return configured && configured.trim() !== '' ? configured : DEFAULT_TILE_ATTRIBUTION;
});

const defaultIcon = L.icon({
    iconRetinaUrl: markerIcon2xUrl,
    iconUrl: markerIconUrl,
    shadowUrl: markerShadowUrl,
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    tooltipAnchor: [16, -28],
    shadowSize: [41, 41],
});

const selectedIcon = L.divIcon({
    className: 'cc-leaflet-selected-pin',
    html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 42" width="32" height="42" aria-hidden="true"><path d="M16 1C7.716 1 1 7.716 1 16c0 10.6 13.09 23.82 13.647 24.374a1.92 1.92 0 0 0 2.706 0C17.91 39.82 31 26.6 31 16 31 7.716 24.284 1 16 1Z" fill="var(--cc-accent)" stroke="var(--cc-surface)" stroke-width="2.5"/><circle cx="16" cy="16" r="5.5" fill="var(--cc-accent-ink)"/></svg>',
    iconSize: [32, 42],
    iconAnchor: [16, 40],
    popupAnchor: [0, -34],
    tooltipAnchor: [14, -24],
});

let map: L.Map | null = null;
let tileLayer: L.TileLayer | null = null;
let markersLayer: L.LayerGroup | null = null;
let polylineLayer: L.Polyline | null = null;
let pickerMarker: L.Marker | null = null;
let resizeObserver: ResizeObserver | null = null;
const markerIndex = new Map<string, L.Marker>();

function buildPopupContent(marker: MapMarker): HTMLElement {
    const wrapper = document.createElement('div');
    wrapper.className = 'cc-map-popup';

    const titleEl = document.createElement('strong');
    titleEl.className = 'cc-map-popup__title';
    titleEl.textContent = marker.title;
    wrapper.appendChild(titleEl);

    if (marker.subtitle) {
        const subtitleEl = document.createElement('p');
        subtitleEl.className = 'cc-map-popup__subtitle';
        subtitleEl.textContent = marker.subtitle;
        wrapper.appendChild(subtitleEl);
    }

    return wrapper;
}

function buildTooltipContent(title: string): HTMLElement {
    const span = document.createElement('span');
    span.textContent = title;
    return span;
}

function roundCoord(value: number): number {
    return Number(value.toFixed(6));
}

function updatePickerMarker(lat: number, lng: number): void {
    if (!map) {
        return;
    }

    if (!pickerMarker) {
        pickerMarker = L.marker([lat, lng], {
            icon: defaultIcon,
            draggable: true,
            title: 'Ubicación seleccionada',
            alt: 'Ubicación seleccionada',
        }).addTo(map);

        pickerMarker.on('dragend', () => {
            if (!pickerMarker) {
                return;
            }
            const pos = pickerMarker.getLatLng();
            emit('update:position', {
                lat: roundCoord(pos.lat),
                lng: roundCoord(pos.lng),
            });
        });

        return;
    }

    const current = pickerMarker.getLatLng();
    if (Math.abs(current.lat - lat) > 1e-6 || Math.abs(current.lng - lng) > 1e-6) {
        pickerMarker.setLatLng([lat, lng]);
    }
}

function handleMapClick(event: L.LeafletMouseEvent): void {
    if (!props.picker) {
        return;
    }

    const lat = roundCoord(event.latlng.lat);
    const lng = roundCoord(event.latlng.lng);
    updatePickerMarker(lat, lng);
    emit('update:position', { lat, lng });
}

function removePickerMarker(): void {
    if (pickerMarker && map) {
        map.removeLayer(pickerMarker);
        pickerMarker = null;
    }
}

function syncMarkers(shouldFitBounds: boolean): void {
    if (!map || !markersLayer) {
        return;
    }

    markersLayer.clearLayers();
    markerIndex.clear();
    if (polylineLayer && map) {
        map.removeLayer(polylineLayer);
        polylineLayer = null;
    }

    if (props.picker) {
        updatePickerMarker(props.center[0], props.center[1]);
        return;
    }

    removePickerMarker();

    const latLngs: L.LatLngTuple[] = [];

    for (const item of props.markers) {
        if (!Number.isFinite(item.lat) || !Number.isFinite(item.lng)) {
            continue;
        }

        const isSelected = props.selectedId === item.id;
        const marker = L.marker([item.lat, item.lng], {
            icon: isSelected ? selectedIcon : defaultIcon,
            zIndexOffset: isSelected ? 500 : 0,
            title: item.title,
            alt: item.title,
        });

        marker.bindPopup(buildPopupContent(item), {
            closeButton: true,
            maxWidth: 260,
        });
        marker.bindTooltip(buildTooltipContent(item.title), {
            direction: 'top',
        });

        marker.on('click', () => {
            emit('select', item.id);
        });

        marker.addTo(markersLayer);
        markerIndex.set(item.id, marker);
        latLngs.push([item.lat, item.lng]);
    }

    if (!props.picker && props.polyline.length >= 2) {
        const accentColor =
            getComputedStyle(document.documentElement).getPropertyValue('--cc-accent').trim() || '#2563eb';
        polylineLayer = L.polyline(props.polyline, {
            color: accentColor,
            weight: 4,
            opacity: 0.85,
            lineJoin: 'round',
        }).addTo(map);
    }

    if (!shouldFitBounds) {
        return;
    }

    if (latLngs.length === 1) {
        map.setView(latLngs[0], props.zoom, { animate: true });
    } else if (latLngs.length > 1) {
        const bounds = L.latLngBounds(latLngs);
        map.fitBounds(bounds, {
            padding: [36, 36],
            maxZoom: Math.max(props.zoom, 15),
            animate: true,
        });
    } else {
        map.setView(props.center, props.zoom, { animate: true });
    }
}

function syncSelection(nextId: string | null, panToSelected: boolean): void {
    for (const [id, marker] of markerIndex.entries()) {
        const isSelected = nextId === id;
        marker.setIcon(isSelected ? selectedIcon : defaultIcon);
        marker.setZIndexOffset(isSelected ? 500 : 0);
    }

    if (!panToSelected || !map || !nextId) {
        return;
    }

    const active = markerIndex.get(nextId);
    if (active) {
        map.panTo(active.getLatLng(), { animate: true });
    }
}

const markersSignature = computed(() =>
    [
        ...props.markers.map((m) => `${m.id}:${m.lat}:${m.lng}:${m.title}:${m.subtitle ?? ''}`),
        'poly:' + props.polyline.map(([lat, lng]) => `${lat},${lng}`).join(';'),
    ].join('|'),
);

function mountMap(): void {
    if (typeof window === 'undefined' || !containerRef.value || map) {
        return;
    }

    map = L.map(containerRef.value, {
        center: props.center,
        zoom: props.zoom,
        scrollWheelZoom: true,
    });

    tileLayer = L.tileLayer(tileUrl.value, {
        attribution: tileAttribution.value,
        maxZoom: 19,
    }).addTo(map);

    markersLayer = L.layerGroup().addTo(map);
    map.on('click', handleMapClick);

    syncMarkers(props.markers.length > 0 && !props.picker);

    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(() => {
            map?.invalidateSize({ animate: false });
        });
        resizeObserver.observe(containerRef.value);
    }

    window.requestAnimationFrame(() => {
        map?.invalidateSize({ animate: false });
    });
}

function destroyMap(): void {
    resizeObserver?.disconnect();
    resizeObserver = null;

    if (map) {
        map.off('click', handleMapClick);
        map.remove();
        map = null;
    }

    tileLayer = null;
    markersLayer = null;
    polylineLayer = null;
    pickerMarker = null;
    markerIndex.clear();
}

onMounted(() => {
    if (canRenderMap.value) {
        mountMap();
    }
});

watch(canRenderMap, async (allowed) => {
    if (allowed) {
        await nextTick();
        mountMap();
    } else {
        destroyMap();
    }
});

watch(markersSignature, () => {
    if (!map) {
        return;
    }
    syncMarkers(!props.picker);
});

watch(
    () => props.selectedId,
    (nextId) => {
        if (!map || props.picker) {
            return;
        }
        syncSelection(nextId, true);
    },
);

watch(
    () => [props.center[0], props.center[1], props.zoom] as const,
    ([lat, lng, zoom]) => {
        if (!map) {
            return;
        }

        if (props.picker) {
            updatePickerMarker(lat, lng);
        }

        const currentCenter = map.getCenter();
        const centerChanged =
            Math.abs(currentCenter.lat - lat) > 1e-6 || Math.abs(currentCenter.lng - lng) > 1e-6;
        const zoomChanged = map.getZoom() !== zoom;

        if (centerChanged || zoomChanged) {
            map.setView([lat, lng], zoom, { animate: true });
        }
    },
);

watch(
    () => props.picker,
    () => {
        if (!map) {
            return;
        }
        syncMarkers(false);
    },
);

watch(
    () => [tileUrl.value, tileAttribution.value] as const,
    ([nextUrl, nextAttribution]) => {
        if (!map) {
            return;
        }

        if (tileLayer) {
            map.removeLayer(tileLayer);
        }

        tileLayer = L.tileLayer(nextUrl, {
            attribution: nextAttribution,
            maxZoom: 19,
        }).addTo(map);
    },
);

onBeforeUnmount(() => {
    destroyMap();
});
</script>

<template>
    <div
        class="cc-leaflet-shell relative w-full overflow-hidden rounded-[var(--cc-radius)] bg-[var(--cc-surface-muted)]"
        :class="props.heightClass"
        role="region"
        :aria-label="props.ariaLabel"
    >
        <div v-if="canRenderMap" ref="containerRef" class="h-full w-full" />
        <div
            v-else
            class="flex h-full w-full flex-col items-center justify-center gap-3 border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-6 py-8 text-center"
        >
            <div class="flex h-11 w-11 items-center justify-center rounded-full border border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-accent)]">
                <MapPin class="h-5 w-5" aria-hidden="true" />
            </div>
            <div class="max-w-md space-y-1">
                <p class="font-display text-base font-semibold text-[var(--cc-ink)]">
                    {{ t('legal.mapBlockedTitle') }}
                </p>
                <p class="text-sm text-[var(--cc-muted)]">
                    {{ t('legal.mapBlockedBody') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                <AppButton variant="primary" size="sm" @click="setExternalMaps(true)">
                    {{ t('legal.loadMap') }}
                </AppButton>
                <AppButton variant="secondary" size="sm" @click="openSettings">
                    {{ t('legal.manageCookies') }}
                </AppButton>
            </div>
        </div>
    </div>
</template>

<style scoped>
.cc-leaflet-shell :deep(.leaflet-container) {
    font-family: var(--cc-font-sans);
    background-color: var(--cc-surface-muted);
    color: var(--cc-ink);
}

.cc-leaflet-shell :deep(.cc-leaflet-selected-pin) {
    background: transparent;
    border: 0;
    filter: drop-shadow(0 4px 8px color-mix(in srgb, #000000 28%, transparent));
}

.cc-leaflet-shell :deep(.leaflet-control-zoom) {
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius);
    overflow: hidden;
    box-shadow: none;
}

.cc-leaflet-shell :deep(.leaflet-control-zoom a) {
    background-color: var(--cc-surface);
    color: var(--cc-ink);
    border-bottom-color: var(--cc-border);
}

.cc-leaflet-shell :deep(.leaflet-control-zoom a:hover),
.cc-leaflet-shell :deep(.leaflet-control-zoom a:focus-visible) {
    background-color: var(--cc-surface-muted);
    color: var(--cc-accent);
}

.cc-leaflet-shell :deep(.leaflet-control-attribution) {
    background-color: color-mix(in srgb, var(--cc-surface) 88%, transparent);
    color: var(--cc-muted);
    font-size: 0.6875rem;
}

.cc-leaflet-shell :deep(.leaflet-control-attribution a) {
    color: var(--cc-accent);
}

.cc-leaflet-shell :deep(.leaflet-popup-content-wrapper),
.cc-leaflet-shell :deep(.leaflet-popup-tip) {
    background-color: var(--cc-surface);
    color: var(--cc-ink);
    border: 1px solid var(--cc-border);
    box-shadow: 0 8px 24px color-mix(in srgb, #000000 18%, transparent);
}

.cc-leaflet-shell :deep(.leaflet-popup-content-wrapper) {
    border-radius: var(--cc-radius);
}

.cc-leaflet-shell :deep(.cc-map-popup__title) {
    display: block;
    font-family: var(--cc-font-display);
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--cc-ink);
}

.cc-leaflet-shell :deep(.cc-map-popup__subtitle) {
    margin: 0.25rem 0 0;
    font-size: 0.75rem;
    line-height: 1.4;
    color: var(--cc-muted);
}

.cc-leaflet-shell :deep(.leaflet-tooltip) {
    background-color: var(--cc-surface);
    color: var(--cc-ink);
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius);
    box-shadow: none;
    font-size: 0.75rem;
    font-weight: 500;
}

.cc-leaflet-shell :deep(.leaflet-tooltip-top::before) {
    border-top-color: var(--cc-border);
}
</style>
