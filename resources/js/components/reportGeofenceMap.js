import * as maptilersdk from '@maptiler/sdk';

const FALLBACK_RASTER_STYLE = {
    version: 8,
    sources: {
        'osm-fallback': {
            type: 'raster',
            tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
            tileSize: 256,
        },
    },
    layers: [
        {
            id: 'osm-fallback-layer',
            type: 'raster',
            source: 'osm-fallback',
            minzoom: 0,
            maxzoom: 19,
        },
    ],
};

/**
 * Buat GeoJSON polygon lingkaran geodesik akurat dalam satuan meter di sekitar titik WGS84.
 */
function createGeofenceCircleGeoJson(lng, lat, radiusMeters = 250, steps = 64) {
    const earthRadius = 6371000;
    const latRad = (lat * Math.PI) / 180;
    const dLat = (radiusMeters / earthRadius) * (180 / Math.PI);
    const dLng = (radiusMeters / (earthRadius * Math.cos(latRad) || 1e-6)) * (180 / Math.PI);

    const coordinates = [];
    for (let i = 0; i <= steps; i++) {
        const theta = (i / steps) * (2 * Math.PI);
        coordinates.push([
            lng + dLng * Math.cos(theta),
            lat + dLat * Math.sin(theta),
        ]);
    }

    return {
        type: 'FeatureCollection',
        features: [
            {
                type: 'Feature',
                geometry: {
                    type: 'Polygon',
                    coordinates: [coordinates],
                },
            },
        ],
    };
}

function emptyFeatureCollection() {
    return { type: 'FeatureCollection', features: [] };
}

function createPinElement(variant, label) {
    const wrapper = document.createElement('div');
    wrapper.className = 'flex flex-col items-center select-none pointer-events-auto';

    if (variant === 'school') {
        wrapper.innerHTML = `
            <div class="w-7 h-7 rounded-full bg-[#FF5C2A] text-white flex items-center justify-center shadow-lg border-2 border-white">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.333A48.243 48.243 0 0012 9.75c-2.551 0-5.056.2-7.5.583V21"/></svg>
            </div>
            <span class="mt-0.5 px-1.5 py-0.5 rounded bg-[#14171F]/90 text-white text-[9px] font-bold whitespace-nowrap shadow-xs">${label}</span>
        `;
    } else if (variant === 'photo-valid') {
        wrapper.innerHTML = `
            <div class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center shadow-lg border-2 border-white">
                <span class="w-2 h-2 rounded-full bg-white"></span>
            </div>
            <span class="mt-0.5 px-1.5 py-0.5 rounded bg-emerald-700 text-white text-[9px] font-bold whitespace-nowrap shadow-xs">${label}</span>
        `;
    } else {
        wrapper.innerHTML = `
            <div class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center shadow-lg border-2 border-white animate-pulse">
                <span class="w-2 h-2 rounded-full bg-white"></span>
            </div>
            <span class="mt-0.5 px-1.5 py-0.5 rounded bg-rose-700 text-white text-[9px] font-bold whitespace-nowrap shadow-xs">${label}</span>
        `;
    }

    return wrapper;
}

