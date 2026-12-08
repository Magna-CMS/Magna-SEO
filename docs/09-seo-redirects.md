# Redirects and 404s

Magna SEO redirects old URLs to new ones and keeps a log of the paths visitors
hit that do not exist. Both screens are under **SEO** and require
`seo.redirects.manage`.

## How redirects are applied

The redirect check runs only when a request would otherwise end in a 404, on
`GET` and `HEAD` requests. A live page never pays for a redirect lookup, and a
rule can never shadow a real route. It also catches URLs that match no route at
all.

When no rule matches, the 404 is recorded in the log (subject to the sampling
and size limits in `config/seo.php`) and the normal not-found page is shown.

## Creating a rule

**SEO → Redirects** lists every rule with its hit count and last hit. The form:

| Field | What it does |
| --- | --- |
| Match | **Exact path** or **Regular expression**. |
| From | Exact: the old path, for example `/old-page`. Include a query string to target only that variant, for example `/product?id=5` (parameter order does not matter). Regular expression: a pattern matched against the path, for example `^/old/(.*)$`. The pattern is compiled when you save, so an invalid one is a form error. |
| Status | **301** (moved permanently), **308** (permanent, keeps the request method), **302** (temporary), **307** (temporary, keeps the request method), or **410** (gone, no destination). |
| To | A path such as `/new-page`, or a full `http(s)://` URL. Hidden for 410. Regular-expression capture groups are available as `$1`, `$2`, and so on. |
| Carry the query string over | On by default. Appends the visitor's query string to the destination when the rule's source did not consume it and the destination has none of its own. |
| Active | Turn a rule off without deleting it. |
| Notes | Free text for your own reference. |

Paths are compared without the host, fragment or trailing slash, and with
repeated slashes collapsed, so `/a/b/`, `//a//b` and `https://host/a/b` all match
the same rule. Exact rules win over regular expressions.

## Chains and loops

If a rule's destination is itself the source of another rule, the chain is
collapsed and the visitor goes straight to the final destination in one
redirect, up to `redirects.max_hops` rules (five by default). A loop stops the
walk. The site scan reports chains and loops so you can fix the rules
themselves.

A 410 rule returns an empty `410 Gone` response, which tells search engines the
page is permanently removed.

## The 404 log

**SEO → Not found (404)** lists each distinct path that returned a 404, with its
hit count, when it was last seen, and the last referrer, sorted by hits. Fixing
the top few paths usually recovers most of the lost traffic.

**Redirect this** opens a small form (destination and status: 301, 302 or 410),
creates an exact-match rule for that path, and removes the path from the log.

Logging limits, in `config/seo.php`:

| Key | Default | Purpose |
| --- | --- | --- |
| `not_found.sample_rate` | `1.0` | Share of 404s recorded. |
| `not_found.max_rows` | `5000` | Distinct paths kept; the least recently seen are evicted. |
| `not_found.ignore_prefixes` | `/admin`, `/livewire`, `/api`, `/build`, `/storage`, `/vendor` | Never logged. |
| `not_found.enabled` | `true` | Set to `false` to turn off both the 404 log and redirect handling for visitors. |

## Import and export

To move rules from another system, use CSV with these columns:

```
source,target,status,match_type,preserve_query,is_active,notes
```

```bash
php artisan seo:redirects import redirects.csv
php artisan seo:redirects export redirects.csv
```

Import validates each row: a malformed row is reported and skipped rather than
stopping the import, and a rule whose source already exists is updated in place
instead of duplicated.

## Headless frontends

A frontend that renders its own 404 page never reaches this middleware. It can
ask SEO whether a dead path has a redirect through `GET /seo/redirect-hint`. See
[Headless sites](/docs/seo-headless#redirects).
