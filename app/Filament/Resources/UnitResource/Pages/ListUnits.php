<?php

namespace App\Filament\Resources\UnitResource\Pages;

use App\Filament\Resources\UnitResource;
use App\Models\Unit;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUnits extends ListRecords
{
    protected static string $resource = UnitResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'      => Tab::make('Todas')->badge(Unit::count()),
            'vacant'   => Tab::make('Vagas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'vacant'))
                ->badge(Unit::where('status', 'vacant')->count())
                ->badgeColor('warning'),
            'occupied' => Tab::make('Ocupadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'occupied'))
                ->badge(Unit::where('status', 'occupied')->count())
                ->badgeColor('success'),
        ];
    }
}
