import * as maptilersdk from '@maptiler/sdk';
import '@maptiler/sdk/dist/maptiler-sdk.css';

/**
 * Peta poligon batas wilayah di halaman admin (PBI-02 / FR-02 — SCRUM-43 CRIT-03).
 * Data GeoJSON disisipkan server di <script type="application/json" id="region-boundary-data">;
 * wilayah 3T diwarnai oranye, wilayah terpilih diberi garis tebal, klik poligon membuka detailnya.
 */

const OSM_RASTER_STYLE = {
    version: 8,
    sources: {
        osm: {
            type: 'raster',
            tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
            tileSize: 256,
            attribution: '© OpenStreetMap contributors',
        },
    },
    layers: [{ id: 'osm', type: 'raster', source: 'osm', minzoom: 0, maxzoom: 19 }],
};

const INDONESIA_BOUNDS = [[94.5, -11.5], [141.5, 6.5]];

/** Kotak pembatas [[minLng, minLat], [maxLng, maxLat]] dari daftar fitur, atau null bila kosong. */
function featureBounds(features) {
    let minLng = Infinity;
    let minLat = Infinity;
    let maxLng = -Infinity;
    let maxLat = -Infinity;

    const visit = (coords) => {
        if (!Array.isArray(coords) || coords.length === 0) return;
        if (typeof coords[0] === 'number' && typeof coords[1] === 'number') {
            minLng = Math.min(minLng, coords[0]);
            maxLng = Math.max(maxLng, coords[0]);
            minLat = Math.min(minLat, coords[1]);
            maxLat = Math.max(maxLat, coords[1]);

            return;
        }
        coords.forEach(visit);
    };

    features.forEach((feature) => {
        if (feature?.geometry?.coordinates) {
            visit(feature.geometry.coordinates);
        }
    });

    return Number.isFinite(minLng) ? [[minLng, minLat], [maxLng, maxLat]] : null;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text ?? '');

    return div.innerHTML;
}

function parseBoundaryData(dataEl) {
    try {
        const parsed = JSON.parse(dataEl.textContent || '{}');
        if (parsed && Array.isArray(parsed.features)) {
            return parsed;
        }
    } catch (err) {
        console.warn('[regionBoundaryMap] Gagal mengurai GeoJSON wilayah:', err);
    }

    return { type: 'FeatureCollection', features: [] };
}

function renderRegionLayers(map, data, selectedId) {
    if (map.getSource('regions')) {
        map.getSource('regions').setData(data);
    } else {
        map.addSource('regions', { type: 'geojson', data, promoteId: 'id' });
    }

    if (!map.getLayer('regions-fill')) {
        map.addLayer({
            id: 'regions-fill',
            type: 'fill',
            source: 'regions',
            paint: {
                'fill-color': ['case', ['get', 'is_3t'], '#FF5C2A', '#64748B'],
                'fill-opacity': [
                    'case',
                    ['==', ['get', 'id'], selectedId], 0.45,
                    ['boolean', ['feature-state', 'hover'], false], 0.35,
                    0.18,
                ],
            },
        });
    }

    if (!map.getLayer('regions-line')) {
        map.addLayer({
            id: 'regions-line',
            type: 'line',
            source: 'regions',
            paint: {
                'line-color': ['case', ['get', 'is_3t'], '#EA4A18', '#475569'],
                'line-width': 1.25,
            },
        });
    }

    if (!map.getLayer('regions-selected')) {
        map.addLayer({
            id: 'regions-selected',
            type: 'line',
            source: 'regions',
            filter: ['==', ['get', 'id'], selectedId],
            paint: { 'line-color': '#14171F', 'line-width': 3 },
        });
    }
}

