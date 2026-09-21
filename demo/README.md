# Nightshade demo content

`demo/demo-import.php` fills an empty WordPress site that has Nightshade active (and the Classic Editor plugin active) with a complete demo site for the invented brand **Nocturne Reel** — 50 counted items, 109 attachments, 5 pages, 6 authors, 12 categories, 48 tags, 6 navigation menus, 2 sidebar widgets, and every theme options field.

## Usage

```bash
wp eval-file wp-content/themes/nightshade/demo/demo-import.php
```

| Argument | What it does |
| --- | --- |
| *(none)* | Import. Refuses if demo content already exists. |
| `reset` | Delete the existing demo content and its settings backup, then import again. |
| `purge` | Delete the demo content, restore the pre-import settings, and stop. |
| `count=N` | Import only the first N items. Pages, menus and settings are always created. `count=4` gives one of each kind: video, gallery, standard, sponsor. |
| `seed=N` | Make every random choice repeatable. Defaults to `seed=1`; the seed is printed in the success line. |
| `no-comments` | Skip comment generation. |
| `verify` | Change nothing; check every demo item against the data model and exit non-zero if anything is wrong. |

Arguments combine, for example:

```bash
wp eval-file .../demo/demo-import.php reset seed=7 count=20
wp eval-file .../demo/demo-import.php verify
wp eval-file .../demo/demo-import.php purge
```

## What it creates

- **45 posts** — 15 video, 15 gallery, 15 standard — plus **5 `nightshade_sponsor` posts**, in a repeating cycle so `count=4` yields one of each.
- **Video posts:** 13 carry a `[video]` shortcode pointing at their own sideloaded MP4 (so the theme's player, the duration badge and the in-editor frame picker all work), 2 carry a YouTube oEmbed URL so the empty-duration state shows. One in five has the LIVE badge.
- **Gallery posts:** `[gallery ids="…"]` with 6, 12 or 18 frames, always whole rows of the six-column desktop grid, drawn from a shared 48-image pool. A third use the per-post `slider` layout override, a third `grid`, a third the Customizer/options default.
- **Media:** 96 deterministic picsum photos (no two the same photo), 13 MP4 copies from three freely licensed clips, and a GD-drawn site icon. Featured images are 1680 px wide so every registered crop — including the 21:9 `nightshade-feature` — is really generated.
- **Settings:** site name, tagline and site icon through a `WP_Customize_Manager`, and all 18 `nightshade_options` fields through the theme's own `nightshade_sanitize_options()`.
