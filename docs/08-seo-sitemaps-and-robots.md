# Sitemaps and robots.txt

Magna SEO serves these public files itself. They are registered as explicit
routes, so they work on a headless install and are not swallowed by a page
renderer's catch-all route.

| URL | What it serves |
| --- | --- |
| `/sitemap.xml` | The sitemap index. |
| `/sitemap-{source}.xml` | Page 1 of one content source's sitemap. |
| `/sitemap-{source}-{page}.xml` | Further pages of a large source. |
| `/robots.txt` | The generated `robots.txt`. |
| `/llms.txt`, `/llms-full.txt` | See [AI platforms](/docs/seo-ai-platforms). |
| `/favicon.ico`, `/apple-touch-icon.png` | Redirect to the site icon. |
| `/{key}.txt` | The IndexNow key file, when a key is set. |

## What is in the sitemaps

The sitemap index lists one child sitemap per registered content source, named
after the source's handle (for example `sitemap-pages.xml` from Magna Pages or
`sitemap-blog.xml` from `magna-cms/blog`). A source appears only when a content plugin
has registered it with SEO; see [Integration for plugin authors](/docs/seo-integration).

> **Note:** Magna SEO does not register a source of its own. Entries served only
> through the core delivery API get an `seo` object in their API payload, but
> they appear in a sitemap only if a plugin registers them as a source.

A page is listed when it is indexable, has a public URL, and has not been marked
**Indexable: off** by an editor. Each `<url>` carries:

- `<loc>`: the page's URL.
- `<lastmod>`: the content's own last-modified time, never the time the sitemap
  was built.
- `<xhtml:link rel="alternate" hreflang="…">` for each translation, when the
  source supplies two or more language versions, plus `x-default`.
- `<image:image>` entries for the page's images.

Each child sitemap holds up to 5000 URLs (`sitemap.max_urls` in
`config/seo.php`); larger sources are split into numbered pages, and page 1
keeps the unsuffixed name. A page or source that does not exist returns 404
rather than an empty sitemap. Responses are gzip-compressed when the client
accepts it.

### Caching

Rendered sitemaps are cached for `sitemap.cache_ttl` seconds (one hour by
default). The cache is cleared immediately when a content entry is created,
updated, published, unpublished or deleted, when a per-page SEO override is
saved or deleted, and when the SEO settings are saved.

Submit `https://your-cms-host/sitemap.xml` to Google Search Console and Bing
Webmaster Tools. The child sitemap addresses in the index are built from the host
that serves the CMS.

## robots.txt

Outside production, `robots.txt` disallows everything:

```
User-agent: *
Disallow: /
```

In production:

```
User-agent: *
Allow: /

Sitemap: https://your-cms-host/sitemap.xml
# llms.txt: https://your-cms-host/llms.txt
```

- The `Sitemap` line is absolute and built from the host the crawler requested.
- The `llms.txt` line appears only while **Publish /llms.txt** is on. It is a
  comment, not a directive.
- For each AI crawler group you switch off in **SEO → Settings → AI platforms**,
  a `User-agent: {agent}` / `Disallow: /` block is added per agent. Allowed
  agents get no block, because the wildcard already permits them. See
  [AI platforms](/docs/seo-ai-platforms).

### A static robots.txt or favicon.ico

A file at `public/robots.txt` or `public/favicon.ico` is answered by the web
server before the application runs, so SEO's versions never take effect. While
either file exists:

- **SEO → Settings** shows **Let SEO serve robots.txt and favicon.ico**. It
  renames the files to `*.magna-backup` (never deletes them) after you confirm.
- The Setup checklist step **Let the generated robots.txt take effect** stays
  open, and the site scan reports the conflict.
- On the command line, `php artisan seo:robots` does the same and
  `php artisan seo:robots --restore` puts the files back.

## Site icon

`/favicon.ico` and `/apple-touch-icon.png` redirect (301) to the **Site icon**
chosen in settings. With no icon set they return 404.

## IndexNow

IndexNow lets you tell participating search engines (Bing, Yandex and others)
that a URL changed. SEO hosts the key file at `/{key}.txt`. The key is the
**IndexNow key** setting, generated automatically on the first submission if it
is blank.

- `php artisan seo:indexnow` submits every indexable URL.
- **Submit to IndexNow automatically** (off by default) queues the URL of each
  entry that is published, updated, unpublished or deleted, and sends them as one
  batch after `indexnow.batch_delay` seconds. This needs a queue worker.
