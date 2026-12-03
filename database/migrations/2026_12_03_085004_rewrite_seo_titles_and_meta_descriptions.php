<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;

/**
 * SEO audit (December 2026): rewrites page titles and meta descriptions that broke the SEO rules: more than one
 * separator or no site name in the title, a title over 60 characters, and descriptions that are too short, use "u",
 * contain typos, exclamation marks or vague phrases such as "Bekijk hier de mogelijkheden". Every new text only
 * describes what is on the page. A value is only replaced while it is still empty or still holds the old text, so
 * changes made in the CMS in the meantime stay.
 */
return new class extends Migration
{
    /**
     * Model => the column that identifies a record.
     *
     * @var array<string, array{class: class-string<Model>, key: string}>
     */
    private const MODELS = [
        'Page' => ['class' => Page::class, 'key' => 'path'],
        'Post' => ['class' => Post::class, 'key' => 'slug'],
        'Unit' => ['class' => Unit::class, 'key' => 'slug'],
    ];

    /**
     * [model, path or slug, column, old value, new value].
     *
     * @var list<array{string, string, string, ?string, string}>
     */
    private const CHANGES = [
        ['Page', '', 'meta_title', 'Modulaire Units | Koop & Huur | ModulaireHuisvesting.nl', 'Modulaire units huren en kopen - ModulaireHuisvesting.nl'],
        ['Page', '', 'meta_description', 'Bekijk hier de mogelijkheden voor organisaties, instellingen en overheden die op zoek zijn naar modulaire en tijdelijke huisvesting.', 'Modulaire units huren of kopen voor je bedrijf of organisatie. Stel je unit zelf samen in 3D, zet hem in je offerte en vraag die vrijblijvend aan.'],
        ['Page', 'huren', 'meta_title', 'Huren - ModulaireHuisvesting.nl', 'Modulaire units huren - ModulaireHuisvesting.nl'],
        ['Page', 'huren', 'meta_description', 'Bekijk de mogelijkheden tot het huren van modulaire units, containers en tijdelijke huisvesting via ModulaireHuisvesting.nl.', 'Modulaire units huren voor een paar weken tot meerdere jaren, ook met optie tot koop. Een unit van 3 x 6 meter huur je vanaf €65 per week excl. btw.'],
        ['Page', 'kopen', 'meta_title', 'Modulaire Units Kopen? | ModulaireHuisvesting.nl', 'Modulaire units kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen', 'meta_description', 'Modulaire units kopen als tijdelijke of lange termijn oplossing voor jouw huisvesting? Bekijk hier de verschillende opties.', 'Modulaire units kopen voor zakelijk gebruik, met opties als airco, extra ramen, trappen of dikkere isolatie. Stel je unit samen en vraag een offerte aan.'],
        ['Page', 'verkopen', 'meta_title', 'Jouw Modulaire Unit Verkopen | ModulaireHuisvesting.nl', 'Modulaire units verkopen - ModulaireHuisvesting.nl'],
        ['Page', 'verkopen', 'meta_description', 'Heb je een modulaire unit die je zou willen verkopen? Bekijk dan de mogelijkheden om deze aan ModulaireHuisvesting.nl te verkopen.', 'Wil je gebruikte modulaire units verkopen? We kopen losse en geschakelde units in, ook na jaren gebruik, en regelen het transport en de demontage.'],
        ['Page', 'gebruikt', 'meta_title', 'Gebruikt - ModulaireHuisvesting.nl', 'Gebruikte modulaire units - ModulaireHuisvesting.nl'],
        ['Page', 'gebruikt', 'meta_description', 'Bekijk op deze pagina alle gebruikte en tweedehands modulaire units en kantoorunits voor zowel koop als huur.', 'Gebruikte modulaire units en kantoorunits, te koop of te huur. Bekijk het aanbod of bied je eigen units aan die je niet meer nodig hebt.'],
        ['Page', 'opties', 'meta_title', 'Opties - ModulaireHuisvesting.nl', 'Opties: huren, kopen of verkopen - ModulaireHuisvesting.nl'],
        ['Page', 'opties', 'meta_description', 'Bekijk hier alle opties en mogelijkheden vanuit het netwerk van ModulaireHuisvesting.nl.', 'Huur of koop een of meer modulaire units die je zelf samenstelt, of verkoop je gebruikte units aan ons. Kies de optie die bij jouw situatie past.'],
        ['Page', 'blog', 'meta_title', 'Blog - ModulaireHuisvesting.nl', 'Blog over modulaire huisvesting - ModulaireHuisvesting.nl'],
        ['Page', 'blog', 'meta_description', 'Hier delen wij kennis, tips en actuele inzichten over modulaire huisvesting, projectinrichting en tijdelijke oplossingen.', 'Artikelen over modulaire huisvesting: regels en wetgeving in 2026, tweedehands kantoorunits kopen en tijdelijke huisvesting tijdens een verbouwing.'],
        ['Page', 'faq', 'meta_title', 'FAQ - ModulaireHuisvesting.nl', 'Veelgestelde vragen - ModulaireHuisvesting.nl'],
        ['Page', 'faq', 'meta_description', 'Vindt hier een lijst met de meest gestelde vragen. Staat jouw vraag er niet tussen? Neem dan contact met ons op!', 'Antwoorden op veelgestelde vragen over modulaire huisvesting: wat het is, welke soorten units je bij ons kunt aanvragen en waarvoor je ze gebruikt.'],
        ['Page', 'ons-team', 'meta_title', 'Ons Team - ModulaireHuisvesting.nl', 'Ons team - ModulaireHuisvesting.nl'],
        ['Page', 'ons-team', 'meta_description', 'Bekijk het team van ModulaireHuisvesting.nl. Heb je vragen? Neem dan gewoon contact op met één van onze collega\'s.', 'Maak kennis met het team van ModulaireHuisvesting.nl: Wouter Meens, Cindy van der Starre en Mick Bijl, met hun telefoonnummer en e-mailadres.'],
        ['Page', 'over-ons', 'meta_title', 'Over Ons - ModulaireHuisvesting.nl', 'Over ons - ModulaireHuisvesting.nl'],
        ['Page', 'over-ons', 'meta_description', 'Lees hier het verhaal achter ModulaireHuisvesting.nl, de units die wij verkopen, de tijdelijke huisvesting oplossingen en modulaire bouw.', 'Wie ModulaireHuisvesting.nl is, welke modulaire units we leveren en hoe het werkt: van je eerste vraag en de offerte tot het ophalen van de units.'],
        ['Page', 'tijdelijke-opslag', 'meta_title', 'Tijdelijke Opslag - ModulaireHuisvesting.nl', 'Tijdelijke opslag en extra ruimte - ModulaireHuisvesting.nl'],
        ['Page', 'tijdelijke-opslag', 'meta_description', 'Bekijk hier de mogelijkheden tot het huren van containers en modulaire units voor tijdelijke opslag.', 'Tijdelijk extra ruimte of opslag nodig? Huur een container van 8, 10 of 20 ft of een modulaire unit, bijvoorbeeld bij een bouwproject of verbouwing.'],
        ['Page', 'transport-plaatsing', 'meta_title', 'Transport & Plaatsing - ModulaireHuisvesting.nl', 'Transport en plaatsing van units - ModulaireHuisvesting.nl'],
        ['Page', 'transport-plaatsing', 'meta_description', 'Bekijk hier de mogelijkheden tot transport en plaatsing van modulaire units, tijdelijke containers en woonunits.', 'Transport en plaatsing van modulaire units op jouw locatie. Vragen over de levering? Bel 085 239 20 40 of mail informatie@modulairehuisvesting.nl.'],
        ['Page', 'inrichting', 'meta_title', 'Inrichting - ModulaireHuisvesting.nl', 'Modulaire unit laten inrichten - ModulaireHuisvesting.nl'],
        ['Page', 'inrichting', 'meta_description', 'Bekijk hier de mogelijkheden tot inrichting van jouw kantoorunit, modulaire unit of tijdelijke opslag.', 'Laat je modulaire unit inrichten: kantoor- of schoolmeubilair, kleedbanken en sanitair, verlichting en de indeling van de ruimte via onze projectinrichter.'],
        ['Page', 'offerte-aanvragen', 'meta_description', 'Vraag vrijblijvend een offerte aan voor het kopen of huren van modulaire units en krijg snel persoonlijk advies van ModulaireHuisvesting.nl.', 'Vraag via het formulier een vrijblijvende offerte aan voor het huren of kopen van modulaire units. Beschrijf je vraag, dan nemen we contact met je op.'],
        ['Page', 'modulaire-units', 'meta_description', 'Bekijk alle modulaire units van ModulaireHuisvesting.nl: kantoorunits, woonunits, bouwunits en meer. Koop of huur, of stel je eigen unit samen.', 'Bekijk voorbeelden van modulaire units met prijsindicatie, zoals een basisunit van 3 x 6 meter of een portiersloge, te huur vanaf €60 per week.'],
        ['Page', 'huren/bouwunits', 'meta_description', 'Bouwunits voor tijdelijke huisvesting op bouwplaatsen, zoals kantoor-, schaft- en sanitaire units. Snel leverbaar bekijk de opties hier.', 'Bouwunits huren voor de bouwplaats of projectlocatie, als kantoor-, schaft- of sanitaire unit, voor korte of lange tijd. Stel je unit samen in 3D.'],
        ['Page', 'huren/containers', 'meta_description', 'Containers huren via ModulaireHuisvesting.nl. Bekijk op deze pagina de mogelijkheden en tarieven.', 'Een container huren voor opslag op de bouwplaats, bij een verhuizing of als extra ruimte in een bedrijfshal. Huur van een paar weken tot meer dan een jaar.'],
        ['Page', 'huren/festivals-units', 'meta_description', 'Units huren voor een festival of evenement? Bekijk op deze pagina de mogelijkheden.', 'Units huren voor een festival of evenement. Stel je unit samen in 3D en vraag vrijblijvend informatie aan over de huurperiode, plaatsing en kosten.'],
        ['Page', 'huren/kantines', 'meta_description', 'Een kantine unit huren via het netwerk van ModulaireHuisvesting.nl. Bekijk op deze pagina de mogelijkheden en voorwaarden tot (tijdelijke) huur.', 'Een kantine unit huren voor een paar weken tot meerdere jaren. Een unit van 6 x 3 meter huur je vanaf €65 per week excl. btw, ook met meubilair.'],
        ['Page', 'huren/kantoorunits', 'meta_description', 'Bekijk hier de mogelijkheden tot het huren van kantoorunits via ModulaireHuisvesting.nl.', 'Een kantoorunit huren voor een project, verbouwing of groeiend team, zonder grote investering. Stel je unit zelf samen in 3D en vraag informatie aan.'],
        ['Page', 'huren/klaslokalen', 'meta_description', 'Modulaire klaslokalen huren als tijdelijke overbrugging en oplossing voor jouw uitdagingen omtrent huisvesting.', 'Modulaire klaslokalen huren tijdens een verbouwing of bij meer leerlingen. Met verwarming, ventilatie en elektra, los of als geschakeld schoolgebouw.'],
        ['Page', 'huren/modulaire-kleedkamers', 'meta_description', 'Een modulaire kleedkamer nodig voor jouw sportvereniging als tijdelijke oplossing bij huisvesting problematiek? Bekijk hier de mogelijkheden.', 'Modulaire kleedkamers huren voor je sportvereniging, school of zwembad, bijvoorbeeld tijdens een verbouwing of na brand- of waterschade.'],
        ['Page', 'huren/noodgebouw', 'meta_description', 'Een noodgebouw huren bij een calamiteit, verbouwing of tijdelijke groei? Modulaire noodgebouwen staan snel klaar als volwaardige huisvesting.', 'Een noodgebouw huren bij een calamiteit, verbouwing of tijdelijke groei, voor een paar maanden of jaren. Als klaslokaal, kantoor of zorgvoorziening.'],
        ['Page', 'huren/portiersloge', 'meta_description', 'Een portiersloge huren via het netwerk van ModulaireHuisvesting.nl. Bekijk hier de mogelijkheden voor tijdelijke huisvesting.', 'Een portiersloge of beveiligingsunit huren voor je bouwterrein, school of bedrijfscomplex. Stel de unit zelf samen in 3D en vraag informatie aan.'],
        ['Page', 'huren/sanitaire-units', 'meta_description', 'Bekijk het aanbod van sanitaire units met de mogelijkheden tot koop of huur in het netwerk van ModulaireHuisvesting.nl.', 'Een sanitaire unit huren voor een bouwplaats, evenement, school of sportvereniging, met toiletten of douches. Voor een korte of langere periode.'],
        ['Page', 'huren/schakelunits', 'meta_description', 'Schakelunits huren via het netwerk van ModulaireHuivesting.nl.', 'Schakelunits huren die je naast of op elkaar koppelt tot kantoor, lokaal of wachtruimte. Tijdens de huur op- of afschalen, zonder grote investering.'],
        ['Page', 'huren/slaapunits', 'meta_description', 'Bekijk het overzicht van slaapunits, logie units en verblijfscontainers in het netwerk van ModulaireHuisvesting.nl.', 'Slaapunits huren via ModulaireHuisvesting.nl. Stel je unit samen in 3D en vraag vrijblijvend informatie aan over de mogelijkheden, huurperiode en kosten.'],
        ['Page', 'kopen/bouwunits', 'meta_title', 'Bouwunits | Modulaire bouwunits | Kopen', 'Bouwunits kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/bouwunits', 'meta_description', 'Op zoek naar een flexibele oplossing? Met modulaire bouwunits kopen beschik je over praktische en snel inzetbare ruimtes op de bouwplaats.', 'Bouwunits kopen voor de bouwplaats: bouwketen, kantoor-, schaft-, kleed- en sanitaire units die je bij volgende projecten opnieuw inzet.'],
        ['Page', 'kopen/containers', 'meta_description', 'Containers kopen via het netwerk van ModulaireHuisvesting.nl. Bekijk hier de mogelijkheden, opties en tarieven.', 'Containers kopen via ModulaireHuisvesting.nl. Stel je unit samen in 3D of vraag vrijblijvend informatie aan over de mogelijkheden, levertijd en kosten.'],
        ['Page', 'kopen/kantine', 'meta_title', 'Modulaire Kantine Units | kopen', 'Kantine units kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/kantine', 'meta_description', 'Modulaire Kantine Units kopen via het netwerk van ModulaireHuisvesting.nl. Vraag hier snel en makkelijk een offerte aan!', 'Een modulaire kantine kopen voor je sportvereniging, als uitbreiding of als complete nieuwe sportkantine. Stel de unit samen en vraag een offerte aan.'],
        ['Page', 'kopen/kantoorunits', 'meta_description', 'Modulaire kantoorunits voor tijdelijke of permanente kantoorruimte. Snel leverbaar, flexibel en te koop of te huur.', 'Een kantoorunit kopen voor langdurig gebruik, met je eigen keuze voor indeling, inrichting en techniek. Je kunt de unit later verplaatsen of doorverkopen.'],
        ['Page', 'kopen/klaslokalen', 'meta_title', 'Modulaire klaslokalen | Kopen', 'Klaslokalen kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/klaslokalen', 'meta_description', 'Bekijk hier de mogelijkheden tot het kopen van modulaire klaslokalen via ModulaireHuisvesting.nl. Vraag makkelijk en snel een offerte aan.', 'Modulaire klaslokalen kopen voor uitbreiding of vervangende huisvesting, van kinderopvang tot universiteit. Goed geïsoleerd en naar wens in te richten.'],
        ['Page', 'kopen/modulaire-kleedkamers', 'meta_title', 'Modulaire Kleedkamers | Kopen', 'Modulaire kleedkamers kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/modulaire-kleedkamers', 'meta_description', 'Een Modulaire Kleedkamers Kopen? Bekijk het aanbod van ModulaireHuisvesting.nl.', 'Modulaire kleedkamers kopen voor je sportclub of school, met douches, kleedbanken, lockers en aparte ruimtes voor teams of scheidsrechters.'],
        ['Page', 'kopen/noodgebouw', 'meta_title', 'Noodgebouw kopen | Modulaire unit', 'Noodgebouw kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/noodgebouw', 'meta_description', 'Noodgebouwen voor snelle en tijdelijke huisvesting bij calamiteiten of ruimtegebrek. Direct inzetbaar en flexibel geleverd.', 'Een noodgebouw kopen voor klaslokalen, kantoor of zorg, na een calamiteit of bij groei. Je kunt het later aanpassen, uitbreiden of verplaatsen.'],
        ['Page', 'kopen/portiersloge', 'meta_title', 'Portiersloge Kopen | Modulaire units', 'Portiersloge kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/portiersloge', 'meta_description', 'Een Portiersloge Kopen via het netwerk van ModulaireHuisvesting.nl? Vraag hier meer informatie aan en wij nemen snel contact met u op.', 'Een portiersloge kopen voor je bouwterrein, school of bedrijfscomplex, met ramen, deuren, elektra en isolatie naar wens. Zonder terugkerende huurkosten.'],
        ['Page', 'kopen/sanitaire-units', 'meta_title', 'Sanitaire units | Modulaire units', 'Sanitaire units kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/sanitaire-units', 'meta_description', 'Op zoek naar modulaire sanitaire units voor uw bedrijventerrein, schoolomgeving of tijdelijke huisvesting? Vraag hier een offerte op!', 'Een sanitaire unit kopen voor langdurig gebruik op een bouwplaats, school of kantoor. Je bepaalt zelf de indeling en kunt de unit later herplaatsen.'],
        ['Page', 'kopen/schakelunits', 'meta_title', 'Schakelunits Kopen - ModulaireHuisvesting.nl', 'Schakelunits kopen - ModulaireHuisvesting.nl'],
        ['Page', 'kopen/schakelunits', 'meta_description', 'Bekijk hier de mogelijkheden tot het kopen van schakelunits.', 'Schakelunits kopen die je koppelt tot kantoor, lokaal of wachtruimte en later uitbreidt met extra units. Stel je unit samen in 3D en vraag een offerte aan.'],
        ['Page', 'kopen/slaapunits', 'meta_description', 'Slaapunits kopen voor jouw organisatie? Bekijk hier de mogelijkheden en aanbod.', 'Slaapunits kopen via ModulaireHuisvesting.nl. Stel je unit samen in 3D en vraag vrijblijvend informatie aan over de mogelijkheden, levertijd en kosten.'],
        ['Post', 'regels-en-wetgeving-modulaire-huisvesting-2026', 'meta_title', 'Regels en Wetgeving Modulaire Huisvesting 2026 - ModulaireHuisvesting.nl', 'Regels modulaire huisvesting 2026 - ModulaireHuisvesting.nl'],
        ['Post', 'regels-en-wetgeving-modulaire-huisvesting-2026', 'meta_description', 'Kom hier meer te weten over Regels en Wetgeving Modulaire Huisvesting 2026 over de modulaire units en neem contact met ons op over ons aanbod.', 'Welke regels gelden in 2026 voor modulaire units? Uitleg over de Omgevingswet, het Bbl, tijdelijk versus permanent bouwen en wat dat voor jou betekent.'],
        ['Post', 'tijdelijke-huisvesting-tijdens-een-verbouwing-nodig', 'meta_title', 'Tijdelijke huisvesting tijdens een verbouwing nodig? - ModulaireHuisvesting.nl', 'Huisvesting tijdens een verbouwing - ModulaireHuisvesting.nl'],
        ['Post', 'waar-kun-je-tweedehands-kantoorunits-kopen', 'meta_title', 'Waar kun je tweedehands kantoorunits kopen? - ModulaireHuisvesting.nl', 'Tweedehands kantoorunits kopen - ModulaireHuisvesting.nl'],
        ['Post', 'wat-is-modulaire-huisvesting', 'meta_description', 'Lees hier meer informatie over wat een modulaire huisvesting is en welke soorten units er zijn en wat wij voor u kunnen betekenen?', 'Wat is modulaire huisvesting? Uitleg over modulair bouwen, welke soorten units er zijn, wat er standaard in een unit zit en of je huurt of koopt.'],
        ['Unit', 'basis-unit', 'meta_description', null, 'Een basisunit van ongeveer 3 x 6 meter, veel gebruikt als kantine, bouwunit of kantoor. Te huur vanaf ongeveer €60 per week, nieuw vanaf ongeveer €11.000.'],
        ['Unit', 'portierloge-3x3', 'meta_title', 'Portierloge - 3x3 - ModulaireHuisvesting.nl', 'Portiersloge van 3 x 3 meter - ModulaireHuisvesting.nl'],
        ['Unit', 'portierloge-3x3', 'meta_description', null, 'Een unit van 3 x 3 meter met grote ramen rondom, als portiersloge of observatiehuisje. Nieuw ongeveer €8.000 tot €9.000, vaak binnen een week geleverd.'],
        ['Unit', 'geschakelde-units', 'meta_description', null, 'Twee units van 3 x 6 meter, op locatie gekoppeld tot één ruimte van ongeveer 6 x 6 meter. Koop ongeveer €23.000 excl. btw, levertijd 4 tot 8 weken.'],
        ['Unit', 'gestapelde-units', 'meta_description', null, 'Twee units van 3 x 6 meter op elkaar: twee keer 18 m² op de grond van één unit. Koop ongeveer €22.000 excl. btw, levertijd meestal 4 tot 8 weken.'],
    ];

    public function up(): void
    {
        foreach (self::CHANGES as [$model, $key, $column, $old, $new]) {
            $this->replace($model, $key, $column, [null, '', $old], $new);
        }
    }

    public function down(): void
    {
        foreach (self::CHANGES as [$model, $key, $column, $old, $new]) {
            $this->replace($model, $key, $column, [$new], $old);
        }
    }

    /**
     * @param  list<?string>  $expected
     */
    private function replace(string $model, string $key, string $column, array $expected, ?string $value): void
    {
        ['class' => $class, 'key' => $keyColumn] = self::MODELS[$model];
        $record = $class::query()->where($keyColumn, $key)->first();

        if ($record !== null && in_array($record->getRawOriginal($column), $expected, true)) {
            $record->forceFill([$column => $value])->saveQuietly();
        }
    }
};
