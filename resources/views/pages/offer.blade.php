{{-- Huur-, koop- en verkooppagina's (/huren/..., /kopen/..., /verkopen/): opbouw overgenomen van de /inhuren/-landingspagina's van OnlineMarketingjobs.nl. --}}
@extends('layouts.site')

@php
    /** @var \App\Models\Page $page */
    /** @var array{section: string, heading: string, body: string, blocks: list<string>, image: ?string, counterpart: ?\App\Models\Page, own_intro: bool} $landing */
    /** @var array{configuration: array<string, mixed>} $composer */
    $isSale = $landing['section'] === \App\Services\Content\OfferLanding::SALE_SECTION;
    // Verkopers bieden hun units aan vanuit hun account; vragen gaan via de contactpagina in plaats van het offerteformulier.
    $requestUrl = $isSale ? url('contact').'/' : url('offerte-aanvragen').'/';
    $offerUnitsUrl = route('used-listings.create');
    $usedUrl = url(\App\Http\Controllers\UsedListingController::PAGE_PATH).'/';
    $phone = \App\Models\Setting::get('phone');
    $email = \App\Models\Setting::get('email');
    $isRental = $landing['section'] === 'huren';
    $heroTitle = $page->source('path') === $landing['section']
        ? match ($landing['section']) {
            'huren' => __('Modulaire Units Huren'),
            'kopen' => __('Modulaire Units Kopen'),
            'verkopen' => __('Modulaire Units Verkopen'),
            default => $page->title,
        }
        : $page->title;
    $requestLink = '<a href="'.e($requestUrl).'">'.e($isSale ? __('Neem contact met ons op') : __('Vraag vrijblijvend informatie aan')).'</a>';
    $phoneLink = $phone ? '<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $phone)).'">'.e($phone).'</a>' : '';
    $emailLink = $email ? '<a href="mailto:'.e($email).'">'.e($email).'</a>' : '';
    $followUp = match (true) {
        $phone && $email => __(':request, bel ons op :phone of stuur een e-mail naar :email.', ['request' => $requestLink, 'phone' => $phoneLink, 'email' => $emailLink]),
        (bool) $phone => __(':request of bel ons op :phone.', ['request' => $requestLink, 'phone' => $phoneLink]),
        (bool) $email => __(':request of stuur een e-mail naar :email.', ['request' => $requestLink, 'email' => $emailLink]),
        default => $requestLink.'.',
    };
    $transportOption = [
        'url' => url('transport-plaatsing').'/',
        'meta' => __('Service'),
        'title' => __('Transport & plaatsing'),
        'text' => match (true) {
            $isSale => __('Ervaring met transport en demontage van modulaire units.'),
            $isRental => __('Wij leveren, plaatsen en halen de units weer op na afloop van de huurperiode.'),
            default => __('Wij leveren de units en plaatsen ze direct op jouw locatie.'),
        },
    ];
    $sidebarOptions = $isSale
        ? [
            ['url' => $offerUnitsUrl, 'meta' => __('Gratis'), 'title' => __('Units aanbieden'), 'text' => __('Plaats je units gratis vanuit je account. Na een korte controle verschijnt je advertentie op de pagina Gebruikt.'), 'highlight' => true],
            ['url' => $usedUrl, 'meta' => __('Aanbod'), 'title' => __('Gebruikt aanbod'), 'text' => __('Bekijk welke gebruikte units nu worden aangeboden.')],
            $transportOption,
        ]
        : array_values(array_filter([
            $landing['counterpart'] ? [
                'url' => $landing['counterpart']->url(),
                'meta' => $isRental ? __('Kopen') : __('Huren'),
                'title' => $landing['counterpart']->title,
                'text' => $isRental ? __('Liever zelf eigenaar? Bekijk de mogelijkheden om te kopen.') : __('Liever flexibel en zonder investering? Bekijk de mogelijkheden om te huren.'),
            ] : null,
            $transportOption,
            ['url' => url('inrichting').'/', 'meta' => __('Maatwerk'), 'title' => __('Inrichting'), 'text' => __('Units volledig ingericht en afgestemd op jouw project of organisatie.')],
            ['url' => $requestUrl, 'meta' => __('Gratis'), 'title' => __('Advies op maat'), 'text' => __('Een adviseur denkt met je mee en stuurt een vrijblijvende offerte.'), 'highlight' => true],
        ]));
@endphp

@section('body_class', 'page page-id-'.$page->id.' page-'.$page->source('slug').' mh-offer-page')

@section('custom_css'){!! $page->custom_css !!}@endsection

