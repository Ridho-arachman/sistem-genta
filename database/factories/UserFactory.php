<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * User factory otomatis dapat room context default (unit-mbg kalau ada,
     * kalau tidak dibuat) supaya RoomScope tidak menyembunyikan data di tes.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if ($user->active_room_id) {
                return;
            }

            $user->forceFill(['active_room_id' => Room::ensureDefaultId()])->saveQuietly();
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => Str::ulid(),
            'name' => fake('id_ID')->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => 'pengawas',
            'created_by' => null,
            'updated_by' => null,
            'deleted_by' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }

    public function pengawas(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'pengawas',
        ]);
    }

    public function pimpinan(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'pimpinan',
        ]);
    }

    public function kepalaDapur(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'kepala_dapur',
        ]);
    }

    public function withRegistrant(User|int|null $user = null): static
    {
        return $this->state(fn (array $attributes) => [
            'registered_by' => $user instanceof User ? $user->id : $user,
        ]);
    }
}
