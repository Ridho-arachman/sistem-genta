<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * The current model being used by the factory.
     */
    protected $model = Room::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => Str::ulid(),
            'kode' => fake()->unique()->slug(),
            'nama' => fake('id_ID')->company(),
            'tipe' => 'unit_usaha',
            'parent_id' => null,
            'is_active' => true,
            'created_by' => null,
            'updated_by' => null,
            'deleted_by' => null,
        ];
    }

    /**
     * Indicate that the room is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the room has a parent.
     */
    public function childOf(Room|string|null $parent = null): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent instanceof Room ? $parent->id : $parent,
        ]);
    }
}
