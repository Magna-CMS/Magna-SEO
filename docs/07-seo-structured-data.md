# Structured data

Every page emits one connected schema.org `@graph` as JSON-LD, not a set of
independent snippets. Nodes reference each other by `@id`, so a consumer reading
the article can follow it to the `WebPage` it lives on, the `Organization` that
published it and the `ImageObject` it uses.

## Nodes

| Node | Emitted when |
| --- | --- |
| `WebSite` | The core **Frontend URL** is set. Carries a `SearchAction` when **Site search URL** is set. |
| `Organization` / `Person` | **This site represents** chooses which; emitted when **Organization name** or **Person name** (for the chosen type) is filled in. |
| `WebPage` | Always. |
| `BlogPosting`, `TechArticle`, and other article types | The content is article-shaped, or a type is requested explicitly. See [Article types](#article-types). |
| `BreadcrumbList` | The content source supplies breadcrumbs. |
| `ImageObject` | The page has a social image and a canonical URL. |
| `FAQPage` | The content source supplies FAQ data. |
| `HowTo` | The content source supplies HowTo steps. |
| `SoftwareApplication` | The page's **Structured data: software application** section has an app name. See below. |

## `@id` scheme

```
{base}/#website          the site
{base}/#identity         the organisation or person behind it
{base}/#logo             the organisation's logo (an ImageObject)
{base}/#software-{name}  an app the site describes, one per app name
{canonical}#webpage      this page
{canonical}#article      the article on it
{canonical}#primaryimage its image
{canonical}#breadcrumb   its breadcrumb trail
{canonical}#faq          its FAQ
{canonical}#howto        its HowTo
```

`{base}` is the core **Frontend URL**; `{canonical}` is the page's canonical URL.

## Site identity

`WebSite` carries `name` from **Site name** and `alternateName` from **Alternate
site name**; search engines read both when choosing the name shown above a
result. `Organization` carries the **Organization logo** as an `ImageObject`
(with width and height from the media library) and the **Social profile URLs**
as `sameAs`. A person has no logo; the setting is ignored for one.

## Article types

The type comes from the kind of content:

| Content kind | schema.org type |
| --- | --- |
| Article (for example a blog post) | `BlogPosting` |
| Documentation page | `TechArticle` |
| Anything else | No article node |

A more precise type can be requested per page by the content source, or for a
whole content type through its `schema_type` default (see
[Configuration](/docs/seo-configuration#per-content-type-defaults)). The page's
own request wins over the content type's. Requested values are checked against
an allowlist: `Article`, `BlogPosting`, `NewsArticle`, `TechArticle`,
`ScholarlyArticle`, `Report`. Anything else is ignored.

## SoftwareApplication

Opt-in per page, from the entry editor's **Structured data: software
application** section. Fill it in on the pages that describe your app (usually
the home and download pages) and use the same app name on each, because the
`@id` is derived from the name.

| Field | Becomes | Rule |
| --- | --- | --- |
| App name | `name` | Required, up to 120 characters. Without it nothing is emitted. |
| Category | `applicationCategory` | One of the listed application categories. |
| Other names | `alternateName` | Up to 5. |
| Operating systems | `operatingSystem` | Joined with commas. |
| Version | `softwareVersion` | Up to 40 characters. |
| Download URL | `downloadUrl` | An `http(s)` URL or a root-relative path. |
| Prices | `offers` | One per line as `name \| price \| currency`, for example `Free \| 0 \| INR`. Each needs a decimal price and a three-letter ISO 4217 currency code. Up to 10. |
| Features | `featureList` | Up to 30. |
| Languages | `inLanguage` | Language codes such as `en`, `hi`. |
| Screenshot URL | `screenshot` | An `http(s)` URL or a root-relative path. |

There is deliberately no rating or review field. Search engines show software
star ratings only for genuine user ratings, and a rating a site writes about
itself breaks their guidelines. The validator flags one if it ever appears.

Only enter prices that are actually shown on the page.

## Consistency with the head

The graph is built from the already-resolved meta: the canonical URL and
description in the JSON-LD are the same values printed in the
`<link rel="canonical">` and meta description beside it, so the two cannot
disagree.

## Validation

The graph is validated locally, with no network call, for: nodes without a
type, missing required properties, duplicate `@id`s, `@id` references to nodes
that are not in the graph, and output that cannot be encoded as JSON. It runs as
a site scan check (`schema-invalid`, shown as **Structured data** on the
dashboard) and as one of the `seo:scorecard` invariants.

## Escaping

JSON-LD is encoded with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS |
JSON_HEX_QUOT`, so a `</script>` in any content value cannot close the script
element it is inside.

## In the delivery API

Delivery API entries are described as plain pages, so their graph has
`WebSite`, the identity node, `WebPage` and an `ImageObject` when there is an
image. An article node appears only when the content type's `schema_type`
default requests one. Breadcrumbs, FAQ, HowTo and `SoftwareApplication` are not
included. See [Headless sites](/docs/seo-headless).
