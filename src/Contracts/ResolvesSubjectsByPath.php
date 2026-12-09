<?php

declare(strict_types=1);

namespace Magna\Seo\Contracts;

use Magna\Seo\Registry\SeoSourceRegistry;
use Magna\Seo\Subjects\SeoSubject;

/**
 * An optional companion to {@see SeoSubjectSource} for content served at URLs
 * the renderer does not own — a plugin's frontend pages, mounted by a site
 * renderer that has never heard of the plugin.
 *
 * The renderer knows only the path it is drawing. It asks the
 * {@see SeoSourceRegistry} who owns that path, and the source that does
 * answers with the full subject — the same one its sitemap entry is built
 * from — so a blog post drawn in the site shell carries its article
 * metadata, author and image without the renderer learning what a blog post
 * is. A source that does not recognise the path answers null and the next one
 * is asked.
 *
 * Additive: a source that does not implement this keeps working exactly as
 * before; its URLs simply get the renderer's minimal subject.
 */
interface ResolvesSubjectsByPath
{
    /**
     * The subject served at a site-relative path, or null when the path is not
     * this source's or names nothing a visitor may see.
     *
     * @param  string  $path  Site-relative, leading slash, locale prefix included, no query string.
     * @param  int  $page  The listing page being drawn (1 when the request is not paginated).
     *                     A paginated subject's URL is that page's own URL, so each page is
     *                     self-canonical.
     */
    public function subjectForPath(string $path, int $page = 1): ?SeoSubject;
}
