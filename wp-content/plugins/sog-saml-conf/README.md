# sog-saml-conf

A WordPress plugin to automate handling of SSO configuration and development account management.
This will eventually become part of our upstream image, meaning that new WordPress sites can have SAML configuration set up automatically.

## Requirements

- WordPress 6.4 or newer.
- PHP 7.4 or newer.
- [WP SAML Auth](https://wordpress.org/plugins/wp-saml-auth/) 2.3.4 or newer, installed and active.

Activation fails with an actionable message when a prerequisite or supported environment cannot be validated. The same checks appear under Tools > Site Health and as an administrator notice for an already-active plugin.

## Usage

### Standalone

The plugin has no build step and no runtime Composer dependencies. Clone it into the plugins directory and activate it:

```bash
# Run from wp-content/plugins
git clone git@sc.unc.edu:sog-it/wp-plugins/sog-saml-conf.git
```

### Inside existing repo

If you need to pull this into an existing repository (such as a Pantheon website), use a Git subtree instead.

```bash
# from the project root dir
git subtree add --prefix=wp-content/plugins/sog-saml-conf git@sc.unc.edu:sog-it/wp-plugins/sog-saml-conf.git main --squash
```

To update the subtree:

```bash
# Run from the project root
git subtree pull --prefix=wp-content/plugins/sog-saml-conf git@sc.unc.edu:sog-it/wp-plugins/sog-saml-conf.git main --squash
git commit -m "updating sog-saml-conf"
```

### Composer

Composer installs from the SOG Composer registry get a trimmed package: `.gitattributes` marks development-only files (`tests/`, `AGENTS.md`, `improvements.md`, `composer.lock`, PHPUnit/PHPCS config) as `export-ignore`, so they are left out of the archive. Clones and subtrees still include the full repository.

## Features

- Automatic setup of SOG SSO (just the WordPress side for now)
- Fail-closed environment configuration:
  - DDEV is local only when `IS_DDEV_PROJECT` is `1`, `true`, `yes`, or `on` (case-insensitive).
  - Pantheon requires `PANTHEON_ENVIRONMENT` to be `dev`, `test`, or `live`, plus a valid `PANTHEON_SITE_NAME`.
  - Unknown, incomplete, or conflicting environments do not load SAML configuration or enable the local account.
- SOG administrators: allowlisted usernames (`src/Admins.php`) get the `administrator` role when wp-saml-auth first provisions their account from a SAML login. Accounts created any other way (self-registration, imports, other plugins) are never promoted.
- Easy admin access on DDEV: the `sog_apps` account. Ask the Apps team for the password; it is deliberately not documented here.

> **Security note:** The shared DDEV credential remains a known risk tracked in `improvements.md`. Never set `IS_DDEV_PROJECT` to a true value outside an isolated local development environment.

Pantheon `live` disables native WordPress password login. Local, Pantheon `dev`, and Pantheon `test` permit it. When environment detection fails, an existing `sog_apps` account has its role removed.

## Future improvements

- Allow admin access based on AD groups (SOG>IT>Apps). This will likely require am SSO rebuild.
- Include as a must-use plugin in a custom upstream image.
- Login rate limiting

## Development

Composer is used only for development tooling (PHPUnit, PHPCS). `vendor/` is not committed and the plugin never loads it at runtime.

```bash
composer install
composer test
composer phpcs
```
