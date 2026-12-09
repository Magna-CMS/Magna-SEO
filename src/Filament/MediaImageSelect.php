<?php

declare(strict_types=1);

namespace Magna\Seo\Filament;

use Filament\Forms\Components\Select;
use Magna\Media\Media;

/**
 * A searchable picker over the media library's raster images, storing the
 * media id. Shared by the site settings (logo, icon, default social image) and
 * the per-entry SEO panel (Open Graph and Twitter images), so every image SEO
 * stores is picked the same way and described the same way.
 *
 * SVG is left out: no social network renders one as a share card.
 *
 * An id that no longer resolves — a deleted image, a path typed into an old
 * free-text field — still shows (as "Not in the media library") and still
 * validates, so the rest of the form can be saved around it.
 */
final class MediaImageSelect
{
    public static function make(string $name, string $label): Select
    {
        $describe = static fn (Media $media): string => $media->original_filename
            .(($media->width !== null && $media->height !== null) ? " — {$media->width} × {$media->height}" : '')
            .' — '.number_format($media->size / 1024).' KB';

        $images = static fn () => Media::query()
            ->where('mime_type', 'like', 'image/%')
            ->where('mime_type', '!=', 'image/svg+xml')
            ->latest()
            ->limit(50);

        return Select::make($name)
            ->label($label)
            ->searchable()
            ->native(false)
            ->options(static fn (): array => $images()->get()->mapWithKeys(
                static fn (Media $media): array => [$media->id => $describe($media)],
            )->all())
            ->getSearchResultsUsing(static fn (string $search): array => $images()
                ->where(static fn ($query) => $query
                    ->where('original_filename', 'like', '%'.$search.'%')
                    ->orWhere('alt', 'like', '%'.$search.'%'))
                ->get()
                ->mapWithKeys(static fn (Media $media): array => [$media->id => $describe($media)])
                ->all())
            ->getOptionLabelUsing(static function (mixed $value) use ($describe): ?string {
                if (! is_string($value) || trim($value) === '') {
                    return null;
                }

                $media = Media::query()->whereKey($value)->first();

                return $media instanceof Media ? $describe($media) : 'Not in the media library: '.$value;
            });
    }
}
