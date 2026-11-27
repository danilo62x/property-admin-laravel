<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Lease>
 */
class LeaseFactory extends Factory
{
    protected $model = Lease::class;

    public function definition(): array
    {
        $start = $this->faker->dateTimeBetween('-2 years', '-3 months');
        $months = $this->faker->randomElement([12, 24, 30, 36]);
        $end = (clone $start)->modify('+' . $months . ' months');
        $rent = $this->faker->randomFloat(2, 800, 9000);

        return [
            'number'    => 'CTR-' . strtoupper(Str::random(6)),
            'unit_id'   => Unit::factory(),
            'tenant_id' => Tenant::factory(),
            'start_at'  => $start->format('Y-m-d'),
            'end_at'    => $end->format('Y-m-d'),
            'rent'      => $rent,
            'deposit'   => round($rent * $this->faker->randomElement([1, 2, 3]), 2),
            'status'    => $this->faker->randomElement(['active', 'active', 'active', 'ended', 'cancelled']),
            'notes'     => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
