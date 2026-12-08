# Integrating a content plugin with Magna SEO

This page is for plugin authors. SEO knows nothing about your models. It knows
about **subjects**: immutable descriptions of one indexable thing. You describe
your content once, and meta, Open Graph, structured data, sitemaps, `llms.txt`,
hreflang, scans and content analysis all follow from it.

Magna Pages and the Blog plugin (`magna-cms/blog`) are working examples: each registers a source, and
Magna Pages also prints SEO's head fragment through its document-head contract.

## The contract

Implement `Magna\Seo\Contracts\SeoSubjectSource`:

```php
interface SeoSubjectSource
{
    public function handle(): string;                 // 'articles', also the sitemap file name
    public function label(): string;                  // 'Articles', shown in admin screens
    public function resolve(string $id): ?SeoSubject; // one subject, or null
    public function chunk(callable $callback, int $size = 500): void; // stream all indexable subjects
    public function modelClass(): ?string;            // the Eloquent model overrides attach to, or null
}
```

`handle()` must be lowercase and dash-separated, and must not end in a number. It
becomes a sitemap file name, where a trailing `-2` means "page 2". Registering an
invalid or duplicate handle throws `InvalidArgumentException`.

`chunk()` must actually chunk (cursor or paginate your query). It is used to
build sitemaps, `llms.txt` and scans, and a source that loads its whole table
into memory will fail on a large site. Pass each batch to `$callback` as a list
of `SeoSubject`.

`resolve()` failures are contained: if your source throws, SEO logs a warning and
treats the subject as missing rather than breaking the page.

## Registering without depending on SEO

Register from your plugin's `boot()`, guarded, so your plugin works whether or
not SEO is installed:

```php
use Magna\Seo\Registry\SeoSourceRegistry;

if (class_exists(SeoSourceRegistry::class)) {
    $this->app->afterResolving(
        SeoSourceRegistry::class,
        static function (SeoSourceRegistry $registry): void {
            if (! $registry->has('articles')) {
                $registry->register(new ArticleSeoSource);
            }
        },
    );
}
```

`afterResolving` makes registration independent of plugin boot order, and the
`has()` check makes it idempotent.

## Building a subject

```php
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Subjects\SeoAuthor;
use Magna\Seo\Subjects\SeoCrumb;
use Magna\Seo\Subjects\SeoImage;
use Magna\Seo\Subjects\SeoSubject;

new SeoSubject(
    key: 'article:'.$article->id,   // stable, source-scoped identity
    type: SubjectType::Article,     // drives og:type and the schema.org article type
    url: $this->urlFor($article),   // absolute; '' means "not publicly renderable"
    title: $article->title,
    locale: $article->locale,
    indexable: $article->isPublished(),
    updatedAt: $article->updated_at->toDateTimeImmutable(),
    plainText: strip_tags($article->body),
    excerpt: $article->excerpt,
    publishedAt: $article->published_at?->toDateTimeImmutable(),
    alternates: ['en' => 'https://example.com/…', 'fr' => 'https://example.com/fr/…'], // locale => URL
    images: [new SeoImage(url: $url, width: 1200, height: 630, alt: 'Alt text')],
    breadcrumbs: [new SeoCrumb('Home', 'https://example.com/'), new SeoCrumb('Article')],
    author: new SeoAuthor('Jane Doe', url: 'https://example.com/authors/jane'),
    raw: ['html' => $article->body],  // optional extras, see below
    modelId: (string) $article->id,   // pairs the subject with its per-page override
);
```

`SubjectType` cases: `Article` (published as `BlogPosting`), `Doc`
(`TechArticle`), `Page`, `Term`, `Author`, `Archive`, `Home`.

Points worth getting right:

- **`url`**: an empty URL is a statement, not a missing value: this content is not
  publicly renderable. Such subjects get no canonical, are left out of sitemaps
  and `llms.txt`, and resolve to `noindex`. Never invent a URL to fill the field.
- **`modelId`**: per-page overrides and cached scores are keyed by
  `modelClass()` and this id. Without it, a page an editor marked noindex still
  appears in your sitemap, and the saved SEO title, description, focus keyword
  and scores are lost. With it, overrides are bulk-loaded in one query per chunk.
- **`alternates`**: hreflang links are emitted only when there are two or more;
  the first entry is also used for `x-default`.
- **`images`**: the first image is the social image. Give width and height when
  you have them; otherwise SEO looks them up from the media library on rendered
  pages.

### Optional `raw` keys

| Key | Effect |
| --- | --- |
| `html` | Body markup. Enables the structural analysis checks (headings, links, image alt text, page weight) and the orphan-page and heavy-page scan checks. |
| `meta_title` | The full search title your source publishes in place of `title`. Content analysis scores it when no SEO override is set. |
| `content_type` | A content type handle. Lets per-content-type defaults apply to the subject. |
| `schema_type` | A more precise article type: one of `Article`, `BlogPosting`, `NewsArticle`, `TechArticle`, `ScholarlyArticle`, `Report`. |
| `faq` | `[['question' => '…', 'answer' => '…'], …]`. Emits a `FAQPage` node. |
| `howto` | `[['text' => 'Step text', 'name' => 'Optional step name'], …]`. Emits a `HowTo` node named after the subject's title. |

## Rendering the head

A plugin that renders HTML asks SEO for the head and prints it in its layout:

```php
use Magna\Seo\Head\SeoHeadRenderer;
use Magna\Seo\Support\SeoMetaRepository;

$override = app(SeoMetaRepository::class)->forModel($model); // or ->for($modelClass, $id)
$html = app(SeoHeadRenderer::class)->render($subject, $override);
```

`render()` returns an escaped HTML fragment: `<title>`, meta tags, canonical and
icon links, hreflang links and the JSON-LD script. Guard the call (for example
with `app()->bound(SeoSourceRegistry::class)`) and keep a fallback `<head>` for
installs without SEO.

When your renderer needs to know which tags it no longer has to print itself,
call `head($subject, $override)` instead. It returns a `HeadPayload` with
`title`, `metaNames` (for example `metaNames['description']`),
`metaProperties`, `links` (`canonical`, `icon`, `apple-touch-icon`),
`alternates` and `jsonLd`. `render()` is `head()` passed through
`Magna\Seo\Head\HeadHtmlRenderer`.

Pass the override whenever you have one. Besides the editor's title,
description, robots and social fields, it carries the `schema_overrides` that
hold a page's `SoftwareApplication` data; without it those nodes are not
emitted.

## Content entries

Core content entries need no work for the delivery API: SEO adds an `seo` object
to every delivery payload automatically (see [Headless sites](/docs/seo-headless)).
Entries appear in sitemaps, `llms.txt`, scans and the Content screen only when a
plugin registers a source for them, as Magna Pages does for its pages.

## Cache invalidation

SEO clears its cached sitemaps and `llms.txt` when core content entries change,
when a per-page override is saved or deleted, and when SEO settings are saved. If
your source stores content outside core entries, changes to it show in sitemaps
once `sitemap.cache_ttl` expires.
