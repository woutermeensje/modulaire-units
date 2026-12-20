{{-- Kaart van een samengestelde unit met de draaibare 3D-weergave, op /modulaire-units/ en in de zoekresultaten. --}}
@php($image = $unit->photo3d())
@php($viewer = $unit->viewer())
<article class="mh-unit-tile">
    @if ($viewer)
        @include('partials.unit-3d-view', ['unit' => $unit, 'viewer' => $viewer, 'poster' => $image])
    @else
        <a class="mh-unit-tile__image" href="{{ $unit->url() }}" tabindex="-1" aria-hidden="true">
            @if ($image)
                <img src="{{ \App\Support\SiteUrl::media(\App\Models\Media::variant($image, 'medium')) }}" alt="" width="600" height="400" loading="lazy">
            @endif
        </a>
    @endif
    <div class="mh-unit-tile__body">
        <{{ $headingTag ?? 'h3' }} class="mh-unit-tile__title"><a href="{{ $unit->url() }}">{{ $unit->title }}</a></{{ $headingTag ?? 'h3' }}>
        @if ($unit->summary(25) !== '')
            <p class="mh-unit-tile__text">{{ $unit->summary(25) }}</p>
        @endif
        <div class="mh-unit-tile__footer">
            @if ($unit->rentPrice() || $unit->buyPrice())
                <dl class="mh-unit-tile__prices">
                    @if ($unit->rentPrice())
                        <div class="mh-unit-tile__price">
                            <dt>{{ __('Huurprijs') }}</dt>
                            @if (filled($unit->price_rent_week))
                                <dd>{{ \App\Models\Unit::euro($unit->price_rent_week) }} <small>{{ __('per week') }}</small></dd>
                            @else
                                <dd>{{ $unit->rentPrice() }}</dd>
                            @endif
                        </div>
                    @endif
                    @if ($unit->buyPrice())
                        <div class="mh-unit-tile__price">
                            <dt>{{ __('Aanschafprijs') }}@if ($unit->hasBuyPrice()) ({{ __('vanaf') }})@endif</dt>
                            <dd>{{ $unit->buyPrice() }}@if ($unit->hasBuyPrice()) <small>{{ __('incl. btw') }}</small>@endif</dd>
                        </div>
                    @endif
                </dl>
            @endif
            <a class="mh-unit-tile__button" href="{{ $unit->url() }}">{{ __('Unit bekijken') }} <span aria-hidden="true">→</span></a>
        </div>
    </div>
</article>
