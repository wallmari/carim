<?php

namespace Database\Factories;

use App\Models\ImapConnection;
use App\Models\ImapErrorLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImapErrorLog>
 */
class ImapErrorLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'imap_connection_id' => ImapConnection::factory(),
            'occurred_at' => fake()->dateTimeBetween('-1 month'),
            'type' => fake()->randomElement(['permanent', 'transient']),
            'error_message' => fake()->sentence(),
            'error_details' => fake()->paragraph(),
            'acknowledged' => false,
        ];
    }
}
