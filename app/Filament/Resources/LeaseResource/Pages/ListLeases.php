<?php

namespace App\Filament\Resources\LeaseResource\Pages;

use App\Filament\Resources\LeaseResource;
use App\Models\Lease;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListLeases extends ListRecords
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Lease::where('status', $status)->count()
            : Lease::count();

        return [
            'all'       => Tab::make('Todos')->badge($countFor(null)),
            'active'    => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge($countFor('active'))->badgeColor('success'),
            'ended'     => Tab::make('Encerrados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ended'))
                ->badge($countFor('ended'))->badgeColor('gray'),
            'cancelled' => Tab::make('Cancelados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge($countFor('cancelled'))->badgeColor('danger'),
            'expiring'  => Tab::make('Vencendo em 30 dias')
                ->icon('heroicon-m-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active')->whereBetween('end_at', [now(), now()->addDays(30)]))
                ->badge(Lease::where('status', 'active')->whereBetween('end_at', [now(), now()->addDays(30)])->count())
                ->badgeColor('warning'),
        ];
    }
}
