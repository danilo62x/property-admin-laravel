<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = $this->faker->name();

        return [
            'name'     => $name,
            'cpf'      => $this->faker->numerify('###.###.###-##'),
            'email'    => $this->faker->unique()->safeEmail(),
            'phone'    => $this->faker->phoneNumber(),
            'avatar'   => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($name),
            'birthday' => $this->faker->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'notes'    => $this->faker->optional(0.4)->sentence(),
            'status'   => $this->faker->randomElement(['active', 'active', 'active', 'inactive']),
        ];
    }
}
