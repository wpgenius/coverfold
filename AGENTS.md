# Instructions for coding agents

Read this before changing anything. What the plugin must do is in
[REQUIREMENTS.md](REQUIREMENTS.md); how to use and set it up is in README.md.

## Before changing plugin code

Read `.claude/skills/wp-plugin-development` (architecture, hooks, security, data,
packaging). For anything about the WordPress.org directory (naming, licensing,
readme, review findings) read `.claude/skills/wp-plugin-directory-guidelines`.

## Commands

| Command | What it does |
|---|---|
| `composer install` / `npm ci` | Install the development tools |
| `composer lint` | PHP syntax of every file |
| `composer phpcs` / `composer phpcbf` | WordPress Coding Standards / fix what can be fixed |
| `composer security` | Every security finding (escaping, input, nonces, SQL) |
| `composer phpstan` | Static analysis (Elementor classes come from stubs in `tests/phpstan/`) |
| `composer test` | Unit tests (no WordPress needed) |
| `tests/elementor/run.sh` | Block, shortcode and Elementor widget rendering in WordPress Playground |
| `npm run lint` | JS and CSS lint |
| `npm run vendor:foldbox` | Copy Foldbox from `node_modules` into `assets/vendor/foldbox/` and update its version everywhere; `:check` compares only |
| `composer make-pot` | Refresh the translation template in `languages/` |
| `bin/presubmit/run.sh` | WordPress.org pre-submission checks (Plugin Check, `WP_DEBUG` runs, name check) |

Run lint, PHPCS, PHPStan and the tests before opening a pull request; CI runs
all of them, plus the security sniffs on the lines a change touches.

## Layout

- `coverfold.php`: plugin header and bootstrap. `uninstall.php`: cleanup.
- `includes/`: one class per file (`class-coverfold-*.php`); `includes/elementor/`
  holds the Elementor widgets. README.md's "Structure" table says what each does.
- `blocks/album-grid/`: the block, plain JS with no build step; it ships as written.
- `assets/`: CSS and JS that ship as written; `assets/vendor/foldbox/` is generated
  by `npm run vendor:foldbox`, never edited by hand.
- `languages/`: translation template. `tests/`: unit tests, PHPStan stubs and the
  Elementor rendering tests.
- `bin/`: developer scripts. `.github/`: CI, release and deploy workflows.
  `.wordpress-org/`: directory images and the Playground demo blueprint.
- `.distignore` decides what ships: anything not listed there is in the zip.

## Rules for this repo

- Every change starts with a GitHub issue, one per change, with a type label
  (`enhancement`, `bug`, `security`, `maintenance`). Issue titles become changelog
  lines: write them for users. Dev-only issues also get `changelog:skip`.
- Work on a branch and open a pull request that closes the issues (`Closes #N`,
  one line each). It is squash-merged; `main` is protected.
- Releases are automatic: a merge that changes the shipped files makes one, a
  patch unless the PR has `release:minor` or `release:major` (use `release:minor`
  for new features). Never edit the version, `Stable tag` or the changelog by hand.
  Each release deploys to WordPress.org on its own.
- The block, the Elementor widget and the shortcode share one renderer: a new
  option goes into all three, and into `tests/elementor/`.
- Escape output late, validate and sanitize input, check nonces and capabilities
  on every action, prepare SQL. Prefix everything global with `coverfold`.
- Albums must survive uninstall; Album Station data keeps migrating.
- The product name is written "CoverFold"; code names stay `coverfold`.
- No credits to an AI tool in commits or pull requests, and never write the
  phrases that skip CI in a pull request title or body.
