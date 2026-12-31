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

];
