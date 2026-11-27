<?php

namespace Database\Factories;

use App\Models\MaintenanceRequest;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
{
    protected $model = MaintenanceRequest::class;

    protected static array $titles = [
        'Vazamento na cozinha',
        'Infiltração no teto',
        'Porta travando',
        'Tomada sem energia',
        'Pintura deteriorada',
        'Chuveiro com defeito',
        'Janela emperrada',
        'Torneira vazando',
        'Ar-condicionado com problema',
        'Lâmpada queimada',
        'Interfone sem sinal',
        'Rachaduras na parede',
        'Piso solto',
        'Esgoto entupido',
        'Telhado com goteira',
    ];

    public function definition(): array
    {
        $status = $this->faker->randomElement(['open', 'open', 'in_progress', 'completed', 'completed']);

        return [
            'unit_id'     => Unit::factory(),
            'title'       => $this->faker->randomElement(self::$titles),
            'description' => '<p>' . $this->faker->paragraph() . '</p>',
            'priority'    => $this->faker->randomElement(['low', 'medium', 'medium', 'high', 'urgent']),
            'status'      => $status,
            'resolved_at' => $status === 'completed' ? $this->faker->dateTimeBetween('-6 months', 'now')->format('Y-m-d') : null,
            'notes'       => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
