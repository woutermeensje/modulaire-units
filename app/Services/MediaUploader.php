<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores uploads on the public disk under media/{year}/{month}/ and creates the same size
 * variants WordPress used (thumbnail, medium, medium_large, large), so templates can pick a size.
 */
class MediaUploader
{
    /** @var array<string, array{0: int, 1: int, 2: bool}> size => [width, height, crop] */
    public const SIZES = [
        'thumbnail' => [150, 150, true],
        'medium' => [300, 300, false],
        'medium_large' => [768, 0, false],
        'large' => [1024, 1024, false],
    ];

    /** Widest WebP version of an original; hero images are shown at most this wide. */
    public const WEBP_MAX_WIDTH = 1920;

    public const WEBP_QUALITY = 78;

    public function store(UploadedFile $file, ?string $alt = null): string
    {
        $directory = 'media/'.now()->format('Y/m');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $basename = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'bestand';
        $filename = $this->uniqueName($directory, $basename, $extension);

        $path = $file->storeAs($directory, $filename, 'public');
        $mime = $file->getMimeType();

        $media = Media::query()->create([
            'path' => $path,
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'alt' => $alt,
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ]);

        if (str_starts_with((string) $mime, 'image/') && $mime !== 'image/svg+xml') {
            $this->generateSizes($media);
        }

        return $path;
    }

    public function generateSizes(Media $media): void
    {
        $disk = Storage::disk('public');
        $contents = $disk->get($media->path);
        $info = $contents === null ? false : @getimagesizefromstring($contents);

        if ($info === false) {
            return;
        }

        [$width, $height] = $info;
        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            return;
        }

        $sizes = [];
        foreach (self::SIZES as $name => [$maxWidth, $maxHeight, $crop]) {
            [$targetWidth, $targetHeight, $srcX, $srcY, $srcWidth, $srcHeight] = $this->dimensions($width, $height, $maxWidth, $maxHeight, $crop);

            if ($targetWidth >= $width && $targetHeight >= $height) {
                continue;
            }

            $variantPath = preg_replace('/(\.[a-z0-9]+)$/i', "-{$targetWidth}x{$targetHeight}$1", $media->path);
            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $targetWidth, $targetHeight, $srcWidth, $srcHeight);
            if (! $disk->put($variantPath, $this->encode($canvas, $info[2]))) {
                throw new RuntimeException("Afbeeldingsvariant opslaan mislukt: {$variantPath}");
            }
            imagedestroy($canvas);

            $sizes[$name] = $variantPath;
        }

        imagedestroy($source);

        $media->update(['width' => $width, 'height' => $height, 'sizes' => $sizes]);

        $this->generateWebp($media);
    }

    /**
     * Add a WebP version next to the original (as size "webp", at most WEBP_MAX_WIDTH wide) and next to every
     * PNG or JPEG size variant (as "{size}_webp"). Templates swap to these via Media::webpFor(); the original
     * files stay, because stored content may link to them.
     */
    public function generateWebp(Media $media): void
    {
        if (! function_exists('imagewebp') || ! in_array($media->mime_type, ['image/png', 'image/jpeg'], true)) {
            return;
        }

        $disk = Storage::disk('public');
        $sizes = $media->sizes ?? [];
        $sources = ['webp' => $media->path];

        foreach ($sizes as $name => $variantPath) {
            if (! str_ends_with($name, 'webp') && preg_match('/\.(png|jpe?g)$/i', $variantPath)) {
                $sources[$name.'_webp'] = $variantPath;
            }
        }

        foreach ($sources as $name => $sourcePath) {
            $contents = $disk->get($sourcePath);
            $image = $contents === null ? false : @imagecreatefromstring($contents);
            unset($contents);

            if ($image === false) {
                continue;
            }

            if ($name === 'webp' && imagesx($image) > self::WEBP_MAX_WIDTH) {
                $resized = imagescale($image, self::WEBP_MAX_WIDTH, -1, IMG_BICUBIC);
                imagedestroy($image);

                if ($resized === false) {
                    continue;
                }

                $image = $resized;
            }

            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);

            // "foto.png" becomes "foto.png.webp", so a "foto.jpg" in the same folder can't get the same WebP file.
            $webpPath = $sourcePath.'.webp';

            if (! $disk->put($webpPath, $this->encode($image, IMAGETYPE_WEBP))) {
                throw new RuntimeException("WebP-versie opslaan mislukt: {$webpPath}");
            }

            imagedestroy($image);
            $sizes[$name] = $webpPath;
        }

        $media->update(['sizes' => $sizes]);
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int}
     */
    private function dimensions(int $width, int $height, int $maxWidth, int $maxHeight, bool $crop): array
    {
        if ($crop) {
            $ratio = max($maxWidth / $width, $maxHeight / $height);
            $srcWidth = (int) round($maxWidth / $ratio);
            $srcHeight = (int) round($maxHeight / $ratio);

            return [$maxWidth, $maxHeight, (int) (($width - $srcWidth) / 2), (int) (($height - $srcHeight) / 2), $srcWidth, $srcHeight];
        }

        $ratio = min($maxWidth / $width, $maxHeight > 0 ? $maxHeight / $height : INF, 1);

        return [(int) round($width * $ratio), (int) round($height * $ratio), 0, 0, $width, $height];
    }

    private function encode(\GdImage $image, int $type): string
    {
        ob_start();

        try {
            $saved = match ($type) {
                IMAGETYPE_PNG => imagepng($image, null, 8),
                IMAGETYPE_WEBP => imagewebp($image, null, self::WEBP_QUALITY),
                IMAGETYPE_GIF => imagegif($image),
                default => imagejpeg($image, null, 82),
            };

            if (! $saved) {
                throw new RuntimeException('Afbeeldingsvariant genereren mislukt.');
            }

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function uniqueName(string $directory, string $basename, string $extension): string
    {
        $name = "{$basename}.{$extension}";
        $counter = 1;

        while (Storage::disk('public')->exists("{$directory}/{$name}")) {
            $name = "{$basename}-".$counter++.".{$extension}";
        }

        return $name;
    }
}
