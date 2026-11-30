<?php
namespace App\Filament\Resources\Documents\Tables;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
class DocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['products.brand', 'section']))
            ->columns([
                TextColumn::make('products.name')
                    ->label('Товары')
                    ->badge()
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('title')
                    ->label('Название документа')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('products.brand.name')
                    ->label('Бренды')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Дата загрузки')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('sort')
                    ->label('Сортировка')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('file_path')
                    ->label('Файл')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('section.name')
                    ->label('Раздел')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
