<?php

namespace Database\Factories;

use App\Models\RecentReferrer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecentReferrer>
 */
class RecentReferrerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'origin' => 'https://' . $this->faker->domainName(),
            'visited_at' => now(),
        ];
    }
}
