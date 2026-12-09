# Integrating a content plugin with Magna SEO

SEO knows nothing about your models. It knows about **subjects**: immutable
descriptions of one indexable thing. You describe your content once, and meta,
Open Graph, structured data, sitemaps, hreflang, scans and content analysis all
follow from it.

## The whole contract

Implement `Magna\Seo\Contracts\SeoSubjectSource`:

```php
interface SeoSubjectSource
{
    public function handle(): string;                 // 'articles' — also the sitemap file name
    public function label(): string;                  // 'Articles' — shown in admin surfaces
    public function resolve(string $id): ?SeoSubject; // one subject, or null
    public function chunk(callable $callback, int $size = 500): void; // stream all indexable subjects
    public function modelClass(): ?string;            // the Eloquent model overrides attach to
}
```

`handle()` must be lowercase and dash-separated, and must not end in a number —
it becomes a sitemap file name, where a trailing `-2` means "page 2".

`chunk()` must actually chunk. It is used to build sitemaps and run scans, and a
source that loads its whole table into memory will take the site down on a large
install, not merely be slow.

## Registering without depending on SEO

Register from your plugin's `boot()`, guarded, so your plugin works whether or
not SEO is installed:

```php
if (class_exists(SeoSourceRegistry::class)) {
    $this->app->afterResolving(
        SeoSourceRegistry::class,
        fn (SeoSourceRegistry $registry) => $registry->has('articles')
            ?: $registry->register(new ArticleSubjectSource),
    );
}
```

`afterResolving` makes registration order-independent, and the `has()` check makes
it idempotent — both matter because plugins boot in an order you do not control.

## Building a subject

```php
new SeoSubject(
    key: 'article:'.$article->id,   // stable, source-scoped identity
    type: SubjectType::Article,     // drives og:type and the schema.org subtype
    url: $this->urlFor($article),   // absolute; '' means "not publicly renderable"
    title: $article->title,
    locale: $article->locale,
    indexable: $article->isPublished(),
    updatedAt: $article->updated_at->toDateTimeImmutable(),
    plainText: strip_tags($article->body),
    excerpt: $article->excerpt,
    publishedAt: $article->published_at?->toDateTimeImmutable(),
    alternates: ['fr' => 'https://example.com/fr/…'],  // locale => URL, for hreflang
    images: [new SeoImage(url: $url, width: 1200, height: 630, alt: 'Alt')],
    breadcrumbs: [new SeoCrumb('Home', 'https://example.com/'), new SeoCrumb('Article')],
    author: new SeoAuthor('Jane Doe', url: 'https://example.com/authors/jane'),
    raw: ['html' => $article->body],  // opt-in extras; see below
    modelId: (string) $article->id,   // lets collection callers bulk-load overrides
);
```

Two fields are worth dwelling on.

**`url`.** An empty URL is not a missing value, it is a statement: this content
is not publicly renderable. Such subjects get no canonical, are excluded from
sitemaps, and resolve to `noindex`. Never invent a URL to fill the field.

**`modelId`.** Without it, collection callers cannot pair a subject with its
per-entity override, so a page an editor marked `noindex` would still appear in
your sitemap. With it, overrides are bulk-loaded one query per chunk.

### Optional `raw` keys

| Key | Effect |
| --- | --- |
| `html` | Body markup. Enables the structural analysis checks (headings, links, alt text) and the orphan-page scan. |
| `meta_title` | The full search title your source publishes in place of `title`. Content analysis scores it when no SEO override is set. |
| `schema_type` | A more precise Article subtype: `NewsArticle`, `TechArticle`, … |
| `faq` | `[['question' => …, 'answer' => …], …]` — emits a `FAQPage` node. |
| `howto` | `['name' => …, 'steps' => [...]]` — emits a `HowTo` node. |
| `article_section` | (1.3) An article's section, e.g. its category: `article:section` and `articleSection`. |
| `keywords` | (1.3) A list of strings, e.g. its tags: the article node's `keywords`. |
| `series` | (1.3) `['name' => …, 'url' => …?]` — the article's `isPartOf` `CreativeWorkSeries`. |
| `pagination` | (1.3) `['prev' => url\|null, 'next' => url\|null]` — `<link rel="prev/next">` for one page of a listing. |
| `feeds` | (1.3) `[['url' => …, 'title' => …], …]` — `<link rel="alternate" type="application/rss+xml">`. |
| `collection_type` | (1.3) `'Blog'` on an `Archive` subject adds a `Blog` node; every `Archive` subject's page node is a `CollectionPage`. |
| `items` | (1.3) `[['title' => …, 'url' => …], …]` — the posts a `Blog` node lists. |

An `Article` subject's `author` also becomes `article:author` (its URL when it
has one, its name otherwise).

## Content served at URLs you do not render (1.3)

When your plugin's pages are drawn by a site renderer (Magna Pages mounts
plugin frontend pages in its shell), the renderer only knows the path. Implement
`Magna\Seo\Contracts\ResolvesSubjectsByPath` on your source as well:

```php
public function subjectForPath(string $path, int $page = 1): ?SeoSubject;
```

`$path` is site-relative with a leading slash and the locale prefix kept, no
query string; `$page` is the listing page being drawn. Return the same subject
your sitemap uses (or null when the path is not yours). The renderer calls
`SeoSourceRegistry::resolvePath()`, which asks each such source in handle order
and returns a `ResolvedSubject` (source + subject); it then loads the subject's
stored override from `modelClass()` + `modelId` and applies it in full. A source
that throws is logged and skipped.

`Magna\Seo\Contracts\ProvidesFeeds` (`feeds(): list<{title, url}>`) lists your
syndication feeds in your `llms.txt` section.

Both are additive: a source without them works exactly as before. A source that
implements them must only be declared against SEO 1.3 or later — check
`interface_exists()` before registering it, because declaring a class against a
missing interface is a fatal error, not an exception.

## Announcing changes outside entries (1.3)

Core's entry events already reach IndexNow and the sitemap/`llms.txt` caches.
Content that does not live in entries dispatches
`Magna\Seo\Events\SubjectChanged($absoluteUrl, 'vendor/plugin')` when an item
goes live, is edited while live, or stops being visible (guard with
`class_exists`). SEO queues the URL for IndexNow when the site has opted in and
drops its generated files.

## Rendering

A plugin that renders HTML calls the renderer and drops the fragment into its
layout:

```php
$head = app(SeoHeadRenderer::class)->render($subject, $override);
```

Guard the call with `app()->bound(SeoSourceRegistry::class)` and keep a fallback
`<head>` for installs without SEO. Magna Pages (0.8.0-alpha and later,
`src/Seo/`) is a worked example of the whole path: a source for its sitemap, and
a head provider that prints this fragment.

When a renderer needs to know which tags it no longer has to print itself, call
`head()` instead and read the payload: the title is always there, and
`metaNames['description']`, `alternates`, `links['canonical']` and
`links['icon']` say the rest. `render()` is just `head()` passed through
`HeadHtmlRenderer`.

Pass the override when you have one. The schema graph reads
`schema_overrides` from it (that is where a page's `SoftwareApplication` data
lives), and without it those nodes are simply not emitted.

Content entries need no work at all: their meta is derived from the delivery
payload automatically.
