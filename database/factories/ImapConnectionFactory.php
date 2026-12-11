<?php

namespace Database\Factories;

use App\ImapConnectionSecurity;
use App\Models\ImapConnection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImapConnection>
 */
class ImapConnectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hostname' => fake()->randomElement(['imap.example.com', 'imap.example.org', 'mail.example.net']),
            'port' => fake()->randomElement([143, 993]),
            'security' => fake()->randomElement(ImapConnectionSecurity::cases()),
            'username' => fake()->userName(),
            'password' => fake()->password(),
            'last_checked_at' => fake()->optional()->dateTimeBetween('-1 month'),
            'last_checked_status' => fake()->optional()->sentence(),
        ];
    }
}
