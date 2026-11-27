<x-mail::message>
# {{ $quote->title }}

Beste {{ $quote->client->firstName() }},

@if ($resent)
In de bijlage vind je de bijgewerkte offerte {{ $quote->number() }}. Deze vervangt de versie die je eerder van ons kreeg.
@else
In de bijlage vind je de offerte {{ $quote->number() }}.
@endif

Heb je vragen? Beantwoord deze mail of bel ons op {{ \App\Models\Setting::get('phone') }}.

{{ $siteName }}

<x-slot:signature>
{{ $siteName }} · {{ \App\Models\Setting::get('phone') }} · {{ \App\Models\Setting::get('email') }}
</x-slot:signature>
</x-mail::message>
