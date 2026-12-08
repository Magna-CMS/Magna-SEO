# Template tokens

Title and description templates use `%%token%%` placeholders, resolved per page.
Tokens are case-insensitive. An unknown token resolves to an empty string rather
than being left in the output, so a visitor never sees `%%sitename%%` in a
browser tab. Repeated whitespace left behind by an empty token is collapsed.

| Token | Resolves to |
| --- | --- |
| `%%title%%` | The page's own title. |
| `%%sitename%%` | The **Site name** setting. Empty when that setting is blank. |
| `%%sep%%` | The **Title separator** setting. |
| `%%excerpt%%` | The page's excerpt, or its body text truncated on a word boundary. |
| `%%date%%` | The publication date, as `YYYY-MM-DD`. Empty when the page has none. |
| `%%locale%%` | The page's locale. |

## Where templates are set

- **Default title template** and **Default description template** on the SEO
  Settings screen apply to every page.
- A content type can carry its own `title_template` and `description_template`
  (see [Configuration](/docs/seo-configuration#per-content-type-defaults)).
  Only the keys a type sets are layered over the site defaults.
- A per-page **SEO title** or **Meta description** in the entry editor replaces
  the template entirely.

## Defaults

```
Default title template:       %%title%% %%sep%% %%sitename%%
Default description template: %%excerpt%%
Title separator:              -
```

## Dangling separators

A title template like `%%title%% %%sep%% %%sitename%%` renders as `Title`, not
`Title -`, when the site name is blank: separator characters and whitespace are
trimmed from both ends of the rendered title. If a title template renders to
nothing at all, the page's own title is used.

## Length

Descriptions derived from body text are truncated on a word boundary at
`description_length` in `config/seo.php` (155 characters by default) and end
with an ellipsis. An excerpt is used as written, and an explicit override is
never truncated.

The entry editor's Google preview measures the pixel width of the title and
description, because search results are cut off by width rather than by
character count.
