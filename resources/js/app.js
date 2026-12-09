import './bootstrap';
import Alpine from 'alpinejs';
import { registrationForm } from './components/registrationForm';
import { schoolForm } from './components/schoolForm';
import { initIndonesiaMap } from './map';
import { initReportGeofenceMap } from './components/reportGeofenceMap';
import { initRegionBoundaryMap } from './components/regionBoundaryMap';

// Komponen Alpine didaftarkan sebelum Alpine.start() agar tersedia saat DOM diinisialisasi.
Alpine.data('registrationForm', registrationForm);
Alpine.data('schoolForm', schoolForm);

window.Alpine = Alpine;
Alpine.start();

// Initialize GIS Maps on DOM ready
function initAppMaps() {
    initIndonesiaMap();
    initReportGeofenceMap();
    initRegionBoundaryMap();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAppMaps);
} else {
    initAppMaps();
}
