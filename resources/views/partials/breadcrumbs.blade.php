{{-- Kruimelpad boven een pagina (Home › Huren › Kantoorunits huren), uit $seo->breadcrumbs; dezelfde trail staat als BreadcrumbList-schema in de <head>. --}}
@php
    /** @var list<array{name: string, url: string}> $crumbs */
    $crumbs ??= $seo->breadcrumbs ?? [];
@endphp
@if (count($crumbs) > 1)
    <nav @class(['mhu-breadcrumb', $class ?? null]) aria-label="Breadcrumb">
        @foreach ($crumbs as $crumb)
            @if ($loop->last)
                <span aria-current="page">{{ $crumb['name'] }}</span>
            @else
                <a href="{{ $crumb['url'] }}">{{ $crumb['name'] }}</a>
                <span class="mhu-breadcrumb__sep" aria-hidden="true">›</span>
            @endif
        @endforeach
    </nav>
@endif
