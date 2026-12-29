=== CoverFold – Photo & Video Album Gallery ===
Contributors: mkrndmane, wpgenius, sohamjoshi8275
Tags: gallery, album, portfolio, lightbox, video gallery
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.3.5
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Stunning photo and video albums. One cover image opens the full album in a popup, with a filterable grid for Elementor and the block editor.

== Description ==

**CoverFold** shows your work as a grid of album covers. Click a cover and the whole album opens in a lightbox, with photos and videos side by side.

It suits photographers, studios, agencies, event organisers, schools and anyone who has more pictures than fit on one page.

= How it works =

1. Create an album under **CoverFold → Add New Album**.
2. Set a featured image as the album cover.
3. Add photos and videos from the Media Library, and paste YouTube or Vimeo links.
4. Show your albums with the **CoverFold Albums** block, the Elementor widget or the `[coverfold]` shortcode.

= Features =

* **Albums, not single images.** Each album is a stack of photos and videos behind one cover.
* **Photos and videos together.** Media Library images and MP4/WebM videos, YouTube videos, YouTube playlists and Vimeo videos.
* **Lightbox** powered by Foldbox, with thumbnails, zoom, fullscreen, slideshow, captions, swipe and keyboard support.
* **Category filters** with smooth animations. Only categories that have albums in the grid are shown.
* **Block editor block** with live preview.
* **Elementor widget** with full style controls for cards, titles and filter buttons.
* **Shortcode** for any other page builder or theme.
* **Responsive columns** for desktop, tablet and mobile.
* **Load more** button for large grids: show a first batch of albums and reveal the rest on request.
* **Drag-and-drop ordering** of photos and videos inside an album.
* **Accessible:** keyboard-friendly cards and filter buttons.
* **Lightweight:** scripts load only on pages that show albums.
* **Translation ready.**

= Shortcode =

`[coverfold]`

Options:

* `category` – category slugs or IDs, comma separated
* `ids` – album IDs, comma separated
* `number` – how many albums (default: all)
* `per_page` – show this many albums with a "Load more" button for the rest (default 0: all at once)
* `orderby` – `date`, `title`, `menu_order`, `modified` or `rand`
* `order` – `DESC` or `ASC`
* `columns`, `columns_tablet`, `columns_mobile` – 1 to 6 (default 3 / 2 / 1)
* `gap` – spacing in pixels (default 20)
* `filters` – `yes` to show category filters
* `all`, `all_label` – show and label the "All" filter button
* `filter_order` – `name` (alphabetical, default) or `albums` (the order categories first appear in the grid)
* `title`, `title_tag`, `title_align` – album titles
* `count` – `yes` to show "12 photos · 2 videos" on covers
* `videos`, `captions`, `thumbnails`, `zoom`, `fullscreen`, `slideshow`, `download` – lightbox features (`yes` / `no`)
* `autoplay` – `yes` to start the slideshow automatically
* `hover` – `zoom` or `none`

Example: `[coverfold category="weddings,events" columns="4" filters="yes" count="yes"]`

= Coming from Album Station? =

CoverFold is the new name of Album Station. CoverFold moves your albums, categories, videos and YouTube API key over automatically once Album Station is deactivated: right away if it already is when you activate CoverFold, otherwise as soon as you deactivate it. While Album Station is still active, a notice reminds you to deactivate it. Pages built with the old Elementor widget or the `[feature_album]` shortcode keep working. After the move you can delete Album Station.

== External services ==

CoverFold connects to these services only when an album contains the matching video links:

