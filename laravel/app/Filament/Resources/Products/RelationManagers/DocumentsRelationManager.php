<?php
namespace App\Filament\Resources\Products\RelationManagers;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';
    protected static ?string $title = 'Документы';
    protected static ?string $modelLabel = 'документ';
    protected static ?string $pluralModelLabel = 'документы';
    public function form(Schema $schema): Schema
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
                    ->helperText('PDF или изображение (JPEG, PNG, WebP, GIF, BMP, TIFF, HEIC). SVG не принимается.'),
                Select::make('document_section_id')
                    ->label('Раздел документов')
                    ->relationship('section', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('products')
                    ->label('Также привязать к товарам')
                    ->helperText('Текущий товар уже будет в списке. Добавьте другие позиции комплекта, чтобы один файл висел на нескольких карточках.')
                    ->relationship(
                        name: 'products',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->orderBy('name'),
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
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('products'))
            ->columns([
                TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('products.name')
                    ->label('Товары')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('file_path')
                    ->label('Файл')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('section.name')
                    ->label('Раздел')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('sort')
                    ->label('Сорт.')
                    ->numeric()
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Добавить документ'),
                Action::make('attachFromProduct')
                    ->label('Привязать существующий')
                    ->modalHeading('Привязать документы с другого препарата')
                    ->modalSubmitActionLabel('Привязать')
                    ->modalWidth('2xl')
                    ->color('gray')
                    ->schema([
                        ViewField::make('document_ids')
                            ->label('Препараты и документы')
                            ->view('filament.forms.attach-documents-tree')
                            ->default([])
                            ->required()
                            ->validationMessages([
                                'required' => 'Выберите хотя бы один документ.',
                            ])
                            ->helperText('Отметьте препарат целиком или отдельные документы. Файл не дублируется.')
                            ->viewData(fn (): array => [
                                'products' => $this->attachableDocumentTree(),
                            ]),
                    ])
                    ->action(function (array $data): void {
                        $ids = collect($data['document_ids'] ?? [])
                            ->map(fn ($id) => (int) $id)
                            ->filter()
                            ->unique()
                            ->values()
                            ->all();
                        if ($ids === []) {
                            Notification::make()
                                ->title('Выберите хотя бы один документ')
                                ->warning()
                                ->send();
                            return;
                        }
                        $this->getOwnerRecord()->documents()->syncWithoutDetaching($ids);
                        Notification::make()
                            ->title('Документы привязаны')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make()
                    ->label('Отвязать')
                    ->requiresConfirmation()
                    ->modalHeading('Отвязать документ от товара?')
                    ->modalDescription('Файл останется в системе и на других товарах. Связь только с этим товаром будет снята.')
                    ->modalSubmitActionLabel('Отвязать'),
                DeleteAction::make()
                    ->label('Удалить файл')
                    ->requiresConfirmation()
                    ->modalHeading('Удалить документ полностью?')
                    ->modalDescription('Документ исчезнет у всех привязанных товаров.')
                    ->modalSubmitActionLabel('Удалить'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->label('Отвязать выбранные'),
                    DeleteBulkAction::make()
                        ->label('Удалить выбранные'),
                ]),
            ])
            ->defaultSort('sort');
    }
    /**
     * @return list<array{id: int, name: string, documents: list<array{id: int, title: string}>}>
     */
    protected function attachableDocumentTree(): array
    {
        $ownerId = (int) $this->getOwnerRecord()->getKey();
        $notOnOwner = fn (Builder $query): Builder => $query
            ->whereDoesntHave('products', fn (Builder $products) => $products->where('products.id', $ownerId));
        return Product::query()
            ->whereKeyNot($ownerId)
            ->whereHas('documents', $notOnOwner)
            ->with([
                'documents' => fn ($query) => $query
                    ->whereDoesntHave('products', fn (Builder $products) => $products->where('products.id', $ownerId))
                    ->orderBy('sort')
                    ->orderBy('title'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product): ?array {
                /** @var Collection $documents */
                $documents = $product->documents;
                if ($documents->isEmpty()) {
                    return null;
                }
                return [
                    'id' => (int) $product->id,
                    'name' => (string) $product->name,
                    'documents' => $documents
                        ->map(fn ($document): array => [
                            'id' => (int) $document->id,
                            'title' => (string) $document->title,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
