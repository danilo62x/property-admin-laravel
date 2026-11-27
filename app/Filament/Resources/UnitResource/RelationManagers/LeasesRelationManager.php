<?php

namespace App\Filament\Resources\UnitResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class LeasesRelationManager extends RelationManager
{
    protected static string $relationship = 'leases';
    protected static ?string $title = 'Contratos';
    protected static ?string $recordTitleAttribute = 'number';
    protected static ?string $icon = 'heroicon-o-document-text';

    protected const STATUSES = [
        'active'    => 'Ativo',
        'ended'     => 'Encerrado',
        'cancelled' => 'Cancelado',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')
                ->label('Número do contrato')
                ->required()
                ->default(fn (): string => 'CTR-' . strtoupper(Str::random(6)))
                ->maxLength(30),
            Forms\Components\Select::make('tenant_id')
                ->label('Inquilino')
                ->relationship('tenant', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\DatePicker::make('start_at')
                    ->label('Início')
                    ->required()
                    ->displayFormat('d/m/Y'),
                Forms\Components\DatePicker::make('end_at')
                    ->label('Fim')
                    ->required()
                    ->displayFormat('d/m/Y'),
            ]),
            Forms\Components\Grid::make(2)->schema([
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
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(self::STATUSES)
                ->default('active')
                ->native(false)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Contrato')->weight('medium'),
                Tables\Columns\TextColumn::make('tenant.name')->label('Inquilino'),
                Tables\Columns\TextColumn::make('start_at')->label('Início')->date('d/m/Y'),
                Tables\Columns\TextColumn::make('end_at')->label('Fim')->date('d/m/Y'),
                Tables\Columns\TextColumn::make('rent')->label('Aluguel')->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active'    => 'success',
                        'ended'     => 'gray',
                        'cancelled' => 'danger',
                        default     => 'gray',
                    })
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
