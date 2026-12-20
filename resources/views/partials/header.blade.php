@php
    $mainMenu = \App\Models\MenuItem::tree('main');
    $currentPath = request()->path();
    $quoteCount = app(\App\Services\QuoteCart::class)->count();
    // Once something is in the quote, the main call to action leads there instead of to the information form.
    [$ctaUrl, $ctaLabel] = $quoteCount > 0
        ? [\App\Support\SiteUrl::route('quote.show'), __('Mijn offerte')]
        : [url('offerte-aanvragen').'/', __('Informatie aanvragen')];
    $searchTypes = \App\Http\Controllers\SearchController::types();
    $searchType = \App\Http\Controllers\SearchController::typeFrom(request());
@endphp
<div class="mh-topbar">
    <div class="mh-topbar__inner">
        <form class="mh-shopsearch" method="get" action="{{ \App\Support\SiteUrl::route('search') }}" role="search">
            <input type="hidden" name="type" value="{{ $searchType }}" data-shopsearch-value>
            <div class="mh-shopsearch__filter">
                <button type="button" class="mh-shopsearch__filter-toggle" aria-haspopup="listbox" aria-expanded="false" aria-label="{{ __('Filter: nieuw of gebruikt') }}" data-shopsearch-toggle>
                    <span data-shopsearch-label>{{ $searchTypes[$searchType] }}</span>
                    <svg class="mh-shopsearch__chev" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <ul class="mh-shopsearch__options" role="listbox" aria-label="{{ __('Nieuw of gebruikt') }}" hidden data-shopsearch-options>
                    @foreach ($searchTypes as $value => $label)
                        <li role="option" tabindex="-1" data-value="{{ $value }}" aria-selected="{{ $value === $searchType ? 'true' : 'false' }}">{{ $label }}</li>
                    @endforeach
                </ul>
            </div>
            <label class="screen-reader-text" for="mh-shopsearch-input">{{ __('Zoeken') }}</label>
            <input id="mh-shopsearch-input" class="mh-shopsearch__input" type="search" name="s" value="{{ request()->routeIs('search', 'en.search') ? request()->query('s') : '' }}" placeholder="{{ __('Zoek een modulaire unit, bijvoorbeeld kantoorunit of sanitairunit') }}" autocomplete="off">
            <button type="submit" class="mh-shopsearch__submit" aria-label="{{ __('Zoeken') }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </button>
        </form>
    </div>
</div>
<header id="mh-header" class="mh-header" role="banner">
    <div class="mh-header__inner">
        <div class="mh-header__brand">
            <a href="{{ \App\Support\SiteUrl::path('') }}" class="mh-header__logo-link" aria-label="{{ \App\Models\Setting::get('site_name') }}">
                <img src="{{ asset('images/logo.svg') }}" alt="{{ \App\Models\Setting::get('site_name') }}" class="mh-header__logo-image" width="800" height="200">
            </a>
        </div>

        <nav class="mh-header__nav" aria-label="{{ __('Primaire navigatie') }}">
            <ul id="menu-hoofdmenu" class="mh-nav__list">
                @foreach ($mainMenu as $item)
                    <li @class(['mh-nav__item', 'mh-nav__item--has-children' => $item->children->isNotEmpty()])>
                        <a @class(['mh-nav__link', 'is-active' => $item->isActive($currentPath)]) href="{{ $item->href() }}">{{ $item->label }}@if ($item->children->isNotEmpty())<span class="mh-nav__chev" aria-hidden="true"></span>@endif</a>
                        @if ($item->children->isNotEmpty())
                            <ul class="mh-nav__dropdown">
                                @foreach ($item->children as $child)
                                    <li class="mh-nav__item"><a @class(['mh-nav__link', 'is-active' => $child->isActive($currentPath)]) href="{{ $child->href() }}">{{ $child->label }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="mh-header__divider"></div>

        <div class="mh-header__cta">
            @auth
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="mh-header__login">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="mh-header__login">{{ __('Inloggen') }}</a>
            @endauth
            <a href="{{ $ctaUrl }}" class="mh-btn mh-btn--solid mh-btn--nav-contact" data-quote-cta>{{ $ctaLabel }}</a>
            @include('partials.language-switch', ['class' => 'mh-header__language'])
        </div>

        <a href="{{ \App\Support\SiteUrl::route('quote.show') }}" class="mh-header__quote-icon mh-header__quote-icon--always" aria-label="{{ __('Mijn offerte') }}">
            <svg class="mh-header__quote-icon-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 10h14" />
                <path d="M6 10l1.25 8.5A2 2 0 0 0 9.23 20h5.54a2 2 0 0 0 1.98-1.5L18 10" />
                <path d="M9 10V8a3 3 0 0 1 6 0v2" />
            </svg>
            @if ($quoteCount > 0)
                <span class="mh-header__quote-badge">{{ $quoteCount }}</span>
            @endif
        </a>

        <button class="mh-header__hamburger" aria-label="{{ __('Menu openen') }}" aria-expanded="false" aria-controls="mh-mobile-nav">
            <span class="mh-hamburger__bar"></span>
            <span class="mh-hamburger__bar"></span>
            <span class="mh-hamburger__bar"></span>
        </button>
    </div>
</header>

<div id="mh-mobile-nav" class="mh-mobile-nav" aria-hidden="true">
    <div class="mh-mobile-nav__panel">
        <button class="mh-mobile-nav__close" aria-label="{{ __('Menu sluiten') }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" width="22" height="22" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>

        <ul id="menu-hoofdmenu-1" class="mh-mobile-nav__list">
            @foreach ($mainMenu as $item)
                <li @class(['menu-item', 'menu-item-has-children' => $item->children->isNotEmpty(), 'current-menu-item' => $item->isActive($currentPath)])>
                    <a href="{{ $item->href() }}">{{ $item->label }}</a>
                    @if ($item->children->isNotEmpty())
                        <ul class="sub-menu">
                            @foreach ($item->children as $child)
                                <li @class(['menu-item', 'current-menu-item' => $child->isActive($currentPath)])><a href="{{ $child->href() }}">{{ $child->label }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mh-mobile-nav__divider"></div>
        <div class="mh-mobile-nav__ctas">
            @if ($quoteCount === 0)
                <a href="{{ \App\Support\SiteUrl::route('quote.show') }}" class="mh-btn mh-btn--outline mh-btn--has-badge mh-btn--nav-quote mh-mobile-nav__cta">
                    <span>{{ __('Mijn offerte') }}</span>
                </a>
            @endif
            @auth
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="mh-btn mh-btn--outline mh-mobile-nav__cta">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="mh-btn mh-btn--outline mh-mobile-nav__cta">{{ __('Inloggen') }}</a>
            @endauth
            <a href="{{ $ctaUrl }}" class="mh-btn mh-btn--solid mh-btn--nav-contact mh-mobile-nav__cta" data-quote-cta>{{ $ctaLabel }}</a>
            @include('partials.language-switch', ['class' => 'mh-btn mh-btn--outline mh-mobile-nav__cta mh-mobile-nav__language', 'showName' => true])
        </div>
    </div>
</div>
