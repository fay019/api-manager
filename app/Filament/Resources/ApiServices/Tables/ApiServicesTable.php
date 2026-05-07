<?php

namespace App\Filament\Resources\ApiServices\Tables;

use App\Services\ServiceBadgeColorMapper;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ApiServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label(__('filament.service.key'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('label')
                    ->label(__('filament.service.label'))
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state, $record): string => ($record->icon ?? '').' '.$state),

                TextColumn::make('name')
                    ->label(__('filament.service.name'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('allowed_endpoints')
                    ->label(__('filament.service.allowed_endpoints'))
                    ->badge()
                    ->color(fn (string $state): string => ServiceBadgeColorMapper::getColor($state))
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('auth_methods')
                    ->label(__('filament.service.auth_methods'))
                    ->badge()
                    ->color(fn (string $state): string => ServiceBadgeColorMapper::getColor($state))
                    ->toggleable(),

                TextColumn::make('is_active')
                    ->label(__('filament.service.is_active'))
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn (bool $state): string => $state ? __('filament.common.active') : __('filament.common.disabled'))
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label(__('filament.service.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label(__('filament.common.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('filament.service.is_active'))
                    ->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
