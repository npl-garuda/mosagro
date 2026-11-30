@php
    $documentGroups = $documentGroups ?? collect();
    $emptyMessage = $emptyMessage ?? 'Документы скоро появятся.';
    $showSectionLabel = $showSectionLabel ?? false;
@endphp
@forelse($documentGroups as $group)
    <section class="docs-subgroup" @if($group['product']) id="product-{{ $group['product']->slug }}" @endif>
        @if($showSectionLabel && !empty($group['section']))
            <p class="docs-search-section">{{ $group['section']->name }}</p>
        @endif
        <div class="docs-subgroup-head">
            @if($group['product'])
                <a class="docs-subgroup-link" href="{{ $group['product']->catalogUrl() }}">
                    <span class="docs-subgroup-title">{{ $group['title'] }}</span>
                    <svg class="docs-section-chevron" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M3.2 5.6 L8 10.4 L12.8 5.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            @else
                <p class="docs-subgroup-title">{{ $group['title'] }}</p>
            @endif
        </div>
        <ul class="docs-rows">
            @foreach($group['documents'] as $document)
                @include('documents._row', ['document' => $document])
            @endforeach
        </ul>
    </section>
@empty
    <p class="docs-empty">{{ $emptyMessage }}</p>
@endforelse
