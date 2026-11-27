<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use App\Models\Property;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProperties extends ListRecords
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'         => Tab::make('Todos')
                ->badge(Property::count()),
            'residential' => Tab::make('Residencial')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'residential'))
                ->badge(Property::where('type', 'residential')->count())
                ->badgeColor('success'),
            'commercial'  => Tab::make('Comercial')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'commercial'))
                ->badge(Property::where('type', 'commercial')->count())
                ->badgeColor('info'),
            'active'      => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge(Property::where('is_active', true)->count())
                ->badgeColor('success'),
            'inactive'    => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(Property::where('is_active', false)->count())
                ->badgeColor('danger'),
        ];
    }
}