export function initReportGeofenceMap() {
    const container = document.getElementById('reportGeofenceMap');
    if (!container) {
        return;
    }

    const initialLat = parseFloat(container.dataset.lat) || -6.734;
    const initialLng = parseFloat(container.dataset.lng) || 108.5374;

    const apiKey = import.meta.env.VITE_MAPTILER_API_KEY;
    if (apiKey) {
        maptilersdk.config.apiKey = apiKey;
    }

    const mapStyle = apiKey ? maptilersdk.MapStyle.STREETS : FALLBACK_RASTER_STYLE;

    const map = new maptilersdk.Map({
        container,
        style: mapStyle,
        center: [initialLng, initialLat],
        zoom: 15.6,
        minZoom: 3,
        maxZoom: 18,
        navigationControl: false,
        geolocateControl: false,
        attributionControl: false,
        maptilerLogo: false,
        forceNoAttributionControl: true,
    });

    const cleanWatermark = () => {
        container
            .querySelectorAll('.maplibregl-ctrl-bottom-left, .maplibregl-ctrl-bottom-right, .maplibregl-ctrl, a[href*="maptiler"], a[title*="MapTiler"]')
            .forEach((el) => el.remove());
    };

    const state = {
        loaded: false,
        school: { lat: initialLat, lng: initialLng },
        photo: null,
        schoolMarker: null,
        photoMarker: null,
    };

    function renderComparisonLayers() {
        if (!state.loaded) {
            return;
        }

        const { lat: sLat, lng: sLng } = state.school;

        // 1. Update Circle Geofence 250m nyata dalam meter
        const circleSource = map.getSource('report-geofence-circle');
        if (circleSource) {
            circleSource.setData(createGeofenceCircleGeoJson(sLng, sLat, 250));
        }

        // 2. Update Marker Sekolah (Oranye)
        if (!state.schoolMarker) {
            state.schoolMarker = new maptilersdk.Marker({
                element: createPinElement('school', 'Sekolah'),
                anchor: 'top',
            })
                .setLngLat([sLng, sLat])
                .addTo(map);
        } else {
            state.schoolMarker.setLngLat([sLng, sLat]);
        }

        // 3. Update Marker & Garis Perbandingan Foto EXIF
        const lineSource = map.getSource('report-comparison-line');
        if (state.photo) {
            const { lat: pLat, lng: pLng, isVerified, distance } = state.photo;
            const variant = isVerified ? 'photo-valid' : 'photo-flagged';
            const label = `Foto (${distance}m)`;

            if (state.photoMarker) {
                state.photoMarker.remove();
            }

            state.photoMarker = new maptilersdk.Marker({
                element: createPinElement(variant, label),
                anchor: 'top',
            })
                .setLngLat([pLng, pLat])
                .addTo(map);

            if (lineSource) {
                lineSource.setData({
                    type: 'FeatureCollection',
                    features: [
                        {
                            type: 'Feature',
                            geometry: {
                                type: 'LineString',
                                coordinates: [
                                    [sLng, sLat],
                                    [pLng, pLat],
                                ],
                            },
                        },
                    ],
                });
            }

            if (map.getLayer('report-comparison-line-layer')) {
                map.setPaintProperty(
                    'report-comparison-line-layer',
                    'line-color',
                    isVerified ? '#059669' : '#E11D48'
                );
            }

            // Fit bounds mencakup titik sekolah, lingkaran 250m, dan titik foto aktual
            const bounds = new maptilersdk.LngLatBounds([sLng, sLat], [sLng, sLat]);
            bounds.extend([pLng, pLat]);
            const circleData = createGeofenceCircleGeoJson(sLng, sLat, 250, 12);
            circleData.features[0].geometry.coordinates[0].forEach((coord) => bounds.extend(coord));

            map.fitBounds(bounds, {
                padding: { top: 48, bottom: 48, left: 40, right: 40 },
                maxZoom: 16.5,
                duration: 650,
            });
        } else {
            if (state.photoMarker) {
                state.photoMarker.remove();
                state.photoMarker = null;
            }
            if (lineSource) {
                lineSource.setData(emptyFeatureCollection());
            }
            map.flyTo({
                center: [sLng, sLat],
                zoom: 15.6,
                duration: 500,
            });
        }
    }

    map.on('load', () => {
        setTimeout(() => map.resize(), 100);
        cleanWatermark();

        map.addSource('report-geofence-circle', {
            type: 'geojson',
            data: createGeofenceCircleGeoJson(state.school.lng, state.school.lat, 250),
        });

        map.addLayer({
            id: 'report-geofence-fill',
            type: 'fill',
            source: 'report-geofence-circle',
            paint: {
                'fill-color': '#10B981',
                'fill-opacity': 0.16,
            },
        });

        map.addLayer({
            id: 'report-geofence-stroke',
            type: 'line',
            source: 'report-geofence-circle',
            paint: {
                'line-color': '#059669',
                'line-width': 2,
                'line-dasharray': [2, 2],
            },
        });

        map.addSource('report-comparison-line', {
            type: 'geojson',
            data: emptyFeatureCollection(),
        });

        map.addLayer({
            id: 'report-comparison-line-layer',
            type: 'line',
            source: 'report-comparison-line',
            paint: {
                'line-color': '#059669',
                'line-width': 2.5,
                'line-dasharray': [2, 1.5],
            },
        });

        state.loaded = true;
        renderComparisonLayers();
    });

    map.on('render', cleanWatermark);
    map.on('styledata', cleanWatermark);

    window.ReportGeofenceMap = {
        setSchoolLocation(lat, lng) {
            if (isNaN(lat) || isNaN(lng)) return;
            state.school = { lat, lng };
            renderComparisonLayers();
        },
        setPhotoComparison(photoLat, photoLng, isVerified, distanceMeters) {
            if (isNaN(photoLat) || isNaN(photoLng)) return;
            state.photo = {
                lat: photoLat,
                lng: photoLng,
                isVerified: Boolean(isVerified),
                distance: distanceMeters,
            };
            renderComparisonLayers();
        },
        clearPhotoComparison() {
            state.photo = null;
            renderComparisonLayers();
        },
        recenter() {
            renderComparisonLayers();
        },
        resize() {
            map.resize();
        },
    };
}
