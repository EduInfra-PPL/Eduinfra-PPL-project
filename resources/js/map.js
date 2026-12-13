import * as maptilersdk from '@maptiler/sdk';
import '@maptiler/sdk/dist/maptiler-sdk.css';

// Basemap style definitions (Vector MapTiler styles & External Raster Services)
const BASEMAP_STYLES = {
    'osm': maptilersdk.MapStyle.OPENSTREETMAP,
    'satellite': maptilersdk.MapStyle.SATELLITE,
    'hybrid': maptilersdk.MapStyle.HYBRID,
    'street': maptilersdk.MapStyle.STREETS,
    'topo': maptilersdk.MapStyle.TOPO,
    'outdoor': maptilersdk.MapStyle.OUTDOOR,
    'terang': maptilersdk.MapStyle.BRIGHT,
    'dataviz': maptilersdk.MapStyle.DATAVIZ,
    'esri-imagery': {
        version: 8,
        sources: {
            'esri-imagery-source': {
                type: 'raster',
                tiles: [
                    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                ],
                tileSize: 256,
            },
        },
        layers: [
            {
                id: 'esri-imagery-layer',
                type: 'raster',
                source: 'esri-imagery-source',
                minzoom: 0,
                maxzoom: 19,
            },
        ],
    },
    'esri-topo': {
        version: 8,
        sources: {
            'esri-topo-source': {
                type: 'raster',
                tiles: [
                    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
                ],
                tileSize: 256,
            },
        },
        layers: [
            {
                id: 'esri-topo-layer',
                type: 'raster',
                source: 'esri-topo-source',
                minzoom: 0,
                maxzoom: 19,
            },
        ],
    },
    'esri-gray': {
        version: 8,
        sources: {
            'esri-gray-source': {
                type: 'raster',
                tiles: [
                    'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}',
                ],
                tileSize: 256,
            },
        },
        layers: [
            {
                id: 'esri-gray-layer',
                type: 'raster',
                source: 'esri-gray-source',
                minzoom: 0,
                maxzoom: 19,
            },
        ],
    },
    'big-rupabumi': {
        version: 8,
        sources: {
            'big-rbi-source': {
                type: 'raster',
                tiles: [
                    'https://geoservices.big.go.id/rbi/rest/services/KARTOGRAFI/RBI_50K_KARTOGRAFI/MapServer/tile/{z}/{y}/{x}',
                ],
                tileSize: 256,
            },
        },
        layers: [
            {
                id: 'big-rbi-layer',
                type: 'raster',
                source: 'big-rbi-source',
                minzoom: 0,
                maxzoom: 19,
            },
        ],
    },
};

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = String(value ?? '');

    return div.innerHTML;
}

function parseDashboardMapData() {
    const el = document.getElementById('dashboard-map-data');
    const empty = {
        reports: { type: 'FeatureCollection', features: [] },
        schools_3t: { type: 'FeatureCollection', features: [] },
        regions_3t_url: '/api/v1/regions/geojson?is_3t=1&simplify=0.01',
        focused_report_id: null,
    };

    if (!el) return empty;

    try {
        const parsed = JSON.parse(el.textContent || '{}');

        return {
            reports: parsed.reports?.features ? parsed.reports : empty.reports,
            schools_3t: parsed.schools_3t?.features ? parsed.schools_3t : empty.schools_3t,
            regions_3t_url: parsed.regions_3t_url || empty.regions_3t_url,
            focused_report_id: parsed.focused_report_id ?? null,
        };
    } catch (err) {
        console.warn('[map.js] Gagal mengurai #dashboard-map-data:', err);

        return empty;
    }
}