export function initRegionBoundaryMap() {
    const container = document.getElementById('region-boundary-map');
    const dataEl = document.getElementById('region-boundary-data');
    if (!container || !dataEl || container.dataset.mapInitialized === '1') return;

    container.dataset.mapInitialized = '1';

    // Pastikan dimensi container non-zero sebelum MapTiler menginisialisasi kanvas WebGL.
    if (container.clientHeight < 200) {
        container.style.height = '460px';
        container.style.minHeight = '460px';
    }

    const data = parseBoundaryData(dataEl);
    const selectedId = Number(container.dataset.selectedId) || 0;
    const selectUrl = container.dataset.selectUrl;

    const apiKey = import.meta.env.VITE_MAPTILER_API_KEY;
    if (apiKey) {
        maptilersdk.config.apiKey = apiKey;
    }

    let usingFallbackStyle = !apiKey;

    const map = new maptilersdk.Map({
        container,
        style: apiKey ? maptilersdk.MapStyle.DATAVIZ : OSM_RASTER_STYLE,
        bounds: INDONESIA_BOUNDS,
        fitBoundsOptions: { padding: 24 },
        navigationControl: true,
        geolocateControl: false,
        maptilerLogo: false,
    });

    const selectedFeatures = data.features.filter((f) => Number(f.properties?.id) === selectedId);
    const initialBounds = featureBounds(selectedFeatures.length ? selectedFeatures : data.features);

    const fitToTarget = (duration = 0) => {
        if (initialBounds) {
            map.fitBounds(initialBounds, { padding: 40, maxZoom: 10, duration });
        } else {
            map.fitBounds(INDONESIA_BOUNDS, { padding: 24, duration });
        }
    };

    let interactionsBound = false;

    const hydrateMap = () => {
        renderRegionLayers(map, data, selectedId);
        map.resize();
        fitToTarget(0);

        if (!interactionsBound) {
            bindInteractions(map, selectUrl);
            interactionsBound = true;
        }
    };

    map.on('load', () => {
        hydrateMap();
        requestAnimationFrame(() => map.resize());
        setTimeout(() => {
            map.resize();
            fitToTarget(0);
        }, 180);
    });

    map.on('style.load', () => {
        renderRegionLayers(map, data, selectedId);
        map.resize();
    });

    // Fallback otomatis ke raster OSM bila style MapTiler gagal dimuat (API key tidak valid / jaringan).
    map.on('error', (event) => {
        if (!usingFallbackStyle && event?.error && !map.isStyleLoaded()) {
            usingFallbackStyle = true;
            map.setStyle(OSM_RASTER_STYLE);
        }
    });

    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => map.resize());
        observer.observe(container);
    }

    window.addEventListener('resize', () => map.resize());

    const resetBtn = document.getElementById('btn-region-map-reset');
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            const allBounds = featureBounds(data.features);
            if (allBounds) {
                map.fitBounds(allBounds, { padding: 40, maxZoom: 10, duration: 500 });
            } else {
                map.fitBounds(INDONESIA_BOUNDS, { padding: 24, duration: 500 });
            }
        });
    }
}

function bindInteractions(map, selectUrl) {
    const tooltip = new maptilersdk.Popup({ closeButton: false, closeOnClick: false, offset: 8 });
    let hoveredId = null;

    const setHover = (id) => {
        if (!map.getSource('regions')) return;
        if (hoveredId !== null) {
            map.setFeatureState({ source: 'regions', id: hoveredId }, { hover: false });
        }
        hoveredId = id;
        if (id !== null) {
            map.setFeatureState({ source: 'regions', id }, { hover: true });
        }
    };

    map.on('mousemove', 'regions-fill', (e) => {
        const feature = e.features?.[0];
        if (!feature) return;
        const props = feature.properties;
        map.getCanvas().style.cursor = 'pointer';
        setHover(props.id);
        const tag = props.is_3t ? ' · 3T' : '';
        tooltip
            .setLngLat(e.lngLat)
            .setHTML(`<div class="text-[11px] font-semibold text-[#14171F]">${escapeHtml(props.name)}</div>`
                + `<div class="text-[10px] text-slate-500 font-mono">${escapeHtml(props.code)}${tag}</div>`)
            .addTo(map);
    });

    map.on('mouseleave', 'regions-fill', () => {
        map.getCanvas().style.cursor = '';
        setHover(null);
        tooltip.remove();
    });

    map.on('click', 'regions-fill', (e) => {
        const feature = e.features?.[0];
        if (!selectUrl || !feature) return;
        const url = new URL(selectUrl, window.location.origin);
        url.searchParams.set('id', feature.properties.id);
        window.location.assign(url.toString());
    });
}
