<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            RoomSeeder::class,
            DapurSeeder::class,
            UserSeeder::class,
            PermissionSeeder::class,
            UserRoomRoleSeeder::class,
            CctvSeeder::class,
            LaporanSeeder::class,
            CctvAnomalyReportSeeder::class,
            RoomBackfillSeeder::class,
        ]);
    }
}
