# AI platforms: crawler policy and llms.txt

Two separate mechanisms are often confused, so start here.

**`robots.txt` decides whether an AI platform may crawl your site.** The major
AI crawlers read it, and blocking one there is what stops the site being
collected for training or indexed for an assistant's answers.

**`llms.txt` does not.** It is a convention, not a standard, and no search or AI
provider treats it as a signal for whether to index a site. It is a markdown map
that a model or agent already looking at your site can read instead of raw HTML.

Both are configured in **SEO → Settings → AI platforms**.

## Crawler policy

Three switches, because "block AI crawlers" is not one decision:

| Setting | Agents include | What blocking costs |
| --- | --- | --- |
| Allow AI search crawlers | `OAI-SearchBot`, `PerplexityBot` | Your site stops appearing in AI-assistant answers. |
| Allow crawling for model training | `GPTBot`, `Google-Extended`, `Applebot-Extended`, `meta-externalagent`, `Bytespider`, `CCBot` | No search traffic. This is usually what owners mean by "block AI". |
| Allow live fetches on a user request | `ChatGPT-User`, `Perplexity-User` | Someone who pasted your URL into an assistant gets an error instead of your page. |

Each switch also covers the equivalent agent of one further provider; the help text under each switch on the settings screen names the agents it covers.

All three are allowed by default. Each blocked agent gets its own block in the
generated `robots.txt`:

```
User-agent: GPTBot
Disallow: /
```

Allowed agents get nothing, because the wildcard `User-agent: *` / `Allow: /`
already permits them. Outside production, `robots.txt` disallows everything, so
no per-agent blocks are added.

> **Note:** A static `public/robots.txt` is served by the web server before the
> application runs and overrides all of this. Use **Let SEO serve robots.txt and
> favicon.ico** on the settings screen, or `php artisan seo:robots`, to move it
> aside. The site scan and `seo:scorecard` both flag it.

## llms.txt

With **Publish /llms.txt** on (the default), `/llms.txt` is generated from the
same content sources as your sitemaps:

```markdown
# Acme Docs

> Everything about the Acme platform.

## Documentation

- [Introduction](https://acme.test/docs/intro): What Acme is and who it is for.
- [Setup](https://acme.test/docs/setup): Install, configure and run your first job.
```

- An H1 with the **Site name** (or the application name when that is blank).
- The **Site summary for llms.txt**, when set, as a blockquote.
- One `##` section per registered content source, with each page's title, URL
  and a one-line description (its excerpt, or the start of its text).

Unpublished pages and pages an editor marked **Indexable: off** are excluded.
With the switch off, `/llms.txt` returns 404.

### llms-full.txt

**Also publish /llms-full.txt** (off by default) serves the same map with each
page's text inlined, for a model that would otherwise fetch every URL. It is
capped at `llms.full_max_characters` in `config/seo.php` (500 000 by default);
a larger site is truncated with a note pointing back to `/llms.txt`. It returns
404 unless both switches are on.

### Caching

Both files are cached for `llms.cache_ttl` seconds (one hour by default) and
cleared on the same events as the sitemaps: content entry changes, per-page SEO
override changes, and saving the SEO settings.

While `/llms.txt` is published, `robots.txt` mentions it as a comment:

```
# llms.txt: https://your-cms-host/llms.txt
```

It is a comment rather than a directive because the key is not part of the
`robots.txt` standard.
