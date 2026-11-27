<?php

namespace App\Filament\Resources\MaintenanceRequestResource\Pages;

use App\Filament\Resources\MaintenanceRequestResource;
use App\Models\MaintenanceRequest;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListMaintenanceRequests extends ListRecords
{
    protected static string $resource = MaintenanceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'         => Tab::make('Todas')->badge(MaintenanceRequest::count()),
            'open'        => Tab::make('Abertas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'open'))
                ->badge(MaintenanceRequest::where('status', 'open')->count())
                ->badgeColor('danger'),
            'in_progress' => Tab::make('Em andamento')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'in_progress'))
                ->badge(MaintenanceRequest::where('status', 'in_progress')->count())
                ->badgeColor('warning'),
            'completed'   => Tab::make('Concluídas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed'))
                ->badge(MaintenanceRequest::where('status', 'completed')->count())
                ->badgeColor('success'),
            'urgent'      => Tab::make('Urgentes')
                ->icon('heroicon-m-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('priority', 'urgent')->where('status', '!=', 'completed'))
                ->badge(MaintenanceRequest::where('priority', 'urgent')->where('status', '!=', 'completed')->count())
                ->badgeColor('danger'),
        ];
    }
}
