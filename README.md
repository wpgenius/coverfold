# CoverFold – Photo & Video Album Gallery

[![Latest release](https://img.shields.io/github/v/release/wpgenius/coverfold)](https://github.com/wpgenius/coverfold/releases/latest) [![CI](https://github.com/wpgenius/coverfold/actions/workflows/ci.yml/badge.svg)](https://github.com/wpgenius/coverfold/actions/workflows/ci.yml) [![Release](https://github.com/wpgenius/coverfold/actions/workflows/release.yml/badge.svg)](https://github.com/wpgenius/coverfold/actions/workflows/release.yml) [![Deploy](https://github.com/wpgenius/coverfold/actions/workflows/deploy.yml/badge.svg)](https://github.com/wpgenius/coverfold/actions/workflows/deploy.yml) [![License: GPL v3+](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE) [![Try it in your browser](https://img.shields.io/badge/WordPress_Playground-Try_it_in_your_browser-3858e9?logo=wordpress)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/wpgenius/coverfold/main/.wordpress-org/blueprints/blueprint.json) [![WordPress.org](https://img.shields.io/wordpress/plugin/v/coverfold?label=WordPress.org)](https://wordpress.org/plugins/coverfold/) [![WordPress tested](https://img.shields.io/wordpress/plugin/tested/coverfold)](https://wordpress.org/plugins/coverfold/) [![Active installs](https://img.shields.io/wordpress/plugin/installs/coverfold)](https://wordpress.org/plugins/coverfold/)

**Stunning photo & video albums for WordPress.**

CoverFold shows a filterable grid of album covers. Click a cover and the whole album (photos, Media Library videos, YouTube, YouTube playlists and Vimeo) opens in a [Foldbox](https://github.com/wpgenius/foldbox) lightbox. Use it as a block editor block, an Elementor widget or the `[coverfold]` shortcode.

CoverFold is the successor of Album Station and migrates its albums automatically.

## Structure

| Path | What it does |
| --- | --- |
| `coverfold.php` | Plugin bootstrap |
| `includes/class-coverfold-post-type.php` | `coverfold_album` post type, `coverfold_category` taxonomy |
| `includes/class-coverfold-meta-box.php` | Album edit screen: media picker, video links |
| `includes/class-coverfold-album.php` | Album data and lightbox items |
| `includes/class-coverfold-videos.php` | YouTube / playlist / Vimeo parsing and cached remote data |
| `includes/class-coverfold-renderer.php` | Shared grid markup for block, widget and shortcode |
| `includes/class-coverfold-block.php`, `blocks/album-grid/` | Block editor block (plain JS, no build step) |
| `includes/elementor/` | Elementor widget (+ hidden Album Station compatibility widget) |
| `includes/class-coverfold-shortcode.php` | `[coverfold]` and legacy `[feature_album]` |
| `includes/class-coverfold-migration.php` | One-time Album Station migration |
| `assets/vendor/foldbox/` | Foldbox 2.0.1 (MIT): lightbox and animated filter, copied from the npm package |

## Try it in your browser

[**Open the demo in WordPress Playground**](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/wpgenius/coverfold/main/.wordpress-org/blueprints/blueprint.json): it installs the latest release with six sample albums and a demo page. (Playground downloads `releases/latest/download/coverfold.zip`, so it needs at least one release.)

## How changes ship

```
issue  →  branch  →  pull request (Closes #N)  →  squash merge to main  →  automatic release  →  deploy (if enabled)
```

- **`main` is protected.** Changes go through pull requests, merged with squash. Repository admins can still bypass the rules.
- **Every PR closes an issue.** The *Linked issue* check fails a PR without `Closes #N`. One request with several changes = one issue per change, delivered in one PR.
- **CI** runs on every PR and must pass: PHP 7.4–8.5 syntax and unit tests, PHPCS, the security sniffs, PHPStan, JS/CSS lint, WordPress Plugin Check, the pre-submission checks and the Elementor rendering tests. The **Security** job fails only on security errors in lines the PR adds or edits (`.github/scripts/security-check.sh`); it can't see a check that was removed, so it doesn't replace a review. Plugin Check fails when `Tested up to` in `readme.txt` is behind the latest WordPress, so bump it after testing each new WordPress version.
- **Releases are automatic.** On each merge to `main`, the [Release workflow](.github/workflows/release.yml) releases only if the plugin zip would change (everything [`.distignore`](.distignore) doesn't exclude). It bumps the version (patch by default, or minor/major with the `release:minor` / `release:major` label), writes the changelog (one line per closed issue; issues labelled `changelog:skip` are left out) and the version into `readme.txt` and the plugin header, commits that to `main`, tags it and publishes a GitHub release with `coverfold.zip`.
- **Claude skills stay current.** Once a month the [Agent skills sync](.github/workflows/agent-skills-sync.yml) compares `.claude/skills/` with WordPress/agent-skills and, when they changed, opens an issue and a PR. Close and reopen that PR so CI runs.
- **Each release deploys to WordPress.org.** The [Deploy workflow](.github/workflows/deploy.yml) runs inside the Release run while the repo variable `DEPLOY_ENABLED` is `true` (`DEPLOY_METHOD=wporg`). `WPORG_AUTO_DEPLOY=true` makes every release deploy after a 15-minute wait, and only the newest release deploys when several PRs merge in a row; without it, run Deploy by hand for a release.

## Development

```bash
composer install && npm ci
```

| Command | What it checks |
|---|---|
| `composer lint` | PHP syntax |
| `composer phpcs` | WordPress Coding Standards (`composer phpcbf` fixes most issues) |
| `composer security` | Every security finding: escaping, input validation and sanitizing, nonces, prepared SQL. For reviews; CI checks only the lines a change touches |
| `composer phpstan` | Static analysis |
| `composer test` | Unit tests |
| `npm run lint` | JS and CSS (Node 22.12 or newer) |

**For people and coding agents.** [`REQUIREMENTS.md`](REQUIREMENTS.md) says what the plugin must do; [`AGENTS.md`](AGENTS.md) gives agents the commands, the layout and the repo rules, and `CLAUDE.md` points Claude Code to it. None of them ship.

### Updating Foldbox

[Foldbox](https://www.npmjs.com/package/foldbox) is an npm dependency. The plugin ships a copy of its built files in `assets/vendor/foldbox/`, because the release zip has no `node_modules`. After changing its version in `package.json` (Dependabot opens a monthly PR for it), run:

```bash
npm ci && npm run vendor:foldbox
```

and commit the result. This copies `foldbox.min.js`, `foldbox.min.css` and `LICENSE`, and updates the Foldbox version in `class-coverfold-assets.php`, `readme.txt` and this README. CI (`npm run vendor:foldbox:check`) fails while the shipped copy differs from the installed package.

A local site: `cp .env.example .env && docker compose up -d`, then open http://localhost:8000.

## Developer hooks

- `coverfold_post_type_args`, `coverfold_taxonomy_args` – change registration arguments
- `coverfold_query_args` – change the album query
- `coverfold_album_items` – change an album's lightbox items
- `coverfold_grid_html` – change the grid markup
- `coverfold_playlist_max_videos` – videos loaded per YouTube playlist (max 50)
- `coverfold_deep_links` – return `false` to stop the address bar following the open album, photo and category (`#album=slug&photo=2`, `#category=slug`)

## License

GPL-3.0-or-later. See `LICENSE`.

## Photo and video credits

The screenshots and the Playground demo use photos from the [WordPress Photo Directory](https://wordpress.org/photos/), shared under [CC0](https://wordpress.org/photos/license/). Thank you to the photographers:

- [Antonio López Chacón](https://wordpress.org/photos/author/alopcha/): Birds
- [Brandon Zhang](https://wordpress.org/photos/author/heybran/): Birds
- [Mutebi Ivan Junior](https://wordpress.org/photos/author/mutebiivanjunior/): Big animals
- [RawKreative](https://wordpress.org/photos/author/rawkreative/): Big animals
- [Sujata Paul](https://wordpress.org/photos/author/sujatapaul007/): Big animals
- [jose3001](https://wordpress.org/photos/author/jose3001/): Waterfalls & forests
- [dangrijal](https://wordpress.org/photos/author/dangrijal/): Waterfalls & forests
- [jbarquero90228](https://wordpress.org/photos/author/jbarquero90228/): Waterfalls & forests, Beaches & sunsets
- [Jessica Brenes](https://wordpress.org/photos/author/jessicabs4/): Waterfalls & forests, Flowers
- [Mohithcharan V](https://wordpress.org/photos/author/mohithcharan/): Flowers
- [Tawhid Sadman](https://wordpress.org/photos/author/sadmantawhed/): Flowers
- [jdaraya](https://wordpress.org/photos/author/jdaraya/): Mountains & lakes
- [xbullscm](https://wordpress.org/photos/author/xbullscm/): Mountains & lakes
- [vvega27](https://wordpress.org/photos/author/vvega27/): Mountains & lakes
- [Francisco Mora](https://wordpress.org/photos/author/famora/): Mountains & lakes
- [mhernandez10314](https://wordpress.org/photos/author/mhernandez10314/): Beaches & sunsets
- [Keily Nuñez Chaves](https://wordpress.org/photos/author/keilynunezchaves/): Beaches & sunsets
- [Makarand Mane](https://wordpress.org/photos/author/mkrndmane/): Ceremony
- [Anis](https://wordpress.org/photos/author/anish29/): Ceremony, Celebrations
- [Sharankrishna VP](https://wordpress.org/photos/author/sharankrishna/): Celebrations
- [Bibek KC](https://wordpress.org/photos/author/bibekkc/): Celebrations
- [Javier Salinas](https://wordpress.org/photos/author/javisalinas/): Celebrations
- [Snehal Kashid](https://wordpress.org/photos/author/snehal5774/): Indian flavours
- [Tilak Bahadur Karki](https://wordpress.org/photos/author/roshanjung26/): Indian flavours
- [Vishnu Chandra](https://wordpress.org/photos/author/vishnuchandra/): Indian flavours
- [Bigul Malayi](https://wordpress.org/photos/author/mbigul/): Indian flavours
- [David Plaza](https://wordpress.org/photos/author/dsl2020/): Bistro plates
- [Joan Namunina](https://wordpress.org/photos/author/jojo256/): Bistro plates
- [Swetha B Chandran](https://wordpress.org/photos/author/swethabc9/): Bistro plates
- [Alina Kakshapati](https://wordpress.org/photos/author/aleenak19/): Bistro plates

Videos in the demo:

- [Anna's hummingbird (Calypte anna) in the rain](https://commons.wikimedia.org/wiki/File:Anna%27s_hummingbird_(Calypte_anna)_in_the_rain.webm) by Love Star Production, CC0, via Wikimedia Commons; trimmed and re-encoded as `demo/hummingbird-rain.mp4` (Birds, a self-hosted Media Library video).
- Blender open movies by the [Blender Foundation / Blender Studio](https://studio.blender.org/), Creative Commons Attribution, embedded from their official channels: *Big Buck Bunny* (Vimeo, Big animals), *Spring* (Waterfalls & forests), *Sintel* (Mountains & lakes) and *Coffee Run* (Bistro plates) on YouTube.
