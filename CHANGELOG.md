# Changelog

All notable changes to Magna SEO are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.0] - 2026-12-09

Rich heads for content a renderer draws but does not own. Release together with Magna Blog 1.4.0
and Magna Pages 0.9.3-alpha.

### Added

- **`ResolvesSubjectsByPath`**, an optional source contract, and `SeoSourceRegistry::resolvePath()`.
  A renderer asks for the subject at a path. The owning source answers with its full subject,
  and the renderer applies that subject's stored override. A source that throws is skipped.
- **`ProvidesFeeds`**, an optional source contract. A source's feeds are listed in its `llms.txt`
  section.
- **`SubjectChanged`**, an event for content outside entries. It queues the URL for IndexNow
  (when opted in) and drops the cached sitemaps and `llms.txt`, as entry events already do.
- Listings and articles:
  - `rel="prev"`/`rel="next"` and RSS `<link rel="alternate">` from a subject's `raw`.
  - `Archive` subjects are `CollectionPage`s, and a new `Blog` node covers a blog's front listing.
  - Articles gain `article:author`, `article:section`, `articleSection`, `keywords` and an
    `isPartOf` series.
- **Social image and Twitter image pickers** in the entry SEO panel, stored in the existing
  `og_image_id`/`twitter_image_id` columns.

### Changed

- Listings (`Archive` subjects) appear in sitemaps, `llms.txt` and rendered heads. They are left
  out of the SEO Content list, keyword coverage, link suggestions, analysis, scans and the
  scorecard, because they have no content of their own to judge.
- The head payload's delivery array has a `feeds` key, only when the document has feeds.
