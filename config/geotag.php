<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Geofence / Geotag security configuration
    |--------------------------------------------------------------------------
    */

    'max_accuracy_m' => (float) env('GEOFENCE_MAX_ACCURACY_M', 100),

    'max_age_seconds' => (int) env('GEOFENCE_MAX_AGE_SECONDS', 120),

    'future_skew_seconds' => (int) env('GEOFENCE_FUTURE_SKEW_SECONDS', 15),

    'default_radius_m' => (int) env('GEOFENCE_DEFAULT_RADIUS_M', 150),

    'nominatim_url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org/reverse'),

    'nominatim_user_agent' => env('NOMINATIM_USER_AGENT', 'sistem-genta/1.0 (+https://github.com/Ridho-arachman/sistem-genta)'),

    /*
    |--------------------------------------------------------------------------
    | OSM static map thumbnail for photo watermark
    |--------------------------------------------------------------------------
    |
    | Tile OSM standar (bukan Google Maps). Diambil server-side dengan
    | User-Agent jelas, timeout pendek, dan cache di disk lokal.
    |
    */

    'osm_tile_url' => env('OSM_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),

    'osm_tile_attribution' => env('OSM_TILE_ATTRIBUTION', '© OpenStreetMap contributors'),

    'osm_tile_zoom' => (int) env('OSM_TILE_ZOOM', 16),

    'osm_tile_timeout' => (int) env('OSM_TILE_TIMEOUT', 4),

    'osm_tile_user_agent' => env('OSM_TILE_USER_AGENT', 'sistem-genta/1.0 (+https://github.com/Ridho-arachman/sistem-genta)'),

    'osm_tile_cache_path' => env('OSM_TILE_CACHE_PATH', 'osm-tiles'),

    'osm_tile_cache_max_files' => (int) env('OSM_TILE_CACHE_MAX_FILES', 4096),

];
