<?php

namespace App\Filament\Resources\TenantResource\Pages;

use App\Filament\Resources\TenantResource;
use App\Models\Tenant;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTenants extends ListRecords
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'      => Tab::make('Todos')->badge(Tenant::count()),
            'active'   => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge(Tenant::where('status', 'active')->count())
                ->badgeColor('success'),
            'inactive' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inactive'))
                ->badge(Tenant::where('status', 'inactive')->count())
                ->badgeColor('danger'),
            'leased'   => Tab::make('Com contrato ativo')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('leases', fn ($q) => $q->where('status', 'active')))
                ->badge(Tenant::whereHas('leases', fn ($q) => $q->where('status', 'active'))->count())
                ->badgeColor('info'),
        ];
    }
}
