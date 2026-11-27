<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        $prefix = $this->faker->randomElement([
            'Condomínio', 'Edifício', 'Residencial', 'Torre', 'Villa', 'Parque',
        ]);
        $name = $prefix . ' ' . $this->faker->lastName();

        return [
            'name'        => $name,
            'address'     => $this->faker->streetAddress(),
            'city'        => $this->faker->randomElement(['São Paulo', 'Rio de Janeiro', 'Belo Horizonte', 'Curitiba', 'Porto Alegre', 'Campinas', 'Florianópolis']),
            'state'       => $this->faker->randomElement(['SP', 'RJ', 'MG', 'PR', 'RS', 'SC']),
            'type'        => $this->faker->randomElement(['residential', 'residential', 'residential', 'commercial']),
            'description' => '<p>' . $this->faker->paragraph() . '</p>',
            'image'       => 'https://picsum.photos/seed/' . Str::random(8) . '/600/400',
            'is_active'   => $this->faker->boolean(85),
        ];
    }
}
