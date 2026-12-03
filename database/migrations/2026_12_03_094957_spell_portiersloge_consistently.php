<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Unit;
use App\Models\UnitTerm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;

/**
 * "Portiersloge" was also spelled "portierslodge" and "portierloge". This writes it as "portiersloge" everywhere: in
 * the texts of pages, posts, units and unit categories, and in the slugs of the unit /units/portierloge-3x3/ and the
 * category /unit-type/portierslodge/, whose old URLs get a 301. A word right after a "/" is part of a URL or a file
 * name (such as the rendered unit images) and stays as it is.
 */
return new class extends Migration
{
    /**
     * Wrong spelling followed by a capital P or a small p.
     */
    private const MISSPELLING = '/(?<![\w\/.-])([Pp])ortier(?:slodge|loge)(?!\w)/u';

    /**
     * Model => the text columns that may contain the word.
     *
     * @var array<class-string<Model>, list<string>>
     */
    private const TEXT_COLUMNS = [
        Page::class => ['title', 'excerpt', 'content', 'meta_title', 'meta_description'],
        Post::class => ['title', 'excerpt', 'content', 'meta_title', 'meta_description'],
        Unit::class => ['title', 'excerpt', 'content', 'featured_image_alt', 'meta_title', 'meta_description'],
        UnitTerm::class => ['name', 'description'],
    ];

    /**
     * [model, old slug, new slug, old path, new path].
     *
     * @var list<array{class-string<Model>, string, string, string, string}>
     */
    private const SLUGS = [
        [Unit::class, 'portierloge-3x3', 'portiersloge-3x3', '/units/portierloge-3x3', '/units/portiersloge-3x3/'],
        [UnitTerm::class, 'portierslodge', 'portiersloge', '/unit-type/portierslodge', '/unit-type/portiersloge/'],
    ];

    public function up(): void
    {
        foreach (self::SLUGS as [$model, $old, $new, $oldPath, $newPath]) {
            $record = $model::query()->where('slug', $old)->first();

            if ($record === null || $model::query()->where('slug', $new)->exists()) {
                continue;
            }

            $record->forceFill(['slug' => $new])->saveQuietly();
            Redirect::query()->firstOrCreate(['from_path' => Redirect::normalize($oldPath)], ['to_path' => $newPath, 'status_code' => 301]);
        }

        foreach (self::TEXT_COLUMNS as $model => $columns) {
            $model::query()->each(function (Model $record) use ($columns): void {
                $changes = [];

                foreach ($columns as $column) {
                    $value = $record->getRawOriginal($column);

                    if (! is_string($value)) {
                        continue;
                    }

                    // Links to the old URL ("/units/portierloge-3x3/") point straight to the new one; image paths such
                    // as "/units/portierloge-3x3-front.svg" have no slash after the slug and stay as they are.
                    $fixed = str_replace(
                        array_map(fn (array $slug): string => $slug[3].'/', self::SLUGS),
                        array_column(self::SLUGS, 4),
                        $value,
                    );
                    $fixed = (string) preg_replace(self::MISSPELLING, '$1ortiersloge', $fixed);

                    if ($fixed !== $value) {
                        $changes[$column] = $fixed;
                    }
                }

                if ($changes !== []) {
                    $record->forceFill($changes)->saveQuietly();
                }
            });
        }
    }

    /**
     * Restores the old slugs and removes their redirects; the corrected spelling in the texts stays.
     */
    public function down(): void
    {
        foreach (self::SLUGS as [$model, $old, $new, $oldPath, $newPath]) {
            if (! $model::query()->where('slug', $old)->exists()) {
                $model::query()->where('slug', $new)->first()?->forceFill(['slug' => $old])->saveQuietly();
            }

            Redirect::query()->where('from_path', Redirect::normalize($oldPath))->where('to_path', $newPath)->delete();
        }
    }
};
