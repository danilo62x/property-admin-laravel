<?php

namespace App\Filament\Resources\LeaseResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;

class RentPaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';
    protected static ?string $title = 'Pagamentos';
    protected static ?string $recordTitleAttribute = 'due_date';
    protected static ?string $icon = 'heroicon-o-banknotes';

    protected const STATUSES = [
        'pending' => 'Pendente',
        'paid'    => 'Pago',
        'late'    => 'Atrasado',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('due_date')
                ->label('Data de vencimento')
                ->required()
                ->displayFormat('d/m/Y'),
            Forms\Components\TextInput::make('amount')
                ->label('Valor')
                ->numeric()
                ->prefix('R$')
                ->required()
                ->minValue(0),
            Forms\Components\Select::make('status')
                ->label('Status')
                ->options(self::STATUSES)
                ->default('pending')
                ->native(false)
                ->required(),
            Forms\Components\DatePicker::make('paid_at')
                ->label('Pago em')
                ->displayFormat('d/m/Y'),
            Forms\Components\Textarea::make('notes')
                ->label('Observações')
                ->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('due_date')
            ->columns([
                Tables\Columns\TextColumn::make('due_date')->label('Vencimento')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->money('BRL')
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid'    => 'success',
                        'late'    => 'danger',
                        'pending' => 'warning',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('paid_at')->label('Pago em')->date('d/m/Y')->placeholder('—'),
            ])
            ->defaultSort('due_date', 'asc')
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('markPaid')
                    ->label('Marcar pago')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record): bool => $record->status !== 'paid')
                    ->action(fn ($record) => $record->update(['status' => 'paid', 'paid_at' => now()->format('Y-m-d')])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('markPaid')
                        ->label('Marcar como pago')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'paid', 'paid_at' => now()->format('Y-m-d')]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
