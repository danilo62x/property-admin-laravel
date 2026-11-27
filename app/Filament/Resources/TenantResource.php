<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TenantResource\Pages;
use App\Filament\Resources\TenantResource\RelationManagers;
use App\Models\Tenant;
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

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Inquilinos';
    protected static ?string $modelLabel = 'Inquilino';
    protected static ?string $pluralModelLabel = 'Inquilinos';
    protected static ?int $navigationSort = 3;

    protected const STATUSES = [
        'active'   => 'Ativo',
        'inactive' => 'Inativo',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'cpf'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'CPF'   => $record->cpf,
            'Email' => $record->email,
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
                Forms\Components\Section::make('Dados do inquilino')
                    ->description('Informações pessoais e de contato.')
                    ->icon('heroicon-o-identification')
                    ->schema([
                        Forms\Components\FileUpload::make('avatar')
                            ->label('Foto')
                            ->avatar()
                            ->image()
                            ->imageEditor()
                            ->directory('tenants')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nome completo')
                            ->required()
                            ->maxLength(120),
                        Forms\Components\TextInput::make('cpf')
                            ->label('CPF')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(14)
                            ->mask('999.999.999-99')
                            ->prefixIcon('heroicon-o-identification'),
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->prefixIcon('heroicon-o-envelope'),
                        Forms\Components\TextInput::make('phone')
                            ->label('Telefone')
                            ->tel()
                            ->maxLength(30)
                            ->prefixIcon('heroicon-o-phone'),
                        Forms\Components\DatePicker::make('birthday')
                            ->label('Data de nascimento')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::STATUSES)
                            ->default('active')
                            ->native(false)
                            ->required(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas internas')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Tenant $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Inquilino')
                    ->description(fn (Tenant $record): string => $record->email)
                    ->searchable(['name', 'email', 'cpf'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('cpf')
                    ->label('CPF')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefone')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('leases_count')
                    ->label('Contratos')
                    ->counts('leases')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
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
                Tables\Filters\TernaryFilter::make('has_active_lease')
                    ->label('Com contrato ativo')
                    ->queries(
                        true:  fn (Builder $query): Builder => $query->whereHas('leases', fn ($q) => $q->where('status', 'active')),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('leases', fn ($q) => $q->where('status', 'active')),
                    ),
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
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'active']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Inquilinos ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inactive']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make()
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\ImageEntry::make('avatar')
                                ->label('')
                                ->circular()
                                ->defaultImageUrl(fn (Tenant $record): string => 'https://ui-avatars.com/api/?background=465fff&color=fff&size=128&name=' . urlencode($record->name))
                                ->grow(false),
                            Infolists\Components\Grid::make(2)->schema([
                                Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'danger')
                                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                                Infolists\Components\TextEntry::make('cpf')->label('CPF')->icon('heroicon-o-identification')->copyable(),
                                Infolists\Components\TextEntry::make('email')->label('Email')->icon('heroicon-o-envelope')->copyable(),
                                Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                                Infolists\Components\TextEntry::make('birthday')->label('Nascimento')->date('d/m/Y')->placeholder('—'),
                            ]),
                        ])->from('md'),
                    ]),
                Infolists\Components\Section::make('Resumo')
                    ->schema([
                        Infolists\Components\TextEntry::make('leases_count')
                            ->label('Total de contratos')
                            ->state(fn (Tenant $record): int => $record->leases()->count())
                            ->badge()
                            ->color('info'),
                        Infolists\Components\TextEntry::make('active_leases')
                            ->label('Contratos ativos')
                            ->state(fn (Tenant $record): int => $record->leases()->where('status', 'active')->count())
                            ->badge()
                            ->color('success'),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Inquilino desde')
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
            'index'  => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'view'   => Pages\ViewTenant::route('/{record}'),
            'edit'   => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
