<?php

namespace Database\Factories;

use App\Models\InboxMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InboxMessage>
 */
class InboxMessageFactory extends Factory
{
    protected $model = InboxMessage::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'from_name' => fake()->name(),
            'from_email' => fake()->safeEmail(),
            'subject' => fake()->sentence(5),
            'preview' => fake()->sentence(),
            'body' => fake()->paragraphs(3, true),
            'received_at' => now()->subMinutes(fake()->numberBetween(5, 1440)),
            'read_at' => null,
        ];
    }
}
