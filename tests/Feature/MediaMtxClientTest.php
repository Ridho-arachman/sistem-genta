<?php

use App\Services\MediaMtxClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

test('tidak melakukan apa pun saat control api belum dikonfigurasi', function () {
    config(['cctv.mediamtx.api' => null]);
    Http::fake();

    $client = new MediaMtxClient;

    expect($client->addPath('abc', 'rtsp://cam/1'))->toBeFalse()
        ->and($client->isReady('abc'))->toBeNull();

    Http::assertNothingSent();
});

test('mendaftarkan path sebagai pull on-demand lewat source path bersama', function () {
    config(['cctv.mediamtx.api' => 'http://mediamtx.test:9997']);
    Http::fake(['mediamtx.test:9997/*' => Http::response([], 200)]);

    expect((new MediaMtxClient)->addPath('abc', 'rtsp://cam/1'))->toBeTrue();

    $sourcePath = 'src-'.substr(hash('sha256', 'rtsp://cam/1'), 0, 20);

    Http::assertSent(fn ($request) => $request->url() === 'http://mediamtx.test:9997/v3/config/paths/replace/'.$sourcePath
        && $request['source'] === 'rtsp://cam/1'
        && $request['sourceOnDemand'] === true);

    Http::assertSent(fn ($request) => $request->url() === 'http://mediamtx.test:9997/v3/config/paths/replace/abc'
        && $request['source'] === 'rtsp://127.0.0.1:8554/'.$sourcePath
        && $request['sourceOnDemand'] === true);
});

test('rtsp url yang sama hanya mendaftarkan satu source path', function () {
    config(['cctv.mediamtx.api' => 'http://mediamtx.test:9997']);
    Http::fake(['mediamtx.test:9997/*' => Http::response([], 200)]);

    $client = new MediaMtxClient;
    $client->addPath('cam-a', 'rtsp://cam/shared');
    $client->addPath('cam-b', 'rtsp://cam/shared');

    Http::assertSent(fn ($request) => $request['source'] === 'rtsp://cam/shared', 1);
});

test('mendaftarkan path mode push saat tanpa rtsp url', function () {
    config(['cctv.mediamtx.api' => 'http://mediamtx.test:9997']);
    Http::fake(['mediamtx.test:9997/*' => Http::response([], 200)]);

    (new MediaMtxClient)->addPath('abc');

    Http::assertSent(fn ($request) => $request['source'] === 'publisher'
        && $request['sourceOnDemand'] === false);
});

test('membaca status online path dan menganggap path belum terdaftar tak bisa diverifikasi', function () {
    config(['cctv.mediamtx.api' => 'http://mediamtx.test:9997']);
    Http::fake([
        'mediamtx.test:9997/v3/paths/get/live' => Http::response(['online' => true], 200),
        'mediamtx.test:9997/v3/paths/get/down' => Http::response(['online' => false], 200),
        'mediamtx.test:9997/v3/paths/get/missing' => Http::response([], 404),
    ]);

    $client = new MediaMtxClient;

    expect($client->isReady('live'))->toBeTrue()
        ->and($client->isReady('down'))->toBeFalse()
        ->and($client->isReady('missing'))->toBeNull();
});

test('isi playlist hls menentukan stream benar-benar bisa diputar', function () {
    config(['cctv.hls_base' => 'http://mediamtx.test:8888', 'cctv.mediamtx.api' => null]);
    Http::fake([
        'mediamtx.test:8888/*/index.m3u8?cookieCheck=1' => Http::sequence()
            ->push('#EXTM3U'.PHP_EOL.'#EXT-X-STREAM-INF', 200)
            ->push('', 404),
    ]);

    $client = new MediaMtxClient;

    expect($client->isServing('alive'))->toBeTrue()
        ->and($client->isServing('dead'))->toBeFalse();
});

test('probe hls memakai base internal bila diisi (dari dalam container)', function () {
    config([
        'cctv.hls_base' => 'http://127.0.0.1:8888',
        'cctv.hls_base_internal' => 'http://mediamtx.internal:8888',
        'cctv.mediamtx.api' => null,
    ]);
    Http::fake(['mediamtx.internal:8888/*' => Http::response('#EXTM3U', 200)]);

    expect((new MediaMtxClient)->isServing('alive'))->toBeTrue();

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'http://mediamtx.internal:8888/alive/index.m3u8'));
});

test('probe hls fallback ke hls_base saat base internal kosong', function () {
    config([
        'cctv.hls_base' => 'http://127.0.0.1:8888',
        'cctv.hls_base_internal' => null,
        'cctv.mediamtx.api' => null,
    ]);
    Http::fake(['127.0.0.1:8888/*' => Http::response('#EXTM3U', 200)]);

    expect((new MediaMtxClient)->isServing('alive'))->toBeTrue();

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'http://127.0.0.1:8888/alive/index.m3u8'));
});

test('isServing null saat hls base belum diatur', function () {
    config(['cctv.hls_base' => null]);
    Http::fake();

    expect((new MediaMtxClient)->isServing('alive'))->toBeNull();

    Http::assertNothingSent();
});

test('isServing null saat media server tidak bisa dihubungi', function () {
    config(['cctv.hls_base' => 'http://mediamtx.test:8888']);
    Http::fake(fn () => throw new ConnectionException('connection refused'));

    expect((new MediaMtxClient)->isServing('alive'))->toBeNull();
});

test('menghapus path memakai endpoint delete', function () {
    config(['cctv.mediamtx.api' => 'http://mediamtx.test:9997']);
    Http::fake(['mediamtx.test:9997/*' => Http::response([], 200)]);

    expect((new MediaMtxClient)->removePath('abc'))->toBeTrue();

    Http::assertSent(fn ($request) => $request->method() === 'DELETE'
        && $request->url() === 'http://mediamtx.test:9997/v3/config/paths/delete/abc');
});