@section('content')
<main id="content" class="mh-offer" aria-labelledby="mh-offer-title">
    <header class="mh-offer-hero" @if ($landing['image']) style="--mh-offer-hero-image: url('{{ url($landing['image']) }}');" @endif>
        <div class="mh-offer-hero__panel">
            <div class="mh-offer-hero__content">
                @include('partials.breadcrumbs', ['class' => 'mhu-breadcrumb--hero'])
                <h1 id="mh-offer-title">{{ $heroTitle }}</h1>
                <p class="mh-offer-hero__lead">{{ $page->hero['subtitle'] ?? __('Bekijk de mogelijkheden en vraag vrijblijvend informatie aan bij :site.', ['site' => \App\Models\Setting::get('site_name')]) }}</p>
                <div class="mh-offer-hero__actions">
                    @if ($isSale)
                        <a class="mh-offer-btn mh-offer-btn--primary" href="{{ $offerUnitsUrl }}">{{ __('Units aanbieden') }}</a>
                        <a class="mh-offer-btn mh-offer-btn--dark" href="{{ $usedUrl }}">{{ __('Gebruikt aanbod') }}</a>
                    @else
                        {{-- Via een account kunnen klanten straks zelf units uitzoeken. --}}
                        <a class="mh-offer-btn mh-offer-btn--primary" href="{{ route('register') }}">{{ __('Account aanmaken') }}</a>
                        <a class="mh-offer-btn mh-offer-btn--dark" href="#unit-samensteller">{{ __('Units samenstellen') }}</a>
                    @endif
                </div>
            </div>
        </div>
        <div class="mh-offer-hero__image" aria-hidden="true"></div>
    </header>

    <div class="mh-offer-overlap">
        <article class="mh-offer-intro">
            {{-- Vaste introductie, bovenaan elke huur- en koopagina, behalve op pagina's met een eigen intro (OfferLanding::OWN_INTRO_PATHS). --}}
            @unless ($landing['own_intro'])
                <p class="mh-offer-intro__platform">{{ \App\Models\Setting::get('footer_about') }}</p>

                <h2 class="mh-offer-intro__heading">{{ $landing['heading'] }}</h2>
            @endunless

            <div class="mh-offer-intro__body text-content">
                {!! $landing['body'] !!}
            </div>

            {{-- /huren/ en /kopen/ linken naar hun subpagina's (de piramide uit de SEO-regels). --}}
            @if ($landing['subpages']->isNotEmpty())
                <h2 class="mh-offer-intro__heading mh-offer-intro__heading--sub">{{ $isRental ? __('Modulaire units huren per type') : __('Modulaire units kopen per type') }}</h2>
                <ul class="mh-offer-links">
                    @foreach ($landing['subpages'] as $subpage)
                        <li><a href="{{ $subpage->url() }}">{{ $subpage->title }}</a></li>
                    @endforeach
                </ul>
            @endif

            {{-- Voorbeeldunits met prijs die bij deze pagina passen (App\Services\Content\ExampleUnits). --}}
            @if ($landing['units']->isNotEmpty())
                <h2 class="mh-offer-intro__heading mh-offer-intro__heading--sub">{{ __('Voorbeeldunits met prijs') }}</h2>
                <ul class="mh-offer-units">
                    @foreach ($landing['units'] as $unit)
                        <li class="mh-offer-unit">
                            <a class="mh-offer-unit__title" href="{{ $unit->url() }}">{{ $unit->title }}</a>
                            <p class="mh-offer-unit__text">{{ $unit->summary(25) }}</p>
                            <p class="mh-offer-unit__price">
                                @if ($unit->rentPrice())
                                    {{ __('Huren') }}: {{ $unit->rentPrice() }} <span aria-hidden="true">·</span>
                                @endif
                                {{ __('Kopen') }}: {{ $unit->buyPrice() }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- Vaste afsluiting, onderaan elke huur-, koop- en verkooppagina. --}}
            <h2 class="mh-offer-intro__heading mh-offer-intro__heading--sub">{{ __('Hoe nu verder?') }}</h2>
            <p class="mh-offer-intro__platform mh-offer-intro__platform--bottom">
                {{ match (true) {
                    $isSale => __('Heb je vragen over de verkoop van je units?'),
                    $isRental => __('Heb je vragen over de mogelijkheden, de huurperiode of de kosten?'),
                    default => __('Heb je vragen over de mogelijkheden, de levertijd of de kosten?'),
                } }} {!! $followUp !!}
            </p>
        </article>

        @include('partials.offer-sidebar', [
            'options' => $sidebarOptions,
            'button' => $isSale
                ? ['url' => $offerUnitsUrl, 'label' => __('Units aanbieden')]
                : ['url' => $requestUrl, 'label' => __('Informatie aanvragen')],
        ])
    </div>

    @foreach ($landing['blocks'] as $block)
        <section class="mh-offer-block">{!! $block !!}</section>
    @endforeach

    {{-- De unit-samensteller is voor huurders en kopers, niet voor wie units verkoopt. --}}
    @unless ($isSale)
        @include('partials.unit-composer-section', ['composer' => $composer])
    @endunless
</main>
@endsection
