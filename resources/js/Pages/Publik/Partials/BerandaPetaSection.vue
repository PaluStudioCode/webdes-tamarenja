<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIconUrl from 'leaflet/dist/images/marker-icon.png';
import markerIconRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadowUrl from 'leaflet/dist/images/marker-shadow.png';
import {
    Clock,
    Compass,
    ExternalLink,
    Layers,
    LocateFixed,
    Map as MapIcon,
    MapPin,
    Navigation,
} from 'lucide-vue-next';
import {
    TAMARENJA_BOUNDARY_POLYGON,
    TAMARENJA_CENTER,
} from './tamarenjaBoundary';

// Resolusi path ikon marker bawaan Leaflet pada bundler Vite
if (L?.Icon?.Default) {
    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        iconUrl: markerIconUrl,
        iconRetinaUrl: markerIconRetinaUrl,
        shadowUrl: markerShadowUrl,
    });
}

const props = defineProps({
    namaDesa: {
        type: String,
        required: true,
    },
    profil: {
        type: Object,
        required: true,
    },
});

const mapType = ref('m'); // 'm' = Peta Jalan, 'k' = Satelit Hybrid
const mapContainerRef = ref(null);

let mapInstance = null;
let roadmapLayer = null;
let satelliteLayer = null;
let boundaryLayer = null;
let resizeObserver = null;
let initialInvalidateTimer = null;
let hasFittedInitialBounds = false;

const kecamatan = computed(() => props.profil?.kecamatan || 'Sindue Tobata');
const kabupaten = computed(() => props.profil?.kabupaten || 'Donggala');
const provinsi = computed(() => props.profil?.provinsi || 'Sulawesi Tengah');

const lokasiQuery = computed(
    () =>
        `Desa ${props.namaDesa}, Kecamatan ${kecamatan.value}, Kabupaten ${kabupaten.value}, ${provinsi.value}`,
);

const googleMapsSearchUrl = computed(
    () =>
        `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(lokasiQuery.value)}`,
);

const googleMapsDirectionsUrl = computed(
    () =>
        `https://www.google.com/maps/dir/?api=1&destination=${TAMARENJA_CENTER.lat},${TAMARENJA_CENTER.lng}`,
);

const daftarDusun = computed(() => {
    if (Array.isArray(props.profil?.daftar_dusun) && props.profil.daftar_dusun.length > 0) {
        return props.profil.daftar_dusun;
    }
    return ['Dusun I (Katandona)', 'Dusun II (Sinente)', 'Dusun III (Irigasi)'];
});

function getBoundaryStyle(mode) {
    return mode === 'k'
        ? {
              color: '#f87171',
              weight: 2.5,
              dashArray: '6 4',
              fillColor: '#ef4444',
              fillOpacity: 0.16,
          }
        : {
              color: '#dc2626',
              weight: 2.5,
              dashArray: '6 4',
              fillColor: '#ef4444',
              fillOpacity: 0.12,
          };
}

function applyActiveLayer(mode) {
    if (!mapInstance || !roadmapLayer || !satelliteLayer) {
        return;
    }

    if (mode === 'k') {
        if (mapInstance.hasLayer(roadmapLayer)) {
            mapInstance.removeLayer(roadmapLayer);
        }
        if (!mapInstance.hasLayer(satelliteLayer)) {
            satelliteLayer.addTo(mapInstance);
        }
    } else {
        if (mapInstance.hasLayer(satelliteLayer)) {
            mapInstance.removeLayer(satelliteLayer);
        }
        if (!mapInstance.hasLayer(roadmapLayer)) {
            roadmapLayer.addTo(mapInstance);
        }
    }

    if (boundaryLayer && typeof boundaryLayer.setStyle === 'function') {
        boundaryLayer.setStyle(getBoundaryStyle(mode));
    }
}

function getBoundaryPadding() {
    if (typeof window !== 'undefined' && window.innerWidth < 640) {
        return [16, 16];
    }
    return [24, 24];
}

function fitBoundary(animate = false) {
    if (!mapInstance) {
        return;
    }

    if (
        boundaryLayer &&
        typeof boundaryLayer.getBounds === 'function' &&
        typeof mapInstance.fitBounds === 'function'
    ) {
        mapInstance.fitBounds(boundaryLayer.getBounds(), {
            padding: getBoundaryPadding(),
            animate,
        });
        return;
    }

    if (typeof mapInstance.setView === 'function') {
        mapInstance.setView([TAMARENJA_CENTER.lat, TAMARENJA_CENTER.lng], 13, {
            animate,
        });
    }
}

