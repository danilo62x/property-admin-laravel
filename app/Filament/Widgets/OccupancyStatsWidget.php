<?php

namespace App\Filament\Widgets;

use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\RentPayment;
use App\Models\Unit;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OccupancyStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalUnits    = Unit::query()->count();
        $occupiedUnits = Unit::query()->where('status', 'occupied')->count();
        $occupancyPct  = $totalUnits > 0
            ? round(($occupiedUnits / $totalUnits) * 100, 1)
            : 0;

        $rentReceivable = (float) RentPayment::query()
            ->where('status', 'pending')
            ->whereDate('due_date', '<=', now())
            ->sum('amount');

        $openMaintenance = MaintenanceRequest::query()
            ->whereIn('status', ['open', 'in_progress'])
            ->count();

        $activeLeases = Lease::query()->where('status', 'active')->count();

        return [
            Stat::make('Taxa de ocupação', $occupancyPct . '%')
                ->description("{$occupiedUnits} de {$totalUnits} unidades ocupadas")
                ->descriptionIcon('heroicon-m-home')
                ->color($occupancyPct >= 80 ? 'success' : ($occupancyPct >= 50 ? 'warning' : 'danger')),

            Stat::make('Contratos ativos', (string) $activeLeases)
                ->description('Contratos vigentes')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary'),

            Stat::make('Aluguéis a receber', 'R$ ' . number_format($rentReceivable, 2, ',', '.'))
                ->description('Cobranças vencidas não pagas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($rentReceivable > 0 ? 'warning' : 'success'),

            Stat::make('Manutenções abertas', (string) $openMaintenance)
                ->description('Abertas e em andamento')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color($openMaintenance > 5 ? 'danger' : ($openMaintenance > 0 ? 'warning' : 'success')),
        ];
    }
}
