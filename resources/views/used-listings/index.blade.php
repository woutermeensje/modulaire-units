{{-- Gebruikte units die bezoekers zelf aanbieden (/gebruikt/): kop met "Units aanbieden", de advertenties en de paginatekst. --}}
@extends('layouts.site')

@php
    /** @var \App\Models\Page $page */
    /** @var \Illuminate\Support\Collection<int, \App\Models\UsedListing> $listings */
@endphp

@section('body_class', 'page page-id-'.$page->id.' page-'.$page->source('slug').' mh-used-page')

@section('custom_css'){!! $page->custom_css !!}@endsection

@section('content')
<main id="content" class="mh-offer mh-used" aria-labelledby="mh-used-title">
    <header class="mh-used__header">
        <div>
            <h1 id="mh-used-title" class="text-title">{{ $page->title }}</h1>
            <p class="text-lead">{{ $page->hero['subtitle'] ?? __('Gebruikte modulaire units, aangeboden door bedrijven en organisaties. Bekijk het aanbod of bied zelf gratis units aan.') }}</p>
        </div>
        <a class="mh-offer-btn mh-offer-btn--primary mh-used__cta" href="{{ \App\Support\SiteUrl::route('used-listings.create') }}">{{ __('Units aanbieden') }}</a>
    </header>

    @if ($listings->isEmpty())
        <p class="mh-used__empty">{{ __('Er worden op dit moment geen gebruikte units aangeboden. Heb je zelf een unit over?') }} <a href="{{ \App\Support\SiteUrl::route('used-listings.create') }}">{{ __('Bied hem gratis aan.') }}</a></p>
    @else
        <div class="mh-unit-types__list mh-used__list">
            @foreach ($listings as $listing)
                @include('used-listings.partials.tile', ['listing' => $listing])
            @endforeach
        </div>
    @endif

    @if ($content !== '')
        <div class="mh-used__content text-content">{!! $content !!}</div>
    @endif
</main>
@endsection
