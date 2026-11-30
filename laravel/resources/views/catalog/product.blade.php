@extends('layouts.app')
@php
    $gallery = $product->galleryImageUrls();
    $imageUrl = $gallery->first();
    $packs = $product->packagings->pluck('name')->filter()->values();
    $docs = $product->documents;
    $productUrl = url()->current();
    $categoryLabel = ($category->slug ?? null) === 'all' ? null : ($category->seoH1() ?? $category->name);
@endphp
@section('title', $product->seoTitle())
@section('description', $product->seoDescription())
@section('canonical', $productUrl)
@section('og_type', 'product')
@section('og_image', $imageUrl ?: asset('images/logo.png'))
@section('body_class', 'page-product')
@section('content')
<section class="section page-content">
    <div class="wrap">
        <nav class="crumbs" aria-label="Хлебные крошки">
            <a href="{{ route('home') }}">Главная</a> /
            <a href="{{ route('catalog.index') }}">Каталог</a> /
            @if(($category->slug ?? null) === 'all')
                <span class="here">{{ $product->seoH1() }}</span>
            @else
                <a href="{{ route('catalog.category', $category->slug) }}">{{ $categoryLabel }}</a> /
                <span class="here">{{ $product->seoH1() }}</span>
            @endif
        </nav>
        <div class="product-layout">
            <div class="product-gallery" @if($imageUrl) data-product-gallery @endif>
                <div class="product-photo" data-gallery-main>
                    @if($imageUrl)
                        <button type="button" class="product-photo-open" data-gallery-open aria-label="Открыть фото">
                            <img src="{{ $imageUrl }}" alt="{{ $product->seoH1() }}" data-gallery-image>
                        </button>
                        @if($gallery->count() > 1)
                            <button type="button" class="gallery-nav gallery-prev" data-gallery-prev aria-label="Предыдущее фото">‹</button>
                            <button type="button" class="gallery-nav gallery-next" data-gallery-next aria-label="Следующее фото">›</button>
                        @endif
                    @else
                        Фото скоро
                    @endif
                </div>
                @if($gallery->count() > 1)
                    <div class="product-thumbs" role="list" aria-label="Фотографии товара">
                        @foreach($gallery as $index => $thumbUrl)
                            <button
                                type="button"
                                class="product-thumb{{ $index === 0 ? ' is-active' : '' }}"
                                role="listitem"
                                data-gallery-thumb
                                data-index="{{ $index }}"
                                aria-label="Фото {{ $index + 1 }}"
                                aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                            >
                                <img src="{{ $thumbUrl }}" alt="{{ $product->seoH1() }} - фото {{ $index + 1 }}" width="64" height="64" loading="lazy" decoding="async">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="product-info">
                <h1>{{ $product->seoH1() }}</h1>
                @if($product->is_new || $product->is_exclusive || $product->is_new_design)
                    <div class="badges">
                        @if($product->is_new)<span class="badge badge-new">Новинка</span>@endif
                        @if($product->is_exclusive)<span class="badge badge-exclusive">Эксклюзив</span>@endif
                        @if($product->is_new_design)<span class="badge badge-new-design">Новый дизайн</span>@endif
                    </div>
                @endif
                <div class="product-meta">
                    @if($product->short_description)
                        <div class="text-clamp" data-text-clamp data-clamp-lines="3">
                            <div class="text-clamp-body" data-text-clamp-body>
                                <p class="product-meta-line">{{ $product->short_description }}</p>
                            </div>
                            <button type="button" class="text-clamp-toggle" data-text-clamp-toggle hidden aria-expanded="false">Читать полностью</button>
                        </div>
                    @endif
                    @if($product->brand)
                        <p class="product-meta-line"><b>Бренд:</b> {{ $product->brand->name }}</p>
                    @endif
                    @if($packs->isNotEmpty())
                        <p class="product-meta-line"><b>Фасовки:</b> {{ $packs->implode(' · ') }}</p>
                    @endif
                </div>
                <div class="product-tabs" id="documents" role="tablist" aria-label="Разделы карточки">
                    <button type="button" class="product-tab is-active" role="tab" aria-selected="true" data-tab="description">Описание</button>
                    <button type="button" class="product-tab" role="tab" aria-selected="false" data-tab="application">Применение</button>
                    <button type="button" class="product-tab" role="tab" aria-selected="false" data-tab="documents">Документы</button>
                </div>
                <div class="product-panel is-active" id="panel-description" role="tabpanel" data-panel="description">
                    @if($product->composition || $product->short_description)
                        <div class="text-clamp" data-text-clamp data-clamp-lines="5">
                            <div class="text-clamp-body" data-text-clamp-body>
                                <p>{{ $product->composition ?: $product->short_description }}</p>
                            </div>
                            <button type="button" class="text-clamp-toggle" data-text-clamp-toggle hidden aria-expanded="false">Читать полностью</button>
                        </div>
                    @else
                        <p class="muted">Описание скоро появится.</p>
                    @endif
                </div>
                <div class="product-panel" id="panel-application" role="tabpanel" data-panel="application" hidden>
                    @if($product->application)
                        <div class="text-clamp" data-text-clamp data-clamp-lines="5">
                            <div class="text-clamp-body" data-text-clamp-body>
                                <p>{{ $product->application }}</p>
                            </div>
                            <button type="button" class="text-clamp-toggle" data-text-clamp-toggle hidden aria-expanded="false">Читать полностью</button>
                        </div>
                    @else
                        <p class="muted">Инструкция по применению скоро появится.</p>
                    @endif
                </div>
                <div class="product-panel" id="panel-documents" role="tabpanel" data-panel="documents" hidden>
                    @if($docs->isNotEmpty())
                        <ul class="product-docs">
                            @foreach($docs as $document)
                                <li class="product-doc">
                                    <span class="product-doc-title">{{ $document->title }}</span>
                                    @if($document->publicFileUrl())
                                        <a class="product-doc-link" href="{{ $document->publicFileUrl() }}" target="_blank" rel="noopener noreferrer">{{ $document->downloadLabel() }}</a>
                                    @elseif($document->external_url)
                                        <a class="product-doc-link" href="{{ $document->external_url }}" target="_blank" rel="noopener noreferrer">Открыть ↓</a>
                                    @else
                                        <span class="product-doc-link muted">Файл скоро</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="muted">У данного товара нет документов</p>
                    @endif
                </div>
                <div class="product-actions actions">
                    <a class="btn" href="{{ route('price.create') }}">Запросить прайс лист</a>
                    <a class="btn btn-outline" href="#documents" data-open-tab="documents">Скачать документы</a>
                </div>
            </div>
        </div>
    </div>
