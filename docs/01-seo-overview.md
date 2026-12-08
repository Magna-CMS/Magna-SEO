# Magna SEO overview

Magna SEO (`magna-cms/seo`) is one SEO layer for every surface a Magna CMS site
exposes: rendered pages, the headless delivery API, and the files search engines
fetch directly (`robots.txt`, XML sitemaps, `llms.txt`). Titles, descriptions,
canonical URLs, robots directives, Open Graph and X (Twitter) cards, and JSON-LD
structured data are all decided in one place, so the same page never carries
different metadata on two surfaces.

Current published version: see the plugin catalog in your admin panel. The
plugin requires Magna core 1.x and PHP 8.3 or newer.

## How it works

SEO does not depend on any other plugin, and no plugin has to depend on it.
Content plugins describe their content to SEO by registering a *source*; meta,
structured data, sitemaps, scans and content scores follow from that. Content
entries served by the core delivery API get an `seo` object automatically.

## Features

| Area | What you get |
| --- | --- |
| Meta | Title and description templates with `%%token%%` placeholders, per-content-type defaults, and per-page overrides in the entry editor. |
| Indexing | Drafts, scheduled and expired content, maintenance mode, preview requests and (by default) non-production environments are `noindex` automatically. |
| Social cards | Open Graph and X (Twitter) card tags, with image width and height when the media library knows them, and a site-wide default share image. |
| Structured data | One connected schema.org `@graph` per page: `WebSite`, `Organization` or `Person`, `WebPage`, article types, breadcrumbs, images, FAQ, HowTo and `SoftwareApplication`. |
| Site identity | Organisation logo, site icon and default share image picked from the media library; `/favicon.ico` and `/apple-touch-icon.png` redirect to the site icon. |
| Sitemaps and robots | A sitemap index with one child sitemap per content source, paginated, with `lastmod`, image entries and hreflang links; a generated `robots.txt`. |
| Redirects and 404s | Exact and regular-expression redirects (301, 302, 307, 308, 410), chain collapsing, CSV import and export, and a 404 log you can turn into redirects in one click. |
| Content analysis | SEO and readability scores in the entry editor, updated as you type, with the fix written beside each failing check. |
| Site scan | A static scan of every indexable page for missing or duplicate titles and descriptions, thin content, orphan pages, invalid structured data and more. |
| Search engines | Google Search Console figures on the dashboard, IndexNow submission, Bing Webmaster submission, and optional Core Web Vitals field data from the Chrome UX Report. |
| AI platforms | Separate `robots.txt` switches for AI search, model training and live user fetches, plus optional `/llms.txt` and `/llms-full.txt`. |
| Headless | An `seo` object on every delivery API entry, and a redirect lookup endpoint for frontends that render their own 404 page. |
| Migration | Import per-post SEO meta from a WordPress WXR export (Yoast, Rank Math, AIOSEO, SEOPress). |

## Documentation

| Page | Covers |
| --- | --- |
| [Installation](/docs/seo-installation) | Installing from the panel, permissions, cron and queue. |
| [Configuration](/docs/seo-configuration) | The SEO Settings screen and `config/seo.php`. |
| [Usage](/docs/seo-usage) | The admin screens, the entry editor panel, scans and commands. |
| [Meta tags and Open Graph](/docs/seo-meta-and-open-graph) | How titles, descriptions, robots, canonicals and social tags are resolved. |
| [Template tokens](/docs/seo-tokens) | The `%%token%%` placeholders. |
| [Structured data](/docs/seo-structured-data) | The JSON-LD `@graph`. |
| [Sitemaps and robots.txt](/docs/seo-sitemaps-and-robots) | Sitemap URLs, caching, `robots.txt`, site icons. |
| [Redirects and 404s](/docs/seo-redirects) | Redirect rules, the 404 log, CSV import and export. |
| [AI platforms](/docs/seo-ai-platforms) | AI crawler policy and `llms.txt`. |
| [Headless sites](/docs/seo-headless) | The delivery API `seo` payload and the redirect lookup. |
| [Integration for plugin authors](/docs/seo-integration) | Registering a content source and rendering the head. |

## What it does not do

The scan is static: it reads your content, not the live site, so it cannot see
broken external links, real HTTP response codes or mixed content. There is no
rank tracking. No plugin decides rankings; what this one does is detect the
technical problems it can and tell you how to fix them.
