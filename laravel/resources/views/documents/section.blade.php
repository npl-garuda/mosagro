@extends('layouts.app')
@section('title', ($section->description ?: ('Документы - '.$section->name)).' | МосАгро')
@section('description', $section->description ?: ('Документы раздела '.$section->name.' - СГР и декларации для дилеров.'))
@section('canonical', route('documents.section', $section->slug))
@section('body_class', 'page-documents-section')
@section('content')
<section class="section page-content">
    <div class="wrap">
        <nav class="crumbs" aria-label="Хлебные крошки">
            <a href="{{ route('home') }}">Главная</a> /
            <a href="{{ route('documents.index') }}">Документы</a> /
            <span class="here">{{ $section->name }}</span>
        </nav>
        <h1>{{ $section->description ?: ('Документы - '.$section->name) }}</h1>
        @include('documents._search', [
            'searchQuery' => $searchQuery ?? '',
            'searchAction' => route('documents.index'),
        ])
        <a class="docs-back" href="{{ route('documents.index') }}">← Все документы</a>
        <div id="docs-results" data-docs-results aria-live="polite">
            @include('documents._results', [
                'mode' => 'section',
                'q' => '',
                'section' => $section,
                'documentGroups' => $documentGroups,
                'emptyMessage' => $emptyMessage ?? 'Документы раздела скоро будут загружены.',
            ])
        </div>
    </div>
</section>
@endsection
@push('jsonld')
{!! \App\Support\JsonLd::script(\App\Support\JsonLd::breadcrumbs([
    ['name' => 'Главная', 'url' => route('home')],
    ['name' => 'Документы', 'url' => route('documents.index')],
    ['name' => $section->name, 'url' => route('documents.section', $section->slug)],
])) !!}
@endpush
@push('scripts')
<script src="{{ asset('js/documents-search.js') }}" defer></script>
@endpush
