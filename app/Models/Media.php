<?php

namespace App\Models;

use App\Support\SiteUrl;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['wp_id', 'path', 'disk', 'title', 'alt', 'caption', 'mime_type', 'width', 'height', 'size', 'sizes'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    /** @var array<string, string>|null */
    private static ?array $webpMap = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sizes' => 'array',
        ];
    }

    public function url(?string $size = null): string
    {
        $path = $size !== null ? ($this->sizes[$size] ?? $this->path) : $this->path;

        return SiteUrl::media($path);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    /**
     * Find the best matching size variant for a stored path, e.g. "large" for card images.
     */
    public static function variant(?string $path, string $size): ?string
    {
        if ($path === null) {
            return null;
        }

        $media = static::query()->where('path', $path)->first();

        return $media?->sizes[$size] ?? $path;
    }

    /**
     * WebP version of a stored path (original or size variant), if one was generated.
     * The original's WebP is stored as size "webp", a variant's as "{size}_webp".
     */
    public static function webpFor(string $path): ?string
    {
        return static::webpMap()[$path] ?? null;
    }

    /**
     * @return array<string, string> stored path => WebP path, loaded once per request
     */
    private static function webpMap(): array
    {
        if (static::$webpMap !== null) {
            return static::$webpMap;
        }

        $map = [];

        foreach (static::query()->where('sizes', 'like', '%webp%')->get(['path', 'sizes']) as $media) {
            $sizes = $media->sizes ?? [];

            if (isset($sizes['webp'])) {
                $map[$media->path] = $sizes['webp'];
            }

            foreach ($sizes as $name => $variantPath) {
                if (! str_ends_with($name, 'webp') && isset($sizes[$name.'_webp'])) {
                    $map[$variantPath] = $sizes[$name.'_webp'];
                }
            }
        }

        return static::$webpMap = $map;
    }

    protected static function booted(): void
    {
        $forgetWebpMap = function (): void {
            static::$webpMap = null;
        };

        static::saved($forgetWebpMap);
        static::deleted($forgetWebpMap);

        static::deleting(function (Media $media): void {
            $disk = Storage::disk($media->disk);
            $disk->delete(array_values(array_unique(array_merge([$media->path], array_values($media->sizes ?? [])))));
        });
    }
}