function buildReportPopupHtml(props) {
    const gpsBadge = props.gps_verified === true || props.gps_verified === 'true'
        ? '<span class="text-[10px] font-semibold text-emerald-600">&#10003; GPS &lt; 250m</span>'
        : `<span class="text-[10px] font-semibold text-amber-600">${escapeHtml(props.ticket_num || 'Laporan')}</span>`;

    const tierLabel = escapeHtml(props.tier_label || 'WILAYAH 3T');
    const schoolName = escapeHtml(props.school_name || 'Satuan Pendidikan');
    const npsn = escapeHtml(props.npsn || '-');
    const region = escapeHtml(props.region_name || 'Indonesia');
    const score = escapeHtml(props.urgency_score || props.severity_level || '-');
    const cost = escapeHtml(props.estimated_cost_formatted || 'Menunggu RAB');
    const auditUrl = escapeHtml(props.audit_url || '/reports');
    const csrUrl = escapeHtml(props.csr_url || '/pendanaan');

    return `
        <div class="p-2.5 min-w-[225px] max-w-[260px] font-sans">
            <div class="flex items-center justify-between gap-1.5 mb-1.5">
                <span class="px-1.5 py-0.5 text-[9px] font-bold text-[#FF5C2A] bg-[#FFF2ED] rounded">${tierLabel}</span>
                ${gpsBadge}
            </div>
            <div class="text-xs font-extrabold text-slate-900 leading-snug">${schoolName}</div>
            <div class="text-[10px] text-slate-500 font-medium mt-0.5">NPSN: ${npsn} &bull; ${region}</div>
            <div class="mt-2 pt-1.5 border-t border-slate-100 space-y-1 text-[10px]">
                <div class="flex items-center justify-between">
                    <span class="text-slate-500 font-semibold">Skor Kerusakan:</span>
                    <span class="font-extrabold text-[#FF5C2A]">${score} / 5.0</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500 font-semibold">Estimasi RAB:</span>
                    <span class="font-bold text-slate-800">${cost}</span>
                </div>
            </div>
            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center gap-1.5">
                <a href="${auditUrl}" class="flex-1 text-center py-1 px-2 rounded-full bg-[#14171F] text-white text-[10px] font-semibold hover:bg-slate-800">Lembar Audit</a>
                <a href="${csrUrl}" class="flex-1 text-center py-1 px-2 rounded-full bg-[#FF5C2A] text-white text-[10px] font-semibold hover:bg-[#EA4A18]">Matching CSR</a>
            </div>
        </div>
    `;
}

function buildSchoolPopupHtml(props) {
    const tierText = Number(props.is_3t_tier) > 0 ? `Wilayah 3T Tier-${props.is_3t_tier}` : 'Wilayah 3T';

    return `
        <div class="p-2 min-w-[190px] font-sans">
            <span class="inline-block px-1.5 py-0.5 text-[9px] font-bold text-emerald-700 bg-emerald-50 rounded mb-1">${escapeHtml(tierText)}</span>
            <div class="text-xs font-bold text-slate-900 leading-snug">${escapeHtml(props.school_name || 'Sekolah 3T')}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">
                NPSN: ${escapeHtml(props.npsn || '-')} &bull; ${escapeHtml(props.educational_level || '-')}
            </div>
            <div class="text-[10px] text-slate-500">${escapeHtml(props.region_name || '')}</div>
        </div>
    `;
}

function syncLayerButtonStyle(btn, isActive) {
    if (!btn) return;
    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    if (isActive) {
        btn.classList.add('bg-[#FFF2ED]', 'hover:bg-[#FFE5DC]', 'text-[#FF5C2A]', 'font-semibold', 'border-[#FFD9CC]');
        btn.classList.remove('bg-slate-50', 'hover:bg-slate-100', 'text-slate-700', 'font-medium', 'border-slate-200/80');
    } else {
        btn.classList.remove('bg-[#FFF2ED]', 'hover:bg-[#FFE5DC]', 'text-[#FF5C2A]', 'font-semibold', 'border-[#FFD9CC]');
        btn.classList.add('bg-slate-50', 'hover:bg-slate-100', 'text-slate-700', 'font-medium', 'border-slate-200/80');
    }
}

