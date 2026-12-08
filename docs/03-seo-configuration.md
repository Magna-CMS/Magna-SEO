# Configuring Magna SEO

Most configuration happens on one screen: **SEO → Settings** (requires
`seo.settings.manage`). A smaller set of install-level options lives in
`config/seo.php`.

Before anything else, set the **Frontend URL** in core **Settings → URLs &
Frontend**. SEO builds canonical URLs, sitemap URLs and structured-data `@id`s
from it.

Saving the settings clears SEO's cached sitemaps and `llms.txt`, and tells any
plugin that caches rendered pages that they are stale, so changes show on the
next visit.

## SEO Settings screen

### General

| Field | What it does |
| --- | --- |
| Site name | Value of the `%%sitename%%` token, `og:site_name`, and the `WebSite` name in structured data. |
| Title separator | Value of the `%%sep%%` token (up to 5 characters). Default `-`. |
| Alternate site name | Another name the site is known by, emitted as the `WebSite` node's `alternateName`. |
| Browser theme colour | A hex colour such as `#0B1220`, emitted as the `theme-color` meta tag. Blank omits it. |
| Default title template | Default `%%title%% %%sep%% %%sitename%%`. See [Template tokens](/docs/seo-tokens). |
| Default description template | Default `%%excerpt%%`, which falls back to the start of the page body. |
| Site search URL | For example `https://example.com/search?q={search_term_string}`. When set, the `WebSite` node advertises a `SearchAction`. Blank omits it. |

### Site identity

Drives the `Organization` or `Person` node in structured data.

| Field | What it does |
| --- | --- |
| This site represents | **An organization** or **A person**. |
| Twitter/X @handle | Emitted as `twitter:site`. With or without the leading `@`. |
| Default card type | **Automatic** (large image card when the page has an image, summary card when it does not), **Summary**, or **Summary with large image**. |
| Organization name / Person name | The identity's name. The identity node is emitted only when the name for the chosen type is filled in. |
| Social profile URLs | Absolute URLs, emitted as `sameAs` on the identity node. |
| Organization logo | A media-library image. Emitted as the organisation's logo. A square PNG of 512 × 512 or larger is recommended. Ignored for a person. |
| Site icon | A media-library image. Becomes the `icon` and `apple-touch-icon` links on rendered pages and the target of `/favicon.ico` and `/apple-touch-icon.png`. A square PNG of 512 × 512 or larger is recommended. |
| Default social image | A media-library image used when a page has no image of its own. The screen recommends 1200 × 630 PNG or JPEG under 300 KB. |

The three image fields are searchable pickers over the media library's raster
images (SVG is excluded). Each option shows the file name, dimensions and size.

### Indexing

| Field | What it does |
| --- | --- |
| noindex on non-production environments | On by default. Every page outside the production environment gets `noindex`. |
| IndexNow key | Served at `/{key}.txt` for IndexNow verification. Generated automatically on first submission if left blank. |
| Submit to IndexNow automatically | Off by default. When on, entries that are published, updated, unpublished or deleted are queued and submitted to IndexNow in batches. Needs a queue worker. |

### AI platforms

| Field | What it does |
| --- | --- |
| Allow AI search crawlers | On by default. Off adds `Disallow: /` blocks for AI search crawlers to `robots.txt`. |
| Allow crawling for model training | On by default. Off blocks crawlers that collect pages for model training. |
| Allow live fetches on a user request | On by default. Off blocks agents that fetch a page because a person asked about that URL. |
| Publish /llms.txt | On by default. |
| Also publish /llms-full.txt | Off by default. Inlines the text of every page. |
| Site summary for llms.txt | One paragraph, emitted as the summary line of `llms.txt`. |

See [AI platforms](/docs/seo-ai-platforms) for the agents each switch covers.

### Search Console

| Field | What it does |
| --- | --- |
| Property URL | Exactly as it appears in Google Search Console, for example `https://example.com/` or `sc-domain:example.com`. |
| OAuth client id | The OAuth client used to read Search Console data. |
| OAuth client secret | Encrypted at rest. |
| Refresh token | Encrypted at rest. |
| Chrome UX Report API key | Optional. Enables Core Web Vitals field data for pages with enough real traffic. Encrypted at rest. |
| Bing Webmaster API key | Optional. Used by `php artisan seo:bing` to submit URLs to Bing Webmaster Tools. Encrypted at rest. |

When Search Console is configured, the dashboard shows clicks, average position
and query tables, and the entry editor shows a one-line summary for the page's
own URL.

### Search-engine verification

Paste the verification token each service gives you. Each is emitted as a meta
tag on every page.

| Field | Meta tag |
| --- | --- |
| Google | `google-site-verification` |
| Bing | `msvalidate.01` |
| Pinterest | `p:domain_verify` |
| Yandex | `yandex-verification` |

