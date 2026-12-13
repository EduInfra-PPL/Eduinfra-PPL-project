import './bootstrap';
import Alpine from 'alpinejs';
import { registrationForm } from './components/registrationForm';
import { schoolForm } from './components/schoolForm';
import { initIndonesiaMap } from './map';
import { initReportGeofenceMap } from './components/reportGeofenceMap';
import { initRegionBoundaryMap } from './components/regionBoundaryMap';
import { initSessionSpatialMap } from './components/sessionSpatialMap';
import { initNotificationBell, initOmniSearch } from './components/omniSearch';

// Komponen Alpine didaftarkan sebelum Alpine.start() agar tersedia saat DOM diinisialisasi.
Alpine.data('registrationForm', registrationForm);
Alpine.data('schoolForm', schoolForm);

window.Alpine = Alpine;
Alpine.start();

// CSP-safe dropdown controller (Master Data, User Profile, dll.)
function initDropdowns() {
    const dropdowns = document.querySelectorAll('[data-ui-dropdown]');
    if (!dropdowns.length) return;

    const closeAll = (except = null) => {
        dropdowns.forEach((dd) => {
            if (dd === except) return;
            dd.querySelector('[data-dropdown-panel]')?.classList.add('hidden');
        });
    };

    dropdowns.forEach((dd) => {
        const trigger = dd.querySelector('[data-dropdown-trigger]');
        const panel = dd.querySelector('[data-dropdown-panel]');
        if (!trigger || !panel) return;

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = panel.classList.contains('hidden');
            closeAll(dd);
            panel.classList.toggle('hidden', !willOpen);
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-ui-dropdown]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
}

// Initialize GIS Maps & UI controls on DOM ready
function initAppMaps() {
    initDropdowns();
    initOmniSearch();
    initNotificationBell();
    initIndonesiaMap();
    initReportGeofenceMap();
    initRegionBoundaryMap();
    initSessionSpatialMap();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAppMaps);
} else {
    initAppMaps();
}