function renderThreeTBoundaryLayers(map, geoJson, visible) {
    if (!geoJson) return;

    if (!map.getSource('dashboard-regions-3t')) {
        map.addSource('dashboard-regions-3t', {
            type: 'geojson',
            data: geoJson,
        });
    } else {
        map.getSource('dashboard-regions-3t').setData(geoJson);
    }

    const beforeLayer = map.getLayer('schools-3t-clusters') ? 'schools-3t-clusters' : undefined;
    const visibility = visible ? 'visible' : 'none';

    if (!map.getLayer('regions-3t-fill')) {
        map.addLayer(
            {
                id: 'regions-3t-fill',
                type: 'fill',
                source: 'dashboard-regions-3t',
                layout: { visibility },
                paint: {
                    'fill-color': '#10B981',
                    'fill-opacity': 0.16,
                },
            },
            beforeLayer
        );
    } else {
        map.setLayoutProperty('regions-3t-fill', 'visibility', visibility);
    }

    if (!map.getLayer('regions-3t-line')) {
        map.addLayer(
            {
                id: 'regions-3t-line',
                type: 'line',
                source: 'dashboard-regions-3t',
                layout: { visibility },
                paint: {
                    'line-color': '#059669',
                    'line-width': 1.4,
                    'line-opacity': 0.85,
                },
            },
            beforeLayer
        );
    } else {
        map.setLayoutProperty('regions-3t-line', 'visibility', visibility);
    }
}

function buildGeofence250mGeoJson(reportsGeoJson, radiusMeters = 250, steps = 32) {
    const features = (reportsGeoJson?.features || []).map((feature) => {
        const [lng, lat] = feature.geometry.coordinates;
        const latRad = (lat * Math.PI) / 180;
        const deltaLat = radiusMeters / 111320;
        const deltaLng = radiusMeters / (111320 * Math.max(0.1, Math.cos(latRad)));
        const ring = [];

        for (let i = 0; i <= steps; i++) {
            const angle = (i / steps) * 2 * Math.PI;
            ring.push([
                lng + deltaLng * Math.cos(angle),
                lat + deltaLat * Math.sin(angle),
            ]);
        }

        return {
            type: 'Feature',
            geometry: {
                type: 'Polygon',
                coordinates: [ring],
            },
            properties: feature.properties || {},
        };
    });

    return {
        type: 'FeatureCollection',
        features,
    };
}

function renderHeatmapLayer(map, visible) {
    if (!map.getSource('dashboard-reports')) return;

    const visibility = visible ? 'visible' : 'none';
    const beforeLayer = map.getLayer('reports-halo') ? 'reports-halo' : undefined;

    if (!map.getLayer('reports-heatmap')) {
        map.addLayer(
            {
                id: 'reports-heatmap',
                type: 'heatmap',
                source: 'dashboard-reports',
                layout: { visibility },
                paint: {
                    'heatmap-weight': ['interpolate', ['linear'], ['coalesce', ['get', 'severity_level'], 3], 1, 0.25, 5, 1.0],
                    'heatmap-intensity': ['interpolate', ['linear'], ['zoom'], 3, 1.1, 10, 2.2],
                    'heatmap-color': [
                        'interpolate',
                        ['linear'],
                        ['heatmap-density'],
                        0, 'rgba(255, 92, 42, 0)',
                        0.2, 'rgba(253, 224, 71, 0.45)',
                        0.45, 'rgba(245, 158, 11, 0.65)',
                        0.7, 'rgba(255, 92, 42, 0.80)',
                        1.0, 'rgba(220, 38, 38, 0.92)',
                    ],
                    'heatmap-radius': ['interpolate', ['linear'], ['zoom'], 4, 28, 10, 44],
                    'heatmap-opacity': 0.85,
                },
            },
            beforeLayer
        );
    } else {
        map.setLayoutProperty('reports-heatmap', 'visibility', visibility);
    }
}

