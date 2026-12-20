@extends('layouts.site')

@section('body_class', 'search')

@section('content')
    <main class="mhu-single-page" id="content">
        <nav class="mhu-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}/">{{ __('Home') }}</a>
            <span class="mhu-breadcrumb__sep" aria-hidden="true">›</span>
            <span aria-current="page">{{ __('Zoeken') }}</span>
        </nav>
        <div class="mh-search">
            <h1 class="mh-search__title">{{ $query !== '' ? __('Zoekresultaten voor “:query”', ['query' => $query]) : __('Zoekresultaten') }}</h1>
            <form class="mh-search__form" method="get" action="{{ \App\Support\SiteUrl::route('search') }}">
                <label class="screen-reader-text" for="mh-search-page-input">{{ __('Zoeken') }}</label>
                <input type="hidden" name="type" value="{{ $type }}">
                <input id="mh-search-page-input" type="search" name="s" value="{{ $query }}" placeholder="{{ __('Zoek een unit') }}">
                <button type="submit" class="mh-btn mh-btn--accent">{{ __('Zoeken') }}</button>
            </form>

            @if ($query === '')
                <p>{{ __('Vul een zoekterm in om te zoeken.') }}</p>
            @else
                <h2 class="mh-blog__list-title">{{ $type === \App\Services\UnitSearch::CONDITION_USED ? __('Gebruikte units (:count)', ['count' => $units->count()]) : __('Nieuwe units (:count)', ['count' => $units->count()]) }}</h2>
                {{-- Na de tweede unit (of onderaan bij minder units) altijd een blok dat naar de contactpagina leidt. --}}
                @php($helpBlock = '<a class="mh-search-help" href="'.e(url('contact').'/').'"><span class="mh-search-help__text"><strong>'.e(__('Hulp bij jouw keuze?')).'</strong> '.e(__('Neem dan contact op met ons team.')).'</span><span class="mh-search-help__arrow" aria-hidden="true">→</span></a>')
                <div class="mh-unit-types__list mh-search__units">
                    @forelse ($units as $unit)
                        @include('partials.unit-tile', ['unit' => $unit])
                        @if ($loop->iteration === 2 || ($loop->last && $loop->count < 2))
                            {!! $helpBlock !!}
                        @endif
                    @empty
                        <p class="mh-search__empty">{{ __('Geen units gevonden.') }}</p>
                        {!! $helpBlock !!}
                    @endforelse
                </div>
            @endif
        </div>
    </main>
@endsection
