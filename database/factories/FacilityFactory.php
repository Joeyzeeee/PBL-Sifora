<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\FacilityCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'facility_category_id' => FacilityCategory::factory(),
            'code' => strtoupper(fake()->unique()->bothify('FAC-####')),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->paragraph(),
            'location' => fake()->streetName(),
            'capacity' => fake()->numberBetween(20, 500),
            'rental_price' => null,
            'allow_external' => false,
            'requires_payment' => false,
            'status' => Facility::STATUS_ACTIVE,
            'opening_time' => '07:00:00',
            'closing_time' => '22:00:00',
            'terms' => fake()->sentence(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => 'maintenance']);
    }

    public function external(): static
    {
        return $this->state(['allow_external' => true]);
    }

    public function paid(float $price = 1000000): static
    {
        return $this->state(['requires_payment' => true, 'rental_price' => $price]);
    }
}