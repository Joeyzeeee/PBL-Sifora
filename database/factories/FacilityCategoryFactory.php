<?php

namespace Database\Factories;

use App\Models\FacilityCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FacilityCategory> */
class FacilityCategoryFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->words(3, true)];
    }
}
