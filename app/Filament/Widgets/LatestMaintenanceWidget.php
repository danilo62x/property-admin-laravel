<?php

namespace App\Filament\Widgets;

use App\Models\MaintenanceRequest;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestMaintenanceWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Manutenções Recentes';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                MaintenanceRequest::query()
                    ->whereIn('status', ['open', 'in_progress'])
                    // FIELD() é função só do MySQL e o template roda em SQLite —
                    // um CASE ordena pela mesma escala de prioridade em qualquer banco.
                    ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
                    ->latest()
                    ->limit(8)
            )
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Solicitação')
                    ->description(fn (MaintenanceRequest $record): string => ($record->unit?->property?->name ?? '—') . ' — Unid. ' . ($record->unit?->number ?? '—'))
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('priority')
                    ->label('Prioridade')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'urgent' => 'danger',
                        'high'   => 'warning',
                        'medium' => 'info',
                        default  => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'urgent' => 'Urgente',
                        'high'   => 'Alta',
                        'medium' => 'Média',
                        'low'    => 'Baixa',
                        default  => $state,
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open'        => 'danger',
                        'in_progress' => 'warning',
                        'completed'   => 'success',
                        default       => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open'        => 'Aberta',
                        'in_progress' => 'Em andamento',
                        'completed'   => 'Concluída',
                        default       => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Aberto em')
                    ->dateTime('d/m/Y'),
            ])
            ->paginated(false);
    }
}