function recenterMap() {
    if (!mapInstance) {
        return;
    }

    if (typeof mapInstance.invalidateSize === 'function') {
        mapInstance.invalidateSize({ animate: false });
    }

    fitBoundary(true);
}

watch(mapType, (nextMode) => {
    applyActiveLayer(nextMode);
});

onMounted(() => {
    if (!mapContainerRef.value) {
        return;
    }

    try {
        mapInstance = L.map(mapContainerRef.value, {
            center: [TAMARENJA_CENTER.lat, TAMARENJA_CENTER.lng],
            zoom: 13,
            scrollWheelZoom: false,
        });

        roadmapLayer = L.tileLayer(
            'https://mt{s}.google.com/vt/lyrs=m&hl=id&x={x}&y={y}&z={z}',
            {
                subdomains: ['0', '1', '2', '3'],
                maxZoom: 20,
                attribution: '&copy; Google Maps',
            },
        );

        satelliteLayer = L.tileLayer(
            'https://mt{s}.google.com/vt/lyrs=y&hl=id&x={x}&y={y}&z={z}',
            {
                subdomains: ['0', '1', '2', '3'],
                maxZoom: 20,
                attribution: '&copy; Google Maps',
            },
        );

        applyActiveLayer(mapType.value);

        // Poligon Batas Wilayah Administratif Resmi Desa Tamarenja (Kemendagri 72.03.25.2004)
        boundaryLayer = L.polygon(
            TAMARENJA_BOUNDARY_POLYGON,
            getBoundaryStyle(mapType.value),
        ).addTo(mapInstance);

        boundaryLayer.bindTooltip(
            `Batas Wilayah Desa ${props.namaDesa}`,
            { sticky: true },
        );

        if (
            mapContainerRef.value.clientWidth > 0 &&
            mapContainerRef.value.clientHeight > 0
        ) {
            fitBoundary(false);
            hasFittedInitialBounds = true;
        }

        const marker = L.marker([
            TAMARENJA_CENTER.lat,
            TAMARENJA_CENTER.lng,
        ]).addTo(mapInstance);
        marker.bindTooltip(`Desa ${props.namaDesa}`, {
            direction: 'top',
            offset: [0, -32],
        });

        const refreshMapSize = () => {
            if (!mapInstance || !mapContainerRef.value) {
                return;
            }
            const { clientWidth, clientHeight } = mapContainerRef.value;
            if (clientWidth <= 0 || clientHeight <= 0) {
                return;
            }
            if (typeof mapInstance.invalidateSize === 'function') {
                mapInstance.invalidateSize({ animate: false });
            }
            if (!hasFittedInitialBounds) {
                fitBoundary(false);
                hasFittedInitialBounds = true;
            }
        };

        if (typeof ResizeObserver !== 'undefined') {
            resizeObserver = new ResizeObserver(() => {
                refreshMapSize();
            });
            resizeObserver.observe(mapContainerRef.value);
        }

        initialInvalidateTimer = setTimeout(() => {
            refreshMapSize();
        }, 250);
    } catch {
        // Fallback aman pada environment non-DOM/JSDOM
    }
});

onBeforeUnmount(() => {
    if (initialInvalidateTimer) {
        clearTimeout(initialInvalidateTimer);
        initialInvalidateTimer = null;
    }
    if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
    }
    if (mapInstance) {
        mapInstance.remove();
        mapInstance = null;
        roadmapLayer = null;
        satelliteLayer = null;
        boundaryLayer = null;
    }
    hasFittedInitialBounds = false;
});
</script>

