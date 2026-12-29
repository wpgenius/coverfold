# Requirements

What CoverFold must do, for the people and the coding agents who change it.
Keep it short and true; update it in the same pull request as a change it describes.

## Purpose

Show a site's photos and videos as a grid of album covers. Clicking a cover opens
the whole album in a lightbox (Foldbox), with photos and videos side by side.
Published on WordPress.org as `coverfold`; it replaces the older Album Station plugin.

## Users

- Site owners who create albums in the admin and place them on pages.
- Visitors who browse the grid, filter it and view albums in the lightbox.
- Developers who adjust it through the hooks listed in README.md.

## Must-have features

- Albums (`coverfold_album` posts) with a cover image, Media Library photos,
  MP4/WebM videos, YouTube videos and playlists, and Vimeo videos, in a
  drag-and-drop order.
- Three ways to show albums, all rendered by the same markup
  (`includes/class-coverfold-renderer.php`): the block, the Elementor widget and
  the `[coverfold]` shortcode. Their options stay in step.
- Category filters, a "Load more" button, and responsive columns.
- Deep links: the address bar follows the open album, photo and category
  (`#album=slug&photo=2`, `#category=slug`), and such a link opens it.
- Accessible: cards and buttons work by keyboard, the lightbox is a named dialog
  and focus returns to the card on close. The grid works without JavaScript.
- Scripts and styles load only on pages that show albums.
- One-time migration of Album Station albums, settings and shortcodes
  (`[feature_album]` and the old Elementor widget keep working).

## Out of scope

- Paid upgrades, licensing or remote updates.
- Image editing, uploads outside the Media Library, or proofing and selling photos.
- Migrating from gallery plugins other than Album Station.

## Supported versions

- WordPress 6.3 or later (`Requires at least`), tested up to the latest release.
- PHP 7.4 to 8.5 (`Requires PHP`).
- Elementor is optional; the widget loads only when it is active.
- Node.js 20.19+ or 22.12+ for the JS/CSS lint and the Foldbox copy script.

## Dependencies and outside services

- Foldbox (MIT), shipped as a copy in `assets/vendor/foldbox/` from the npm package.
  No other runtime dependencies; Composer and npm packages are for development only.
- YouTube (Data API for playlists, thumbnails, embedded player) and Vimeo (oEmbed,
  thumbnails, embedded player), only for albums that contain such links. The
  "External services" section of `readme.txt` says exactly what is sent and when.

## Data stored

- Options: `coverfold_settings`, `coverfold_db_version`, `coverfold_cache_version`,
  `coverfold_migration_notice`.
- Albums (`coverfold_album` posts) and their categories (`coverfold_category`
  terms), with post meta `_coverfold_media`, `_coverfold_video_links` and
  `_coverfold_videos_position`.
- Cached video data in transients named `coverfold_*`, refreshed by the
  `coverfold_refresh_video_data` WP-Cron event.
- Uninstall removes the options, the event and the transients. Albums and their
  categories stay: they are the site owner's content (CI checks this).
