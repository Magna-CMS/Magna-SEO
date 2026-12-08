# Meta tags and Open Graph

Every title, description, robots directive, canonical URL and social tag Magna SEO
emits comes from one resolver. The same result is printed into the `<head>` of
pages rendered by a plugin that uses SEO (Magna Pages, for example), returned in
the delivery API's `seo` object, and used for sitemaps and scans.

## Precedence

For every field, the strongest value wins:

1. **Per-page override**: what an editor typed in the entry editor's **SEO**
   section.
2. **Content type default**: the template set for that content type, if any (see
   [Configuration](/docs/seo-configuration#per-content-type-defaults)).
3. **Site default**: the templates on the SEO Settings screen.
4. Nothing: a field with no value is left out rather than filled with a
   placeholder.

> **Note:** The delivery API's `seo` object does not read per-page overrides; it
> is built from the entry's own fields plus the content type and site defaults.
> See [Headless sites](/docs/seo-headless).

## Title and description

The title is the **SEO title** override when set; otherwise the title template is
rendered with [template tokens](/docs/seo-tokens). If the template renders to
nothing, the page's own title is used.

The meta description is the **Meta description** override when set; otherwise
the description template is rendered. The default template, `%%excerpt%%`, uses
the page's excerpt, or the start of its body text truncated on a word boundary
(155 characters by default, `description_length` in `config/seo.php`). An
override is never truncated.

## Robots

The `robots` meta tag is built in this order, and each step can only remove
indexability, never add it back:

1. The content's own state, as its source reports it. For delivery API entries,
   anything not `published`, scheduled for a future date, past its unpublish
   date, or without a public URL is `noindex`.
2. The content type default, if it sets `robots_index` to `false`.
3. The environment. Outside production, every page is `noindex` while **noindex
   on non-production environments** is on (the default). Preview requests and
   maintenance mode are always `noindex`.
4. The editor's **Indexable** and **Follow links** switches.

The result looks like `index, follow` or `noindex, nofollow`. Overrides can also
carry `noarchive`, `nosnippet`, `noimageindex`, `notranslate`, `max-snippet`,
`max-image-preview` and `max-video-preview`; these are stored on the override
record but have no field in the entry editor.

## Canonical URL

The **Canonical URL** override when it is an `http(s)` URL or a root-relative
path; otherwise the page's own URL. An override with any other scheme (for
example `javascript:`) is ignored and the page's URL is used instead. A page
with no public URL gets no canonical.

## Open Graph

| Property | Value |
| --- | --- |
| `og:title` | **Social title** override, else the resolved title. |
| `og:description` | **Social description** override, else the resolved description. |
| `og:type` | `article` for article-type content (for example blog posts), otherwise `website`. |
| `og:url` | The canonical URL. |
| `og:locale` | The content's locale. |
| `og:site_name` | The **Site name** setting, when set. |
| `og:image`, `og:image:width`, `og:image:height`, `og:image:alt` | The social image. Width and height are included when known. |
| `article:published_time`, `article:modified_time` | Article-type content only. |

### Social image fallback

1. An image set on the per-page override (stored on the override record; the
   entry editor has no field for it).
2. The content's own image (for delivery entries, the first populated field from
   `entry.image_fields` in `config/seo.php`, then the first `<img>` in the body).
3. The **Default social image** from settings.

On rendered pages, width and height are looked up from the media library when
the source did not supply them, because a social card with no dimensions often
renders incorrectly.

## X (Twitter) cards

| Name | Value |
| --- | --- |
| `twitter:card` | **Twitter card type** override, else **Default card type** from settings, else automatic: `summary_large_image` when there is an image, `summary` when there is not. Accepted values: `summary`, `summary_large_image`, `app`, `player`. An unrecognised value falls back to the next choice. |
| `twitter:title` | Twitter title stored on the override, else the resolved title. |
| `twitter:description` | Twitter description stored on the override, else the resolved description. |
| `twitter:site` | The **Twitter/X @handle** setting, with `@` added. |
| `twitter:image` | A Twitter-specific image stored on the override, else the social image. |

## Other tags

| Tag | Source |
| --- | --- |
| `google-site-verification`, `msvalidate.01`, `p:domain_verify`, `yandex-verification` | The **Search-engine verification** settings, on every page. |
| `theme-color` | The **Browser theme colour** setting, when it is a valid hex colour. |
| `<link rel="icon">`, `<link rel="apple-touch-icon">` | The **Site icon** setting, on rendered pages. |
| `<link rel="alternate" hreflang="…">` | One per translation, plus `x-default` pointing at the first, when the source supplies two or more language versions. |
| `<script type="application/ld+json">` | The structured-data graph. See [Structured data](/docs/seo-structured-data). |

All values are HTML-escaped when printed, and JSON-LD is encoded so that a
`</script>` inside any value cannot close the script element.
