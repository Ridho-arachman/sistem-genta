<?php

// Endpoint internal webhook MediaMTX (issue #151): verifikasi token shared,
// pencatatan event, dan penolakan fail-closed. Tanpa akses DB — tidak perlu
// RefreshDatabase (handler tidak menyentuh database; session driver array).

function cctvWebhookLogPath(): string
{
    return storage_path('logs/cctv-webhook-test.log');
}

beforeEach(function () {
    config([
        'logging.default' => 'single',
        'logging.channels.single.path' => cctvWebhookLogPath(),
        'cctv.mediamtx.webhook_token' => 'token-rahasia',
    ]);

    @unlink(cctvWebhookLogPath());
});

afterEach(function () {
    @unlink(cctvWebhookLogPath());
});

test('webhook menolak permintaan tanpa token', function () {
    $this->post('/internal/cctv/mediamtx-events', [
        'event' => 'available',
        'path' => '01J5TESTPATH',
    ])->assertStatus(401);

    expect(file_exists(cctvWebhookLogPath()))->toBeFalse();
});

test('webhook menolak token yang salah', function () {
    $this->post('/internal/cctv/mediamtx-events', [
        'event' => 'available',
        'path' => '01J5TESTPATH',
    ], ['Authorization' => 'Bearer token-salah'])->assertStatus(401);

    expect(file_exists(cctvWebhookLogPath()))->toBeFalse();
});

test('webhook menolak semua event saat token tidak dikonfigurasi (fail closed)', function () {
    config(['cctv.mediamtx.webhook_token' => '']);

    $this->post('/internal/cctv/mediamtx-events', [
        'event' => 'available',
        'path' => '01J5TESTPATH',
    ], ['Authorization' => 'Bearer '])->assertStatus(401);

    expect(file_exists(cctvWebhookLogPath()))->toBeFalse();
});

test('webhook mencatat event valid dan merespons 204', function () {
    $this->post('/internal/cctv/mediamtx-events', [
        'event' => 'available',
        'path' => '01J5TESTPATH',
        'source_type' => 'rtspSession',
        'source_id' => '6d42fa0c-37ac-49c2-8103-b64aadd48b32',
    ], [
        'Authorization' => 'Bearer token-rahasia',
        'Accept' => 'application/json',
    ])->assertNoContent();

    $log = file_get_contents(cctvWebhookLogPath());

    expect($log)
        ->toContain('MediaMTX webhook')
        ->toContain('01J5TESTPATH')
        ->toContain('available')
        ->toContain('rtspSession');
});

test('webhook mencatat event unavailable tanpa info sumber', function () {
    $this->post('/internal/cctv/mediamtx-events', [
        'event' => 'unavailable',
        'path' => '01J5TESTPATH',
    ], [
        'Authorization' => 'Bearer token-rahasia',
        'Accept' => 'application/json',
    ])->assertNoContent();

    expect(file_get_contents(cctvWebhookLogPath()))->toContain('unavailable');
});

test('webhook menolak payload dengan event di luar known event', function () {
    $this->postJson('/internal/cctv/mediamtx-events', [
        'event' => 'flapping',
        'path' => '01J5TESTPATH',
    ], ['Authorization' => 'Bearer token-rahasia'])->assertStatus(422);
});
