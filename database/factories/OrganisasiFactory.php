<?php

namespace Database\Factories;

use App\Models\Organisasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisasi>
 */
class OrganisasiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake('id_ID')->company(),
            'singkatan' => fake()->unique()->regexify('[A-Z]{2,5}'),
            'deskripsi' => fake('id_ID')->sentence(),
            'created_by' => null,
            'updated_by' => null,
        ];
    }
}
