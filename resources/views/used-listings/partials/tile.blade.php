{{-- Tegel van één gebruikte unit, op /gebruikt/ en in de zoekresultaten. --}}
@php($photoCount = count($listing->gallery()))
<article class="mh-unit-tile">
    <a class="mh-unit-tile__image" href="{{ $listing->url() }}" tabindex="-1" aria-hidden="true">
        @if ($listing->coverImage())
            <img src="{{ \App\Support\SiteUrl::media(\App\Models\Media::variant($listing->coverImage(), 'medium_large')) }}" alt="" width="600" height="400" loading="lazy">
        @endif
        @if ($photoCount > 1)
            <span class="mh-unit-tile__count">{{ __(':count foto\'s', ['count' => $photoCount]) }}</span>
        @endif
    </a>
    <div class="mh-unit-tile__body">
        <{{ $headingTag ?? 'h2' }} class="mh-unit-tile__title"><a href="{{ $listing->url() }}">{{ $listing->title }}</a></{{ $headingTag ?? 'h2' }}>
        @if ($listing->summary(40) !== '')
            <p class="mh-unit-tile__text">{{ $listing->summary(40) }}</p>
        @endif
        <div class="mh-unit-tile__footer">
            <dl class="mh-unit-tile__prices">
                <div class="mh-unit-tile__price">
                    <dt>{{ __('Aanschafprijs') }}</dt>
                    <dd>{{ $listing->formattedPrice() }}</dd>
                </div>
                @if (filled($listing->location))
                    <div class="mh-unit-tile__price">
                        <dt>{{ __('Locatie') }}</dt>
                        <dd>{{ $listing->location }}</dd>
                    </div>
                @endif
            </dl>
            <a class="mh-unit-tile__button" href="{{ $listing->url() }}">{{ __('Unit bekijken') }} <span aria-hidden="true">→</span></a>
        </div>
    </div>
</article>
