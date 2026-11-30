<?php
namespace App\Filament\Resources\PartnerBrands\Schemas;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
class PartnerBrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->required()
                    ->maxLength(255),
                FileUpload::make('logo')
                    ->label('Логотип')
                    ->disk('public')
                    ->directory('partners')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->required()
                    ->downloadable()
                    ->openable()
                    ->helperText('JPEG/PNG/WebP, до 5 МБ. На витрине в слайдере партнёров.'),
                TextInput::make('url')
                    ->label('Сайт бренда')
                    ->url()
                    ->maxLength(2048)
                    ->helperText('Необязательно. Только http/https.'),
                TextInput::make('sort')
                    ->label('Порядок')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->helperText('Меньше число - раньше в слайдере. Можно также перетаскивать в списке.'),
                Toggle::make('is_active')
                    ->label('Показывать на сайте')
                    ->default(true)
                    ->required(),
            ]);
    }
}
