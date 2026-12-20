@php
    /**
     * The hero of the home page: title and text on top, below a block for kopen and one for huren, each with its own photo.
     *
     * @var array{title?: string, subtitle?: string} $hero
     * @var list<array{image: ?string, title: string, text: string, button_text: string, button_url: string, link_text: string, link_url: string}> $choices
     */
@endphp
<section class="mh-home-intro">
    <div class="mh-home-intro__inner">
        <div class="mh-home-intro__header">
            @if (! empty($hero['title']))
                <h1 class="mh-home-intro__title">{!! $hero['title'] !!}</h1>
            @endif
            @if (! empty($hero['subtitle']))
                <p class="mh-home-intro__subtitle">{{ $hero['subtitle'] }}</p>
            @endif
        </div>

        <div class="mh-home-intro__choices">
            @foreach ($choices as $choice)
                <div class="mh-home-intro__choice" @if ($choice['image']) style="background-image: url('{{ $choice['image'] }}');" @endif>
                    <div class="mh-home-intro__choice-body">
                        <h2 class="mh-home-intro__choice-title">{{ $choice['title'] }}</h2>
                        <p class="mh-home-intro__choice-text">{{ $choice['text'] }}</p>
                        <div class="mh-home-intro__choice-actions">
                            <a href="{{ $choice['button_url'] }}" class="mh-home-intro__button">{{ $choice['button_text'] }}</a>
                            <a href="{{ $choice['link_url'] }}" class="mh-home-intro__link">{{ $choice['link_text'] }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