### Let SEO serve robots.txt and favicon.ico

This header action appears only while a static `public/robots.txt` or
`public/favicon.ico` exists. The web server answers those requests from the
static files before the application runs, so SEO's own versions never take
effect. After confirmation (**Hand them over**), the files are renamed to
`*.magna-backup`, never deleted. `php artisan seo:robots --restore` puts them
back. A core update can bring the static files back, in which case the action
reappears.

## Per-content-type defaults

The settings store a `type_defaults` map keyed by content type handle, with the
keys `title_template`, `description_template`, `robots_index` (set to `false` to
keep a whole type out of the index) and `schema_type`. The current Settings screen
does not edit this map. It applies to subjects whose source supplies a content
type (delivery API entries always do).

## config/seo.php

Install-level options. Publish or override them the same way as any Laravel
configuration file.

| Key | Default | Purpose |
| --- | --- | --- |
| `entry.title_fields` | `title`, `name`, `heading` | Entry fields read, in order, for a delivery entry's title. |
| `entry.excerpt_fields` | `excerpt`, `summary`, `description`, `dek`, `subtitle` | Fields read for the excerpt. |
| `entry.body_fields` | `body`, `content`, `text` | Fields read for body text. |
| `entry.block_fields` | `blocks_data` | Stored block documents, read for content analysis when no body field has text. |
| `entry.search_title_fields` | `meta_title` | A record's own search title; content analysis scores it before the title fields. |
| `entry.search_description_fields` | `meta_description` | A record's own search description; analysed before the excerpt fields. |
| `entry.image_fields` | `og_image`, `featured_image`, `image`, `cover`, `thumbnail` | Fields read for the social image. |
| `entry.url_patterns` | `'*' => '/{type}/{slug}'` | Public URL pattern per content type. See below. |
| `description_length` | `155` | Word-safe truncation length for a description derived from body text. |
| `sitemap.cache_ttl` | `3600` | Seconds a rendered sitemap is cached. |
| `sitemap.max_urls` | `5000` | URLs per child sitemap file. |
| `scan.thin_content_words` | `100` | Pages below this word count are reported as thin. |
| `scan.schedule` | `0 3 * * 0` | Cron expression for the automatic scan, or `null` to scan only on demand. |
| `scan.page_weight.max_html_bytes` | `150000` | Page-weight threshold for the scan. |
| `scan.page_weight.max_inline_bytes` | `50000` | Inline script and style threshold. |
| `scan.page_weight.max_dom_nodes` | `1500` | DOM node threshold. |
| `llms.cache_ttl` | `3600` | Seconds `llms.txt` is cached. |
| `llms.full_max_characters` | `500000` | Cap on `/llms-full.txt`. Larger sites are truncated with a note. |
| `robots.static_path` | `null` | Path of the static `robots.txt` the scan checks for. `null` means `public/robots.txt`. |
| `redirects.max_hops` | `5` | How many rules a redirect chain is collapsed through. |
| `not_found.enabled` | `true` | Turns the redirect middleware and 404 log on or off. Setting it to `false` also stops redirect rules from being applied to visitors. |
| `not_found.sample_rate` | `1.0` | Share of 404s recorded (`0.1` is roughly one in ten). |
| `not_found.max_rows` | `5000` | Maximum distinct 404 paths kept; the least recently seen are evicted. |
| `not_found.ignore_prefixes` | `/admin`, `/livewire`, `/api`, `/build`, `/storage`, `/vendor` | Paths never logged. |
| `indexnow.endpoint` | `https://api.indexnow.org/indexnow` | Where IndexNow submissions are sent. |
| `indexnow.batch_delay` | `60` | Seconds changed URLs are buffered before one batch is sent. |
| `indexnow.batch_window` | `3600` | How long a URL may wait in the buffer before it is considered stale. |

### Entry URL patterns

Core does not know where your frontend serves an entry, so SEO needs a pattern
per content type to build canonical URLs, sitemap entries and the delivery `seo`
payload:

```php
'entry' => [
    'url_patterns' => [
        'post' => '/blog/{slug}',
        'news' => '/{year}/{month}/{slug}',
        '*'    => '/{type}/{slug}',
    ],
],
```

Available tokens: `{type}`, `{slug}`, `{id}`, `{locale}`, `{year}`, `{month}`,
`{day}` (dates come from `published_at`). `*` is the fallback for types not
listed. The pattern is joined to the core **Frontend URL**.

A content type with no pattern has no public URL. SEO treats it as not publicly
renderable: no canonical, and `noindex`. Removing `*` makes the mapping strictly
opt-in. The same happens when the **Frontend URL** is blank, or when the entry is
missing a value a token needs (for example `{year}` on an entry with no
`published_at`).
