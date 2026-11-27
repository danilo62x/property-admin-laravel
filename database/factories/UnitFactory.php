<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Unit>
 */
class UnitFactory extends Factory
{
    protected $model = Unit::class;

    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'number'      => $this->faker->numerify('###'),
            'floor'       => $this->faker->numberBetween(1, 25),
            'bedrooms'    => $this->faker->randomElement([1, 1, 2, 2, 2, 3, 3, 4]),
            'bathrooms'   => $this->faker->numberBetween(1, 3),
            'area'        => $this->faker->randomFloat(2, 28, 280),
            'rent'        => $this->faker->randomFloat(2, 800, 9000),
            'status'      => $this->faker->randomElement(['vacant', 'occupied', 'occupied', 'occupied']),
            'notes'       => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
