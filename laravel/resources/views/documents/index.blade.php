@extends('layouts.app')
@section('title', 'Документы на препараты МосАгро - СГР и декларации')
@section('description', 'Госрегистрация и декларации на препараты для сада и фермы. Скачать PDF по разделам производителей.')
@section('body_class', 'page-documents')
@section('content')
<section class="section page-content">
    <div class="wrap">
        <nav class="crumbs" aria-label="Хлебные крошки">
            <a href="{{ route('home') }}">Главная</a> / <span class="here">Документы</span>
        </nav>
        <h1>Документы на препараты для сада и фермы</h1>
        @include('documents._search', [
            'searchQuery' => $searchQuery ?? '',
            'searchAction' => route('documents.index'),
        ])
        <div id="docs-results" data-docs-results aria-live="polite">
            @include('documents._results', [
                'mode' => 'index',
                'q' => $searchQuery ?? '',
                'sections' => $sections,
                'documentGroups' => $documentGroups ?? collect(),
                'emptyMessage' => $emptyMessage ?? 'Разделы документов скоро появятся.',
            ])
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/documents-search.js') }}" defer></script>
@endpush
