<?php

declare(strict_types=1);

namespace Magna\Seo\Events;

/**
 * A content plugin announcing that a subject it serves changed in public: it
 * went live, was edited while live, or stopped being visible.
 *
 * Core's entry events already tell SEO about entries. Content that does not
 * live in entries (blog posts, docs) has no such event, so its source plugin
 * dispatches this one instead — guarded on SEO being installed, the same way it
 * registers its subject source. SEO answers it exactly as it answers an entry
 * event: the URL goes into the IndexNow queue (when the site has opted in), and
 * the cached sitemaps and llms.txt are dropped so the change is discoverable
 * on the next crawl rather than after the cache TTL.
 *
 * A URL that now 404s belongs here too: IndexNow's contract is "this URL
 * changed, come and look", and a removed page is exactly what an engine should
 * re-fetch and drop.
 */
final readonly class SubjectChanged
{
    /**
     * @param  string  $url  Absolute public URL of the subject.
     * @param  string  $source  The announcing plugin, for logs (`magna-cms/blog`).
     */
    public function __construct(
        public string $url,
        public string $source = '',
    ) {}
}