function renderGeofenceLayers(map, geofenceGeoJson, visible) {
    if (!map.getSource('dashboard-geofence-250m')) {
        map.addSource('dashboard-geofence-250m', {
            type: 'geojson',
            data: geofenceGeoJson,
        });
    } else {
        map.getSource('dashboard-geofence-250m').setData(geofenceGeoJson);
    }

    const visibility = visible ? 'visible' : 'none';
    const beforeLayer = map.getLayer('reports-points') ? 'reports-points' : undefined;

    if (!map.getLayer('reports-geofence-fill')) {
        map.addLayer(
            {
                id: 'reports-geofence-fill',
                type: 'fill',
                source: 'dashboard-geofence-250m',
                layout: { visibility },
                paint: {
                    'fill-color': '#FF5C2A',
                    'fill-opacity': 0.16,
                },
            },
            beforeLayer
        );
    } else {
        map.setLayoutProperty('reports-geofence-fill', 'visibility', visibility);
    }

    if (!map.getLayer('reports-geofence-line')) {
        map.addLayer(
            {
                id: 'reports-geofence-line',
                type: 'line',
                source: 'dashboard-geofence-250m',
                layout: { visibility },
                paint: {
                    'line-color': '#EA4A18',
                    'line-width': 1.8,
                    'line-dasharray': [2, 2],
                },
            },
            beforeLayer
        );
    } else {
        map.setLayoutProperty('reports-geofence-line', 'visibility', visibility);
    }

    // Ring indikator geofence 250m agar tetap terlihat pada zoom nasional
    if (map.getSource('dashboard-reports')) {
        if (!map.getLayer('reports-geofence-ring')) {
            map.addLayer(
                {
                    id: 'reports-geofence-ring',
                    type: 'circle',
                    source: 'dashboard-reports',
                    layout: { visibility },
                    paint: {
                        'circle-color': 'rgba(255, 92, 42, 0.08)',
                        'circle-radius': ['interpolate', ['linear'], ['zoom'], 4, 15, 11, 22, 14, 10],
                        'circle-stroke-width': 1.5,
                        'circle-stroke-color': '#FF5C2A',
                        'circle-stroke-opacity': 0.75,
                    },
                },
                beforeLayer
            );
        } else {
            map.setLayoutProperty('reports-geofence-ring', 'visibility', visibility);
        }
    }
}

