# Headless sites

A headless frontend renders its own `<head>` and its own 404 page, so it needs
two things from the CMS: the resolved meta for each entry, and an answer to
"does this dead URL redirect anywhere?".

## The `seo` object in the delivery API

With Magna SEO enabled, every entry returned by the core delivery API
(`GET /api/v1/content/{type}` and `GET /api/v1/content/{type}/{id}`, where
`{id}` is a ULID or slug) carries an `seo` object. Decorating a list adds no
database queries per entry.

```json
{
  "id": "01J…",
  "type": "post",
  "title": "Espresso basics",
  "seo": {
    "title": "Espresso basics - Acme",
    "meta": {
      "robots": "index, follow",
      "description": "…",
      "twitter:card": "summary_large_image",
      "twitter:title": "Espresso basics - Acme",
      "twitter:description": "…",
      "twitter:image": "https://…"
    },
    "properties": {
      "og:title": "Espresso basics - Acme",
      "og:type": "website",
      "og:locale": "en",
      "og:description": "…",
      "og:url": "https://example.com/blog/espresso-basics",
      "og:site_name": "Acme",
      "og:image": "https://…"
    },
    "links": { "canonical": "https://example.com/blog/espresso-basics" },
    "alternates": [],
    "jsonld": [ { "@context": "https://schema.org", "@graph": [ … ] } ],
    "head_html": "<title>Espresso basics - Acme</title>\n<meta name=\"robots\" …>"
  }
}
```

| Key | Contents |
| --- | --- |
| `title` | The resolved page title. |
| `meta` | `<meta name>` tags: `robots`, `description`, `twitter:*`, verification tokens, `theme-color`. |
| `properties` | `<meta property>` tags: `og:*`. |
| `links` | `canonical`, when the entry has a public URL. |
| `alternates` | `hreflang` links. Empty for delivery entries, which carry no translation map. |
| `jsonld` | The structured-data graph, or an empty list. |
| `head_html` | All of the above as an escaped HTML fragment, ready to place in `<head>`. |

Drive your framework's head API from the structured keys, or inject `head_html`
as it is. They carry the same data; the structured form lets you merge SEO tags
with your own.

### How the payload is built

The `seo` object is derived from the entry's delivery payload:

- **Title, excerpt, body, image** come from the first non-empty field listed in
  `entry.title_fields`, `entry.excerpt_fields`, `entry.body_fields` and
  `entry.image_fields` in `config/seo.php`. An entry with no title field (for
  example when `?fields=` leaves it out) gets no `seo` object.
- **URL** comes from the content type's pattern in `entry.url_patterns`, joined
  to the core **Frontend URL**. See
  [Configuration](/docs/seo-configuration#entry-url-patterns). These patterns
  must match the routes your frontend actually serves.
- **Indexability**: an entry is `index` only when its status is `published`, its
  `published_at` is not in the future, its unpublish date has not passed, it has
  a URL, and the site is in production (while **noindex on non-production
  environments** is on).
- **Templates and identity** come from the SEO Settings and any content type
  defaults.

Two differences from pages rendered by a plugin such as Magna Pages:

- **Per-page overrides are not applied.** The SEO title, description, canonical,
  robots switches and social fields typed into the entry editor's SEO section do
  not change the delivery `seo` object. Store values you need in a headless
  frontend as fields on the content type (the excerpt fields feed the
  description), or set content type defaults.
- **Delivery entries are described as plain pages.** `og:type` is `website`,
  and the JSON-LD graph has no article node unless the content type's
  `schema_type` default requests one. Image width and height appear only when
  the media payload carries them, and no site icon links are included.

### Next.js

```tsx
export async function generateMetadata({ params }) {
  const entry = await getEntry(params.slug)
  const seo = entry.seo

  return {
    title: seo.title,
    description: seo.meta.description,
    robots: seo.meta.robots,
    alternates: { canonical: seo.links.canonical },
    openGraph: {
      title: seo.properties['og:title'],
      images: seo.properties['og:image'] ? [seo.properties['og:image']] : [],
    },
  }
}
```

Render the JSON-LD as its own script tag:

```tsx
{entry.seo.jsonld.map((graph, i) => (
  <script key={i} type="application/ld+json"
          dangerouslySetInnerHTML={{ __html: JSON.stringify(graph).replace(/</g, '\\u003c') }} />
))}
```

### Nuxt

```ts
const { seo } = entry
useHead({
  title: seo.title,
  meta: Object.entries(seo.meta).map(([name, content]) => ({ name, content })),
  link: seo.links.canonical ? [{ rel: 'canonical', href: seo.links.canonical }] : [],
  script: seo.jsonld.map(graph => ({ type: 'application/ld+json', innerHTML: JSON.stringify(graph) })),
})
```

### Astro

`entry.seo.head_html` can be emitted directly with `set:html` inside `<head>`,
which is the shortest path when you have no head-merging needs of your own.

## Redirects

Your frontend's 404 page should ask the CMS before it renders:

```
GET /seo/redirect-hint?path=/old-page
```

A match returns `200`:

```json
{ "redirect": { "to": "/new-page", "status": 301 } }
```

| Response | Meaning |
| --- | --- |
| `200` with `redirect.to` and `redirect.status` | Redirect the visitor. Chains are already collapsed, so `to` is the final destination. |
| `200` with `"status": 410` and `"to": null` | The page is permanently gone. Respond with 410. |
| `404` with `{ "redirect": null }` | No rule matched. Render your own not-found page. |
| `422` | The `path` query parameter is missing. |

The endpoint is public, needs no API key, and is limited to 60 requests per
minute per client. Lookups through it do not count toward a rule's hit counter.
This route is registered on the CMS's web routes at `/seo/redirect-hint`, not
under `/api/v1`.

## Sitemaps and robots.txt

`/sitemap.xml`, `/sitemap-{source}.xml`, `/robots.txt` and `/llms.txt` are served
by the CMS host. Point search consoles at the CMS origin for these, or proxy them
through your frontend, but do not generate a second set that could disagree.

Sitemaps list content from registered sources only; entries served solely through
the delivery API are not included unless a plugin registers them. See
[Sitemaps and robots.txt](/docs/seo-sitemaps-and-robots).
