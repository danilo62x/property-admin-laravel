<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UnitResource\Pages;
use App\Filament\Resources\UnitResource\RelationManagers;
use App\Models\Property;
use App\Models\Unit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationGroup = 'Imóveis';
    protected static ?string $navigationLabel = 'Unidades';
    protected static ?string $modelLabel = 'Unidade';
    protected static ?string $pluralModelLabel = 'Unidades';
    protected static ?int $navigationSort = 2;

    protected const STATUSES = [
        'vacant'   => 'Vaga',
        'occupied' => 'Ocupada',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'property.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Imóvel'  => $record->property?->name ?? '—',
            'Aluguel' => 'R$ ' . number_format((float) $record->rent, 2, ',', '.'),
            'Status'  => self::STATUSES[$record->status] ?? $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dados da unidade')
                    ->description('Identificação e localização dentro do imóvel.')
                    ->icon('heroicon-o-home')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('property_id')
                            ->label('Imóvel')
                            ->relationship('property', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')->label('Nome')->required()->maxLength(150),
                                Forms\Components\TextInput::make('address')->label('Endereço')->required()->maxLength(255),
                                Forms\Components\TextInput::make('city')->label('Cidade')->required()->default('São Paulo'),
                                Forms\Components\Select::make('type')->label('Tipo')->options(['residential' => 'Residencial', 'commercial' => 'Comercial'])->default('residential')->native(false)->required(),
                            ])
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('number')
                            ->label('Número / Identificação')
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('floor')
                            ->label('Andar')
                            ->numeric()
                            ->minValue(0),
                    ]),

                Forms\Components\Section::make('Características')
                    ->icon('heroicon-o-squares-2x2')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('bedrooms')
                            ->label('Quartos')
                            ->numeric()
                            ->default(1)
                            ->minValue(0),
                        Forms\Components\TextInput::make('bathrooms')
                            ->label('Banheiros')
                            ->numeric()
                            ->default(1)
                            ->minValue(0),
                        Forms\Components\TextInput::make('area')
                            ->label('Área (m²)')
                            ->numeric()
                            ->suffix('m²')
                            ->minValue(0),
                    ]),

                Forms\Components\Section::make('Valores & status')
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('rent')
                            ->label('Aluguel mensal')
                            ->numeric()
                            ->prefix('R$')
                            ->required()
                            ->minValue(0),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('vacant')
                            ->native(false)
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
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
                    ->label('Unidade')
                    ->description(fn (Unit $record): string => $record->property?->name ?? '—')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('property.name')
                    ->label('Imóvel')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('floor')
                    ->label('Andar')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('bedrooms')
                    ->label('Quartos')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('area')
                    ->label('Área')
                    ->suffix(' m²')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('rent')
                    ->label('Aluguel')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Average::make()->label('Média')->money('BRL')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'occupied' ? 'success' : 'warning')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('property')
                    ->label('Imóvel')
                    ->relationship('property', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\SelectFilter::make('bedrooms')
                    ->label('Quartos')
                    ->options([1 => '1 quarto', 2 => '2 quartos', 3 => '3 quartos', 4 => '4+ quartos']),
                Tables\Filters\Filter::make('rent')
                    ->form([
                        Forms\Components\TextInput::make('rent_from')->label('Aluguel de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('rent_to')->label('Aluguel até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['rent_from'], fn (Builder $q, $v): Builder => $q->where('rent', '>=', $v))
                            ->when($data['rent_to'], fn (Builder $q, $v): Builder => $q->where('rent', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['rent_from'] ?? null) {
                            $indicators[] = 'Aluguel a partir de R$ ' . $data['rent_from'];
                        }
                        if ($data['rent_to'] ?? null) {
                            $indicators[] = 'Aluguel até R$ ' . $data['rent_to'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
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
                Infolists\Components\Section::make('Unidade')
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('number')
                                    ->label('Identificação')
                                    ->size('lg')
                                    ->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'occupied' ? 'success' : 'warning')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('property.name')
                                    ->label('Imóvel')
                                    ->icon('heroicon-o-building-office-2'),
                                Infolists\Components\TextEntry::make('floor')
                                    ->label('Andar')
                                    ->placeholder('—'),
                                Infolists\Components\TextEntry::make('bedrooms')
                                    ->label('Quartos'),
                                Infolists\Components\TextEntry::make('bathrooms')
                                    ->label('Banheiros'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Valores')
                    ->schema([
                        Infolists\Components\TextEntry::make('rent')
                            ->label('Aluguel mensal')
                            ->money('BRL')
                            ->weight('bold')
                            ->color('success'),
                        Infolists\Components\TextEntry::make('area')
                            ->label('Área')
                            ->suffix(' m²')
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Cadastrado em')
                            ->date('d/m/Y'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Observações')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LeasesRelationManager::class,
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
            'index'  => Pages\ListUnits::route('/'),
            'create' => Pages\CreateUnit::route('/create'),
            'view'   => Pages\ViewUnit::route('/{record}'),
            'edit'   => Pages\EditUnit::route('/{record}/edit'),
        ];
    }
}