</section>
@if($related->isNotEmpty())
<section class="section related-section">
    <div class="wrap">
        <h2>Сопутствующие товары</h2>
        <div class="related-slider" data-related-slider>
            <button type="button" class="related-nav related-prev" data-related-prev aria-label="Назад">‹</button>
            <div class="related-viewport" data-related-viewport>
                <div class="related-track" data-related-track>
                    @foreach($related as $item)
                        @php
                            $itemUrl = $item->catalogUrl();
                            $itemImage = $item->publicImageUrl();
                            $itemType = optional($item->categories->firstWhere('pivot.is_primary', true) ?? $item->categories->first())->name;
                        @endphp
                        <a class="related-card" href="{{ $itemUrl ?? route('catalog.index') }}">
                            <div class="related-ph">
                                @if($itemImage)
                                    <img src="{{ $itemImage }}" alt="{{ $item->name }}" width="160" height="160" loading="lazy" decoding="async">
                                @else
                                    Фото скоро
                                @endif
                            </div>
                            <div class="related-name">{{ $item->name }}</div>
                            @if($itemType)
                                <div class="related-sub">{{ $itemType }}</div>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
            <button type="button" class="related-nav related-next" data-related-next aria-label="Вперёд">›</button>
        </div>
    </div>
</section>
@endif
@endsection
@push('jsonld')
@php
    $crumbItems = [
        ['name' => 'Главная', 'url' => route('home')],
        ['name' => 'Каталог', 'url' => route('catalog.index')],
    ];
    if ($categoryLabel) {
        $crumbItems[] = ['name' => $categoryLabel, 'url' => route('catalog.category', $category->slug)];
    }
    $crumbItems[] = ['name' => $product->seoH1(), 'url' => $productUrl];
@endphp
{!! \App\Support\JsonLd::script(\App\Support\JsonLd::breadcrumbs($crumbItems)) !!}
{!! \App\Support\JsonLd::script(\App\Support\JsonLd::product($product, $productUrl, $imageUrl)) !!}
@endpush
@push('scripts')
<script src="{{ asset('js/product.js') }}?v={{ @filemtime(public_path('js/product.js')) ?: '1' }}"></script>
@endpush

