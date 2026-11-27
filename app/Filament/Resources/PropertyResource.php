<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyResource\Pages;
use App\Filament\Resources\PropertyResource\RelationManagers;
use App\Models\Property;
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

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Imóveis';
    protected static ?string $navigationLabel = 'Imóveis';
    protected static ?string $modelLabel = 'Imóvel';
    protected static ?string $pluralModelLabel = 'Imóveis';
    protected static ?int $navigationSort = 1;

    protected const TYPES = [
        'residential' => 'Residencial',
        'commercial'  => 'Comercial',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'address', 'city'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Endereço' => $record->address . ', ' . $record->city . ' - ' . $record->state,
            'Tipo'     => self::TYPES[$record->type] ?? $record->type,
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
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Informações do imóvel')
                            ->description('Nome, endereço e tipo do imóvel.')
                            ->icon('heroicon-o-building-office-2')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome / Identificação')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Select::make('type')
                                        ->label('Tipo')
                                        ->options(self::TYPES)
                                        ->default('residential')
                                        ->native(false)
                                        ->required(),
                                    Forms\Components\TextInput::make('state')
                                        ->label('Estado (UF)')
                                        ->maxLength(2)
                                        ->default('SP'),
                                ]),
                                Forms\Components\TextInput::make('address')
                                    ->label('Endereço')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('city')
                                    ->label('Cidade')
                                    ->required()
                                    ->default('São Paulo')
                                    ->maxLength(120),
                            ]),
                        Forms\Components\Section::make('Descrição')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\RichEditor::make('description')
                                    ->label('')
                                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link', 'h2', 'h3', 'blockquote'])
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Imagem')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\FileUpload::make('image')
                                    ->label('Foto do imóvel')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('properties')
                                    ->maxSize(2048)
                                    ->helperText('PNG ou JPG até 2 MB.'),
                            ]),
                        Forms\Components\Section::make('Configurações')
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')
                                    ->label('Imóvel ativo')
                                    ->default(true)
                                    ->helperText('Imóveis inativos ficam ocultos nas listagens.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->square()
                    ->size(48)
                    ->defaultImageUrl(fn (Property $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Imóvel')
                    ->description(fn (Property $record): string => $record->address . ', ' . $record->city)
                    ->searchable(['name', 'address', 'city'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'commercial' ? 'info' : 'success')
                    ->formatStateUsing(fn (string $state): string => self::TYPES[$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('state')
                    ->label('UF')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('units_count')
                    ->label('Unidades')
                    ->counts('units')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Ativo'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(self::TYPES),
                Tables\Filters\SelectFilter::make('state')
                    ->label('Estado')
                    ->options(fn (): array => Property::query()->whereNotNull('state')->distinct()->pluck('state', 'state')->all())
                    ->multiple(),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Ativo'),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Cadastrado de'),
                        Forms\Components\DatePicker::make('until')->label('Cadastrado até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('created_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ReplicateAction::make()
                        ->excludeAttributes(['image'])
                        ->beforeReplicaSaved(function (Property $replica): void {
                            $replica->name = $replica->name . ' (cópia)';
                            $replica->is_active = false;
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Imóveis ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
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
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make()
                        ->schema([
                            Infolists\Components\TextEntry::make('name')
                                ->label('Imóvel')
                                ->size('lg')
                                ->weight('bold'),
                            Infolists\Components\TextEntry::make('address')
                                ->label('Endereço')
                                ->icon('heroicon-o-map-pin'),
                            Infolists\Components\TextEntry::make('description')
                                ->label('Descrição')
                                ->html()
                                ->placeholder('—'),
                        ]),
                    Infolists\Components\ImageEntry::make('image')
                        ->label('')
                        ->height(180)
                        ->defaultImageUrl(fn (Property $record): string => 'https://ui-avatars.com/api/?background=eef2ff&color=465fff&size=200&name=' . urlencode($record->name))
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Detalhes')
                    ->schema([
                        Infolists\Components\TextEntry::make('type')
                            ->label('Tipo')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'commercial' ? 'info' : 'success')
                            ->formatStateUsing(fn (string $state): string => self::TYPES[$state] ?? $state),
                        Infolists\Components\TextEntry::make('city')
                            ->label('Cidade'),
                        Infolists\Components\TextEntry::make('state')
                            ->label('Estado')
                            ->badge()
                            ->color('gray'),
                        Infolists\Components\IconEntry::make('is_active')
                            ->label('Ativo')
                            ->boolean(),
                        Infolists\Components\TextEntry::make('units_count')
                            ->label('Total de unidades')
                            ->state(fn (Property $record): int => $record->units()->count())
                            ->badge()
                            ->color('primary'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Cadastrado em')
                            ->date('d/m/Y'),
                    ])
                    ->columns(3),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\UnitsRelationManager::class,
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
            'index'  => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'view'   => Pages\ViewProperty::route('/{record}'),
            'edit'   => Pages\EditProperty::route('/{record}/edit'),
        ];
    }
}
