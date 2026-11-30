<?php
namespace App\Filament\Resources\Documents\Schemas;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Название')
                    ->required()
                    ->maxLength(255),
                FileUpload::make('file_path')
                    ->label('Файл')
                    ->disk('public')
                    ->directory('documents')
                    ->visibility('public')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                        'image/gif',
                        'image/bmp',
                        'image/tiff',
                        'image/heic',
                        'image/heif',
                    ])
                    ->maxSize(20480)
                    ->required()
                    ->downloadable()
                    ->openable()
                    ->helperText('PDF или изображение (JPEG, PNG, WebP, GIF, BMP, TIFF, HEIC). До 20 МБ. SVG не принимается.'),
                Select::make('document_section_id')
                    ->label('Раздел на сайте')
                    ->helperText('Категория в /documents (МосАгро, HB-101…).')
                    ->relationship('section', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('products')
                    ->label('Препараты (товары)')
                    ->helperText('Можно выбрать несколько позиций - один файл появится в карточках всех выбранных товаров (удобно для комплектов).')
                    ->relationship(
                        name: 'products',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query
                            ->orderBy('name'),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),
                TextInput::make('sort')
                    ->label('Сортировка')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
