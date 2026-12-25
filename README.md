# Xiuno BBS v4.1.1

English | [中文](./README.zh-CN.md)

Xiuno BBS is a lightweight, extensible PHP forum system.  
This repository is the **wenyinos** maintained **v4.1.1** release, including the forum core, admin panel, language packs, 23 bundled plugins, a light/dark WenYin theme, a multi-theme switcher plugin, and unified SSO integration.

## Requirements

- PHP 8.4+ (fully regression-tested on PHP 8.5)
- MySQL 5.7+ / MariaDB
- Nginx or Apache
- Writable directories: `upload/`, `plugin/`, `tmp/`, `log/`, `conf/`

## Highlights in v4.1.1

- **Multi-Theme Switcher Plugin (`plugin/wenyin_themes/`)**: Keeps the default Purple theme untouched while adding **Ocean**, **Forest**, and **Amber** themes (each with light & dark palettes, 100% locally hosted with zero external assets). Users can switch styles on both desktop and mobile; admins can configure the default site theme and toggle user switching from either General Settings or the plugin's visual dual-swatch preview page.
- **Automatic Version & Cache Sync on Upgrade**: First visit after extracting a release archive automatically clears stale `tmp/` caches and syncs `version` / `static_version` in memory and (when writable, under a non-blocking lock) inside `conf/conf.php`.
- **WenYin Purple Theme with Light/Dark Mode**: Inspired by `wenyinos.com`, sharing `localStorage['wenyin-theme']` with the main site and auth center, with flash-free loading, compact header stats chips, and full dark-mode support across bundled plugins.
- **Comprehensive Security Hardening**: Attachment delete authorization, CLI guards on `tool/` scripts, HMAC-SHA256 `bbs_token` with server-side `token_ver` revocation, same-origin CSRF checks, `DOMDocument` whitelist sanitization for `sitebrief`, `xn_sso` immutable `sso_uid` binding and admin demotion sync, and plugin-wide permission/XSS/deserialization fixes.
- **PHP 8.4 / 8.5 Compatibility**: Zero lint errors across the codebase, updated deprecations and null guards, synced `xiunophp.min.php`.
- **Automated Releases**: Pushing a `v*` tag triggers GitHub Actions to lint, build clean deployment archives (excluding configs/uploads/caches), attach upgrade SQL & checksums, and publish a GitHub Release.

See [CHANGELOG.md](./CHANGELOG.md) for full details and upgrade instructions.

## Quick Start

1. Download the latest `xiuno-bbs-<version>.zip` from [GitHub Releases](https://github.com/wenyinos/xiuno-bbs/releases) and extract it to your web root.
2. Visit `/install/` and complete the installer.
3. Delete the `install/` directory after installation.
4. Configure write permissions for runtime directories only (`upload/`, `plugin/`, `tmp/`, `log/`, `conf/`).

## Upgrading to v4.1.1

- **From 4.1.0**: **No database changes or manual `conf/conf.php` edits required**. Extract `xiuno-bbs-4.1.1.zip` over your site directory (old `tmp/` caches and `version` / `static_version` are synced automatically on first visit), and reload PHP-FPM to clear OPcache.
- **From 4.0.x**:
  1. Back up your database and run the idempotent migration script [tool/upgrade_4.1.0.sql](./tool/upgrade_4.1.0.sql) (replace `bbs_` if using a custom table prefix).
  2. Extract the clean release archive over your site directory (`conf/conf.php`, `conf/smtp.conf.php`, and `upload/` are excluded from the archive).
  3. Remove 2 deprecated files: `tool/resetpw.php` and `plugin/xn_ipaccess/hook/user_creaet_get_post.php`.
  4. First visit rebuilds `tmp/` caches automatically; reload PHP-FPM and update `version` / `static_version` in `conf/conf.php` to `'4.1.1'` / `'?4.1.1'`.
  5. Apply the Nginx security block rules below and reload Nginx.

## Unified Authentication (wenyinos SSO)

This build integrates with the **WenYin Open Source Community unified authentication center**: the forum login page, registration, logout and password changes are all redirected to / synchronized with the central auth service, giving single sign-on across the community sites (forum / ZenTao). Signing in once on <https://wenyinos.com/auth/> grants access to the forum automatically.

- Connector: [`plugin/xn_sso/`](./plugin/xn_sso/) — configuration and the **on/off switch** are documented in its [README](./plugin/xn_sso/README.md); disabling it restores the native forum authentication instantly.
- All integration code is implemented as plugin hooks — no core files are modified.

## Nginx Rewrite & Security Rules

Add the following rules to your Nginx site config (place the deny rules before `location ~ \.php$`):

```nginx
# Block sensitive directories and direct PHP execution inside upload/plugin
location ~* ^/(conf|tmp|log|tool|xiunophp|model|route|admin/route)/ { return 404; }
location ~* ^/(upload|plugin)/.*\.php$ { return 404; }

# Pseudo-static rewrite
location ~* \.(htm)$ {
    rewrite "^(.*)/(.+?).htm(.*?)$" $1/index.php?$2.htm$3 last;
}
```

## Project Structure

- `index.php`, `index.inc.php`: application entry and request bootstrap
- `model/`: core business/data logic
- `route/`: front-end route handlers
- `admin/`: admin panel routes and templates
- `plugin/`: plugin modules and hook points
- `view/`: templates, CSS (including `wenyin-theme.css`), JS (including `wenyin-theme.js`) assets
- `conf/`: runtime configuration
- `tool/`: CLI maintenance and upgrade scripts (including `upgrade_4.1.0.sql`)

## Security Notes

- Never commit `conf/conf.php`, `conf/smtp.conf.php`, or credential files.
- Restrict write permission to runtime directories only and block direct access to sensitive paths in Nginx.
- The site brief (`sitebrief`) is sanitized via a `DOMDocument` whitelist on save and output.
- Admin and front-end POST write operations enforce same-origin Origin/Referer validation.
