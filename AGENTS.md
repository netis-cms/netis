# Agent Guide

## Package Overview
- **Package**: `netis-cms/netis` (not a drago-ex package, so `PACKAGE_MAP.md` leaves it out)
- **Purpose**: `bin/create-netis` composes a complete Netis CMS project from the drago-ex packages.
- **PHP**: >=8.3 <9, no dependencies; the script runs Composer, it does not load the packages.

## How create-netis works
- `composer create-project drago-ex/project <dir> --no-scripts`, then `composer require --no-scripts` of the
  packages (`drago-ex/project-preset`; `NETIS_INSTALL_PACKAGES` or `NETIS_INSTALL_PACKAGE` replace the list),
  then `vendor/bin/drago-install`, `drago-clean`, `drago-commands` of drago-ex/project-tools.
- It adds `drago-commands` to `post-install-cmd`/`post-update-cmd` of the project and removes
  `@php bin/project-assets`: project-preset already ships `assets/admin.js` and `admin.scss` composed for all
  packages, so a Netis project needs no `.drago-project/assets.md`. Do not document assets.md in the README.
- The database, the administrator and the website name are set afterwards by `bin/project-setup` of
  drago-ex/project in the Docker container (`docker compose exec -u www-data server php bin/project-setup`).
- Which features the project gets is decided by project-preset, not here; permissions are always included.

## README
The README is for users: what Netis is, what the project contains, how to create it and start it. Maintainer
tools (integration test, `tools/release.mjs`) are described here, not in the README.

## Integration test
`.github/integration/run.sh` creates a project with create-netis, runs `bin/project-setup`, PHPStan and the asset
build, sets the website settings and an administrator, checks the front page, the sign-in and the administration,
saves a static page, a blog article, user roles and a custom role through their forms and checks the columns
(camelCase properties mapped to snake_case columns) and the edit forms. `privileges.php` checks that every privilege
of a signal or a form of all the packages has its description in `permissionLabels`: a signal without a privilege
attribute of drago-ex/permission gets its own name as a privilege, so a forgotten `#[View]` fails here.
- `MODE=released` uses Packagist, `MODE=main` the main branches of all drago-ex packages (the check before a release).
- `PACKAGES_DIR` points to local clones, so unpushed changes are tested: from the workspace root
  `MODE=main PACKAGES_DIR=$PWD DB_PORT=3306 bash netis/.github/integration/run.sh`.
- The database comes from `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`.
- When a form or a page of a package changes, `run.sh` (and `form.php`) must follow it.
- CI runs it on push, daily and on demand, in both modes, with MariaDB.

## Demo data
`demo/` fills a created project with content, so its pages are not empty when they are tried: `data.php` (Czech
texts in Texy: 12 articles in 3 categories with comments, 4 of them waiting for approval, 4 static pages, the roles
`editor` and `moderator`, 3 user accounts with one password), `images/` (covers of the articles and images of the
gallery, rendered from the own drawings of the compostrap demo, never photos of others) and `import.php`.
- Run it in the root of the project after `bin/project-setup`; with Docker from the project directory:
  `docker compose cp ../netis/demo server:/tmp/netis-demo` and
  `docker compose exec -u www-data server php /tmp/netis-demo/import.php`.
- It can be run again: an article or a page with the same slug, a user with the same e-mail, an existing role or
  image is left as it is; a part whose table is missing (its package is not installed) is skipped. The first
  administrator is the author of the articles. It deletes `temp/cache` at the end.
- Dates are counted back from the day of the import. Images in the texts use the path the gallery copies
  (`[* /upload/gallery/<file> *]`).
- When a table or a column of a package changes, `data.php` and `import.php` must follow it. Never run it on a
  production database: the accounts have a known password.

## Releases
`node netis/tools/release.mjs` (run from the workspace with the drago-ex packages cloned next to netis):
- without arguments it plans which packages need a release (shipped changes since the last tag), in dependency
  order and in waves, drafts release notes into `temp/release-notes/` and lists the constraints that would keep
  the new versions out;
- `name=major|minor|patch|X.Y.Z` chooses a version, `--skip=a,b` leaves packages out;
- `--publish` releases after checking that each package is committed, pushed and green in CI, and waits for
  Packagist between dependent packages; `--wave` releases only the first wave and prints the command for the next
  one (exact versions of the packages still waiting: `major` would count from the tags just made).
- A version number is never reused: Packagist keeps a version whose tag was deleted and ignores a new tag of the
  same number, so `--publish` refuses a version Packagist already knows (e.g. translator 4.1.0 of an older, deleted
  release) and a package Packagist does not know yet (submit a first release there before publishing).
- Always ask the user before `--publish`.

## Commands
```bash
php bin/create-netis cms        # local run of the installer
```