function renderRealPinsAndClusters(map, mapData) {
    // 1. Sumber & layer kluster sekolah aktif wilayah 3T
    if (!map.getSource('dashboard-schools-3t')) {
        map.addSource('dashboard-schools-3t', {
            type: 'geojson',
            data: mapData.schools_3t,
            cluster: true,
            clusterMaxZoom: 10,
            clusterRadius: 48,
        });
    } else {
        map.getSource('dashboard-schools-3t').setData(mapData.schools_3t);
    }

    if (!map.getLayer('schools-3t-clusters')) {
        map.addLayer({
            id: 'schools-3t-clusters',
            type: 'circle',
            source: 'dashboard-schools-3t',
            filter: ['has', 'point_count'],
            paint: {
                'circle-color': ['step', ['get', 'point_count'], '#10B981', 15, '#F59E0B', 40, '#EA4A18'],
                'circle-radius': ['step', ['get', 'point_count'], 15, 15, 19, 40, 23],
                'circle-stroke-width': 2.5,
                'circle-stroke-color': '#FFFFFF',
                'circle-opacity': 0.9,
            },
        });
    }

    const hasGlyphs = Boolean(map.getStyle()?.glyphs);
    if (hasGlyphs && !map.getLayer('schools-3t-cluster-count')) {
        map.addLayer({
            id: 'schools-3t-cluster-count',
            type: 'symbol',
            source: 'dashboard-schools-3t',
            filter: ['has', 'point_count'],
            layout: {
                'text-field': ['get', 'point_count_abbreviated'],
                'text-size': 11,
                'text-font': ['Noto Sans Bold', 'Open Sans Bold', 'Arial Unicode MS Bold'],
            },
            paint: {
                'text-color': '#FFFFFF',
            },
        });
    }

    if (!map.getLayer('schools-3t-unclustered')) {
        map.addLayer({
            id: 'schools-3t-unclustered',
            type: 'circle',
            source: 'dashboard-schools-3t',
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-color': '#10B981',
                'circle-radius': 5.5,
                'circle-stroke-width': 1.5,
                'circle-stroke-color': '#FFFFFF',
            },
        });
    }

    // 2. Sumber & layer titik laporan kerusakan aktual
    if (!map.getSource('dashboard-reports')) {
        map.addSource('dashboard-reports', {
            type: 'geojson',
            data: mapData.reports,
        });
    } else {
        map.getSource('dashboard-reports').setData(mapData.reports);
    }

    if (!map.getLayer('reports-halo')) {
        map.addLayer({
            id: 'reports-halo',
            type: 'circle',
            source: 'dashboard-reports',
            filter: ['>=', ['get', 'severity_level'], 4],
            paint: {
                'circle-color': '#FF5C2A',
                'circle-radius': 13,
                'circle-opacity': 0.22,
            },
        });
    }

    if (!map.getLayer('reports-points')) {
        map.addLayer({
            id: 'reports-points',
            type: 'circle',
            source: 'dashboard-reports',
            paint: {
                'circle-color': [
                    'case',
                    ['>', ['get', 'urgency_score_num'], 4.0], '#DC2626',
                    ['>=', ['get', 'urgency_score_num'], 2.5], '#F59E0B',
                    '#10B981',
                ],
                'circle-radius': 7.5,
                'circle-stroke-width': 2.5,
                'circle-stroke-color': '#FFFFFF',
            },
        });
    }
}

