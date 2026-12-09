import * as maptilersdk from '@maptiler/sdk';

/**
 * Peta poligon batas wilayah di halaman admin (PBI-02 / FR-02).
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
    let minLng = Infinity, minLat = Infinity, maxLng = -Infinity, maxLat = -Infinity;

    const visit = (coords) => {
        if (typeof coords[0] === 'number') {
            minLng = Math.min(minLng, coords[0]);
            maxLng = Math.max(maxLng, coords[0]);
            minLat = Math.min(minLat, coords[1]);
            maxLat = Math.max(maxLat, coords[1]);

            return;
        }
        coords.forEach(visit);
    };
    features.forEach((feature) => visit(feature.geometry.coordinates));

    return Number.isFinite(minLng) ? [[minLng, minLat], [maxLng, maxLat]] : null;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;

    return div.innerHTML;
}

export function initRegionBoundaryMap() {
    const container = document.getElementById('region-boundary-map');
    const dataEl = document.getElementById('region-boundary-data');
    if (!container || !dataEl) return;

    const data = JSON.parse(dataEl.textContent);
    const selectedId = Number(container.dataset.selectedId) || 0;
    const selectUrl = container.dataset.selectUrl;

    const apiKey = import.meta.env.VITE_MAPTILER_API_KEY;
    if (apiKey) {
        maptilersdk.config.apiKey = apiKey;
    }

    const map = new maptilersdk.Map({
        container,
        style: apiKey ? maptilersdk.MapStyle.DATAVIZ : OSM_RASTER_STYLE,
        bounds: INDONESIA_BOUNDS,
        navigationControl: true,
        geolocateControl: false,
        maptilerLogo: false,
    });

    map.on('load', () => {
        map.addSource('regions', { type: 'geojson', data, promoteId: 'id' });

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
        map.addLayer({
            id: 'regions-line',
            type: 'line',
            source: 'regions',
            paint: {
                'line-color': ['case', ['get', 'is_3t'], '#EA4A18', '#475569'],
                'line-width': 1,
            },
        });
        map.addLayer({
            id: 'regions-selected',
            type: 'line',
            source: 'regions',
            filter: ['==', ['get', 'id'], selectedId],
            paint: { 'line-color': '#14171F', 'line-width': 3 },
        });

        const selected = data.features.filter((f) => f.properties.id === selectedId);
        const bounds = featureBounds(selected.length ? selected : data.features);
        if (bounds) {
            map.fitBounds(bounds, { padding: 40, maxZoom: 10, duration: 0 });
        }

        bindInteractions(map, selectUrl);
    });
}

function bindInteractions(map, selectUrl) {
    const tooltip = new maptilersdk.Popup({ closeButton: false, closeOnClick: false, offset: 8 });
    let hoveredId = null;

    const setHover = (id) => {
        if (hoveredId !== null) {
            map.setFeatureState({ source: 'regions', id: hoveredId }, { hover: false });
        }
        hoveredId = id;
        if (id !== null) {
            map.setFeatureState({ source: 'regions', id }, { hover: true });
        }
    };

    map.on('mousemove', 'regions-fill', (e) => {
        const props = e.features[0].properties;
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
        if (!selectUrl) return;
        const url = new URL(selectUrl, window.location.origin);
        url.searchParams.set('id', e.features[0].properties.id);
        window.location.assign(url.toString());
    });
}
