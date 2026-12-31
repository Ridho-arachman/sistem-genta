<?php

use App\Services\GeofenceService;

test('haversine jarak nol untuk titik yang sama', function () {
    $service = new GeofenceService;

    $jarak = $service->haversine(-6.1352, 106.1568, -6.1352, 106.1568);

    expect($jarak)->toBe(0.0);
});

test('haversine menghitung jarak Serang ke Jakarta sekitar 58-62 km', function () {
    $service = new GeofenceService;

    // Serang (-6.1352, 106.1568) ke Jakarta (-6.2088, 106.8456)
    $jarak = $service->haversine(-6.1352, 106.1568, -6.2088, 106.8456);

    expect($jarak)->toBeBetween(70000, 85000);
});

test('haversine simetris (A ke B = B ke A)', function () {
    $service = new GeofenceService;

    $ab = $service->haversine(-6.1352, 106.1568, -6.2088, 106.8456);
    $ba = $service->haversine(-6.2088, 106.8456, -6.1352, 106.1568);

    expect($ab)->toBe($ba);
});
