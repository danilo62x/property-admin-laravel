<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaintenanceRequestResource\Pages;
use App\Models\MaintenanceRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MaintenanceRequestResource extends Resource
{
    protected static ?string $model = MaintenanceRequest::class;
    protected static ?string $recordTitleAttribute = 'title';
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationGroup = 'Contratos';
    protected static ?string $navigationLabel = 'Manutenção';
    protected static ?string $modelLabel = 'Solicitação de Manutenção';
    protected static ?string $pluralModelLabel = 'Manutenção';
    protected static ?int $navigationSort = 5;

    protected const PRIORITIES = [
        'low'    => 'Baixa',
        'medium' => 'Média',
        'high'   => 'Alta',
        'urgent' => 'Urgente',
    ];

    protected const PRIORITY_COLORS = [
        'low'    => 'gray',
        'medium' => 'info',
        'high'   => 'warning',
        'urgent' => 'danger',
    ];

    protected const STATUSES = [
        'open'        => 'Aberta',
        'in_progress' => 'Em andamento',
        'completed'   => 'Concluída',
    ];

    protected const STATUS_COLORS = [
        'open'        => 'danger',
        'in_progress' => 'warning',
        'completed'   => 'success',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'unit.number', 'unit.property.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Unidade'    => $record->unit?->number ?? '—',
            'Imóvel'     => $record->unit?->property?->name ?? '—',
            'Prioridade' => self::PRIORITIES[$record->priority] ?? $record->priority,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $open = static::getModel()::where('status', 'open')->count();
        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados da solicitação')
                    ->description('Informações sobre o problema e a unidade afetada.')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('unit_id')
                            ->label('Unidade')
                            ->relationship('unit', 'number')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->number . ' — ' . ($record->property?->name ?? ''))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('title')
                            ->label('Título / Problema')
                            ->required()
                            ->maxLength(200)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('priority')
                            ->label('Prioridade')
                            ->options(self::PRIORITIES)
                            ->default('medium')
                            ->native(false)
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('open')
                            ->native(false)
                            ->required(),
                    ]),

                Forms\Components\Section::make('Descrição')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Forms\Components\RichEditor::make('description')
                            ->label('')
                            ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'blockquote'])
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Resolução')
                    ->icon('heroicon-o-check-circle')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        Forms\Components\DatePicker::make('resolved_at')
                            ->label('Data de resolução')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações da resolução')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Solicitação')
                    ->description(fn (MaintenanceRequest $record): string => ($record->unit?->property?->name ?? '—') . ' — Unid. ' . ($record->unit?->number ?? '—'))
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->wrap(),
                Tables\Columns\TextColumn::make('priority')
                    ->label('Prioridade')
                    ->badge()
                    ->color(fn (string $state): string => self::PRIORITY_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::PRIORITIES[$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('unit.number')
                    ->label('Unidade')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('resolved_at')
                    ->label('Resolvido em')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Aberto em')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('priority')
                    ->label('Prioridade')
                    ->options(self::PRIORITIES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('unit')
                    ->label('Unidade')
                    ->relationship('unit', 'number')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Aberto de'),
                        Forms\Components\DatePicker::make('until')->label('Aberto até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('startProgress')
                    ->label('Iniciar')
                    ->icon('heroicon-o-play')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (MaintenanceRequest $record): bool => $record->status === 'open')
                    ->action(function (MaintenanceRequest $record): void {
                        $record->update(['status' => 'in_progress']);
                        Notification::make()->title('Manutenção iniciada')->success()->send();
                    }),
                Tables\Actions\Action::make('complete')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (MaintenanceRequest $record): bool => $record->status === 'in_progress')
                    ->action(function (MaintenanceRequest $record): void {
                        $record->update(['status' => 'completed', 'resolved_at' => now()->format('Y-m-d')]);
                        Notification::make()->title('Manutenção concluída')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('markCompleted')
                        ->label('Marcar como concluída')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'completed', 'resolved_at' => now()->format('Y-m-d')]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Solicitação')
                    ->schema([
                        Infolists\Components\TextEntry::make('title')
                            ->label('Problema')
                            ->size('lg')
                            ->weight('bold')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('unit.number')
                            ->label('Unidade')
                            ->icon('heroicon-o-home'),
                        Infolists\Components\TextEntry::make('unit.property.name')
                            ->label('Imóvel')
                            ->icon('heroicon-o-building-office-2'),
                        Infolists\Components\TextEntry::make('priority')
                            ->label('Prioridade')
                            ->badge()
                            ->color(fn (string $state): string => self::PRIORITY_COLORS[$state] ?? 'gray')
                            ->formatStateUsing(fn (string $state): string => self::PRIORITIES[$state] ?? $state),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                            ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Aberto em')
                            ->dateTime('d/m/Y'),
                        Infolists\Components\TextEntry::make('resolved_at')
                            ->label('Resolvido em')
                            ->date('d/m/Y')
                            ->placeholder('—'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Descrição')
                    ->schema([
                        Infolists\Components\TextEntry::make('description')
                            ->label('')
                            ->html()
                            ->placeholder('Sem descrição.'),
                    ]),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListMaintenanceRequests::route('/'),
            'create' => Pages\CreateMaintenanceRequest::route('/create'),
            'view'   => Pages\ViewMaintenanceRequest::route('/{record}'),
            'edit'   => Pages\EditMaintenanceRequest::route('/{record}/edit'),
        ];
    }
}
