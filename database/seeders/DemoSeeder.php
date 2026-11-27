<?php

namespace Database\Seeders;

use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Imóveis
        $properties = Property::factory()->count(8)->create();

        // 2. Inquilinos
        $tenants = Tenant::factory()->count(22)->create();

        // 3. Unidades por imóvel
        $allUnits = collect();
        foreach ($properties as $property) {
            $count = rand(3, 8);
            $units = Unit::factory()->count($count)->create(['property_id' => $property->id]);
            $allUnits = $allUnits->merge($units);
        }

        // 4. Contratos para unidades ocupadas
        $occupiedUnits = $allUnits->where('status', 'occupied');
        foreach ($occupiedUnits as $unit) {
            $tenant = $tenants->random();
            $startDate = now()->subMonths(rand(3, 24))->startOfMonth();
            $endDate   = (clone $startDate)->addMonths(rand(12, 36));
            $rent      = (float) $unit->rent;

            $lease = Lease::create([
                'number'    => 'CTR-' . strtoupper(Str::random(6)),
                'unit_id'   => $unit->id,
                'tenant_id' => $tenant->id,
                'start_at'  => $startDate->format('Y-m-d'),
                'end_at'    => $endDate->format('Y-m-d'),
                'rent'      => $rent,
                'deposit'   => round($rent * rand(1, 3), 2),
                'status'    => 'active',
            ]);

            // Pagamentos mensais desde início até hoje
            $months = (int) $startDate->diffInMonths(now());
            for ($i = 0; $i <= $months; $i++) {
                $dueDate  = (clone $startDate)->addMonths($i)->day(5);
                $isPast   = $dueDate->isPast();
                $isLast   = ($i === $months);

                if ($isPast && ! $isLast) {
                    $payStatus = 'paid';
                    $paidAt    = (clone $dueDate)->addDays(rand(0, 3))->format('Y-m-d');
                } elseif ($isLast) {
                    $payStatus = rand(0, 3) === 0 ? 'late' : (rand(0, 1) === 0 ? 'paid' : 'pending');
                    $paidAt    = $payStatus === 'paid' ? (clone $dueDate)->addDays(rand(0, 2))->format('Y-m-d') : null;
                } else {
                    $payStatus = 'pending';
                    $paidAt    = null;
                }

                RentPayment::create([
                    'lease_id' => $lease->id,
                    'due_date' => $dueDate->format('Y-m-d'),
                    'amount'   => $rent,
                    'status'   => $payStatus,
                    'paid_at'  => $paidAt,
                ]);
            }
        }

        // 5. Contratos encerrados (unidades vagas que tiveram inquilinos)
        $vacantUnits = $allUnits->where('status', 'vacant')->take(5);
        foreach ($vacantUnits as $unit) {
            $tenant    = $tenants->random();
            $startDate = now()->subMonths(rand(14, 30))->startOfMonth();
            $endDate   = (clone $startDate)->addMonths(12);

            Lease::create([
                'number'    => 'CTR-' . strtoupper(Str::random(6)),
                'unit_id'   => $unit->id,
                'tenant_id' => $tenant->id,
                'start_at'  => $startDate->format('Y-m-d'),
                'end_at'    => $endDate->format('Y-m-d'),
                'rent'      => (float) $unit->rent,
                'deposit'   => round((float) $unit->rent * 2, 2),
                'status'    => 'ended',
            ]);
        }

        // 6. Solicitações de manutenção
        MaintenanceRequest::factory()
            ->count(20)
            ->recycle($allUnits)
            ->create();
    }
}
