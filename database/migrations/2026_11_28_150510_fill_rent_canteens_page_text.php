<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * The /huren/kantines/ page had no visible text: only an old Elementor banner and an old [units_catalog] tag, which
 * the offer layout both leaves out. It gets its own text, which opens with its own introduction (see
 * OfferLanding::OWN_INTRO_PATHS); the heading in the content is only a fallback and is not shown. The content only
 * changes while it still has no visible text, so a text written in the CMS stays.
 */
return new class extends Migration
{
    private const PATH = 'huren/kantines';

    private const CONTENT = <<<'HTML'
        <h2>Kantines huren</h2>
        <p>Wat leuk dat je even een kijkje neemt op Modulaire Huisvesting voor het mogelijk huren (of kopen) van kantine units. Of modulaire units met als doel het gebruik van een bedrijfskantine.</p>
        <h2>Wat zijn de mogelijkheden?</h2>
        <p>Er komen eigenlijk dagelijks bedrijven bij ons terecht die een tijdelijke (of lange termijn) oplossing zoeken voor hun kantine. Bijvoorbeeld in een warehouse waar te weinig ruimte is, een bouwterrein of gewoon tijdelijk naast de onderneming om extra huisvesting te creëren voor het personeel. In bijna alle gevallen kunnen wij opdrachtgevers voorzien van tijdelijke units.</p>
        <h2>Korte en lange termijn</h2>
        <p>In principe kunnen wij modulaire kantines leveren voor de lange en korte termijn. Bij korte termijn spreken we van een paar weken. Bij lange termijn hebben we het al snel over een half jaar of langer. Waarbij dit kan oplopen tot meerdere jaren. Waarbij opdrachtgevers vaak met een optie tot koop werken.</p>
        <h2>Wat kost het huren van een kantine unit?</h2>
        <p>De standaard unit met de afmetingen van 6 bij 3 meter kan gehuurd worden vanaf €65,00 per week exclusief 21% btw. Daarbij kunnen de kosten oplopen. Zo leveren wij ook kantine units met meubilair. Of zijn er andere eisen die worden gesteld door opdrachtgevers. Bijvoorbeeld airco, keukenblok, extra ramen etc. Die factoren hebben een invloed op de wekelijkse huurprijs.</p>
        <h2>Transport &amp; Montage</h2>
        <p>Tarieven zijn altijd exclusief transport en montage. Je ontvangt de tarieven voor levering en montage in de offerte in jouw account.</p>
        HTML;

    public function up(): void
    {
        $page = Page::query()->where('path', self::PATH)->first();

        if ($page === null || $this->hasVisibleText((string) $page->content)) {
            return;
        }

        $page->content = self::CONTENT;
        $page->save();
    }

    public function down(): void
    {
        //
    }

    /**
     * True as soon as the content holds any text besides shortcode tags and whitespace.
     */
    private function hasVisibleText(string $content): bool
    {
        $text = (string) preg_replace('/\[[a-z_]+[^\]]*\]/i', '', $content);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{A0}]+/u', '', $text) !== '';
    }
};
