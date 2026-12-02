{{-- Overzichtspagina van de modulaire units (/modulaire-units/): de pagina-inhoud en de gepubliceerde units die in het account zijn samengesteld. --}}
@extends('layouts.site')

@php
    /** @var \App\Models\Page $page */
    /** @var array{content: string, units: \Illuminate\Database\Eloquent\Collection<int, \App\Models\Unit>} $overview */
    $requestUrl = url('offerte-aanvragen').'/';
    $phone = \App\Models\Setting::get('phone');
    $email = \App\Models\Setting::get('email');
    $contactLinks = implode(' of', array_filter([
        $email ? ' via <a href="mailto:'.e($email).'">'.e($email).'</a>' : null,
        $phone ? ' bel ons op <a href="tel:'.e(preg_replace('/[^0-9+]/', '', $phone)).'">'.e($phone).'</a>' : null,
    ]));
    $sidebarOptions = [
        ['url' => url('huren').'/', 'meta' => __('Huren'), 'title' => __('Modulaire units huren'), 'text' => __('Liever flexibel en zonder investering? Bekijk de mogelijkheden om te huren.')],
        ['url' => url('kopen').'/', 'meta' => __('Kopen'), 'title' => __('Modulaire units kopen'), 'text' => __('Liever zelf eigenaar? Bekijk de mogelijkheden om te kopen.')],
        ['url' => url('transport-plaatsing').'/', 'meta' => __('Service'), 'title' => __('Transport & plaatsing'), 'text' => __('Wij leveren de units en plaatsen ze direct op jouw locatie.')],
        ['url' => $requestUrl, 'meta' => __('Gratis'), 'title' => __('Advies op maat'), 'text' => __('Een adviseur denkt met je mee en stuurt een vrijblijvende offerte.'), 'highlight' => true],
    ];
@endphp

@section('body_class', 'page page-id-'.$page->id.' page-'.$page->source('slug').' mh-unit-types-page')

@section('custom_css'){!! $page->custom_css !!}@endsection

@section('content')
<main id="content" class="mh-offer mh-unit-types" aria-labelledby="mh-unit-types-title">
    <h1 id="mh-unit-types-title" class="screen-reader-text">{{ $page->title }}</h1>

    @if ($overview['content'] !== '')
        <div class="mh-unit-types__content text-content">{!! $overview['content'] !!}</div>
    @endif

    @if ($overview['units']->isNotEmpty())
        <section id="units" class="mh-unit-types__units" aria-labelledby="mh-unit-types-units-title">
            <h2 id="mh-unit-types-units-title" class="mh-unit-types__units-title">{{ __('Onze units') }}</h2>
            <nav class="mhu-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ \App\Support\SiteUrl::path('') }}">{{ __('Home') }}</a>
                <span class="mhu-breadcrumb__sep" aria-hidden="true">›</span>
                <span aria-current="page">{{ $page->title }}</span>
            </nav>
            <div class="mh-unit-types__list">
                @foreach ($overview['units'] as $unit)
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
                            <h3 class="mh-unit-tile__title"><a href="{{ $unit->url() }}">{{ $unit->title }}</a></h3>
                            @if ($unit->summary(150) !== '')
                                <p class="mh-unit-tile__text">{{ $unit->summary(150) }}</p>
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
                @endforeach
            </div>
        </section>
    @endif

    {{-- Tekstblok met zijbalk onderaan, zelfde opbouw als de huur- en kooppagina's (pages/offer.blade.php). De tekst is alleen in het Nederlands, dus het blok staat niet op de Engelse site. --}}
    @if (app()->getLocale() === \App\Support\Locale::SOURCE)
    <div class="mh-offer-overlap">
        <article class="mh-offer-intro">
            <h2 class="mh-offer-intro__heading">Modulaire Units</h2>

            <div class="mh-offer-intro__body text-content">
                <p>Wat leuk dat je een kijkje neemt op onze website naar de modulaire units van ModulaireHuisvesting.nl. Op dit overzicht vind je een aantal voorbeelden van standaard modulaire units die wij veel leveren voor de verkoop en verhuur.</p>

                <p>Het is ook mogelijk om verschillende soorten units te combineren, om bijvoorbeeld kantines, kleedkamers, noodgebouwen of andere voorzieningen voor tijdelijke huisvesting te bouwen. We hebben hiervoor een speciale <a href="{{ url('unit-samensteller') }}/">modulaire unit configurator</a> gebouwd waarmee jij je eigen units kunt samenstellen. Zo kun je units samenstellen door ze te stapelen, aan elkaar te schakelen of door specifieke eisen toe te voegen, zoals airco's, verwarmingen, ramen, deuren, trappen, opstapjes en natuurlijk de kleur van de unit zelf.</p>

                <p>Heb je een vraag over een specifiek type unit? Of wil je gewoon even met ons overleggen wat de mogelijkheden zijn voor jouw situatie? Neem dan contact op met het team van ModulaireHuisvesting.nl{!! $contactLinks !!}.</p>

                <h2>Hoe gaat het? Onze werkwijze</h2>

                <p>Het is dus mogelijk om je eigen unit samen te stellen en uit te zoeken. Wanneer jij een unit hebt samengesteld, krijg je van ons een offerte met alle informatie over de unit zelf: de specificaties, de prijzen, de voorwaarden, de levertermijn, de transportkosten en de kosten voor montage. Of je huurt of koopt, maakt natuurlijk ook verschil: afhankelijk daarvan kunnen de specificaties afwijken.</p>
            </div>
        </article>

        @include('partials.offer-sidebar', [
            'options' => $sidebarOptions,
            'button' => ['url' => $requestUrl, 'label' => __('Informatie aanvragen')],
        ])
    </div>
    @endif
</main>
@endsection
