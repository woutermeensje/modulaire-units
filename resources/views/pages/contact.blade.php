{{-- Contactpagina (template "contact"): links de contactgegevens uit de instellingen, rechts het informatieformulier. --}}
@extends('layouts.site')

@php
    /** @var \App\Models\Page $page */
    $phone = \App\Models\Setting::get('phone');
    $email = \App\Models\Setting::get('email');
    $address = \App\Models\Setting::get('address');
@endphp

@section('body_class', 'page page-id-'.$page->id.' page-'.$page->source('slug').' mh-contact-page')

@section('content')
<main id="content" class="mh-contact" aria-labelledby="mh-contact-title">
    <section class="mh-contact__details">
        <h1 id="mh-contact-title">{{ $page->title }}</h1>
        <p class="mh-contact__lead">{{ __('Bel, mail of stuur je vraag via het formulier.') }}</p>

        <dl class="mh-contact__list">
            @if ($phone)
                <div class="mh-contact__item">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <dt>{{ __('Telefoon') }}</dt>
                    <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></dd>
                </div>
            @endif
            @if ($email)
                <div class="mh-contact__item">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                    <dt>{{ __('E-mail') }}</dt>
                    <dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd>
                </div>
            @endif
            @if ($address)
                <div class="mh-contact__item">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <dt>{{ __('Adres') }}</dt>
                    <dd>
                        {{ $address }}<br>
                        <a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($address) }}" target="_blank" rel="noopener">{{ __('Route plannen') }}</a>
                    </dd>
                </div>
            @endif
        </dl>

        <div class="mh-contact__quote">
            <strong>{{ __('Liever meteen een offerte?') }}</strong>
            <span>{{ __('Geef aan welke units je zoekt, dan krijg je een voorstel met prijzen.') }}</span>
            <a class="mh-btn mh-btn--outline" href="{{ url('offerte-aanvragen') }}/">{{ __('Offerte aanvragen') }}</a>
        </div>
    </section>

    <section class="mh-contact__form" aria-labelledby="mh-contact-form-title">
        <h2 id="mh-contact-form-title">{{ __('Stel je vraag') }}</h2>
        @include('shortcodes.information-form', ['attributes' => ['title' => 'none']])
    </section>
</main>
@endsection
