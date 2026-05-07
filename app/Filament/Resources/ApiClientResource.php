<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ApiClientResource\Pages\CreateApiClient;
use App\Filament\Resources\ApiClientResource\Pages\EditApiClient;
use App\Filament\Resources\ApiClientResource\Pages\ListApiClients;
use App\Filament\Resources\ApiClientResource\RelationManagers\ApiKeysRelationManager;
use App\Models\ApiClient;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ApiClientResource extends Resource
{
    protected static ?string $model = ApiClient::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-square-3-stack-3d';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.clients');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.api_client.plural');
    }

    protected static string|UnitEnum|null $navigationGroup = 'API Management';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.api_client.section_info'))
                    ->description(__('filament.api_client.section_info_desc'))
                    ->schema([
                        Select::make('client_id')
                            ->label(__('filament.api_client.singular'))
                            ->relationship('client', 'name')
                            ->nullable()
                            ->searchable()
                            ->preload(),

                        TextInput::make('name')
                            ->label(__('filament.api_client.name'))
                            ->required()
                            ->maxLength(255)
                            ->placeholder(__('filament.api_client.name_placeholder'))
                            ->live(onBlur: true),

                        TextInput::make('slug')
                            ->label(__('filament.api_client.slug'))
                            ->disabled()
                            ->helperText(__('filament.api_client.slug_help')),

                        Toggle::make('is_active')
                            ->label(__('filament.api_client.active'))
                            ->default(true),

                        Select::make('client_type')
                            ->label(__('filament.api_client.type'))
                            ->options([
                                'MOBILE' => __('filament.api_client.type_mobile'),
                                'WEB' => __('filament.api_client.type_web'),
                                'PARTNER' => __('filament.api_client.type_partner'),
                                'INTERNAL' => __('filament.api_client.type_internal'),
                            ])
                            ->nullable(),

                        DatePicker::make('activated_at')
                            ->label(__('filament.api_client.activated_at'))
                            ->nullable(),
                    ])->columns(2),

                Section::make(__('filament.api_client.section_contact'))
                    ->description(__('filament.api_client.section_contact_desc'))
                    ->schema([
                        TextInput::make('website')
                            ->label(__('filament.api_client.website'))
                            ->url()
                            ->maxLength(255),
                    ])->columns(1),

                Section::make(__('filament.api_client.section_technical'))
                    ->description(__('filament.api_client.section_technical_desc'))
                    ->schema([
                        Select::make('type')
                            ->label('🤖 Service Type')
                            ->options([
                                'ia' => '🤖 IA Service',
                                'payment' => '💳 Payment Service',
                                'custom' => '⚙️ Custom Service',
                            ])
                            ->default('ia')
                            ->helperText('Type of service this application provides'),

                        TagsInput::make('allowed_endpoints')
                            ->label('Allowed Endpoints')
                            ->placeholder('api/v1/ai/*, api/v1/payments/charge, ...')
                            ->helperText('Leave empty for unrestricted access to all endpoints of this service type')
                            ->separator(',')
                            ->columnSpanFull(),

                        TextInput::make('rate_limit_per_minute')
                            ->label(__('filament.api_client.rate_limit'))
                            ->numeric()
                            ->minValue(1)
                            ->default(60)
                            ->suffix(__('filament.api_client.rate_limit_suffix')),

                        TextInput::make('monthly_quota')
                            ->label(__('filament.api_client.monthly_quota'))
                            ->numeric()
                            ->minValue(0)
                            ->placeholder(__('filament.api_client.monthly_quota_placeholder')),

                        TextInput::make('webhook_url')
                            ->label(__('filament.api_client.webhook_url'))
                            ->url()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        TagsInput::make('allowed_origins')
                            ->label(__('filament.api_client.allowed_origins'))
                            ->placeholder(__('filament.api_client.allowed_origins_placeholder'))
                            ->helperText(__('filament.api_client.allowed_origins_help'))
                            ->separator(',')
                            ->columnSpanFull(),
                    ])->columns(2),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client.name')
                    ->label(__('filament.api_client.singular'))
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('name')
                    ->label(__('filament.api_client.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label(__('filament.api_client.slug'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('is_active')
                    ->label(__('filament.api_client.status'))
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn (bool $state): string => $state ? __('filament.common.active') : __('filament.common.disabled'))
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('client_type')
                    ->label(__('filament.api_client.type'))
                    ->badge()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('type')
                    ->label('Service')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ia' => 'info',
                        'payment' => 'warning',
                        'custom' => 'gray',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'ia' => 'heroicon-o-cpu-chip',
                        'payment' => 'heroicon-o-credit-card',
                        'custom' => 'heroicon-o-cog-6-tooth',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('client.contact_email')
                    ->label(__('filament.api_client.contact'))
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('rate_limit_per_minute')
                    ->label(__('filament.api_client.rate_limit'))
                    ->suffix(' req/min')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('apiKeys')
                    ->label(__('filament.key.plural'))
                    ->state(fn (ApiClient $record): string => sprintf(
                        '%d / %d',
                        $record->apiKeys()->where('is_active', true)->count(),
                        $record->apiKeys()->count()
                    ))
                    ->tooltip(fn (ApiClient $record): string => sprintf(
                        '%d active, %d inactive',
                        $record->apiKeys()->where('is_active', true)->count(),
                        $record->apiKeys()->where('is_active', false)->count()
                    ))
                    ->toggleable(),

                TextColumn::make('requestLogs')
                    ->label(__('filament.log.requests'))
                    ->state(fn (ApiClient $record): string => sprintf(
                        '%d / %d',
                        $record->requestLogs()->whereBetween('status_code', [200, 299])->count(),
                        $record->requestLogs()->count()
                    ))
                    ->tooltip(fn (ApiClient $record): string => sprintf(
                        '%d successful (2xx), %d failed (4xx/5xx)',
                        $record->requestLogs()->whereBetween('status_code', [200, 299])->count(),
                        $record->requestLogs()->whereBetween('status_code', [400, 599])->count()
                    ))
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label(__('filament.common.created'))
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('filament.api_client.active')),
            ])
            ->actions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ApiKeysRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApiClients::route('/'),
            'create' => CreateApiClient::route('/create'),
            'edit' => EditApiClient::route('/{record}/edit'),
        ];
    }
}
