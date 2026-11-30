<?php

namespace Database\Seeders;

use App\Models\Dapur;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Bambang Setiawan',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
                'registered_by' => null,
            ],
        );

        // Kelompokkan dapur per kabupaten/kota (urutan nama), supaya setiap
        // pengawas hanya ditugaskan dapur di satu wilayah kabupaten/kota.
        $dapurByKabupaten = Dapur::query()
            ->orderBy('kabupaten_kota')
            ->orderBy('nama')
            ->get()
            ->groupBy('kabupaten_kota')
            ->map(fn ($dapur) => $dapur->pluck('id')->toArray());

        /** @var array<int, array{email: string, name: string, role: string, dapur_index: int|null, pengawas_kabupaten: string|null, pengawas_offset: int|null, pengawas_limit: int|null}> $users */
        $users = [
            ['email' => 'pimpinan@test.com', 'name' => 'Siti Nuraini', 'role' => 'pimpinan', 'dapur_index' => null, 'pengawas_kabupaten' => null, 'pengawas_offset' => null, 'pengawas_limit' => null],
            ['email' => 'pengawas@test.com', 'name' => 'Ahmad Fauzi', 'role' => 'pengawas', 'dapur_index' => null, 'pengawas_kabupaten' => 'Kota Serang', 'pengawas_offset' => 0, 'pengawas_limit' => 3],
            ['email' => 'kepaladapur@test.com', 'name' => 'Rizky Pratama', 'role' => 'kepala_dapur', 'dapur_index' => 0, 'pengawas_kabupaten' => null, 'pengawas_offset' => null, 'pengawas_limit' => null],
            ['email' => 'pengawas2@test.com', 'name' => 'Dewi Sartika', 'role' => 'pengawas', 'dapur_index' => null, 'pengawas_kabupaten' => 'Kabupaten Serang', 'pengawas_offset' => 0, 'pengawas_limit' => 3],
            ['email' => 'pengawas3@test.com', 'name' => 'Mulyadi', 'role' => 'pengawas', 'dapur_index' => null, 'pengawas_kabupaten' => 'Kota Cilegon', 'pengawas_offset' => 0, 'pengawas_limit' => 2],
        ];

        foreach ($users as $userData) {
            $user = User::query()->firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('password'),
                    'role' => $userData['role'],
                    'email_verified_at' => now(),
                    'registered_by' => $admin->id,
                    'created_by' => $admin->id,
                    'updated_by' => $admin->id,
                    'dapur_id' => $userData['dapur_index'] === null
                        ? null
                        : (Dapur::query()->orderBy('nama')->pluck('id')[$userData['dapur_index']] ?? null),
                    'kabupaten_kota' => $userData['pengawas_kabupaten'],
                ],
            );

            if ($userData['pengawas_offset'] !== null && $userData['pengawas_kabupaten']) {
                $dapurIds = $dapurByKabupaten[$userData['pengawas_kabupaten']] ?? [];
                $user->dapurs()->syncWithoutDetaching(array_slice($dapurIds, $userData['pengawas_offset'], $userData['pengawas_limit']));
            }
        }

        $this->command->info('Users seeded successfully!');
        $this->command->table(
            ['Role', 'Email', 'Kab/Kota', 'Password', 'Platform'],
            [
                ['Admin', 'admin@test.com', '-', 'password', 'Web'],
                ['Pimpinan', 'pimpinan@test.com', '-', 'password', 'Web'],
                ['Pengawas', 'pengawas@test.com', 'Kota Serang', 'password', 'Aplikasi'],
                ['Pengawas', 'pengawas2@test.com', 'Kabupaten Serang', 'password', 'Aplikasi'],
                ['Pengawas', 'pengawas3@test.com', 'Kota Cilegon', 'password', 'Aplikasi'],
                ['Kepala Dapur', 'kepaladapur@test.com', '-', 'password', 'Aplikasi'],
            ]
        );
    }
}
