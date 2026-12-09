import * as maptilersdk from '@maptiler/sdk';

let sessionMapInstance = null;

export function initSessionSpatialMap() {
    const container = document.getElementById('sessions-spatial-map');
    if (!container || sessionMapInstance) return;

    const apiKey = import.meta.env.VITE_MAPTILER_API_KEY;
    if (apiKey) {
        maptilersdk.config.apiKey = apiKey;
    }

    try {
        const map = new maptilersdk.Map({
            container,
            style: maptilersdk.MapStyle.OPENSTREETMAP,
            center: [118.0149, -2.2],
            zoom: 4.3,
            minZoom: 3.5,
            maxZoom: 13,
            navigationControl: false,
            geolocateControl: false,
            attributionControl: false,
            maptilerLogo: false,
            forceNoAttributionControl: true,
        });

        sessionMapInstance = map;

        const cleanWatermark = () => {
            container
                .querySelectorAll('.maplibregl-ctrl-bottom-left, .maplibregl-ctrl-bottom-right, .maplibregl-ctrl, a[href*="maptiler"]')
                .forEach((el) => el.remove());
        };

        map.on('load', () => {
            cleanWatermark();
            addSessionClusterPins(map);
            setTimeout(() => map.resize(), 150);
        });

        map.on('render', cleanWatermark);

        window.addEventListener('sessions-tab-activated', () => {
            setTimeout(() => map.resize(), 120);
        });
    } catch (err) {
        console.warn('Session spatial map fallback:', err);
    }
}

function addSessionClusterPins(map) {
    const clusters = [
        { coords: [109.30, 1.30], count: 46, color: '#FF5C2A', label: 'Kalbar • Node Anomali' },
        { coords: [117.15, -0.50], count: 12, color: '#10B981', label: 'Kaltim • Sesi Aman (VSAT)' },
        { coords: [124.50, -8.30], count: 9, color: '#F59E0B', label: 'NTT • Sinyal Latensi' },
        { coords: [138.80, -4.20], count: 17, color: '#FF5C2A', label: 'Papua • Node Perbatasan' },
    ];

    clusters.forEach((item) => {
        const el = document.createElement('div');
        el.className = 'relative flex items-center justify-center cursor-pointer select-none';
        el.innerHTML = `
            <div style="background:${item.color}" class="w-8 h-8 rounded-full text-white flex items-center justify-center font-black text-xs shadow-md border-2 border-white">
                ${item.count}
            </div>
        `;

        const popup = new maptilersdk.Popup({ offset: 18 }).setHTML(
            `<div class="text-xs font-bold text-slate-900 p-1">${item.label}</div>`
        );

        new maptilersdk.Marker({ element: el })
            .setLngLat(item.coords)
            .setPopup(popup)
            .addTo(map);
    });
}
