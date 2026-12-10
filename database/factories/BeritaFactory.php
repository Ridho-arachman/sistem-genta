<?php

namespace Database\Factories;

use App\Models\Berita;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BeritaFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $judul = fake('id_ID')->sentence();
        $slug = Str::slug($judul);

        return [
            'judul' => $judul,
            'slug' => $slug,
            'ringkasan' => fake('id_ID')->paragraph(),
            'isi' => fake('id_ID')->paragraphs(3, true),
            'gambar' => null,
            'status' => fake()->randomElement(['draft', 'published']),
            'published_at' => $this->faker->optional()->dateTimeBetween('-1 month', 'now'),
            'author_id' => User::factory(),
            'created_by' => null,
            'updated_by' => null,
            'room_id' => Room::ensureDefaultId(),
        ];
    }

    /**
     * Indicate that the berita is draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the berita is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'published_at' => now(),
        ]);
    }
}
