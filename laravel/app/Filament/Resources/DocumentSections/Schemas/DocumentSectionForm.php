<?php
namespace App\Filament\Resources\DocumentSections\Schemas;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class DocumentSectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('ЧПУ (slug)')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Нужен для внутренней страницы. Если указан внешний URL, на сайте раздел откроет его.')
                    ->validationMessages([
                        'unique' => 'Раздел с таким ЧПУ уже есть.',
                    ]),
                Textarea::make('description')
                    ->label('Описание')
                    ->columnSpanFull(),
                TextInput::make('external_url')
                    ->label('Внешняя ссылка')
                    ->url()
                    ->maxLength(2048)
                    ->helperText('Если заполнено, раздел на /documents откроет этот URL в новой вкладке вместо внутренней страницы.')
                    ->columnSpanFull(),
                Select::make('brand_id')
                    ->label('Бренд')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('sort')
                    ->label('Сортировка')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Активен')
                    ->required()
                    ->default(true),
            ]);
    }
}
