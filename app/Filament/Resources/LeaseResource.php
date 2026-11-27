<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeaseResource\Pages;
use App\Filament\Resources\LeaseResource\RelationManagers;
use App\Models\Lease;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class LeaseResource extends Resource
{
    protected static ?string $model = Lease::class;
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Contratos';
    protected static ?string $navigationLabel = 'Contratos';
    protected static ?string $modelLabel = 'Contrato';
    protected static ?string $pluralModelLabel = 'Contratos';
    protected static ?int $navigationSort = 4;

    protected const STATUSES = [
        'active'    => 'Ativo',
        'ended'     => 'Encerrado',
        'cancelled' => 'Cancelado',
    ];

    protected const STATUS_COLORS = [
        'active'    => 'success',
        'ended'     => 'gray',
        'cancelled' => 'danger',
    ];

    protected const PAYMENT_STATUSES = [
        'pending' => 'Pendente',
        'paid'    => 'Pago',
        'late'    => 'Atrasado',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'tenant.name', 'unit.number'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Inquilino' => $record->tenant?->name ?? '—',
            'Unidade'   => $record->unit?->number ?? '—',
            'Aluguel'   => 'R$ ' . number_format((float) $record->rent, 2, ',', '.'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'active')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados do contrato')
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('number')
                            ->label('Número do contrato')
                            ->required()
                            ->default(fn (): string => 'CTR-' . strtoupper(Str::random(6)))
                            ->unique(ignoreRecord: true)
                            ->maxLength(30),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('active')
                            ->native(false)
                            ->required(),
                        Forms\Components\Select::make('unit_id')
                            ->label('Unidade')
                            ->relationship('unit', 'number')
                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->number . ' — ' . ($record->property?->name ?? ''))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('tenant_id')
                            ->label('Inquilino')
                            ->relationship('tenant', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nome')->required()->maxLength(120),
                                Forms\Components\TextInput::make('cpf')->label('CPF')->required()->unique('tenants', 'cpf')->maxLength(14),
                                Forms\Components\TextInput::make('email')->label('Email')->email()->required()->unique('tenants', 'email'),
                            ]),
                        Forms\Components\DatePicker::make('start_at')
                            ->label('Início do contrato')
                            ->required()
                            ->displayFormat('d/m/Y'),
                        Forms\Components\DatePicker::make('end_at')
                            ->label('Término do contrato')
                            ->required()
                            ->displayFormat('d/m/Y'),
                        Forms\Components\TextInput::make('rent')
                            ->label('Aluguel mensal')
                            ->numeric()
                            ->prefix('R$')
                            ->required()
                            ->minValue(0),
                        Forms\Components\TextInput::make('deposit')
                            ->label('Depósito caução')
                            ->numeric()
                            ->prefix('R$')
                            ->default(0)
                            ->minValue(0),
                    ]),

                Forms\Components\Section::make('Pagamentos de aluguel')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        Forms\Components\Repeater::make('payments')
                            ->relationship()
                            ->label('')
                            ->schema([
                                Forms\Components\DatePicker::make('due_date')
                                    ->label('Vencimento')
                                    ->required()
                                    ->displayFormat('d/m/Y')
                                    ->columnSpan(3),
                                Forms\Components\TextInput::make('amount')
                                    ->label('Valor (R$)')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->minValue(0)
                                    ->live(onBlur: true)
                                    ->columnSpan(3),
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::PAYMENT_STATUSES)
                                    ->default('pending')
                                    ->native(false)
                                    ->required()
                                    ->live()
                                    ->columnSpan(3),
                                Forms\Components\DatePicker::make('paid_at')
                                    ->label('Pago em')
                                    ->displayFormat('d/m/Y')
                                    ->visible(fn (Get $get): bool => $get('status') === 'paid')
                                    ->columnSpan(3),
                            ])
                            ->columns(12)
                            ->live()
                            ->defaultItems(0)
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(fn (array $state): ?string => isset($state['due_date'])
                                ? 'Venc. ' . \Carbon\Carbon::parse($state['due_date'])->format('d/m/Y') . ' — R$ ' . number_format((float) ($state['amount'] ?? 0), 2, ',', '.')
                                : 'Nova cobrança')
                            ->addActionLabel('Adicionar cobrança'),

                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\Placeholder::make('resumo_pagamentos')
                                ->label('Resumo de pagamentos')
                                ->content(function (Get $get): string {
                                    $payments  = collect($get('payments') ?? []);
                                    $total     = $payments->sum(fn ($p): float => (float) ($p['amount'] ?? 0));
                                    $paid      = $payments->where('status', 'paid')->sum(fn ($p): float => (float) ($p['amount'] ?? 0));
                                    $pending   = $payments->where('status', 'pending')->sum(fn ($p): float => (float) ($p['amount'] ?? 0));
                                    $late      = $payments->where('status', 'late')->sum(fn ($p): float => (float) ($p['amount'] ?? 0));
                                    $fmt = fn (float $v): string => 'R$ ' . number_format($v, 2, ',', '.');

                                    return "Total: {$fmt($total)}  •  Pago: {$fmt($paid)}  •  Pendente: {$fmt($pending)}  •  Atrasado: {$fmt($late)}";
                                }),
                        ]),
                    ]),

                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas internas')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Contrato')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->copyable(),
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label('Inquilino')
                    ->searchable()
                    ->sortable()
                    ->default('—'),
                Tables\Columns\TextColumn::make('unit.number')
                    ->label('Unidade')
                    ->description(fn (Lease $record): string => $record->unit?->property?->name ?? '—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rent')
                    ->label('Aluguel')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total/mês')->money('BRL')),
                Tables\Columns\TextColumn::make('start_at')
                    ->label('Início')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_at')
                    ->label('Término')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('tenant')
                    ->label('Inquilino')
                    ->relationship('tenant', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('start_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Início de'),
                        Forms\Components\DatePicker::make('until')->label('Início até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('start_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('start_at', '<=', $v));
                    }),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Vencendo em 30 dias')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'active')->whereBetween('end_at', [now(), now()->addDays(30)]))
                    ->toggle(),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('markEnded')
                    ->label('Encerrar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Lease $record): bool => $record->status === 'active')
                    ->action(function (Lease $record): void {
                        $record->update(['status' => 'ended']);
                        Notification::make()->title('Contrato encerrado')->success()->send();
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
                    Tables\Actions\BulkAction::make('markEnded')
                        ->label('Encerrar contratos')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'ended']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Contrato')
                        ->schema([
                            Infolists\Components\TextEntry::make('number')
                                ->label('Número')
                                ->weight('bold')
                                ->copyable(),
                            Infolists\Components\TextEntry::make('tenant.name')
                                ->label('Inquilino')
                                ->placeholder('—')
                                ->icon('heroicon-o-user'),
                            Infolists\Components\TextEntry::make('unit.number')
                                ->label('Unidade')
                                ->placeholder('—')
                                ->icon('heroicon-o-home'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('start_at')
                                ->label('Início')
                                ->date('d/m/Y'),
                            Infolists\Components\TextEntry::make('end_at')
                                ->label('Término')
                                ->date('d/m/Y'),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Valores')
                        ->schema([
                            Infolists\Components\TextEntry::make('rent')
                                ->label('Aluguel/mês')
                                ->money('BRL')
                                ->size('lg')
                                ->weight('bold')
                                ->color('success'),
                            Infolists\Components\TextEntry::make('deposit')
                                ->label('Depósito caução')
                                ->money('BRL'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Pagamentos')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('payments')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('due_date')
                                    ->label('Vencimento')
                                    ->date('d/m/Y'),
                                Infolists\Components\TextEntry::make('amount')
                                    ->label('Valor')
                                    ->money('BRL'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'paid'    => 'success',
                                        'late'    => 'danger',
                                        'pending' => 'warning',
                                        default   => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => self::PAYMENT_STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('paid_at')
                                    ->label('Pago em')
                                    ->date('d/m/Y')
                                    ->placeholder('—'),
                            ])
                            ->columns(4),
                    ]),
                Infolists\Components\Section::make('Observações')
                    ->collapsed()
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\RentPaymentsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLeases::route('/'),
            'create' => Pages\CreateLease::route('/create'),
            'view'   => Pages\ViewLease::route('/{record}'),
            'edit'   => Pages\EditLease::route('/{record}/edit'),
        ];
    }
}
