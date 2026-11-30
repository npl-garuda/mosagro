@php
    $searchQuery = $searchQuery ?? '';
    $activeFilter = $activeFilter ?? null;
    $categories = $categories ?? collect();
@endphp
<form class="catalog-search-form" action="{{ route('catalog.index') }}" method="get" role="search">
    <label class="visually-hidden" for="catalog-q">Введите название препарата для поиска</label>
    <div class="catalog-search-wrap">
        <svg class="catalog-search-ico" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
            <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
            <path d="M15.5 15.5 L20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <input class="catalog-search" id="catalog-q" type="search" name="q" value="{{ $searchQuery }}" placeholder="Введите название препарата для поиска" autocomplete="off">
    </div>
</form>
<nav class="catalog-filters" aria-label="Фильтры каталога">
    <a class="catalog-chip {{ $activeFilter === null ? 'is-active' : '' }}" href="{{ route('catalog.index') }}">Все товары</a>
    @foreach($categories as $filterCategory)
        <a class="catalog-chip {{ $activeFilter === $filterCategory->slug ? 'is-active' : '' }}" href="{{ route('catalog.category', $filterCategory->slug) }}">{{ $filterCategory->name }}<span class="catalog-chip-count">{{ $filterCategory->products_count }}</span></a>
    @endforeach
</nav>
