<?php

namespace App\Actions\Regions;

use RuntimeException;

/** Isi berkas impor bukan GeoJSON FeatureCollection/Feature yang bisa diproses. */
class InvalidGeoJsonException extends RuntimeException {}
