<?php

namespace App\Filament\Resources\PropertyResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';
    protected static ?string $title = 'Unidades';
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $icon = 'heroicon-o-home';

    protected const STATUSES = [
        'vacant'   => 'Vaga',
        'occupied' => 'Ocupada',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\TextInput::make('number')
                    ->label('Número / Identificação')
                    ->required()
                    ->maxLength(20),
                Forms\Components\TextInput::make('floor')
                    ->label('Andar')
                    ->numeric()
                    ->minValue(0),
            ]),
            Forms\Components\Grid::make(3)->schema([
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
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Unidade')->weight('medium'),
                Tables\Columns\TextColumn::make('floor')->label('Andar')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('bedrooms')->label('Quartos')->badge()->color('info'),
                Tables\Columns\TextColumn::make('rent')->label('Aluguel')->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'occupied' ? 'success' : 'warning')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
