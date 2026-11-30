@php
    $searchQuery = $searchQuery ?? '';
    $searchAction = $searchAction ?? route('documents.index');
@endphp
<form class="docs-search-form" action="{{ $searchAction }}" method="get" role="search">
    <label class="visually-hidden" for="docs-q">Введите название препарата для поиска</label>
    <div class="docs-search-wrap">
        <svg class="docs-search-ico" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
            <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
            <path d="M15.5 15.5 L20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <input class="docs-search catalog-search" id="docs-q" type="search" name="q" value="{{ $searchQuery }}" placeholder="Введите название препарата для поиска" autocomplete="off">
    </div>
</form>