<template>
    <!-- Seksi 7: Peta Wilayah & Lokasi Kantor Desa (#peta) -->
    <section
        id="peta"
        data-testid="beranda-peta-section"
        class="scroll-mt-24 space-y-8 border-t border-slate-200 pt-12 scroll-reveal"
    >
        <div class="mx-auto max-w-3xl space-y-1.5 text-center">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                Lokasi &amp; Wilayah
            </p>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Peta Wilayah Desa {{ namaDesa }}
            </h2>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Kolom Kiri (8 Cols): Wadah Peta Interaktif + Poligon Batas Desa Resmi -->
            <div
                class="flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white lg:col-span-8"
            >
                <!-- Toolbar Peta: Nama Lokasi, Switch Peta/Satelit & Pusatkan -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3"
                >
                    <div class="flex min-w-0 items-center gap-2 text-xs font-medium text-slate-700">
                        <MapPin class="h-4 w-4 shrink-0 text-blue-700" />
                        <span class="truncate">
                            Desa {{ namaDesa }}, Kec. {{ kecamatan }}, Kab. {{ kabupaten }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            data-testid="btn-map-recenter"
                            title="Pusatkan kembali ke batas wilayah Desa Tamarenja"
                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
                            @click="recenterMap"
                        >
                            <LocateFixed class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Pusatkan</span>
                        </button>

                        <div
                            class="inline-flex rounded-md border border-slate-200 bg-white p-0.5 text-xs"
                            role="group"
                            aria-label="Mode tampilan peta"
                        >
                            <button
                                type="button"
                                data-testid="btn-map-roadmap"
                                :aria-pressed="mapType === 'm'"
                                :class="[
                                    'inline-flex items-center gap-1.5 rounded px-2.5 py-1 font-medium transition-colors',
                                    mapType === 'm'
                                        ? 'bg-blue-700 text-white'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                ]"
                                @click="mapType = 'm'"
                            >
                                <MapIcon class="h-3.5 w-3.5" />
                                <span>Peta</span>
                            </button>
                            <button
                                type="button"
                                data-testid="btn-map-satellite"
                                :aria-pressed="mapType === 'k'"
                                :class="[
                                    'inline-flex items-center gap-1.5 rounded px-2.5 py-1 font-medium transition-colors',
                                    mapType === 'k'
                                        ? 'bg-blue-700 text-white'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                ]"
                                @click="mapType = 'k'"
                            >
                                <Layers class="h-3.5 w-3.5" />
                                <span>Satelit</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Kanvas Peta Leaflet (isolated z-0 agar tidak menimpa navbar/modal) -->
                <div
                    ref="mapContainerRef"
                    data-testid="beranda-peta-canvas"
                    :data-map-mode="mapType"
                    data-has-boundary="true"
                    :aria-label="`Peta Wilayah Desa ${namaDesa}`"
                    class="isolate relative z-0 h-[340px] min-h-[340px] w-full shrink-0 bg-slate-100 sm:h-[400px] sm:min-h-[400px] lg:h-auto lg:min-h-[420px] lg:flex-1 lg:shrink"
                ></div>
            </div>

            <!-- Kolom Kanan (4 Cols): Informasi Lokasi Kantor Desa & Tombol Navigasi -->
            <div
                class="flex flex-col justify-between rounded-lg border border-slate-200 bg-white p-6 lg:col-span-4"
            >
                <div class="space-y-5">
                    <div class="space-y-1 border-b border-slate-100 pb-4">
                        <h3 class="text-base font-semibold text-slate-900">
                            Kantor Pemerintah Desa {{ namaDesa }}
                        </h3>
                        <p class="text-xs text-slate-500">
                            Kec. {{ kecamatan }}, Kab. {{ kabupaten }}, {{ provinsi }}
                        </p>
                    </div>

                    <dl class="space-y-4 text-sm">
                        <div class="flex items-start gap-3">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">
                                    Alamat Kantor Desa
                                </dt>
                                <dd class="mt-0.5 text-sm leading-relaxed text-slate-700">
                                    {{
                                        profil.alamat_kantor ||
                                        'Jl. Hi. Paggaru No. 80 Tamarenja Kode Pos 94343'
                                    }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <Clock class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">
                                    Jam Pelayanan
                                </dt>
                                <dd class="mt-0.5 text-sm text-slate-700">
                                    {{
                                        profil.jam_pelayanan ||
                                        'Senin - Jumat, 08.00 - 15.30 WITA'
                                    }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <Compass class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                            <div class="min-w-0 flex-1">
                                <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">
                                    Cakupan Wilayah Dusun
                                </dt>
                                <dd class="mt-1.5 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="(dusun, idx) in daftarDusun"
                                        :key="idx"
                                        class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700"
                                    >
                                        {{ dusun }}
                                    </span>
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <!-- Tombol Aksi Google Maps -->
                <div class="mt-6 space-y-2.5 border-t border-slate-100 pt-5">
                    <a
                        :href="googleMapsDirectionsUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-testid="btn-peta-petunjuk-arah"
                        class="inline-flex h-11 min-h-[44px] w-full items-center justify-center gap-2 rounded-md bg-blue-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-700 focus:ring-offset-1"
                    >
                        <Navigation class="h-4 w-4" />
                        <span>Petunjuk Arah (Google Maps)</span>
                    </a>

                    <a
                        :href="googleMapsSearchUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-testid="btn-peta-buka-maps"
                        class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-md border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900"
                    >
                        <ExternalLink class="h-3.5 w-3.5" />
                        <span>Buka Peta Lebih Besar</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</template>
