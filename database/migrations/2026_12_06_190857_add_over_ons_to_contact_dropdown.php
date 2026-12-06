<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * The main menu gets shorter: Over Ons is added to the Contact dropdown, and Blog and FAQ move from the top level into
 * that dropdown. A link that is already in the dropdown, or that was moved elsewhere in the CMS, is left alone.
 */
return new class extends Migration
{
    private const CONTACT_URL = '/contact/';

    /**
     * Order of the Contact dropdown after this migration (URL => label). Links not listed here keep their place at the end.
     *
     * @var array<string, string>
     */
    private const DROPDOWN = [
        '/over-ons/' => 'Over Ons',
        '/ons-team/' => 'Ons Team',
        '/vacatures/' => 'Werken bij',
        '/blog/' => 'Blog',
        '/faq/' => 'FAQ',
        '/registreren' => 'Account aanmaken',
    ];

    /**
     * Top-level items that move into the dropdown.
     *
     * @var list<string>
     */
    private const MOVED = ['/blog/', '/faq/'];

    public function up(): void
    {
        $contact = $this->contact();

        if ($contact === null) {
            return;
        }

        if (! MenuItem::query()->where('menu', 'main')->where('url', '/over-ons/')->exists()) {
            MenuItem::query()->create([
                'menu' => 'main',
                'parent_id' => $contact->id,
                'label' => self::DROPDOWN['/over-ons/'],
                'url' => '/over-ons/',
                'sort' => 0,
            ]);
        }

        MenuItem::query()->where('menu', 'main')->whereNull('parent_id')->whereIn('url', self::MOVED)
            ->update(['parent_id' => $contact->id]);

        $this->sortDropdown($contact);
    }

    public function down(): void
    {
        $contact = $this->contact();

        if ($contact === null) {
            return;
        }

        $contact->children()->where('url', '/over-ons/')->delete();

        foreach (self::MOVED as $index => $url) {
            $contact->children()->where('url', $url)->update([
                'parent_id' => null,
                'sort' => (int) $contact->sort + $index,
            ]);
        }

        $contact->update(['sort' => (int) $contact->sort + count(self::MOVED)]);
        $this->sortDropdown($contact);
    }

    private function contact(): ?MenuItem
    {
        return MenuItem::query()->where('menu', 'main')->whereNull('parent_id')->where('url', self::CONTACT_URL)->first();
    }

    /**
     * Numbers the dropdown in the order of DROPDOWN; other links follow in their current order.
     */
    private function sortDropdown(MenuItem $contact): void
    {
        $order = array_keys(self::DROPDOWN);

        $contact->children()->get()
            ->sortBy(fn (MenuItem $item): array => [
                in_array($item->url, $order, true) ? array_search($item->url, $order, true) : count($order),
                $item->sort,
            ])
            ->values()
            ->each(fn (MenuItem $item, int $index) => $item->update(['sort' => $index]));
    }
};
