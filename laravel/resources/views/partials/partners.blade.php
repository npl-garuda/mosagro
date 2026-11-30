@if($partnerBrands->isNotEmpty())
<section class="section partners-section" aria-label="Наши партнеры">
    <div class="wrap">
        <h2>Наши партнеры</h2>
        <div class="partners-slider" data-partners-slider>
            <div class="partners-viewport" data-partners-viewport>
                <div class="partners-track" data-partners-track>
                    @foreach($partnerBrands as $partner)
                        @if($logoUrl = $partner->logoUrl())
                            @if($partner->url)
                                <a class="partner-item" href="{{ $partner->url }}" title="{{ $partner->name }}" target="_blank" rel="noopener noreferrer">
                                    <img src="{{ $logoUrl }}" alt="{{ $partner->name }}" width="120" height="48" loading="lazy" decoding="async">
                                </a>
                            @else
                                <div class="partner-item" title="{{ $partner->name }}">
                                    <img src="{{ $logoUrl }}" alt="{{ $partner->name }}" width="120" height="48" loading="lazy" decoding="async">
                                </div>
                            @endif
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@once
@push('scripts')
<script src="{{ asset('js/partners.js') }}?v={{ @filemtime(public_path('js/partners.js')) ?: '1' }}"></script>
@endpush
@endonce
@endif
