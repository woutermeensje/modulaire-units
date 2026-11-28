<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\MediaUploader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('media:webp {--force : Ook afbeeldingen die al een WebP-versie hebben opnieuw omzetten}')]
#[Description('Maak WebP-versies van alle PNG- en JPEG-afbeeldingen in de mediabibliotheek (eenmalig voor bestaande uploads)')]
class GenerateWebpMedia extends Command
{
    public function handle(MediaUploader $uploader): int
    {
        $query = Media::query()->whereIn('mime_type', ['image/png', 'image/jpeg']);

        if (! $this->option('force')) {
            $query->where(fn ($query) => $query->whereNull('sizes')->orWhere('sizes', 'not like', '%"webp"%'));
        }

        $converted = 0;
        $failed = 0;

        $query->orderBy('id')->each(function (Media $media) use ($uploader, &$converted, &$failed): void {
            try {
                $uploader->generateWebp($media);
                $converted++;
                $this->components->twoColumnDetail($media->path, 'WebP');
            } catch (Throwable $exception) {
                $failed++;
                $this->components->twoColumnDetail($media->path, '<fg=red>'.$exception->getMessage().'</>');
            }
        });

        $this->components->info("{$converted} afbeeldingen omgezet naar WebP, {$failed} mislukt.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
