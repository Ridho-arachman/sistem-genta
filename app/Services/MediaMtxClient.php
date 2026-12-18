<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client tipis untuk MediaMTX Control API: daftarkan/hapus path stream.
 * Kosongkan config('cctv.mediamtx.api') untuk menonaktifkan (mis. di test/lokal).
 */
class MediaMtxClient
{
    public function isConfigured(): bool
    {
        return filled(config('cctv.mediamtx.api'));
    }

    /**
     * Daftarkan stream_key sebagai path di MediaMTX. Tanpa rtsp_url, path
     * menunggu publisher (mode push dari sisi dapur).
     *
     * Pakai replace, bukan add: idempoten, jadi edit RTSP URL kamera ikut
     * ter-update dan path yang hilang setelah MediaMTX restart terpasang ulang.
     */
    public function addPath(string $streamKey, ?string $rtspUrl = null): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $source = 'publisher';

        if (filled($rtspUrl)) {
            // Satu URL RTSP = satu koneksi upstream. Path kamera lain yang
            // memakai URL yang sama menarik dari path sumber ini lewat RTSP
            // lokal, bukan membuka koneksi baru (rtsplink membatasi 2 koneksi).
            $sourcePath = 'src-'.substr(hash('sha256', $rtspUrl), 0, 20);
            $registered = $this->request('post', "/v3/config/paths/replace/{$sourcePath}", [
                'source' => $rtspUrl,
                'sourceOnDemand' => true,
                'sourceOnDemandCloseAfter' => '30s',
            ])?->successful() ?? false;

            $source = $registered
                ? rtrim((string) config('cctv.mediamtx.rtsp', 'rtsp://127.0.0.1:8554'), '/').'/'.$sourcePath
                : $rtspUrl;
        }

        $response = $this->request('post', "/v3/config/paths/replace/{$streamKey}", [
            'source' => $source,
            'sourceOnDemand' => $source !== 'publisher',
            'sourceOnDemandCloseAfter' => '30s',
        ]);

        return $response?->successful() ?? false;
    }

    public function removePath(string $streamKey): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $response = $this->request('delete', "/v3/config/paths/delete/{$streamKey}");

        return $response?->successful() ?? false;
    }

    /**
     * Semua path di MediaMTX, paginasi internal (itemsPerPage=1000 — temuan
     * #150: default 100 berarti 32 halaman untuk 3.200 path; ~364 B/item).
     * Null = API belum dikonfigurasi / server tidak bisa dihubungi.
     *
     * Pengganti `isReady()` yang dulu membaca field `online` — itu properti
     * TIPE sumber (rtspSource selalu true walau sumber mati), bukan
     * konektivitas; liveness yang benar = `available` (temuan #150).
     *
     * HALAMAN NOL-INDEXED: MediaMTX 1.21.4 memakai `page=0` sebagai halaman
     * pertama, dan page di luar rentang dikembalikan sebagai `items: []`
     * (bukan error) — terverifikasi di e2e issue #153; paginasi 1-indexed
     * membuat rekonsiliasi melihat 0 path dan re-register semuanya tiap siklus.
     *
     * @return list<array<string, mixed>>|null
     */
    public function listPaths(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $items = [];
        $page = 0;
        $pageCount = 1;

        do {
            $response = $this->request('get', "/v3/paths/list?page={$page}&itemsPerPage=1000");

            if (! $response?->successful()) {
                return null;
            }

            $items = array_merge($items, $response->json('items', []));
            $pageCount = (int) $response->json('pageCount', 1);
            $page++;
        } while ($page < $pageCount);

        return $items;
    }

    /**
     * Probe paralel beberapa path sekaligus (Http::pool — probe sekuensial
     * tidak muat dalam cadence rekonsiliasi). Setiap request memicu pull RTSP
     * on-demand: playlist = sumber hidup; 500/404 = sumber mati/gagal;
     * Throwable (MediaMTX tak terjangkau / timeout) = null — ffprobe langsung
     * jadi last-resort di job pemanggil.
     *
     * @param  list<string>  $streamKeys
     * @return array<string, bool|null>
     */
    public function probeServingBulk(array $streamKeys): array
    {
        $base = $this->hlsBase();

        if (! filled($base)) {
            return array_fill_keys($streamKeys, null);
        }

        $base = rtrim($base, '/');

        $results = Http::timeout(12)->pool(function (Pool $pool) use ($base, $streamKeys) {
            foreach ($streamKeys as $streamKey) {
                $pool->get("{$base}/{$streamKey}/index.m3u8?cookieCheck=1");
            }
        });

        $out = [];

        // Iterasi sesuai URUTAN INPUT dengan kunci index hasil pool — bukan
        // array_values: promise yang reject bisa selesai lebih dulu dan
        // mengacak urutan iterasi, memetakan hasil ke kamera yang salah.
        foreach ($streamKeys as $index => $streamKey) {
            $result = $results[$index] ?? null;

            $out[$streamKey] = match (true) {
                $result === null,
                $result instanceof Throwable => null,
                $result->successful() && str_contains($result->body(), '#EXTM3U') => true,
                default => false,
            };
        }

        return $out;
    }

    /**
     * Uji apakah stream benar-benar bisa diputar: minta playlist HLS dari
     * MediaMTX. Request ini sekaligus memicu pull RTSP on-demand, jadi sumber
     * yang mati (mis. token kedaluwarsa) akan gagal dan playlist tak muncul.
     *
     * `?cookieCheck=1` menghindari redirect cookie Secure yang tak jalan di
     * browser non-localhost. Null = HLS base belum diatur / server tak bisa dihubungi.
     */
    public function isServing(string $streamKey): ?bool
    {
        $base = $this->hlsBase();

        if (! filled($base)) {
            return null;
        }

        try {
            $response = Http::timeout(12)->get("{$base}/{$streamKey}/index.m3u8?cookieCheck=1");
        } catch (Throwable $e) {
            Log::warning('MediaMTX HLS tidak bisa dihubungi', [
                'stream_key' => $streamKey,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        return $response->successful() && str_contains($response->body(), '#EXTM3U');
    }

    /**
     * Tunggu sampai sourceOnDemand selesai menarik stream saat URL baru
     * disimpan. Pull RTSP bisa butuh ~15 detik, jadi jangan beri status
     * offline hanya karena playlist belum sempat terbentuk.
     */
    public function warmPath(string $streamKey): bool
    {
        if (! filled($this->hlsBase())) {
            return false;
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            if ($this->isServing($streamKey) === true) {
                return true;
            }

            sleep(1);
        }

        return false;
    }

    /**
     * Base URL HLS untuk dipanggil dari sisi server. Prioritas `hls_base_internal`
     * (dev Docker: probe dari container wajib ke hostname service, bukan 127.0.0.1);
     * kosong = fallback ke `hls_base` seperti perilaku lama.
     */
    private function hlsBase(): string
    {
        $internal = config('cctv.hls_base_internal');

        return rtrim((string) (filled($internal) ? $internal : config('cctv.hls_base')), '/');
    }

    private function request(string $method, string $path, array $body = []): ?Response
    {
        $base = rtrim((string) config('cctv.mediamtx.api'), '/');
        $request = Http::timeout(5)->acceptJson();

        if (filled(config('cctv.mediamtx.username'))) {
            $request = $request->withBasicAuth(
                config('cctv.mediamtx.username'),
                config('cctv.mediamtx.password')
            );
        }

        try {
            return $body === []
                ? $request->{$method}($base.$path)
                : $request->{$method}($base.$path, $body);
        } catch (Throwable $e) {
            Log::warning('MediaMTX tidak bisa dihubungi', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
