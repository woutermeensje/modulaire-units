<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTrailingSlash;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\UnitTerm;
use App\Models\User;
use App\Support\UnitConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_the_home_page(): void
    {
        Page::factory()->create(['title' => 'Home', 'slug' => '', 'content' => '<p>Welkom bij de modulaire units</p>']);

        $this->get('/')->assertOk()->assertSee('Welkom bij de modulaire units', false)->assertSee('Inloggen');
    }

    public function test_homepage_hero_is_replaced_by_a_buy_and_a_rent_block_with_their_own_photo(): void
    {
        Page::factory()->create([
            'slug' => '',
            'template' => 'landing',
            'hero' => ['image' => 'media/kraan.jpg', 'title' => 'Modulaire units', 'subtitle' => 'Koop of huur', 'button_text' => 'Units samenstellen', 'button_url' => '/unit-samensteller/'],
        ]);
        Page::factory()->create(['title' => 'Kopen', 'slug' => 'kopen']);
        Page::factory()->create(['title' => 'Huren', 'slug' => 'huren']);

        $response = $this->get('/')->assertOk();

        $response->assertSee('<h1 class="mh-home-intro__title">Modulaire units</h1>', false)
            ->assertSeeInOrder(['/marketing/units/kantoorunits.jpg', 'Modulaire units kopen', 'href="/kopen/"', 'kraan', 'Modulaire units huren', 'href="/huren/"'], false)
            ->assertSee('<a href="/unit-samensteller/" class="mh-home-intro__link">Of stel zelf je unit samen</a>', false)
            ->assertDontSee('mh-home-hero', false);
        $this->assertSame(2, substr_count($response->getContent(), 'background-image: url('));
    }

    public function test_home_hero_title_migration_removes_koop_en_huur_only_from_the_old_title(): void
    {
        $home = Page::factory()->create([
            'slug' => '',
            'template' => 'landing',
            'hero' => ['title' => '<span>Modulaire Units</span> voor <span>Tijdelijke Huisvesting</span> (zowel koop als huur).', 'subtitle' => 'Tekst'],
        ]);
        $migration = require database_path('migrations/2026_12_20_061421_remove_koop_en_huur_from_home_hero_title.php');

        $migration->up();
        $migration->up();

        $this->assertSame('<span>Modulaire Units</span> voor <span>Tijdelijke Huisvesting</span>.', $home->refresh()->hero['title']);
        $this->assertSame('Tekst', $home->hero['subtitle']);

        $home->update(['hero' => ['title' => 'Eigen titel']]);
        $migration->up();

        $this->assertSame('Eigen titel', $home->refresh()->hero['title']);
    }

    public function test_option_page_hero_keeps_its_single_button(): void
    {
        Page::factory()->create([
            'slug' => 'opties-hero',
            'template' => 'landing',
            'hero' => ['title' => 'Opties', 'button_text' => 'Units samenstellen', 'button_url' => '/unit-samensteller/'],
        ]);

        $this->get('/opties-hero/')->assertOk()
            ->assertSee('mh-home-hero__actions', false)
            ->assertDontSee('mh-home-intro', false);
    }

    public function test_homepage_text_is_split_into_a_block_per_h2(): void
    {
        Page::factory()->create(['title' => 'Home', 'slug' => '', 'content' => '<div class="elementor"><div class="elementor-widget-text-editor">'
            .'<h1>Modulaire Huisvesting</h1><p>Intro&nbsp;tekst</p><h2>Huren en kopen</h2><p>Tekst over huren</p>'
            .'<h2>Gebruikte units</h2><p>Tekst over gebruikt</p><p>Tweede alinea</p></div></div>']);

        $response = $this->get('/')->assertOk();

        $response->assertSee('<h1 id="mh-home-blocks-title" class="mh-home-blocks__title">Modulaire Huisvesting</h1>', false)
            ->assertSee('<p>Intro tekst</p>', false);
        $this->assertSame(2, substr_count($response->getContent(), '<article class="mh-home-block">'));
        $response->assertSeeInOrder(['Huren en kopen', 'Tekst over huren', 'Gebruikte units', 'Tekst over gebruikt', 'Tweede alinea'], false);
    }

    public function test_a_paragraph_with_only_a_link_becomes_the_block_button(): void
    {
        Page::factory()->create(['title' => 'Home', 'slug' => '', 'content' => '<h2>Huren</h2><p>Tekst met <a href="/faq/">een link</a> erin</p>'
            .'<p><a href="/huren/">Bekijk huren</a></p><h2>Kopen</h2><p>Geen knop hier</p>']);

        $response = $this->get('/')->assertOk();

        $response->assertSee('<a class="mh-btn mh-btn--outline mh-home-block__button" href="/huren/">Bekijk huren</a>', false)
            ->assertSee('<a href="/faq/">een link</a>', false);
        $this->assertSame(1, substr_count($response->getContent(), 'mh-home-block__button'));
    }

    public function test_options_page_shows_a_block_per_h2(): void
    {
        Page::factory()->create(['title' => 'Opties', 'slug' => 'opties', 'template' => 'landing', 'content' => '<h1>Opties</h1><p>Intro</p>'
            .'<h2>Huur</h2><p>Tekst</p><p><a href="/huren/">Units huren</a></p><h2>Koop</h2><p>Tekst</p><h2>Inkoop</h2><p>Tekst</p>']);

        $response = $this->get('/opties/')->assertOk();

        $response->assertSee('<h1 id="mh-home-blocks-title" class="mh-home-blocks__title">Opties</h1>', false)
            ->assertSee('<a class="mh-btn mh-btn--outline mh-home-block__button" href="/huren/">Units huren</a>', false)
            ->assertDontSee('entry-title', false);
        $this->assertSame(3, substr_count($response->getContent(), '<article class="mh-home-block">'));
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_a_paragraph_with_only_an_image_becomes_the_block_image(): void
    {
        Page::factory()->create(['title' => 'Home', 'slug' => '', 'content' => '<h2>Huren</h2><p><img src="/images/units/a.webp" alt="Unit" width="1600" height="1000"></p>'
            .'<p>Tekst met <img src="/b.webp" alt=""> erin</p><h2>Kopen</h2><p>Geen foto hier</p>']);

        $response = $this->get('/')->assertOk();

        $response->assertSee('<article class="mh-home-block mh-home-block--image">', false)
            ->assertSee('<img class="mh-home-block__image" src="/images/units/a.webp" alt="Unit"  width="1600" height="1000"  loading="lazy" decoding="async">', false)
            ->assertSee('<img src="/b.webp" alt="">', false);
        $this->assertSame(1, substr_count($response->getContent(), 'mh-home-block__image'));
    }

    public function test_homepage_with_one_h2_keeps_its_plain_content(): void
    {
        Page::factory()->create(['title' => 'Home', 'slug' => '', 'content' => '<h2>Enige kop</h2><p>Gewone tekst</p>']);

        $this->get('/')->assertOk()->assertSee('<p>Gewone tekst</p>', false)->assertDontSee('mh-home-block', false);
    }

    public function test_nested_pages_resolve_by_their_full_path_with_trailing_slash(): void
    {
        $parent = Page::factory()->create(['slug' => 'kopen']);
        Page::factory()->create(['slug' => 'bouwunits', 'parent_id' => $parent->id, 'content' => '<p>Bouwunits kopen tekst</p>']);

        $this->get('/kopen/bouwunits/')->assertOk()->assertSee('Bouwunits kopen tekst', false);
    }

    public function test_urls_without_trailing_slash_redirect_permanently(): void
    {
        $middleware = new EnsureTrailingSlash;
        $next = fn () => response('ok');

        $redirect = $middleware->handle(Request::create('https://modulairehuisvesting.nl/contact?x=1'), $next);
        $this->assertSame(301, $redirect->getStatusCode());
        $this->assertSame('https://modulairehuisvesting.nl/contact/?x=1', $redirect->headers->get('Location'));

        $this->assertSame('ok', $middleware->handle(Request::create('https://modulairehuisvesting.nl/contact/'), $next)->getContent());
        $this->assertSame('ok', $middleware->handle(Request::create('https://modulairehuisvesting.nl/sitemap.xml'), $next)->getContent());
    }

    public function test_draft_pages_are_hidden_from_visitors(): void
    {
        Page::factory()->create(['slug' => 'concept', 'status' => 'draft']);

        $this->get('/concept/')->assertNotFound();
    }

    public function test_blog_posts_live_in_the_site_root(): void
    {
        Post::factory()->create(['title' => 'Wat is modulaire huisvesting?', 'slug' => 'wat-is-modulaire-huisvesting']);

        $this->get('/wat-is-modulaire-huisvesting/')->assertOk()->assertSee('Wat is modulaire huisvesting?');
        $this->get('/blog/')->assertOk()->assertSee('Wat is modulaire huisvesting?');
    }

    public function test_units_catalog_shortcode_renders_nothing(): void
    {
        Unit::factory()->create(['title' => 'Kantoorunit 20ft']);
        Page::factory()->create(['slug' => 'gebruikt', 'content' => '[units_catalog title="Gebruikt"]<p>Gebruikte units tekst</p>']);

        $this->get('/gebruikt/')
            ->assertOk()
            ->assertSee('Gebruikte units tekst')
            ->assertDontSee('units_catalog')
            ->assertDontSee('Kantoorunit 20ft')
            ->assertDontSee('mh-units-catalog', false);
    }

    public function test_rent_pages_use_the_offer_layout_without_units_catalog(): void
    {
        Unit::factory()->create(['title' => 'Bouwunit 20ft']);
        $rent = Page::factory()->create(['slug' => 'huren']);
        $buy = Page::factory()->create(['slug' => 'kopen']);
        Page::factory()->create(['slug' => 'bouwunits', 'parent_id' => $buy->id, 'title' => 'Bouwunits kopen']);
        Page::factory()->create(['slug' => 'kantines', 'parent_id' => $rent->id, 'title' => 'Kantines huren']);
        Page::factory()->create([
            'slug' => 'bouwunits',
            'parent_id' => $rent->id,
            'title' => 'Bouwunits huren',
            'content' => '<div class="elementor">'
                .'<section style="background-image:url(\'/storage/media/banner.png\')"><div class="elementor-widget elementor-widget-heading"><h2 class="elementor-heading-title">Oude banner</h2></div></section>'
                .'<section><div class="elementor-widget elementor-widget-shortcode">[units_catalog title="Bouwunits huren" type="bouw-unit"]</div></section>'
                .'<section><div class="elementor-widget elementor-widget-text-editor"><h2>Tijdelijk bouwunits huren</h2><p>Snel leverbaar op de bouwplaats.</p></div></section>'
                .'</div>',
        ]);

        $this->get('/huren/bouwunits/')
            ->assertOk()
            ->assertSee('mh-offer-hero', false)
            ->assertSee('/storage/media/banner.png', false)
            ->assertSee('Tijdelijk bouwunits huren')
            ->assertSee('Snel leverbaar op de bouwplaats.')
            ->assertDontSee('Oude banner')
            ->assertDontSee('Bouwunit 20ft')
            ->assertSee('href="/kopen/bouwunits/"', false)
            ->assertDontSee('Bekijk ook:')
            ->assertDontSee('href="/huren/kantines/"', false)
            ->assertSee('Stel je eigen unit samen')
            ->assertSee('<a class="mh-offer-btn mh-offer-btn--dark" href="#unit-samensteller">Units samenstellen</a>', false)
            ->assertSee('id="unit-samensteller"', false)
            ->assertSee('data-composer', false);
    }

    public function test_buy_pages_and_overviews_use_the_offer_layout(): void
    {
        Unit::factory()->create(['title' => 'Bouwunit 20ft']);
        $rent = Page::factory()->create(['slug' => 'huren', 'title' => 'Huren']);
        $buy = Page::factory()->create(['slug' => 'kopen', 'title' => 'Kopen', 'content' => '[units_catalog title="Kopen"]<h1>Modulaire units kopen</h1>']);
        Page::factory()->create(['slug' => 'bouwunits', 'parent_id' => $rent->id, 'title' => 'Bouwunits huren']);
        Page::factory()->create(['slug' => 'bouwunits', 'parent_id' => $buy->id, 'title' => 'Bouwunits kopen', 'content' => '[units_catalog title="Bouwunits"]<p>Bouwunits kopen tekst</p>']);

        $this->get('/kopen/bouwunits/')
            ->assertOk()
            ->assertSee('<h1 id="mh-offer-title">Bouwunits kopen</h1>', false)
            ->assertSee('mh-offer-hero', false)
            ->assertSee('Bouwunits kopen tekst')
            ->assertSee('href="/huren/bouwunits/"', false)
            ->assertSee('Liever flexibel en zonder investering?')
            ->assertDontSee('Bouwunit 20ft')
            ->assertDontSee('mh-units-catalog', false);

        $this->get('/kopen/')
            ->assertOk()
            ->assertSee('<h1 id="mh-offer-title">Modulaire Units Kopen</h1>', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('Informatie aanvragen')
            ->assertSee('<h2 class="mh-offer-intro__heading">Modulaire units kopen</h2>', false)
            ->assertDontSee('Alle mogelijkheden:')
            ->assertDontSee('href="/kopen/bouwunits/" class="muo-card', false)
            ->assertSee('href="/huren/"', false)
            ->assertSee('<a class="mh-offer-btn mh-offer-btn--dark" href="#unit-samensteller">Units samenstellen</a>', false)
            ->assertSee('data-composer', false)
            ->assertDontSee('mh-units-catalog', false);
    }

    public function test_rent_overview_opens_with_its_own_intro_without_platform_line_and_heading(): void
    {
        Setting::put('footer_about', 'Wij leveren modulaire huisvesting in heel Nederland.');
        $rent = Page::factory()->create(['slug' => 'huren', 'title' => 'Huren', 'content' => '<h2>Modulaire units huren</h2><p>Wat leuk dat je een kijkje neemt.</p>']);
        Page::factory()->create(['slug' => 'bouwunits', 'parent_id' => $rent->id, 'title' => 'Bouwunits huren', 'content' => '<h2>Bouwunits huren</h2><p>Een unit voor de bouwplaats.</p>']);

        $this->get('/huren/')
            ->assertOk()
            ->assertSee('Wat leuk dat je een kijkje neemt.')
            ->assertDontSee('mh-offer-intro__platform"', false)
            ->assertDontSee('<h2 class="mh-offer-intro__heading">', false)
            ->assertSee('Hoe nu verder?');

        $this->get('/huren/bouwunits/')
            ->assertOk()
            ->assertSee('<p class="mh-offer-intro__platform">Wij leveren modulaire huisvesting in heel Nederland.</p>', false)
            ->assertSee('<h2 class="mh-offer-intro__heading">Bouwunits huren</h2>', false);
    }

    public function test_sell_page_uses_the_offer_layout_aimed_at_sellers(): void
    {
        Page::factory()->create(['slug' => 'kopen', 'title' => 'Kopen']);
        Page::factory()->create([
            'slug' => 'verkopen',
            'title' => 'Verkopen',
            'template' => 'landing',
            'hero' => ['title' => 'Modulaire Units en Oplossingen voor Tijdelijke Huisvesting (zowel koop als huur).', 'subtitle' => 'Heb je modulaire units die je wilt verkopen?'],
            'content' => '<div class="elementor"><section><div class="elementor-widget elementor-widget-text-editor"><h1>Modulaire Units Verkopen</h1><p>Wij kopen gebruikte units.</p></div></section></div>',
        ]);

        $content = $this->get('/verkopen/')
            ->assertOk()
            ->assertSee('<h1 id="mh-offer-title">Modulaire Units Verkopen</h1>', false)
            ->assertSee('Heb je modulaire units die je wilt verkopen?')
            ->assertSee('Wij kopen gebruikte units.')
            ->assertSee('<a class="mh-offer-btn mh-offer-btn--primary" href="'.route('used-listings.create').'">Units aanbieden</a>', false)
            ->assertSee('href="'.url('gebruikt').'/"', false)
            ->assertSee('href="'.url('contact').'/"', false)
            ->assertSee('Heb je vragen over de verkoop van je units?')
            ->assertDontSee('Tijdelijke Huisvesting (zowel koop als huur)')
            ->assertDontSee('Liever flexibel en zonder investering?')
            ->assertDontSee('href="/kopen/"', false)
            ->assertDontSee('data-composer', false)
            ->getContent();

        $this->assertSame(1, substr_count($content, '<h1'));
    }

    public function test_sell_page_migration_replaces_the_generic_hero_and_old_banner_once(): void
    {
        $banner = '<section class="elementor-section elementor-top-section elementor-element elementor-element-3c270191 elementor-section-boxed"><h1>Modulaire Unit Verkopen?</h1><a class="elementor-button">Offerte aanvragen</a></section>';
        $text = '<section class="elementor-section elementor-top-section elementor-element elementor-element-191e1b51"><h1>Modulaire Units Verkopen</h1><p>Tekst</p></section>';
        $page = Page::factory()->create([
            'slug' => 'verkopen',
            'hero' => ['title' => 'Oud', 'subtitle' => 'Neem contact op met ons team en laat je adviseren in de keuze voor de beste unit.'],
            'content' => '<div class="elementor">'.$banner.$text.'</div>',
        ]);
        $migration = require database_path('migrations/2026_11_19_082336_move_sell_page_to_offer_landing_layout.php');

        $migration->up();
        $migration->up();

        $page->refresh();
        $this->assertStringStartsWith('Heb je op dit moment een aantal modulaire units', $page->hero['subtitle']);
        $this->assertSame('Oud', $page->hero['title']);
        $this->assertSame('<div class="elementor">'.$text.'</div>', $page->content);

        $page->update(['hero' => ['subtitle' => 'Eigen tekst']]);
        $migration->up();
        $this->assertSame('Eigen tekst', $page->refresh()->hero['subtitle']);
    }

    public function test_buy_page_migration_fills_the_empty_text_once_and_keeps_cms_edits(): void
    {
        $page = Page::factory()->create([
            'slug' => 'kopen',
            'title' => 'Kopen',
            'content' => '<div class="elementor"><section><div class="elementor-widget elementor-widget-shortcode">[units_catalog title="Kopen"]</div></section><section><div class="elementor-widget elementor-widget-text-editor"><h1 style="color: #333333;">Modulaire Units Kopen</h1></div></section></div>',
        ]);
        $migration = require database_path('migrations/2026_11_19_183430_fill_buy_page_text.php');

        $migration->up();
        $migration->up();

        $this->get('/kopen/')
            ->assertOk()
            ->assertSee('<h2 class="mh-offer-intro__heading">Modulaire Units Kopen</h2>', false)
            ->assertSeeInOrder(['gespecialiseerd in de verkoop en verhuur', 'Eigen units samenstellen', 'Ons proces', 'Even contact hebben?'])
            ->assertSee('href="#unit-samensteller"', false);

        $page->update(['content' => '<h2>Modulaire Units Kopen</h2><p>Eigen tekst</p>']);
        $migration->up();
        $this->assertSame('<h2>Modulaire Units Kopen</h2><p>Eigen tekst</p>', $page->refresh()->content);
    }

    public function test_work_steps_shortcode_renders_numbered_steps(): void
    {
        Page::factory()->create(['slug' => 'over-ons', 'content' => '<p>Over ons tekst</p>[werkwijze]']);

        $this->get('/over-ons/')
            ->assertOk()
            ->assertSee('Over ons tekst')
            ->assertSee('Onze werkwijze')
            ->assertSee('Wij halen de unit(s) op')
            ->assertSee('mailto:informatie@modulairehuisvesting.nl', false);
    }

    public function test_service_template_renders_hero_and_alternating_blocks(): void
    {
        Page::factory()->create([
            'slug' => 'transport-plaatsing',
            'title' => 'Transport & Plaatsing',
            'template' => 'service',
            'content' => '<div class="elementor">'
                .'<section class="elementor-section elementor-inner-section"><div class="elementor-widget elementor-widget-text-editor"><h1>Transport van units</h1><p>Wij regelen het transport.</p></div></section>'
                .'<section class="elementor-section elementor-inner-section"><div class="elementor-widget elementor-widget-image"><img src="/storage/media/kraan.png" alt="Kraan"></div><div class="elementor-widget elementor-widget-text-editor"><h1>De Kosten</h1><p>Tarieven op aanvraag.</p></div></section>'
                .'</div>',
        ]);

        $this->get('/transport-plaatsing/')
            ->assertOk()
            ->assertSee('<h1 id="mh-service-title">Transport van units</h1>', false)
            ->assertSee('Wij regelen het transport.')
            ->assertSee('<h2 class="mh-service-block__title">De Kosten</h2>', false)
            ->assertSee('/storage/media/kraan.png', false)
            ->assertSee('Vragen over transport &amp; plaatsing?', false);
    }

    public function test_contact_template_renders_contact_details_and_the_information_form(): void
    {
        Page::factory()->create([
            'slug' => 'contact',
            'title' => 'Contact',
            'template' => 'contact',
            'meta_description' => 'Neem contact op met ModulaireHuisvesting.nl.',
            'content' => '<img src="/storage/media/oude-foto.jpg" alt="Foto"><p>Veeland 31</p>',
        ]);

        $this->get('/contact/')
            ->assertOk()
            ->assertSee('<h1 id="mh-contact-title">Contact</h1>', false)
            ->assertSee('href="tel:0852392040"', false)
            ->assertSee('mailto:informatie@modulairehuisvesting.nl', false)
            ->assertSee('Veenland 31, 2291 NS, Wateringen')
            ->assertSee('name="request_type"', false)
            ->assertDontSee('oude-foto.jpg', false)
            ->assertDontSee('Veeland 31');
    }

    public function test_option_template_renders_hero_and_text_with_the_offer_sidebar(): void
    {
        Page::factory()->create([
            'slug' => 'inrichting',
            'title' => 'Inrichting',
            'template' => 'option',
            'hero' => ['title' => 'Units voor elk project', 'image' => 'media/inrichting.png'],
            'content' => '<div class="elementor">'
                .'<div class="elementor-widget elementor-widget-text-editor"><h1 style="text-align: center;">Jouw unit laten inrichten?&nbsp;</h1><p style="text-align: center;">Wij richten units in.</p></div>'
                .'<div class="elementor-widget elementor-widget-text-editor"><h1>Inrichting van units</h1><p>&nbsp;</p><p>Meubilair en verlichting.</p></div>'
                .'<div class="elementor-widget elementor-widget-button"><a class="elementor-button" href="/offerte-aanvragen/">Offerte aanvragen</a></div>'
                .'</div>',
        ]);

        $this->get('/inrichting/')
            ->assertOk()
            ->assertSee('<p class="mh-home-hero__title">Units voor elk project</p>', false)
            ->assertSee('<h1 id="mh-option-title" class="mh-offer-intro__heading">Jouw unit laten inrichten?</h1>', false)
            ->assertSee('<p>Wij richten units in.</p>', false)
            ->assertSee('<h2>Inrichting van units</h2>', false)
            ->assertDontSee('text-align', false)
            ->assertDontSee('<p>&nbsp;</p>', false)
            ->assertDontSee('elementor-button', false)
            ->assertSee('Mogelijkheden')
            ->assertSee('Modulaire units huren')
            ->assertSee('Hoe nu verder?');
    }

    public function test_option_template_keeps_a_shortcode_placed_after_the_elementor_markup_as_block(): void
    {
        Page::factory()->create([
            'slug' => 'over-ons',
            'title' => 'Over ons',
            'template' => 'option',
            'content' => '<div class="elementor">'
                .'<div class="elementor-widget elementor-widget-text-editor"><h1>Over Ons</h1><p>Wie wij zijn.</p></div>'
                .'</div>'
                ."\n[werkwijze]",
        ]);

        $this->get('/over-ons/')
            ->assertOk()
            ->assertSee('<h1 id="mh-option-title" class="mh-offer-intro__heading">Over Ons</h1>', false)
            ->assertSee('Mogelijkheden')
            ->assertSee('<section class="mh-offer-block">', false)
            ->assertDontSee('[werkwijze]', false);
    }

    public function test_modulaire_units_page_lists_the_first_created_unit_first(): void
    {
        Page::factory()->create(['slug' => 'modulaire-units', 'title' => 'Modulaire units', 'content' => '']);
        $admin = User::factory()->admin()->create();
        Unit::factory()->create(['user_id' => $admin->id, 'title' => 'Tweede unit', 'created_at' => now()->subDay(), 'published_at' => now()->subMinute()]);
        Unit::factory()->create(['user_id' => $admin->id, 'title' => 'Eerste unit', 'created_at' => now()->subWeek(), 'published_at' => now()->subHour()]);
        Unit::factory()->create(['user_id' => $admin->id, 'title' => 'Laatste unit', 'created_at' => now()->subHour(), 'published_at' => now()->subWeek()]);

        $this->get('/modulaire-units/')->assertSeeInOrder(['Eerste unit', 'Tweede unit', 'Laatste unit']);
    }

    public function test_modulaire_units_page_shows_a_short_excerpt_of_25_words(): void
    {
        Page::factory()->create(['slug' => 'modulaire-units', 'title' => 'Modulaire units', 'content' => '']);
        $admin = User::factory()->admin()->create();
        $words = collect(range(1, 40))->map(fn (int $number): string => 'woord'.$number);
        Unit::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Basis Unit',
            'excerpt' => null,
            'content' => '<p>'.$words->take(10)->implode(' ').'.</p><p>'.$words->slice(10)->implode(' ').'</p>',
        ]);

        $this->get('/modulaire-units/')
            ->assertSee('woord10. woord11')
            ->assertSee('woord25…')
            ->assertDontSee('woord26');
    }

    public function test_modulaire_units_page_shows_the_published_composed_units_instead_of_the_composer(): void
    {
        $rent = Page::factory()->create(['slug' => 'huren', 'title' => 'Huren']);
        Page::factory()->create(['slug' => 'bouwunits', 'title' => 'Bouwunits huren', 'parent_id' => $rent->id]);
        Page::factory()->create(['slug' => 'modulaire-units', 'title' => 'Modulaire units', 'excerpt' => 'Het complete aanbod.', 'content' => '']);
        $admin = User::factory()->admin()->create();
        Unit::factory()->create(['user_id' => $admin->id, 'title' => 'Portiersloge', 'slug' => 'portiersloge', 'price_rent' => 'Vanaf € 250,- per maand', 'configuration' => UnitConfiguration::normalize(['size' => '3x3'])]);
        Unit::factory()->create(['user_id' => $admin->id, 'title' => 'Kantoorunit in concept', 'status' => 'draft']);
        Unit::factory()->create(['user_id' => $admin->id, 'title' => 'Kantoorunit offline', 'status' => 'offline']);
        Unit::factory()->create(['title' => 'Geimporteerde unit']);

        $this->get('/modulaire-units/')
            ->assertOk()
            ->assertSee('<h1 id="mh-unit-types-title" class="screen-reader-text">Modulaire units</h1>', false)
            ->assertDontSee('mh-offer-hero', false)
            ->assertSeeInOrder(['Onze units', 'aria-label="Breadcrumb"', '<a href="/">Home</a>', '<span aria-current="page">Modulaire units</span>'], false)
            ->assertSee('Portiersloge')
            ->assertSee('href="/units/portiersloge/"', false)
            ->assertSeeInOrder(['<dt>Huurprijs</dt>', '<dd>Vanaf € 250,- per maand</dd>', '<dt>Aanschafprijs</dt>', '<dd>Op aanvraag</dd>'], false)
            ->assertSee('Unit bekijken')
            ->assertSee('data-unit-card-viewer=\'{"configuration":{"size":"3x3"', false)
            ->assertSee('Draaibare 3D-weergave van Portiersloge')
            ->assertSee('Plattegrond van Portiersloge')
            ->assertSee('data-unit-card-view="interior"', false)
            ->assertDontSee('Kantoorunit in concept')
            ->assertDontSee('Kantoorunit offline')
            ->assertDontSee('Geimporteerde unit')
            ->assertDontSee('id="unit-samensteller"', false)
            ->assertDontSee('data-composer', false)
            ->assertDontSee('href="/huren/bouwunits/"', false);
    }

    public function test_unit_detail_shows_its_categories_without_links(): void
    {
        $term = UnitTerm::factory()->create(['taxonomy' => UnitTerm::CONDITION, 'name' => 'Nieuw', 'slug' => 'nieuw']);
        $unit = Unit::factory()->create(['title' => '20ft Modulaire Unit', 'slug' => '20ft-modulaire-unit', 'price_buy' => 'Prijs op aanvraag.']);
        $unit->terms()->attach($term);

        $this->get('/units/20ft-modulaire-unit/')->assertOk()->assertSee('20ft Modulaire Unit')->assertSee('Op aanvraag')->assertDontSee('Prijs op aanvraag.')
            ->assertSee('<span>Nieuw</span>', false)->assertDontSee('href="'.url('conditie/nieuw'), false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('conditie/nieuw');
    }

    public function test_configured_units_offer_a_3d_view(): void
    {
        $configured = Unit::factory()->create(['slug' => 'met-configuratie', 'configuration' => UnitConfiguration::defaults('3x3')]);
        $unconfigured = Unit::factory()->create(['slug' => 'zonder-configuratie', 'configuration' => null]);

        $this->get('/units/met-configuratie/')
            ->assertOk()
            ->assertSee('data-unit-card-viewer=\'{"configuration":{"size":"3x3"', false)
            ->assertSee('Plattegrond van')
            ->assertSee('data-unit-card-view="interior"', false)
            ->assertDontSee('id="mh-open-gallery"', false)
            ->assertSee('Stel je eigen unit samen')
            ->assertSee('href="'.e(route('unit-composer.public').'/?'.http_build_query(['samenstelling' => UnitConfiguration::toShareCode(UnitConfiguration::defaults('3x3'))])).'"', false)
            ->assertSee('"dimensions":{"length":3,"depth":3,"floors":1}', false);

        $this->get('/units/zonder-configuratie/')
            ->assertOk()
            ->assertDontSee('Draaibare 3D-weergave van '.$unconfigured->title)
            ->assertSee('id="mh-open-gallery"', false)
            ->assertSee('Draaibare 3D-weergave van '.$configured->title)
            ->assertSee('<a class="mh-related-name" href="'.$configured->url().'">', false);

        Unit::factory()->create(['slug' => 'gekoppeld', 'configuration' => UnitConfiguration::normalize(['size' => '6x3', 'modules' => 3])]);
        $this->get('/units/gekoppeld/')->assertOk()->assertSee('"dimensions":{"length":6,"depth":9,"floors":1}', false);
    }

    public function test_configured_redirects_are_followed(): void
    {
        Redirect::factory()->create(['from_path' => '/winkelwagen', 'to_path' => '/mijn-offerte/']);

        $this->get('/winkelwagen/')->assertRedirect(url('mijn-offerte').'/');
    }

    public function test_old_wordpress_upload_urls_redirect_to_storage(): void
    {
        $this->get('/wp-content/uploads/2026/05/foto.png')->assertRedirect('/storage/media/2026/05/foto.png');
    }

    public function test_sitemap_lists_published_content(): void
    {
        Page::factory()->create(['slug' => 'over-ons']);
        Page::factory()->create(['slug' => 'geheim', 'status' => 'draft']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/over-ons/')
            ->assertDontSee('/geheim/');
    }

    public function test_menu_migration_turns_aanbod_into_units_with_the_unit_composer(): void
    {
        $offer = MenuItem::query()->create(['menu' => 'main', 'label' => 'Aanbod', 'url' => '/modulaire-units/', 'sort' => 0]);
        foreach (['Kopen' => '/kopen/', 'Huren' => '/huren/', 'Gebruikt' => '/gebruikt/'] as $label => $url) {
            MenuItem::query()->create(['menu' => 'main', 'parent_id' => $offer->id, 'label' => $label, 'url' => $url, 'sort' => $offer->children()->count()]);
        }
        $migration = require database_path('migrations/2026_10_30_082253_rename_aanbod_menu_to_units_with_unit_composer.php');

        $migration->up();
        $migration->up();

        $this->assertSame('Units', $offer->refresh()->label);
        $this->assertSame(['Kopen', 'Huren', 'Gebruikt', 'Units samenstellen'], $offer->children()->orderBy('sort')->pluck('label')->all());
        $this->assertSame('/unit-samensteller/', $offer->children()->where('label', 'Units samenstellen')->value('url'));

        $migration->down();

        $this->assertSame('Aanbod', $offer->refresh()->label);
        $this->assertSame(3, $offer->children()->count());
    }

    public function test_content_migration_removes_the_unit_overview_grids_and_redirects_aanbod(): void
    {
        $grid = fn (string $section): string => '<section class="elementor-section elementor-top-section a"><div><h2>Bekijk het overzicht - '.$section.'</h2>[subpage_grid parent="'.$section.'" columns="3"]</div></section>';
        $about = '<section class="elementor-section elementor-top-section b"><section class="elementor-section elementor-inner-section"><h1>Over ons</h1></section></section>';
        $home = Page::factory()->create(['slug' => '', 'content' => '<div class="elementor">'.$grid('kopen').$about.'</div>']);
        $offer = Page::factory()->create(['slug' => 'aanbod', 'content' => '<div class="elementor">'.$grid('kopen').$grid('huren').'</div>']);
        $migration = require database_path('migrations/2026_10_30_095410_remove_unit_overview_grids_from_page_content.php');

        $migration->up();
        $migration->up();

        $this->assertSame('<div class="elementor">'.$about.'</div>', $home->refresh()->content);
        $this->assertSame('<div class="elementor"></div>', $offer->refresh()->content);
        $this->get('/aanbod/')->assertRedirect(url('modulaire-units').'/');

        $migration->down();

        $this->assertDatabaseEmpty('redirects');
    }

    public function test_redirects_keep_the_trailing_slash_so_there_is_no_second_redirect(): void
    {
        Redirect::factory()->create(['from_path' => '/aanbod', 'to_path' => '/modulaire-units/']);

        $this->get('/aanbod/')->assertStatus(301)->assertHeader('Location', url('modulaire-units').'/');
    }

    public function test_pages_without_meta_description_fall_back_to_their_content(): void
    {
        Page::factory()->create([
            'slug' => 'werkwijze',
            'excerpt' => null,
            'meta_description' => null,
            'content' => '[work_steps]<h2>Onze werkwijze</h2><p>'.str_repeat('Wij plaatsen modulaire units door heel Nederland. ', 6).'</p>',
        ]);

        $response = $this->get('/werkwijze/')->assertOk();

        preg_match('/<meta name="description" content="([^"]*)">/', $response->getContent(), $match);
        $this->assertStringStartsWith('Onze werkwijze Wij plaatsen modulaire units', html_entity_decode($match[1]));
        $this->assertLessThanOrEqual(160, mb_strlen(html_entity_decode($match[1])));
        $this->assertStringEndsWith('…', html_entity_decode($match[1]));
    }

    public function test_unit_category_archives_redirect_to_the_page_that_covers_them(): void
    {
        UnitTerm::factory()->create(['taxonomy' => UnitTerm::TYPE, 'slug' => 'kantoorunit', 'translations' => ['en' => ['slug' => 'office-unit']]]);

        $redirects = [
            '/unit-type/kantoorunit/' => 'huren/kantoorunits',
            '/unit-type/portierslodge/' => 'huren/portiersloge',
            '/unit-type/schoolunit/' => 'huren/klaslokalen',
            '/conditie/gebruikt/' => 'gebruikt',
            '/conditie/nieuw/' => 'modulaire-units',
            '/aanbod/huur/' => 'huren',
            '/aanbod/koop/' => 'kopen',
            '/aanbod/koop-huur/' => 'modulaire-units',
            '/unit-type/bestaat-niet/' => 'modulaire-units',
            '/en/unit-type/office-unit/' => 'en/huren/kantoorunits',
            '/en/condition/used/' => 'en/modulaire-units',
        ];

        foreach ($redirects as $from => $to) {
            $this->get($from)->assertStatus(301)->assertRedirect(url($to).'/');
        }
    }

    public function test_unit_composer_has_a_canonical_url_and_is_in_the_sitemap(): void
    {
        $this->get('/unit-samensteller/?c=abc')->assertOk()->assertSee('<link rel="canonical" href="'.url('unit-samensteller').'/">', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.url('unit-samensteller').'/</loc>', false);
    }

    public function test_seo_migration_fills_missing_meta_and_repairs_broken_links(): void
    {
        $rent = Page::factory()->create(['slug' => 'huren', 'title' => 'Huren']);
        Page::factory()->create(['slug' => 'containers', 'parent_id' => $rent->id]);
        $flexUnits = Page::factory()->create(['slug' => 'flex-units', 'parent_id' => $rent->id, 'meta_title' => 'Flex units', 'meta_description' => 'Met de schakelbare Flex-unit creëert u eenvoudig schaft-, kantoor-, sanitair- of vergaderruimte tot drie verdiepingen hoog.']);
        $contact = Page::factory()->create(['slug' => 'contact', 'meta_description' => 'Eigen tekst uit het CMS']);
        $storage = Page::factory()->create(['slug' => 'tijdelijke-opslag', 'content' => '<p>Bekijk onze <a href="/containers-huren/">containers</a>.</p>']);
        $post = Post::factory()->create(['content' => '<p><a href="/koop/">kopen</a> of <a href="/huur/">huren</a></p>']);
        $migration = require database_path('migrations/2026_10_30_111744_fill_missing_seo_meta_and_fix_broken_content_links.php');

        $migration->up();
        $migration->up();

        $this->assertSame('Flex units huren - ModulaireHuisvesting.nl', $flexUnits->refresh()->meta_title);
        $this->assertStringStartsWith('Flex units huren?', $flexUnits->meta_description);
        $this->assertSame('Eigen tekst uit het CMS', $contact->refresh()->meta_description);
        $this->assertSame('<p>Bekijk onze <a href="/huren/containers/">containers</a>.</p>', $storage->refresh()->content);
        $this->assertSame('<p><a href="/kopen/">kopen</a> of <a href="/huren/">huren</a></p>', $post->refresh()->content);
        $this->get('/containers-huren/')->assertStatus(301)->assertHeader('Location', url('huren/containers').'/');

        $migration->down();

        $this->assertSame('Flex units', $flexUnits->refresh()->meta_title);
        $this->assertStringStartsWith('Met de schakelbare Flex-unit', $flexUnits->meta_description);
        $this->assertDatabaseEmpty('redirects');
    }

    public function test_unknown_urls_return_404(): void
    {
        $this->get('/bestaat-niet/')->assertNotFound()->assertSee('Pagina niet gevonden');
    }

    public function test_encoded_slash_url_resolves_to_the_home_page(): void
    {
        Page::factory()->create(['title' => 'Home', 'slug' => '', 'content' => '<p>Welkom bij de modulaire units</p>']);

        $this->get('/%2f/')->assertOk()->assertSee('Welkom bij de modulaire units', false);
    }

    public function test_discount_popup_is_shown_when_a_code_is_set(): void
    {
        Page::factory()->create(['slug' => '']);
        Setting::put('discount_popup_code', 'ZOMER10');
        Setting::put('discount_popup_title', 'Zomerkorting');

        $this->get('/')->assertOk()->assertSee('id="mh-discount-popup"', false)->assertSee('ZOMER10')->assertSee('Zomerkorting');
    }

    public function test_discount_popup_is_hidden_without_a_code(): void
    {
        Page::factory()->create(['slug' => '']);

        $this->get('/')->assertOk()->assertDontSee('mh-discount-popup', false);
    }
}
