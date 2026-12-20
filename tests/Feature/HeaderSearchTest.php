<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Unit;
use App\Models\UnitTerm;
use App\Models\User;
use App\Support\SiteUrl;
use App\Support\UnitConfiguration;
use App\Support\UnitRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderSearchTest extends TestCase
{
    use RefreshDatabase;

    private UnitTerm $new;

    private UnitTerm $used;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->new = UnitTerm::factory()->create(['taxonomy' => UnitTerm::CONDITION, 'name' => 'Nieuw', 'slug' => 'nieuw']);
        $this->used = UnitTerm::factory()->create(['taxonomy' => UnitTerm::CONDITION, 'name' => 'Gebruikt', 'slug' => 'gebruikt']);
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * A unit of the /modulaire-units/ overview: published and made with the unit designer.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<UnitTerm>  $terms
     */
    private function composedUnit(array $attributes, array $terms): Unit
    {
        $unit = Unit::factory()->create($attributes + ['user_id' => $this->admin->id, 'excerpt' => null, 'content' => '<p>Een unit.</p>']);
        $unit->terms()->attach(collect($terms)->pluck('id'));

        return $unit;
    }

    public function test_header_shows_search_with_new_used_filter_and_suggestion_url(): void
    {
        $this->get(route('search'))
            ->assertOk()
            ->assertSee('class="mh-shopsearch mh-header__shopsearch"', false)
            ->assertSee('data-suggest-url="'.SiteUrl::route('search.suggestions').'"', false)
            ->assertSee('name="type" value="new"', false)
            ->assertSee('data-value="new"', false)
            ->assertSee('data-value="used"', false);
    }

    public function test_suggestions_match_title_description_and_term_names(): void
    {
        $canteenType = UnitTerm::factory()->create(['taxonomy' => UnitTerm::TYPE, 'name' => 'Kantine unit', 'slug' => 'kantine-unit']);

        $this->composedUnit(['title' => 'Kantine 20ft'], [$this->new]);
        $this->composedUnit(['title' => 'Schaftruimte', 'content' => '<p>Ingericht als kantine voor 12 man.</p>'], [$this->new]);
        $this->composedUnit(['title' => '6 x 3 unit'], [$this->new, $canteenType]);
        $this->composedUnit(['title' => 'Kantoorunit'], [$this->new]);

        $response = $this->getJson(route('search.suggestions', ['s' => 'kantine', 'type' => 'new']))
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonCount(3, 'units');

        $this->assertEqualsCanonicalizing(['Kantine 20ft', 'Schaftruimte', '6 x 3 unit'], array_column($response->json('units'), 'title'));
        $this->assertStringContainsString('type=new', $response->json('url'));
    }

    public function test_suggestions_carry_the_3d_view_of_a_configured_unit(): void
    {
        $unit = $this->composedUnit(['title' => 'Kantine 20ft', 'configuration' => UnitConfiguration::STARTER], [$this->new]);

        $response = $this->getJson(route('search.suggestions', ['s' => 'kantine', 'type' => 'new']))->assertOk();

        $this->assertSame($unit->viewer()['configuration'], $response->json('units.0.viewer.configuration'));
        $this->assertSame($unit->viewer()['dimensions'], $response->json('units.0.viewer.dimensions'));
        $this->assertSame(UnitRenderer::BACKDROPS, $response->json('backdrops'));
    }

    public function test_suggestions_follow_the_condition_filter(): void
    {
        $this->composedUnit(['title' => 'Kantine nieuw'], [$this->new]);
        $this->composedUnit(['title' => 'Kantine gebruikt'], [$this->used]);

        $this->getJson(route('search.suggestions', ['s' => 'kantine', 'type' => 'used']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('units.0.title', 'Kantine gebruikt');
    }

    public function test_unit_without_condition_counts_as_new(): void
    {
        $this->composedUnit(['title' => 'Basis Unit'], []);
        $this->composedUnit(['title' => 'Basis gebruikt'], [$this->used]);
        $this->composedUnit(['title' => 'Basis beide'], [$this->new, $this->used]);

        $new = $this->getJson(route('search.suggestions', ['s' => 'basis', 'type' => 'new']))->assertJsonPath('total', 2);
        $this->assertEqualsCanonicalizing(['Basis Unit', 'Basis beide'], array_column($new->json('units'), 'title'));

        $used = $this->getJson(route('search.suggestions', ['s' => 'basis', 'type' => 'used']))->assertJsonPath('total', 2);
        $this->assertEqualsCanonicalizing(['Basis gebruikt', 'Basis beide'], array_column($used->json('units'), 'title'));
    }

    public function test_every_word_has_to_match(): void
    {
        $this->composedUnit(['title' => 'Kantine 20ft'], [$this->new]);
        $this->composedUnit(['title' => 'Kantine 10ft'], [$this->new]);

        $this->getJson(route('search.suggestions', ['s' => 'kantine 20ft']))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('units.0.title', 'Kantine 20ft');
    }

    public function test_suggestions_skip_drafts_imported_units_and_short_terms(): void
    {
        $this->composedUnit(['title' => 'Kantine concept', 'status' => 'draft'], [$this->new]);
        Unit::factory()->create(['title' => 'Kantine uit WordPress'])->terms()->attach($this->new);

        $this->getJson(route('search.suggestions', ['s' => 'kantine']))->assertJsonPath('total', 0);
        $this->getJson(route('search.suggestions', ['s' => 'k']))->assertJsonPath('total', 0)->assertJsonPath('url', null);
    }

    public function test_search_page_uses_the_same_unit_search(): void
    {
        $this->composedUnit(['title' => 'Kantine nieuw'], [$this->new]);
        $this->composedUnit(['title' => 'Kantine gebruikt'], [$this->used]);

        $this->get(route('search', ['s' => 'kantine', 'type' => 'used']))
            ->assertOk()
            ->assertSee('Gebruikte units (1)')
            ->assertSee('Kantine gebruikt')
            ->assertDontSee('Kantine nieuw')
            ->assertSee('name="type" value="used"', false);
    }

    public function test_unknown_filter_falls_back_to_new_units(): void
    {
        $this->composedUnit(['title' => 'Sanitairunit'], [$this->new]);

        $this->get(route('search', ['s' => 'Sanitairunit', 'type' => 'iets-anders']))
            ->assertOk()
            ->assertSee('Nieuwe units (1)')
            ->assertSee('name="type" value="new"', false);
    }

    public function test_top_bar_shows_composer_account_link_and_both_languages(): void
    {
        $this->get(route('search'))
            ->assertOk()
            ->assertSee('class="mh-topbar"', false)
            ->assertSee('href="'.SiteUrl::route('unit-composer.public').'">Unit samenstellen</a>', false)
            ->assertSee('href="'.route('register').'">Account aanmaken</a>', false)
            ->assertSee('mh-topbar__language is-current', false)
            ->assertSee('hreflang="en"', false);
    }

    public function test_top_bar_hides_account_link_when_logged_in(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('search'))
            ->assertOk()
            ->assertDontSee('>Account aanmaken</a>', false);
    }

    public function test_search_page_shows_units_only_and_no_pages(): void
    {
        Page::factory()->create(['title' => 'Testpagina over de basis', 'content' => '<p>De basis van onze afspraken.</p>']);
        $this->composedUnit(['title' => 'Basis Unit'], []);

        $this->get(route('search', ['s' => 'basis']))
            ->assertOk()
            ->assertSee('Basis Unit')
            ->assertDontSee('Testpagina over de basis')
            ->assertDontSee('Pagina\'s en artikelen');
    }

    public function test_search_results_use_the_3d_unit_cards_with_a_help_block_to_contact(): void
    {
        $this->composedUnit(['title' => 'Basis Unit'], []);

        $this->get(route('search', ['s' => 'basis']))
            ->assertOk()
            ->assertSee('class="mh-unit-tile"', false)
            ->assertSee('<a class="mh-search-help" href="'.url('contact').'/">', false)
            ->assertSee('Hulp bij jouw keuze?');

        $this->get(route('search', ['s' => 'bestaatniet']))
            ->assertOk()
            ->assertSee('Geen units gevonden.')
            ->assertSee('class="mh-search-help"', false);
    }
}
