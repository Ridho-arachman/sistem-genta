<?php

return [

    // Batas percobaan per menit pada limiter `auth` (route login, lupa/reset
    // password, ganti password): per IP untuk guest dan per user untuk yang
    // sudah login. Naikkan di environment pengembangan agar owner tidak
    // terkunci saat sering salah ketik; default 5 = perilaku sebelum env ini
    // ada. max(1, ...) menjaga nilai rusak (0/negatif/bukan angka) tidak
    // mengunci semua orang. Batas per email (30/menit, di AppServiceProvider)
    // sengaja tidak dari env: penjaga serangan terdistribusi ke satu akun.
    'login_attempts' => max(1, (int) env('RATE_LIMIT_LOGIN_ATTEMPTS', 5)),

];
