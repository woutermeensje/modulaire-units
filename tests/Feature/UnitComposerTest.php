<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use App\Services\UnitDesigner;
use App\Support\UnitConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class UnitComposerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_open_the_composer_test_environment(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.unit-composer'))
            ->assertOk()
            ->assertSee('Unit samenstellen (test)')
            ->assertSee('data-composer', false)
            ->assertSee('data-preview-url="'.route('admin.units.preview').'"', false)
            ->assertSee('Kopieer link')
            ->assertSee('Bewerken met AI')
            ->assertDontSee('Genereer met AI')
            ->assertDontSee('Geen configuratie')
            ->assertDontSee('name="photos_3d_enabled"', false);

        $this->actingAs(User::factory()->create())->get(route('admin.unit-composer'))->assertForbidden();
    }

    public function test_customers_can_compose_a_unit_in_their_account(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('dashboard'))->assertOk()->assertSee(route('unit-composer'), false);

        $this->actingAs($customer)->get(route('unit-composer'))
            ->assertOk()
            ->assertSee('Unit samenstellen')
            ->assertDontSee('Unit samenstellen (test)')
            ->assertSee('data-preview-url="'.route('unit-composer.preview').'"', false)
            ->assertSee('data-configurator-quote data-quote-url="'.route('unit-composer.quote').'">', false)
            ->assertSee('data-configurator-share-copy', false)
            ->assertDontSee('data-design-url', false)
            ->assertDontSee('Bewerken met AI')
            ->assertDontSee('Unit toevoegen aan producten');

        $this->actingAs($customer)->post(route('unit-composer.preview'), ['configuration' => ['size' => '3x3']])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_the_account_composer_has_no_ai(): void
    {
        $this->mock(UnitDesigner::class, fn (MockInterface $mock) => $mock->shouldNotReceive('design'));

        $this->actingAs(User::factory()->create())
            ->postJson('/account/unit-samenstellen/ontwerpen', ['description' => 'Maak de wanden blauw'])
            ->assertStatus(405);
    }

    public function test_anyone_can_compose_a_unit_on_the_public_page_without_ai(): void
    {
        $this->mock(UnitDesigner::class, fn (MockInterface $mock) => $mock->shouldNotReceive('design'));

        $this->get('/unit-samensteller/')
            ->assertOk()
            ->assertSee('Unit samenstellen')
            ->assertSee('data-composer', false)
            ->assertSee('data-preview-url="/unit-samensteller/voorbeeld"', false)
            ->assertSee('Kopieer link')
            ->assertDontSee('data-design-url', false)
            ->assertDontSee('Bewerken met AI')
            ->assertDontSee('data-configurator-generate', false)
            ->assertSee('aria-label="Legenda"', false)
            ->assertSee('Raam (180 cm)')
            ->assertSee('Deur (87,5 cm)')
            ->assertSee('name="configuration[interior][]" value="airco"', false)
            ->assertDontSee('name="configuration[interior][]" value="heater"', false)
            ->assertSee('data-configurator-view="interior"', false)
            ->assertDontSee('id="configuration_background"', false);

        $this->get('/unit-samensteller/')->assertSee('data-configurator-quote data-quote-url="/unit-samensteller/offerte">', false);

        $this->post(route('unit-composer.public.preview'), ['configuration' => ['size' => '3x3']])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $this->postJson('/unit-samensteller/ontwerpen', ['description' => 'Maak de wanden blauw'])->assertStatus(405);
    }

    public function test_the_public_page_reads_a_shared_composition(): void
    {
        $encoded = strtr(base64_encode((string) json_encode(['size' => '3x3', 'floors' => 2])), '+/', '-_');

        $this->get('/unit-samensteller/?'.UnitConfiguration::SHARE_KEY.'='.$encoded)
            ->assertOk()
            ->assertSee('<option value="2" selected>2 lagen (gestapeld)</option>', false)
            ->assertSee('data-configurator-quote data-quote-url="/unit-samensteller/offerte">', false);
    }

    public function test_the_public_page_shows_the_seo_text_and_meta_of_the_unit_samensteller_page(): void
    {
        Page::factory()->create([
            'slug' => 'unit-samensteller',
            'content' => '<h2>Zelf een unit samenstellen</h2><p>Uitleg over de samensteller</p>',
            'meta_title' => 'Modulaire unit samenstellen in 3D',
            'meta_description' => 'Stel online je eigen unit samen.',
        ]);

        $this->get('/unit-samensteller/')
            ->assertOk()
            ->assertSee('<div class="unit-composer__seo-text page-content text-content">', false)
            ->assertSee('<aside class="unit-composer__seo-form">', false)
            ->assertSee('id="informatie-aanvragen"', false)
            ->assertSee('<h2>Zelf een unit samenstellen</h2>', false)
            ->assertSee('<title>Modulaire unit samenstellen in 3D</title>', false)
            ->assertSee('Stel online je eigen unit samen.')
            ->assertSee('data-composer', false);
    }

    public function test_the_public_page_has_no_seo_text_without_a_published_page(): void
    {
        $this->get('/unit-samensteller/')->assertOk()->assertDontSee('unit-composer__seo', false);

        Page::factory()->create(['slug' => 'unit-samensteller', 'content' => '<p>Concepttekst</p>', 'status' => 'draft']);

        $this->get('/unit-samensteller/')->assertOk()->assertDontSee('Concepttekst');
    }

    public function test_the_english_composer_does_not_show_the_untranslated_dutch_seo_text(): void
    {
        Page::factory()->create(['slug' => 'unit-samensteller', 'content' => '<p>Alleen Nederlandse tekst</p>']);

        $this->get('/en/unit-composer/')->assertOk()->assertDontSee('Alleen Nederlandse tekst');
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('unit-composer'))->assertRedirect(route('login'));
        $this->post(route('unit-composer.preview'), ['configuration' => ['size' => '3x3']])->assertRedirect(route('login'));
    }

    public function test_a_composition_is_read_from_the_link(): void
    {
        $composition = ['size' => '3x3', 'modules' => 3, 'background' => 'site', 'walls' => ['right' => ['door']]];
        $encoded = strtr(base64_encode((string) json_encode($composition)), '+/', '-_');

        $this->actingAs(User::factory()->create())
            ->get(route('unit-composer', [UnitConfiguration::SHARE_KEY => $encoded]))
            ->assertOk()
            ->assertSee('<option value="3x3" selected>', false)
            ->assertSee('<option value="3" selected>3 units gekoppeld</option>', false)
            ->assertSee('<input type="hidden" name="configuration[background]" value="site">', false)
            ->assertSee('3 gekoppelde units van 3 x 3 meter (3 x 9 meter)');
    }

    public function test_customers_start_from_an_anthracite_6x3_with_two_windows_and_a_door_on_the_right(): void
    {
        $this->assertSame(UnitConfiguration::normalize(UnitConfiguration::STARTER), UnitConfiguration::fromShareCode('geen-geldige-samenstelling'));

        $response = $this->actingAs(User::factory()->create())
            ->get(route('unit-composer'))
            ->assertOk()
            ->assertSee('<option value="6x3" selected>', false)
            ->assertSee('name="configuration[colors][cladding]" value="#383e42" checked', false)
            ->assertDontSee('name="configuration[colors][frame]"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'name="configuration[walls][right][]" value="door"'));
        $this->assertSame(4, substr_count($response->getContent(), 'name="configuration[walls][front][]" value="window"'), 'Two windows of two slots each.');
    }

    public function test_the_home_page_shows_the_public_composer_below_the_hero(): void
    {
        $this->mock(UnitDesigner::class, fn (MockInterface $mock) => $mock->shouldNotReceive('design'));
        Page::factory()->create(['slug' => '', 'template' => 'landing', 'hero' => ['title' => 'Modulaire Units'], 'content' => '<p>Welkom bij de modulaire units</p>']);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['mh-home-intro__title', 'Stel je eigen unit samen', 'data-composer', 'Welkom bij de modulaire units'], false)
            ->assertSee('data-preview-url="/unit-samensteller/voorbeeld"', false)
            ->assertDontSee('Type gebruik')
            ->assertDontSee('Bewerken met AI');

        Page::factory()->create(['slug' => 'contact']);
        $this->get('/contact/')->assertOk()->assertDontSee('data-composer', false);
    }

    public function test_the_use_of_the_unit_is_no_longer_asked_but_still_kept_from_older_links(): void
    {
        $encoded = UnitConfiguration::toShareCode(UnitConfiguration::normalize(['size' => '3x3', 'usage' => ['kantine', 'kantoor', 'onbekend']]));

        $this->assertSame(['kantoor', 'kantine'], UnitConfiguration::fromShareCode($encoded)['usage']);
        $this->assertArrayNotHasKey('usage', UnitConfiguration::normalize(['size' => '3x3']));

        $this->get('/unit-samensteller/?'.UnitConfiguration::SHARE_KEY.'='.$encoded)
            ->assertOk()
            ->assertDontSee('name="configuration[usage][]"', false);

        $this->postJson(route('unit-composer.quote'), ['configuration' => ['size' => '3x3', 'usage' => ['onbekend']]])->assertUnprocessable();
        $this->postJson(route('unit-composer.quote'), ['configuration' => ['size' => '3x3', 'usage' => ['kantoor', 'kantine']]])->assertOk();

        $this->get('/mijn-offerte/')->assertSee('gebruik: kantoor, kantine');
    }

    public function test_the_public_composer_offers_airco_toilet_and_kitchen_but_not_uncertain_items(): void
    {
        $encoded = UnitConfiguration::toShareCode(UnitConfiguration::normalize(['size' => '6x3', 'interior' => ['airco', 'toilet'], 'tentative' => ['airco']]));

        $this->get('/unit-samensteller/?'.UnitConfiguration::SHARE_KEY.'='.$encoded)
            ->assertOk()
            ->assertSee('name="configuration[interior][]" value="airco" checked', false)
            ->assertSee('name="configuration[interior][]" value="toilet" checked', false)
            ->assertSee('name="configuration[interior][]" value="kitchen"', false)
            ->assertSee('Elektrische verwarming zit standaard in elke unit.')
            ->assertDontSee('data-configurator-tentative', false)
            ->assertDontSee('>optie<', false);

        $this->actingAs(User::factory()->create())->get(route('unit-composer'))
            ->assertOk()
            ->assertSee('name="configuration[interior][]" value="toilet"', false)
            ->assertDontSee('data-configurator-tentative', false);
    }

    public function test_a_bar_to_add_the_unit_to_the_quote_is_ready_for_when_the_unit_is_edited(): void
    {
        $this->get('/unit-samensteller/')
            ->assertOk()
            ->assertSee('<div class="unit-quote-bar" data-configurator-quote-bar hidden>', false)
            ->assertSee('Unit toevoegen aan offerte');

        $this->actingAs(User::factory()->create())->get(route('unit-composer'))->assertSee('data-configurator-quote-bar', false);
        $this->actingAs(User::factory()->admin()->create())->get(route('quote-composer'))->assertSee('data-configurator-quote-bar', false);

        // Admins add a composed unit to the products instead, so they get no quote bar there.
        $this->actingAs(User::factory()->admin()->create())->get(route('unit-composer'))->assertDontSee('data-configurator-quote-bar', false);
    }
}
