{{-- Optiepagina's (template "option"), bijv. /inrichting/: de hero van de pagina, daaronder dezelfde tekst met zijbalk als de huur- en kooppagina's. --}}
@extends('layouts.site')

@php
    /** @var \App\Models\Page $page */
    /** @var array{heading: string, body: string, blocks: list<string>} $article */
    $requestUrl = url('offerte-aanvragen').'/';
    $phone = \App\Models\Setting::get('phone');
    $email = \App\Models\Setting::get('email');
    $requestLink = '<a href="'.e($requestUrl).'">'.e(__('Vraag vrijblijvend informatie aan')).'</a>';
    $phoneLink = $phone ? '<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $phone)).'">'.e($phone).'</a>' : '';
    $emailLink = $email ? '<a href="mailto:'.e($email).'">'.e($email).'</a>' : '';
    $followUp = match (true) {
        $phone && $email => __(':request, bel ons op :phone of stuur een e-mail naar :email.', ['request' => $requestLink, 'phone' => $phoneLink, 'email' => $emailLink]),
        (bool) $phone => __(':request of bel ons op :phone.', ['request' => $requestLink, 'phone' => $phoneLink]),
        (bool) $email => __(':request of stuur een e-mail naar :email.', ['request' => $requestLink, 'email' => $emailLink]),
        default => $requestLink.'.',
    };
    $options = [
        ['url' => url('huren').'/', 'meta' => __('Huren'), 'title' => __('Modulaire units huren'), 'text' => __('Liever flexibel en zonder investering? Bekijk de mogelijkheden om te huren.')],
        ['url' => url('kopen').'/', 'meta' => __('Kopen'), 'title' => __('Modulaire units kopen'), 'text' => __('Liever zelf eigenaar? Bekijk de mogelijkheden om te kopen.')],
        ['url' => url('transport-plaatsing').'/', 'meta' => __('Service'), 'title' => __('Transport & plaatsing'), 'text' => __('Wij leveren de units en plaatsen ze direct op jouw locatie.')],
        ['url' => $requestUrl, 'meta' => __('Gratis'), 'title' => __('Advies op maat'), 'text' => __('Een adviseur denkt met je mee en stuurt een vrijblijvende offerte.'), 'highlight' => true],
    ];
@endphp

@section('body_class', 'page page-id-'.$page->id.' page-'.$page->source('slug').' mh-option-page')

@section('custom_css'){!! $page->custom_css !!}@endsection

@section('content')
    @if (! empty($page->hero))
        @include('partials.hero', ['hero' => $page->hero, 'titleIsHeading' => false])
    @endif

    <main id="content" class="mh-offer mh-option" aria-labelledby="mh-option-title">
        <div class="mh-offer-overlap">
            <article class="mh-offer-intro">
                <p class="mh-offer-intro__platform">{{ \App\Models\Setting::get('footer_about') }}</p>

                <h1 id="mh-option-title" class="mh-offer-intro__heading">{{ $article['heading'] }}</h1>

                <div class="mh-offer-intro__body text-content">
                    {!! $article['body'] !!}
                </div>

                <h2 class="mh-offer-intro__heading mh-offer-intro__heading--sub">{{ __('Hoe nu verder?') }}</h2>
                <p class="mh-offer-intro__platform mh-offer-intro__platform--bottom">
                    {{ __('Heb je vragen over de mogelijkheden, de levertijd of de kosten?') }} {!! $followUp !!}
                </p>
            </article>

            @include('partials.offer-sidebar', [
                'options' => $options,
                'button' => ['url' => $requestUrl, 'label' => __('Informatie aanvragen')],
            ])
        </div>

        @foreach ($article['blocks'] as $block)
            <section class="mh-offer-block">{!! $block !!}</section>
        @endforeach
    </main>
@endsection