* **YouTube** – Thumbnails load from `i.ytimg.com` when a visitor opens an album, and videos play in an embedded YouTube player (`youtube-nocookie.com`) once the visitor presses play. For YouTube playlists, your site calls the YouTube Data API (`googleapis.com`) with your API key and the playlist ID to list the videos; results are cached for 12 hours. [YouTube Terms of Service](https://www.youtube.com/t/terms), [Google Privacy Policy](https://policies.google.com/privacy).
* **Vimeo** – Your site calls Vimeo's oEmbed endpoint (`vimeo.com/api/oembed.json`) with the video URL to get its title and thumbnail; results are cached for 12 hours. Thumbnails load from `i.vimeocdn.com` when a visitor opens an album, and videos play in an embedded Vimeo player (`player.vimeo.com`) once the visitor presses play. [Vimeo Terms of Service](https://vimeo.com/terms), [Vimeo Privacy Policy](https://vimeo.com/privacy).

Requests from your site (YouTube Data API and Vimeo oEmbed) happen when you save an album, when a page shows an album whose video data is not cached yet (for example right after you clear the video cache), and, after the 12-hour cache expires, in the background through WP-Cron. They send only the playlist ID or video URL (and, for YouTube, your API key), never visitor data.

Thumbnails and embedded players are loaded directly by the visitor's browser, so YouTube or Vimeo receive the visitor's IP address and browser details as with any embedded image. Thumbnails load when the visitor opens an album; players load only after the visitor presses play.

== Installation ==

1. Install CoverFold from **Plugins → Add New**, or upload the `coverfold` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Go to **CoverFold → Add New Album** and create your first album.
4. Add the **CoverFold Albums** block to a page, use the Elementor widget, or paste `[coverfold]`.

== Frequently Asked Questions ==

= Which videos can I add? =

Videos uploaded to the Media Library (MP4 or WebM), YouTube videos, YouTube playlists and Vimeo videos. Paste one link per line in the **Video links** box of an album.

= Do I need a YouTube API key? =

Only for YouTube playlists. Single YouTube and Vimeo videos work without a key. Add the key under **CoverFold → Settings**.

= Can I put videos before the photos? =

Yes. Each album has a **Show video links** option: before or after the photos. Media Library videos follow the order you drag them into.

= How do I change the order of albums? =

Set the **Order** field in the album's **Page Attributes** box and choose "Custom order" in the block or widget, or use `orderby="menu_order" order="ASC"` in the shortcode.

= Where does the album cover come from? =

From the album's featured image. If there is none, the first photo in the album is used.

= Does it work with my theme? =

Yes. CoverFold uses its own small stylesheet and works with any theme. Colours can be changed in the Elementor widget, or with CSS custom properties such as `--coverfold-accent`.

= Can I link to a particular album or category? =

Yes. While visitors browse, the address bar follows what they see, so they can copy and share it: `#album=birds` opens that album, `#album=birds&photo=3` opens it at the third item, and `#category=wildlife` shows that category. The album and category names in the link are their slugs. Developers can turn this off with the `coverfold_deep_links` filter.

= Are the albums public pages? =

No. Albums are shown only through the block, widget or shortcode. Developers can change this with the `coverfold_post_type_args` filter.

== Screenshots ==

1. Album grid with category filters.
2. An album open in the lightbox, with thumbnails.
3. Editing an album: drag-and-drop photos and videos, and video links.
4. The CoverFold Albums block settings.
5. The Elementor widget.

== Third-party libraries ==

* [Foldbox](https://github.com/wpgenius/foldbox) 2.0.1 – MIT

Unminified sources are available at the links above.

== Changelog ==

= 2.3.5 - 2026-12-29 =

* Security: Start the Album Station migration only from an administrator's admin page
* Fix: Open albums whose photo captions contain quotes
* Fix: Keep percent-encoded characters in pasted video links
* Fix: Use correct plural forms for album and video counts
* Maintenance: Explain the term migration and video cache in code comments

= 2.3.4 - 2026-12-26 =

* Enhancement: Load more button for large album grids

= 2.3.3 - 2026-12-26 =

* Maintenance: Update Foldbox to 2.0.1

= 2.3.2 - 2026-12-14 =

* Fix: Lightbox: every album opens as a dialog named "Album"
* Maintenance: Mark as tested up to WordPress 7.2

= 2.3.1 - 2026-12-06 =

* Maintenance: Update Foldbox to 2.0.0

= 2.3.0 - 2026-11-30 =

* Enhancement: Shareable links to an album, a photo or a category
* Fix: Include the photo and video count in each album button's name
* Fix: Show a visible focus outline on the category filters
* Fix: Announce the number of albums shown after filtering
* Fix: Reorder album photos and videos with the keyboard

= 2.2.0 - 2026-11-30 =

* Enhancement: Style settings for the CoverFold Albums block: cards, titles, filters and colours
* Enhancement: Option to show the category filters in album order
* Fix: Update Foldbox to 1.4.2: play a video from the keyboard

= 2.1.8 - 2026-11-28 =

* Fix: Keep the photo and video count on one line on narrow album cards

= 2.1.7 - 2026-11-28 =

* Enhancement: Use the full plugin title: CoverFold – Photo & Video Album Gallery
* Enhancement: Write the plugin name as CoverFold

= 2.1.6 - 2026-11-26 =

* Maintenance: Update Foldbox to 1.3.1

= 2.1.5 - 2026-11-25 =

* Maintenance: Install Foldbox from npm and update it to 1.2.0

= 2.1.4 - 2026-11-24 =

* Security: Block direct access to the block asset file
* Fix: Version the block editor script with the plugin version
* Fix: Correct when Album Station albums move over in the readme

= 2.1.3 - 2026-11-23 =

* Security: Escape the settings link in the album editor at output
* Fix: Mention page-view requests in the readme external services section
* Maintenance: Use 'block editor' in the plugin header description

= 2.1.2 - 2026-11-23 =

* Security: Escape output at the point of echo (late escaping)
* Security: Sanitize the video position field on save
* Fix: Show the Album Station notice only on relevant screens
* Fix: Describe external services accurately in the readme

= 2.1.1 - 2026-11-23 =

* Fix: The migration now recounts only the categories it moved or copied
* Maintenance: The CSS that hides the category Parent field is added with wp_add_inline_style()

= 2.1.0 - 2026-11-20 =

* Enhancement: Replace lightGallery with an MIT-licensed lightbox

= 2.0.0 - 2026-11-20 =

* Enhancement: Rename the plugin to Coverfold Album Gallery (slug coverfold)
* Enhancement: Replace Isotope with an MIT-licensed filter

= 1.0.5 =

* Fixed: album pages no longer go empty when Coverfold is activated while Album Station is still active (#43)
* Fixed: expired Vimeo and YouTube playlist data refreshes in the background instead of slowing page loads (#44)
* Fixed: the lightbox loads a 2048px image with srcset instead of the full-size original (#45)
* Fixed: a fast double-click no longer opens two lightboxes (#46)
* Fixed: Vimeo thumbnails fall back to the video icon when Vimeo does not answer (#47)
* Changed: album categories are top-level only (#48)

= 1.0.4 =

* Fixed: category migration moves only the terms used by migrated albums (#40)
* Fixed: a fatal error when a video URL has array-valued parameters (#41)

= 1.0.3 =

* Changed: Plugin URI and Author URI now point to different pages (#35)

= 1.0.2 =

* Fixed: dragging photos sideways in the album editor reorders them (#32)
* Fixed: uploaded videos without a poster no longer borrow the album cover; the thumbnail strip shows a video icon (#33)

= 1.0.1 =

* Match the readme.txt plugin name to the plugin header (#28)
* Remove the Domain Path header (#29)
* Use lightGallery's default licence key (#30)

= 1.0.0 =

* Album Station is now Coverfold, rebuilt from the ground up.
* New: Coverfold Albums block for the block editor.
* New: Media Library videos, cached YouTube playlists, and Vimeo titles and thumbnails.
* New: drag-and-drop photo and video ordering, responsive columns, "All" filter, photo and video count.
* Improved: Elementor widget with scoped style controls; several grids can share a page.
* Improved: security hardening and translation support throughout.
* Automatic migration from Album Station.

== Upgrade Notice ==

= 1.0.0 =
Album Station is now CoverFold. Your albums move over automatically when you activate CoverFold.
