<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('halaman 404 dirender dalam bahasa Indonesia', function () {
    $this->get('/halaman-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman Tidak Ditemukan')
        ->assertSee('Halaman yang Anda cari tidak ada atau sudah dipindahkan.');
});

test('429 limiter auth merender pesan bahasa Indonesia', function () {
    User::factory()->admin()->create([
        'email' => 'throttle@example.com',
        'password' => bcrypt('password123'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login'), [
            'email' => 'throttle@example.com',
            'password' => 'salah',
        ]);
    }

    $this->post(route('login'), [
        'email' => 'throttle@example.com',
        'password' => 'salah',
    ])
        ->assertStatus(429)
        ->assertSee('Terlalu Banyak Permintaan')
        ->assertSee('Terlalu banyak upaya. Silakan tunggu sebentar lalu coba lagi.');
});