export function initIndonesiaMap() {
    const mapContainer = document.getElementById('indonesia-map');
    if (!mapContainer) return;

    // CSP-safe toast dismissal
    document.querySelectorAll('[data-toast-close]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('aside')?.remove());
    });

    const apiKey = import.meta.env.VITE_MAPTILER_API_KEY;
    if (apiKey) {
        maptilersdk.config.apiKey = apiKey;
    }

    const indonesiaCenter = [118.0149, -2.5489];
    const initialZoom = 4.6;
    const mapData = parseDashboardMapData();
    const geofenceGeoJson = buildGeofence250mGeoJson(mapData.reports, 250);

    const layerState = {
        boundaries: false,
        heatmap: false,
        geofence: true,
    };
    let boundariesCache = null;
    let boundariesPromise = null;

    const ensureBoundariesLoaded = async () => {
        if (boundariesCache) return boundariesCache;
        if (!boundariesPromise) {
            boundariesPromise = fetch(mapData.regions_3t_url, {
                headers: { Accept: 'application/json' },
            })
                .then((res) => (res.ok ? res.json() : null))
                .then((json) => {
                    boundariesCache = json?.features ? json : { type: 'FeatureCollection', features: [] };
                    return boundariesCache;
                })
                .catch((err) => {
                    console.warn('[map.js] Gagal memuat Batas Wilayah 3T:', err);
                    boundariesPromise = null;
                    return { type: 'FeatureCollection', features: [] };
                });
        }

        return boundariesPromise;
    };

    const map = new maptilersdk.Map({
        container: mapContainer,
        style: apiKey ? maptilersdk.MapStyle.OPENSTREETMAP : BASEMAP_STYLES['esri-topo'],
        center: indonesiaCenter,
        zoom: initialZoom,
        minZoom: 3.8,
        maxZoom: 16,
        maxBounds: [
            [92.0, -13.5],
            [144.0, 9.0],
        ],
        navigationControl: false,
        geolocateControl: false,
        attributionControl: false,
        maptilerLogo: false,
        forceNoAttributionControl: true,
    });

    const activePopup = new maptilersdk.Popup({
        offset: 16,
        closeButton: true,
        closeOnClick: true,
        className: 'eduinfra-popup',
    });

    const cleanWatermark = () => {
        const unwanted = mapContainer.querySelectorAll(
            '.maplibregl-ctrl-bottom-left, .maplibregl-ctrl-bottom-right, .maplibregl-ctrl, a[href*="maptiler"], a[title*="MapTiler"]'
        );
        unwanted.forEach((el) => el.remove());
    };

    const openReportPopup = (feature) => {
        if (!feature?.geometry?.coordinates || !feature?.properties) return;
        activePopup
            .setLngLat(feature.geometry.coordinates)
            .setHTML(buildReportPopupHtml(feature.properties))
            .addTo(map);
    };

    let interactionsBound = false;

    const bindInteractions = () => {
        if (interactionsBound) return;
        interactionsBound = true;

        map.on('click', 'reports-points', (e) => {
            const feature = e.features?.[0];
            if (!feature) return;
            openReportPopup(feature);
        });

        map.on('click', 'schools-3t-unclustered', (e) => {
            const feature = e.features?.[0];
            if (!feature) return;
            activePopup
                .setLngLat(feature.geometry.coordinates)
                .setHTML(buildSchoolPopupHtml(feature.properties))
                .addTo(map);
        });

        map.on('click', 'schools-3t-clusters', (e) => {
            const feature = e.features?.[0];
            if (!feature) return;
            const clusterId = feature.properties.cluster_id;
            map.getSource('dashboard-schools-3t').getClusterExpansionZoom(clusterId, (err, zoom) => {
                if (err) return;
                map.easeTo({ center: feature.geometry.coordinates, zoom, duration: 600 });
            });
        });

        ['reports-points', 'schools-3t-clusters', 'schools-3t-unclustered'].forEach((layerId) => {
            map.on('mouseenter', layerId, () => {
                map.getCanvas().style.cursor = 'pointer';
            });
            map.on('mouseleave', layerId, () => {
                map.getCanvas().style.cursor = '';
            });
        });

        // Klik kartu Sekolah Prioritas di panel kanan -> terbang & buka popup titik laporan
        document.querySelectorAll('[data-priority-card]').forEach((card) => {
            card.addEventListener('click', (e) => {
                if (e.target.closest('a, button')) return;
                const reportId = Number(card.dataset.reportId);
                const lat = parseFloat(card.dataset.lat);
                const lng = parseFloat(card.dataset.lng);
                const match = mapData.reports.features.find((f) => Number(f.properties?.report_id) === reportId);

                if (!isNaN(lat) && !isNaN(lng)) {
                    map.flyTo({ center: [lng, lat], zoom: 11, essential: true, duration: 900 });
                }
                if (match) {
                    openReportPopup(match);
                }
            });
        });
    };

    let initialPopupOpened = false;
    let usingFallbackStyle = !apiKey;

    const renderAllActiveLayers = () => {
        cleanWatermark();
        renderRealPinsAndClusters(map, mapData);
        renderHeatmapLayer(map, layerState.heatmap);
        renderGeofenceLayers(map, geofenceGeoJson, layerState.geofence);

        if (layerState.boundaries) {
            if (boundariesCache) {
                renderThreeTBoundaryLayers(map, boundariesCache, true);
            } else {
                ensureBoundariesLoaded().then((geoJson) => {
                    if (layerState.boundaries && map.isStyleLoaded()) {
                        renderThreeTBoundaryLayers(map, geoJson, true);
                    }
                });
            }
        } else if (boundariesCache && map.getSource('dashboard-regions-3t')) {
            renderThreeTBoundaryLayers(map, boundariesCache, false);
        }

        bindInteractions();
    };

    map.on('load', () => {
        setTimeout(() => map.resize(), 100);
        renderAllActiveLayers();

        if (!initialPopupOpened) {
            initialPopupOpened = true;
            const focused = mapData.reports.features.find(
                (f) => Number(f.properties?.report_id) === Number(mapData.focused_report_id)
            ) || mapData.reports.features[0];
            if (focused) {
                openReportPopup(focused);
            }
        }
    });

    // Re-render seluruh sumber & layer aktif secara otomatis setiap kali basemap diganti
    map.on('style.load', () => {
        renderAllActiveLayers();
        map.resize();
    });

    map.on('error', (event) => {
        if (!usingFallbackStyle && event?.error && !map.isStyleLoaded()) {
            usingFallbackStyle = true;
            map.setStyle(BASEMAP_STYLES['esri-topo']);
        }
    });

    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => map.resize());
        observer.observe(mapContainer);
    }

    // Toggle tombol Layer "Batas Wilayah 3T"
    const btnBoundaries = document.querySelector('[data-map-layer-toggle="boundaries"]');
    if (btnBoundaries) {
        syncLayerButtonStyle(btnBoundaries, layerState.boundaries);
        btnBoundaries.addEventListener('click', async () => {
            layerState.boundaries = !layerState.boundaries;
            syncLayerButtonStyle(btnBoundaries, layerState.boundaries);

            if (layerState.boundaries) {
                const geoJson = await ensureBoundariesLoaded();
                if (map.isStyleLoaded()) {
                    renderThreeTBoundaryLayers(map, geoJson, true);
                }
            } else if (boundariesCache && map.isStyleLoaded()) {
                renderThreeTBoundaryLayers(map, boundariesCache, false);
            }
        });
    }

    // Toggle tombol Layer "Heatmap Kerusakan"
    const btnHeatmap = document.querySelector('[data-map-layer-toggle="heatmap"]');
    if (btnHeatmap) {
        syncLayerButtonStyle(btnHeatmap, layerState.heatmap);
        btnHeatmap.addEventListener('click', () => {
            layerState.heatmap = !layerState.heatmap;
            syncLayerButtonStyle(btnHeatmap, layerState.heatmap);
            if (map.isStyleLoaded()) {
                renderHeatmapLayer(map, layerState.heatmap);
            }
        });
    }

    // Toggle tombol Layer "Geofence 250m"
    const btnGeofence = document.querySelector('[data-map-layer-toggle="geofence"]');
    if (btnGeofence) {
        syncLayerButtonStyle(btnGeofence, layerState.geofence);
        btnGeofence.addEventListener('click', () => {
            layerState.geofence = !layerState.geofence;
            syncLayerButtonStyle(btnGeofence, layerState.geofence);
            if (map.isStyleLoaded()) {
                renderGeofenceLayers(map, geofenceGeoJson, layerState.geofence);
            }
        });
    }

    map.on('render', cleanWatermark);
    map.on('styledata', cleanWatermark);

    window.addEventListener('change-basemap', (e) => {
        const { id } = e.detail;
        const targetStyle = BASEMAP_STYLES[id] || (apiKey ? maptilersdk.MapStyle.OPENSTREETMAP : BASEMAP_STYLES['esri-topo']);
        try {
            map.setStyle(targetStyle);
        } catch (err) {
            console.warn(`Could not change basemap to ${id}:`, err);
        }
    });

    setupMapControls(map, indonesiaCenter, initialZoom);
}

function setupMapControls(map, center, zoom) {
    const btnZoomIn = document.getElementById('btn-map-zoom-in');
    const btnZoomOut = document.getElementById('btn-map-zoom-out');
    const btnReset = document.getElementById('btn-map-reset');

    if (btnZoomIn) {
        btnZoomIn.addEventListener('click', () => map.zoomIn());
    }

    if (btnZoomOut) {
        btnZoomOut.addEventListener('click', () => map.zoomOut());
    }

    if (btnReset) {
        btnReset.addEventListener('click', () => {
            map.flyTo({
                center,
                zoom,
                essential: true,
                duration: 1200,
            });
        });
    }
}
