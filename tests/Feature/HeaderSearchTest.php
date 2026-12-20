<?php

namespace Tests\Feature;

use App\Models\Unit;
use App\Models\UsedListing;
use App\Models\User;
use App\Support\SiteUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_shows_search_with_new_used_filter(): void
    {
        $this->get(route('search'))
            ->assertOk()
            ->assertSee('class="mh-shopsearch mh-header__shopsearch"', false)
            ->assertSee('name="type" value="new"', false)
            ->assertSee('data-value="new"', false)
            ->assertSee('data-value="used"', false);
    }

    public function test_new_filter_searches_catalogue_units_only(): void
    {
        Unit::factory()->create(['title' => 'Kantoorunit nieuw']);
        UsedListing::factory()->create(['title' => 'Kantoorunit gebruikt']);

        $this->get(route('search', ['s' => 'Kantoorunit', 'type' => 'new']))
            ->assertOk()
            ->assertSee('Kantoorunit nieuw')
            ->assertDontSee('Kantoorunit gebruikt');
    }

    public function test_used_filter_searches_published_used_listings_only(): void
    {
        Unit::factory()->create(['title' => 'Kantoorunit nieuw']);
        UsedListing::factory()->create(['title' => 'Unit te koop', 'brand' => 'Containex']);
        UsedListing::factory()->pending()->create(['title' => 'Niet goedgekeurd', 'brand' => 'Containex']);

        $this->get(route('search', ['s' => 'Containex', 'type' => 'used']))
            ->assertOk()
            ->assertSee('Unit te koop')
            ->assertDontSee('Niet goedgekeurd')
            ->assertDontSee('Kantoorunit nieuw')
            ->assertSee('name="type" value="used"', false);
    }

    public function test_unknown_filter_falls_back_to_new_units(): void
    {
        Unit::factory()->create(['title' => 'Sanitairunit']);

        $this->get(route('search', ['s' => 'Sanitairunit', 'type' => 'iets-anders']))
            ->assertOk()
            ->assertSee('Sanitairunit')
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
}
