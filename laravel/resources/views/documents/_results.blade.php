@php
    $mode = $mode ?? 'index';
    $q = $q ?? '';
    $sections = $sections ?? collect();
    $documentGroups = $documentGroups ?? collect();
    $emptyMessage = $emptyMessage ?? 'Документы скоро появятся.';
@endphp
@if($mode === 'index' && $q === '')
    <ul class="docs-sections">
        @forelse($sections as $section)
            <li>
                <a
                    class="docs-section-link"
                    href="{{ $section->publicUrl() }}"
                    @if($section->isExternal()) target="_blank" rel="noopener noreferrer" @endif
                >
                    <span class="docs-section-name">{{ $section->name }}</span>
                    <svg class="docs-section-chevron" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M3.2 5.6 L8 10.4 L12.8 5.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            </li>
        @empty
            <li class="muted">{{ $emptyMessage }}</li>
        @endforelse
    </ul>
@else
    @include('documents._groups', [
        'documentGroups' => $documentGroups,
        'emptyMessage' => $emptyMessage,
        'showSectionLabel' => $mode === 'index',
    ])
@endif
