<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Unit;
use App\Models\UnitTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_subpage_shows_its_trail_and_adds_breadcrumb_schema(): void
    {
        $rent = Page::factory()->create(['slug' => 'huren', 'title' => 'Huren']);
        Page::factory()->create(['slug' => 'kantoorunits', 'parent_id' => $rent->id, 'title' => 'Kantoorunits huren']);

        $this->get('/huren/kantoorunits/')
            ->assertOk()
            ->assertSeeInOrder(['mh-offer-hero', 'aria-label="Breadcrumb"', '<a href="/">Home</a>', '<a href="/huren/">Huren</a>', '<span aria-current="page">Kantoorunits huren</span>', '<h1'], false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('{"@type":"ListItem","position":2,"name":"Huren","item":"'.url('huren').'/"}', false)
            ->assertSee('{"@type":"ListItem","position":3,"name":"Kantoorunits huren","item":"'.url('huren/kantoorunits').'/"}', false);
    }

    public function test_an_unpublished_parent_page_is_left_out_of_the_trail(): void
    {
        $terms = Page::factory()->create(['slug' => 'algemene-voorwaarden', 'title' => 'Algemene voorwaarden', 'status' => 'draft']);
        Page::factory()->create(['slug' => 'huur', 'parent_id' => $terms->id, 'title' => 'Huur']);

        $this->get('/algemene-voorwaarden/huur/')
            ->assertOk()
            ->assertSeeInOrder(['aria-label="Breadcrumb"', '<a href="/">Home</a>', '<span aria-current="page">Huur</span>'], false)
            ->assertDontSee('"name":"Algemene voorwaarden"', false);
    }

    public function test_the_home_page_has_no_trail(): void
    {
        Page::factory()->create(['slug' => '', 'title' => 'Home']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertDontSee('BreadcrumbList', false);
    }

    public function test_units_and_posts_hang_under_their_overview_page(): void
    {
        Page::factory()->create(['slug' => 'modulaire-units', 'title' => 'Modulaire units']);
        Page::factory()->create(['slug' => 'blog', 'title' => 'Blog']);
        $unit = Unit::factory()->create(['title' => 'Basis Unit', 'slug' => 'basis-unit']);
        $post = Post::factory()->create(['title' => 'Regels en wetgeving']);

        $this->get($unit->url())
            ->assertOk()
            ->assertSeeInOrder(['<a href="/modulaire-units/">Modulaire units</a>', '<span aria-current="page">Basis Unit</span>'], false)
            ->assertDontSee('href="/units/"', false);

        $this->get($post->url())
            ->assertOk()
            ->assertSeeInOrder(['<a href="/blog/">Blog</a>', '<span aria-current="page">Regels en wetgeving</span>'], false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_the_unit_composer_has_a_trail_in_its_schema(): void
    {
        $this->get('/unit-samensteller/')
            ->assertOk()
            ->assertSee('{"@type":"ListItem","position":2,"name":"Unit samenstellen","item":"'.url('unit-samensteller').'/"}', false);
    }

    public function test_removed_pages_redirect_permanently_to_the_page_that_covers_them(): void
    {
        $buy = Page::factory()->create(['slug' => 'kopen', 'title' => 'Kopen']);
        Page::factory()->create(['slug' => 'containers', 'parent_id' => $buy->id]);
        Page::factory()->create(['slug' => 'modulaire-units']);

        $this->get('/winkel/')->assertStatus(301)->assertRedirect(url('kopen').'/');
        $this->get('/product/10ft-container/')->assertStatus(301)->assertRedirect(url('kopen/containers').'/');
        $this->get('/product/modulaire-woningunit/')->assertStatus(301)->assertRedirect(url('modulaire-units').'/');
        $this->get('/product/onbekend-product/')->assertStatus(301)->assertRedirect(url('kopen').'/');
        $this->get('/product-categorie/containers/')->assertStatus(301)->assertRedirect(url('kopen').'/');
        $this->get('/units/')->assertStatus(301)->assertRedirect(url('modulaire-units').'/');
        $this->get('/en/units/')->assertStatus(301)->assertRedirect(url('modulaire-units').'/');
        $this->get('/en/shop/')->assertStatus(301)->assertRedirect(url('kopen').'/');
    }

    public function test_footer_migration_links_the_sleeping_and_festival_units_pages_once(): void
    {
        $rent = MenuItem::factory()->create(['menu' => 'footer', 'label' => 'HUREN', 'url' => null]);
        $buy = MenuItem::factory()->create(['menu' => 'footer', 'label' => 'KOPEN', 'url' => null]);
        MenuItem::factory()->create(['menu' => 'footer', 'parent_id' => $rent->id, 'label' => 'Flex units', 'url' => '/huren/flex-units/', 'sort' => 9]);

        $migration = require database_path('migrations/2026_12_03_081150_add_sleeping_and_festival_units_to_footer.php');

        $migration->up();
        $migration->up();

        $this->assertSame(['/huren/flex-units/', '/huren/slaapunits/', '/huren/festivals-units/'], $rent->children()->pluck('url')->all());
        $this->assertSame(['/kopen/slaapunits/'], $buy->children()->pluck('url')->all());

        $migration->down();

        $this->assertSame(['/huren/flex-units/'], $rent->children()->pluck('url')->all());
        $this->assertSame([], $buy->children()->pluck('url')->all());
    }

    public function test_spelling_migration_writes_portiersloge_everywhere_and_redirects_the_old_urls(): void
    {
        $page = Page::factory()->create([
            'slug' => 'portiersloge',
            'content' => '[units_catalog type="portierslodge"]<h2>Modulaire portierslodge kopen</h2><p>Een Portierloge op <a href="/units/portierloge-3x3/">de unit</a>.</p><img src="/media/units/portierloge-3x3-front.svg" alt="">',
        ]);
        $unit = Unit::factory()->create(['title' => 'Portierloge - 3x3', 'slug' => 'portierloge-3x3', 'configuration_images' => ['front' => 'media/units/portierloge-3x3-front.svg']]);
        $term = UnitTerm::factory()->create(['taxonomy' => UnitTerm::TYPE, 'name' => 'Portierslodge', 'slug' => 'portierslodge']);
        $unit->terms()->attach($term);

        $migration = require database_path('migrations/2026_12_03_094957_spell_portiersloge_consistently.php');

        $migration->up();
        $migration->up();

        $this->assertSame(
            '[units_catalog type="portiersloge"]<h2>Modulaire portiersloge kopen</h2><p>Een Portiersloge op <a href="/units/portiersloge-3x3/">de unit</a>.</p><img src="/media/units/portierloge-3x3-front.svg" alt="">',
            $page->refresh()->content,
        );
        $this->assertSame('Portiersloge - 3x3', $unit->refresh()->title);
        $this->assertSame('portiersloge-3x3', $unit->slug);
        $this->assertSame(['front' => 'media/units/portierloge-3x3-front.svg'], $unit->configuration_images);
        $this->assertSame(['Portiersloge', 'portiersloge'], [$term->refresh()->name, $term->slug]);
        $this->assertSame(2, Redirect::query()->count());

        $this->get('/units/portierloge-3x3/')->assertStatus(301)->assertRedirect(url('units/portiersloge-3x3').'/');
        $this->get('/unit-type/portierslodge/')->assertStatus(301)->assertRedirect(url('huren/portiersloge').'/');
        $this->get('/units/portiersloge-3x3/')->assertOk()->assertSee('Portiersloge - 3x3');
        $this->get('/units/bestaat-niet/')->assertNotFound();

        $migration->down();

        $this->assertSame('portierloge-3x3', $unit->refresh()->slug);
        $this->assertSame(0, Redirect::query()->count());
    }

    public function test_rent_overview_links_to_its_subpages(): void
    {
        $rent = Page::factory()->create(['slug' => 'huren', 'title' => 'Huren']);
        Page::factory()->create(['slug' => 'kantoorunits', 'parent_id' => $rent->id, 'title' => 'Kantoorunits huren']);
        Page::factory()->create(['slug' => 'slaapunits', 'parent_id' => $rent->id, 'title' => 'Slaapunits huren']);
        Page::factory()->create(['slug' => 'concept', 'parent_id' => $rent->id, 'title' => 'Concept huren', 'status' => 'draft']);

        $this->get('/huren/')
            ->assertOk()
            ->assertSeeInOrder(['Modulaire units huren per type', '<a href="/huren/kantoorunits/">Kantoorunits huren</a>', '<a href="/huren/slaapunits/">Slaapunits huren</a>', 'Hoe nu verder?'], false)
            ->assertDontSee('Concept huren');
    }

    public function test_a_subpage_links_to_its_example_units_and_the_units_link_back(): void
    {
        $rent = Page::factory()->create(['slug' => 'huren', 'title' => 'Huren']);
        $buy = Page::factory()->create(['slug' => 'kopen', 'title' => 'Kopen']);
        Page::factory()->create(['slug' => 'kantines', 'parent_id' => $rent->id, 'title' => 'Kantines huren']);
        Page::factory()->create(['slug' => 'kantine', 'parent_id' => $buy->id, 'title' => 'Kantine units kopen']);
        Page::factory()->create(['slug' => 'containers', 'parent_id' => $rent->id, 'title' => 'Containers huren']);
        $basis = Unit::factory()->create(['title' => 'Basis Unit', 'slug' => 'basis-unit', 'price_rent_week' => 60, 'excerpt' => 'Een unit van 3 x 6 meter.']);
        Unit::factory()->create(['title' => 'Geschakelde units', 'slug' => 'geschakelde-units', 'status' => 'draft']);

        $this->get('/huren/kantines/')
            ->assertOk()
            ->assertSeeInOrder(['Voorbeeldunits met prijs', '<a class="mh-offer-unit__title" href="/units/basis-unit/">Basis Unit</a>', 'Een unit van 3 x 6 meter.', 'per week', 'Hoe nu verder?'], false)
            ->assertDontSee('Geschakelde units')
            ->assertSee('href="/kopen/kantine/"', false);

        $this->get('/kopen/kantine/')->assertOk()->assertSee('href="/huren/kantines/"', false);
        $this->get('/huren/containers/')->assertOk()->assertDontSee('Voorbeeldunits met prijs');

        $this->get($basis->url())
            ->assertOk()
            ->assertSeeInOrder(['Deze unit huren of kopen', '<a href="/huren/kantines/">Kantines huren</a>', '<a href="/kopen/kantine/">Kantine units kopen</a>'], false);
    }

    public function test_the_team_page_is_removed_and_redirects_to_over_ons(): void
    {
        Page::factory()->create(['slug' => 'over-ons']);
        Page::factory()->create(['slug' => 'ons-team', 'content' => '[team]']);
        $contact = MenuItem::factory()->create(['menu' => 'main', 'label' => 'Contact', 'url' => '/contact/']);
        MenuItem::factory()->create(['menu' => 'main', 'parent_id' => $contact->id, 'label' => 'Ons Team', 'url' => '/ons-team/']);

        $migration = require database_path('migrations/2026_12_17_180653_remove_ons_team_page_and_redirect_to_over_ons.php');

        $migration->up();
        $migration->up();

        $this->assertFalse(Page::query()->where('path', 'ons-team')->exists());
        $this->assertFalse(MenuItem::query()->where('url', '/ons-team/')->exists());
        $this->assertSame(1, Redirect::query()->count());
        $this->get('/ons-team/')->assertStatus(301)->assertRedirect(url('over-ons').'/');
        $this->get('/')->assertDontSee('href="/ons-team/"', false);
    }
}
