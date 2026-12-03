<?php

namespace App\Services\Content;

use App\Models\Page;
use App\Models\Unit;
use App\Support\SiteUrl;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Text;
use Illuminate\Database\Eloquent\Collection;

/**
 * Turns the (imported Elementor) content of a /huren/, /kopen/ or /verkopen/ page into the parts of the offer landing layout:
 * a hero image, a heading with the body text, and the remaining dynamic blocks such as a form.
 */
class OfferLanding
{
    /**
     * Top-level pages that, together with their subpages, use this layout.
     *
     * @var list<string>
     */
    public const SECTIONS = ['huren', 'kopen', 'verkopen'];

    /**
     * The section for organisations that sell their used units to us; it has no rent or buy counterpart.
     */
    public const SALE_SECTION = 'verkopen';

    /**
     * Pages whose text opens with its own introduction: they skip the fixed platform line and the heading above the text.
     *
     * @var list<string>
     */
    public const OWN_INTRO_PATHS = ['huren', 'huren/kantines'];

    /**
     * Subpages whose rent and buy versions have a different slug: slug => slug of the counterpart.
     *
     * @var array<string, string>
     */
    private const COUNTERPART_SLUGS = ['kantines' => 'kantine', 'kantine' => 'kantines'];

    public function __construct(private ShortcodeRenderer $shortcodes, private ExampleUnits $exampleUnits) {}

    public static function appliesTo(Page $page): bool
    {
        return static::section($page) !== null;
    }

    /**
     * The section ("huren", "kopen" or "verkopen") a page belongs to, or null when it is not an offer page.
     */
    public static function section(Page $page): ?string
    {
        $section = explode('/', (string) $page->source('path'))[0];

        return in_array($section, self::SECTIONS, true) ? $section : null;
    }

    /**
     * The overview pages /huren/ and /kopen/ list their subpages; a subpage gets the example units that fit it.
     *
     * @return array{section: string, heading: string, body: string, blocks: list<string>, image: ?string, counterpart: ?Page, own_intro: bool, subpages: Collection<int, Page>, units: Collection<int, Unit>}
     */
    public function build(Page $page): array
    {
        $section = (string) static::section($page);
        $isOverview = $page->source('path') === $section;
        $otherSection = $section === 'huren' ? 'kopen' : 'huren';
        $slug = (string) $page->source('slug');

        return [
            'section' => $section,
            ...$this->article($page),
            'image' => $this->heroImage($page),
            'counterpart' => $section === self::SALE_SECTION ? null : Page::query()->published()
                ->where('path', $isOverview ? $otherSection : $otherSection.'/'.(self::COUNTERPART_SLUGS[$slug] ?? $slug))
                ->first(),
            'own_intro' => in_array($page->source('path'), self::OWN_INTRO_PATHS, true),
            'subpages' => $isOverview && $section !== self::SALE_SECTION
                ? $page->children()->published()->get()->filter(fn (Page $child): bool => $child->hasTranslation())->values()
                : new Collection,
            'units' => $this->exampleUnits->forPage($page),
        ];
    }

    /**
     * The text column of the layout: the first heading of the content, the rest of the text, and the standalone
     * shortcodes (such as a form) that are shown below it. Also used by option pages (template "option").
     *
     * @return array{heading: string, body: string, blocks: list<string>}
     */
    public function article(Page $page): array
    {
        [$body, $shortcodes] = $this->extract((string) $page->content);

        $heading = $page->title;

        if (preg_match('/^\s*<(h[12])[^>]*>(.*?)<\/\1>/is', $body, $match)) {
            $heading = trim(html_entity_decode(strip_tags($match[2])), " \t\n\r\0\x0B\u{A0}");
            $body = substr($body, strlen($match[0]));
        }

        return [
            'heading' => $heading,
            'body' => $this->shortcodes->render(trim($body), $page),
            'blocks' => array_values(array_filter(array_map(
                fn (string $shortcode): string => trim($this->shortcodes->render($shortcode, $page)),
                $shortcodes,
            ))),
        ];
    }

    /**
     * Split the content into body HTML and standalone shortcodes. Elementor markup is flattened to its widgets;
     * sections with a background image (the old banners) and buttons are dropped, the new layout has its own.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function extract(string $content): array
    {
        if (! str_contains($content, 'elementor-widget')) {
            $pattern = '/\[('.implode('|', ShortcodeRenderer::SHORTCODES).')[^\]]*\]/i';
            preg_match_all($pattern, $content, $matches);

            return [(string) preg_replace($pattern, '', $content), $matches[0]];
        }

        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$content.'</body></html>', LIBXML_NOERROR);
        $body = '';
        $shortcodes = [];

        foreach ($document->querySelectorAll('.elementor-widget') as $widget) {
            if ($widget->closest('section[style*="background-image"]')) {
                continue;
            }

            match (true) {
                $widget->classList->contains('elementor-widget-shortcode') => $shortcodes[] = trim($widget->textContent),
                $widget->classList->contains('elementor-widget-heading') => $body .= $this->heading($widget),
                $widget->classList->contains('elementor-widget-text-editor'),
                $widget->classList->contains('elementor-widget-image') => $body .= $widget->innerHTML,
                default => null,
            };
        }

        // Shortcodes placed after the Elementor markup (e.g. [werkwijze] on /over-ons/) are blocks as well.
        $pattern = '/\[('.implode('|', ShortcodeRenderer::SHORTCODES).')[^\]]*\]/i';

        foreach ($document->body->childNodes as $node) {
            if ($node instanceof Text && preg_match_all($pattern, $node->textContent, $matches)) {
                array_push($shortcodes, ...$matches[0]);
            }
        }

        return [$body, array_values(array_filter($shortcodes))];
    }

    private function heading(Element $widget): string
    {
        $title = $widget->querySelector('.elementor-heading-title');

        if (! $title) {
            return '';
        }

        $tag = in_array(strtolower($title->tagName), ['h2', 'h3', 'h4'], true) ? strtolower($title->tagName) : 'h2';

        return '<'.$tag.'>'.e(trim($title->textContent)).'</'.$tag.'>';
    }

    private function heroImage(Page $page): ?string
    {
        $image = $page->hero['image'] ?? $page->featured_image;

        if (! $image && preg_match("/background-image:\s*url\('?([^')]+)'?\)/", (string) $page->content, $match)) {
            $image = $match[1];
        }

        return SiteUrl::media($image);
    }
}
