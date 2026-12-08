# Installing Magna SEO

Magna SEO installs from the admin panel. No terminal is needed.

## Requirements

- Magna core 1.x and PHP 8.3 or newer.
- A host cron entry for scheduled work (see [Scheduled work](#scheduled-work)).
- A queue worker is recommended. Background scans and automatic IndexNow
  submission run as queued jobs.

## Install from the panel

1. In the admin panel, open **Plugins** and switch to the **Add New Plugin** tab.
   It lists the official plugin catalog.
2. Find **Magna SEO** and click **Install**. The install runs in the background
   (with an inline fallback when no background process is available) and enables
   the plugin when it finishes. Enabling runs the plugin's database migrations.
3. The plugin now appears under **Installed Plugins**, where you can **Disable**
   or **Enable** it later.

After the install, an **SEO** group appears in the admin navigation.

## First steps

Open **SEO → Setup**. It is a checklist, not a wizard: every step reports whether
it is already done.

| Step | Done when |
| --- | --- |
| Set the site URL | The **Frontend URL** is set in core **Settings → URLs & Frontend**. Canonical URLs, sitemaps and structured data are built from it. |
| Name the site and who is behind it | **Site name** and either **Organization name** or **Person name** are filled in on the SEO Settings screen. |
| Content is registered with SEO | At least one content plugin (for example Magna Pages or `magna-cms/blog`) has registered a source. |
| Decide your AI crawler policy | The checklist has been marked complete. |
| Let the generated robots.txt take effect | No static `public/robots.txt` file is in the way. |
| Run the first scan | A site scan has run at least once. **Run now** runs it immediately. |

**Hide this checklist** removes Setup from the navigation. The remaining steps
are still reflected on the dashboard.

## Permissions

The plugin declares these permissions. Grant them to roles in the admin panel
under **Access → Roles**.

| Permission | Grants |
| --- | --- |
| `seo.meta.edit` | The **Content** screen (every page with its scores, title and description editable in place). |
| `seo.settings.manage` | The **Settings** and **Setup** screens, the **Let SEO serve robots.txt and favicon.ico** action, and the dashboard's **Run pending jobs** button. |
| `seo.redirects.manage` | The **Redirects** and **Not found (404)** screens. |
| `seo.scans.run` | The **Dashboard** and the scan results page. Users with this permission also receive a panel notification when a scan finds something new. |
| `seo.integrations.manage` | Declared for integrations. The current screens do not check it: Search Console, Bing and Chrome UX Report credentials live on the Settings screen, which requires `seo.settings.manage`. |

The SEO panel inside the entry editor is not gated by a separate permission: anyone
who can edit an entry can edit its SEO fields.

## Scheduled work

Magna runs scheduled tasks from one host cron entry:

```
* * * * * php artisan schedule:run
```

With that in place, SEO schedules a site scan (by default every Sunday at
03:00, configurable through `seo.scan.schedule` in `config/seo.php`). The
scheduled scan is dispatched to the queue, so it also needs a queue worker.

Scans started from the **Run scan** button on the dashboard run immediately and do
not need a worker.

## Uninstalling

Disabling the plugin keeps its data. When you uninstall it and choose to purge its
data, Magna drops the plugin's own tables: `magna_seo_meta` (per-page overrides
and cached scores), `seo_scans`, `seo_scan_issues`, `seo_redirects` and
`seo_not_found_log`. Your content itself is not touched.

## Next

- [Configuration](/docs/seo-configuration)
- [Usage](/docs/seo-usage)
