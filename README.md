# Elementor Link Fixer

A WordPress plugin that bulk replaces empty or `#` placeholder links in Elementor widgets across all pages and posts — in one click, without touching each page manually.

Built by [Looper Global](https://looper.global) / Gil Cagalawan.

---

## The Problem

When building Elementor sites, buttons and images are often given `#` as a placeholder link. Replacing these one by one across dozens of pages is tedious and time-consuming. No free tool handles this cleanly — the popular search/replace plugins either corrupt Elementor's JSON or miss the `link` key that Elementor actually renders from.

## What It Does

- Replaces `#` and empty links in Elementor **Button**, **Image**, **Icon Box**, **Image Box**, and **Call to Action** widgets
- Works across all pages and posts, or a specific post/page ID
- Uses Elementor's own `Document->save()` API to ensure proper cache flushing and CSS regeneration — the same as clicking Update in the editor
- Preserves all existing page settings (background color, hide title, etc.) during the save
- Includes a dry run mode so you can preview exactly what will change before committing
- Includes inspector tools to debug raw Elementor data, meta keys, and revisions for any post

---

## Installation

1. Download the latest release zip
2. Go to **WordPress Admin > Plugins > Add New > Upload Plugin**
3. Upload the zip and activate
4. Find **Link Fixer** in the left sidebar

---

## Usage

### Run Fixer

1. Enter the **Replacement URL** — the URL you want all matched links updated to
2. Select the **Widget Types** you want to target (all checked by default)
3. Choose **Scope** — all pages & posts, or a specific post ID
4. Check **Dry run** first to preview which widgets will be affected
5. Uncheck dry run and run again to apply changes
6. Go to **Elementor > Tools > Regenerate Files & Data** and clear any caches after running

### Inspector Tools

Enter any post/page ID to:

- **Dump Button JSON** — shows the raw settings stored for every button widget on that page, useful for debugging link structure
- **All Elementor Meta Keys** — lists every Elementor-related meta key stored for that post
- **Inspect Revisions** — shows all WordPress revisions and autosaves, whether each has Elementor data, and whether any still contain `#` links

---

## Important Notes

- **Always back up your database before running.** This plugin writes directly to your database.
- Dry run mode makes no changes — use it first every time.
- After running, go to **Elementor > Tools > Regenerate Files & Data** and clear your caching plugin and CDN cache.
- Once done, deactivate and delete the plugin — it is a one-time utility.

---

## Supported Widget Types

| Widget | Elementor Type |
|---|---|
| Button | `button` |
| Image | `image` |
| Icon Box | `icon-box` |
| Image Box | `image-box` |
| Call to Action (Pro) | `call-to-action` |

---

## Why Not Just Use Search & Replace Plugins?

Most database search/replace tools (Better Search Replace, WP Search & Replace, etc.) work at the raw text level. Elementor stores its data as serialized JSON, and a naive text replacement can corrupt the structure or miss the `link` key that Elementor actually reads when rendering buttons on the front end.

This plugin decodes the JSON properly, patches both the `url` and `link` keys that Elementor requires, and uses Elementor's own save API to write back — the same way the editor does it.

---

## Compatibility

- WordPress 6.0+
- Elementor 3.x and 4.x (Free and Pro)
- PHP 8.0+

---

## License

MIT — see [LICENSE](LICENSE)

---

## Contributing

Pull requests welcome. If you encounter a widget type not covered, open an issue with the raw JSON from the Inspector Tools dump and it can be added.
