# Using Magna SEO

Everything lives under **SEO** in the admin navigation: **Dashboard**,
**Content**, **Redirects**, **Not found (404)**, **Settings**, and **Setup**
until you hide it. This page covers what each screen is for, the SEO panel in
the entry editor, site scans, and the command-line tools.

## Dashboard

*"How is the site doing, and what should I do next?"* Requires `seo.scans.run`.

Four figures across the top: **Site health** (out of 100, with its change since
the previous scan), **Organic clicks · last 28 days**, **Average position**, and
**Critical issues**. The two Search Console tiles show **Not connected** until
Search Console is configured, rather than a misleading zero.

Below that:

- **Start here** names the most common problem from the last scan, how many pages
  it affects, and how to fix it, with a link to where it can be cleared in bulk.
- **Clicks and impressions**: daily, last 28 days (Search Console).
- **On-page checklist** and **Pages that need work**, populated by scans.
- **Almost on page one** lists queries whose average position is between 11 and
  20. Those pages already rank, and a modest improvement moves them onto the
  first page.
- **Top queries** from Search Console.

Header actions:

| Action | What it does |
| --- | --- |
| Run scan | Runs the site scan immediately, in the request. No queue worker needed. |
| Run in background | Queues the scan. Shown only when a queue worker is processing jobs. |
| Run pending jobs | Shown to users with `seo.settings.manage` when queued jobs are not being processed. Works through queued jobs (all of the site's, not only SEO's) for up to 20 seconds. It does not start a permanent worker. |

## Content

*"Show me everything with no meta description."* Requires `seo.meta.edit`.

Every page from every registered content source, with its SEO and readability
scores. Filters: **All pages**, **Needs work**, **No meta description**,
**No focus keyword**, **Marked noindex**, plus a search over titles and URLs.

The SEO title and meta description are editable in place for pages backed by a
database model, so you can fix many missing descriptions without opening each
editor.

Scores come from the analysis stored when each page was last saved. A page that
has never been analysed shows as **Not analysed**, not as a zero.

## Scan results

The page behind the dashboard's links and scan notifications (it has no menu
entry of its own). It lists every finding from the last scan, grouped by page,
each with **How to fix this** instructions. It also shows keyword coverage: pages
with no focus keyword, and pages competing with each other for the same keyword.

## Redirects and Not found (404)

*"Where are visitors hitting dead ends?"* Requires `seo.redirects.manage`.

**Not found (404)** lists distinct paths that returned a 404, sorted by hits,
with the last referrer. **Redirect this** creates an exact-match redirect for the
path (301, 302 or 410) and removes it from the log.

**Redirects** is the full rule list. See [Redirects and 404s](/docs/seo-redirects)
for the form fields and how matching works.

## Settings and Setup

See [Configuration](/docs/seo-configuration) and [Installation](/docs/seo-installation#first-steps).

## In the entry editor

Every content type's edit form gets a collapsed **SEO** section:

- Two live scores, **SEO** and **Readability**, kept separate because they are
  fixed by different edits. Below them, **What this page is about** shows the
  words that dominate the text, so you can compare them with your focus keyword,
  followed by each check with its fix.
- A Google result preview, truncated by pixel width (desktop and mobile), and
  Facebook and X previews.
- Override fields: **SEO title**, **Meta description**, **Canonical URL**,
  **Indexable**, **Follow links**, **Social title**, **Twitter card type**,
  **Social description**, **Focus keyword**, and **Cornerstone content** (mark
  the pages you most want to rank; other pages are then suggested to link to
  them).
- When Search Console is connected, a one-line summary of the page's clicks,
  impressions, CTR and average position over the last 28 days.
- **Structured data: software application**, for pages that describe an app. See
  [Structured data](/docs/seo-structured-data#softwareapplication).

The entry list gets **SEO** and **Read** score badges and the filters **SEO needs
work**, **No meta description** and **Marked noindex**.

Score bands: below 41 is **Needs work**, 41 to 70 is **OK**, above 70 is **Good**.

When you publish an entry with no meta description or a weak score, SEO shows a
warning. It never blocks the publish.

### The checks

| SEO score | Readability score |
| --- | --- |
| Keyword in title, description, slug, opening paragraph and a heading; keyword density; content length; title length; description length; links; image alt text; page weight | Heading structure, paragraph length, sentence length, passive voice, transition words, reading ease |

A page with no body text is left unscored rather than given a number. Checks that
need the page's HTML (headings, links, alt text, page weight) run only when the
content source provides it.

## Site scans

A scan reads every indexable page from every registered source (no HTTP
requests to the live site) and records issues by severity (error, warning,
notice):

| Check | Finds |
| --- | --- |
| Missing title / missing description | Pages with no title or meta description. |
| Duplicate title / duplicate description | Pages sharing the same title or description. |
| Thin content | Pages below `scan.thin_content_words` words. |
| Orphan page | Pages no other page links to. |
| Missing image alt | Images without alt text in the page HTML. |
| Heavy page | Pages over the page-weight thresholds in `config/seo.php`. |
| Canonical conflict | Two indexable pages claiming the same canonical URL. |
| Hreflang reciprocity | Translations that do not link back to each other. |
| Redirect chain / sitemap redirect | Redirect rules that chain or loop, and sitemap URLs that redirect. |
| Robots / sitemap conflict | A static `robots.txt` shadowing the generated one, or rules that contradict the sitemaps. |
| Structured data | A JSON-LD graph that fails local validation. |

After a scan, users with `seo.scans.run` get a panel notification when the
findings have changed in a way worth reporting.

## Commands

For hosts with shell access. Nothing here is required for everyday use.

| Command | What it does |
| --- | --- |
| `php artisan seo:scan` | Run the site scan. `--queue` dispatches it to the queue instead; `--strict` exits non-zero when any issue is found. |
| `php artisan seo:analyse {source} {id}` | Score one page and print its checks. `--keyword=` sets the focus keyword. |
| `php artisan seo:analyse --all` | Score every page in every source and store the results. |
| `php artisan seo:scorecard` | Check ten technical-SEO invariants (canonicals present and unique, no indexable URL is a redirect, `lastmod` from content, image dimensions, no `noindex` page in a sitemap, reciprocal hreflang, valid structured data, `robots.txt` agrees with the sitemaps, non-production is `noindex`). Exits non-zero on any failure, so it can gate a deploy. |
| `php artisan seo:robots` | Move a static `public/robots.txt` and `public/favicon.ico` aside so SEO serves them. `--restore` puts them back. |
| `php artisan seo:redirects {import\|export} {file}` | Import or export redirect rules as CSV. |
| `php artisan seo:indexnow` | Submit every indexable URL to IndexNow. |
| `php artisan seo:bing` | Submit indexable URLs to Bing Webmaster Tools (needs the Bing Webmaster API key). |
| `php artisan seo:import {file}` | Read a WordPress WXR export and report which posts carry Yoast, Rank Math, AIOSEO or SEOPress meta. Add `--type=` (a content type handle) to match posts to entries by slug, and `--apply` to write the meta. |
