# WordPress Plugin Improvement Backlog

This backlog is based on a review of the current plugin bootstrap, environment files, administrator handling, Composer metadata, and documentation. Authentication and administrator-management items should be treated as security work and tested in a disposable WordPress environment before deployment.

## Priority 0: Immediate Security Risks

### 1. Remove the hard-coded local administrator password

`Plugin::enable_local_admin()` publishes a shared password for `sog_apps` (the README no longer repeats it, but the source ships in every package). The plugin also resets that account to the known password on normal requests. Anyone who can reach a site where the account is enabled can attempt to use the credential.

- Remove the password from source code and documentation, then rotate it anywhere the plugin has run.
- Prefer a DDEV-only provisioning command or a one-time random password delivered through an approved secret channel.
- If the account must be managed by the plugin, obtain its credential from a required secret/environment setting and reject empty or default values.
- Avoid resetting the password on every request.

### 2. Make environment detection fail closed — Resolved

Implemented with explicit true-value parsing for DDEV, strict Pantheon environment validation, conflict detection, administrative diagnostics, and deprovisioning of the local account in unknown environments. Automated coverage includes missing, empty, false-like, unexpected, conflicting, and supported values.

Any non-Pantheon environment currently falls back to `local.php` and enables `sog_apps`. A missing or malformed Pantheon variable could therefore create or reactivate a privileged account in the wrong environment.

- Explicitly recognize allowed local environments instead of treating every unknown host as local.
- For unknown environments, do not create or enable the local account; show a safe administrative error or log an actionable message.
- Interpret DDEV flags by value rather than only checking `isset($_ENV['IS_DDEV_PROJECT'])`.
- Add tests for missing, empty, false-like, and unexpected environment values.

### 3. Use one reliable source for Pantheon variables — Resolved

Environment values are now read through `getenv()` once by a dedicated resolver. Validated site and environment values are passed to shared SAML configuration before the entity ID is constructed.

The code checks `getenv('PANTHEON_ENVIRONMENT')` but then reads `$_ENV['PANTHEON_ENVIRONMENT']`, `$_ENV['PANTHEON_SITE_NAME']`, and other values. PHP can expose a variable through `getenv()` without populating `$_ENV`, causing notices, incorrect routing, or an invalid service-provider entity ID.

- Read and validate values with `getenv()` consistently, or normalize them once in a dedicated environment object.
- Reject missing site names and unsupported environment names before loading SAML configuration.

### 4. Replace and operationalize certificate fingerprint configuration

The IdP fingerprint is duplicated in every environment file, the algorithm is blank, and there is no documented rotation process. This makes certificate rollover error-prone and may rely on an undesired library default.

- Confirm the fingerprint and supported digest with the identity-provider owner.
- Configure an explicit modern fingerprint algorithm supported by `wp-saml-auth`/OneLogin, or load and validate the full IdP certificate from managed configuration.
- Centralize the trust material and document ownership, expiration monitoring, rotation, and rollback.
- Never commit a private key.

## Priority 1: Correctness and Access Control

### 5. Handle WordPress API failures safely — Resolved

User creation and lookup results are validated before use, strict allowlist comparisons are applied, and non-sensitive failures are reported with `wp_trigger_error()`. Automated cases cover duplicate usernames, invalid input, database failures, and missing users.

`wp_create_user()` can return `WP_Error`, while `get_userdata()` can return `false`. The current code immediately calls methods on the result. `user_register()` likewise assumes the user always exists.

- Check `is_wp_error()` and false results before accessing a user.
- Log a non-sensitive, actionable failure through an appropriate WordPress mechanism.
- Add automated cases for duplicate usernames, invalid input, and database/API failure.

### 6. Define a complete administrator reconciliation policy

Allowlisted users receive `administrator` only when wp-saml-auth provisions a new account (`wp_saml_auth_new_user_authenticated`); a non-SAML registration with an allowlisted username is not promoted. Existing users are not promoted when newly added to the list, and users removed from the list are not demoted. `add_role()` can also leave multiple roles in place.

- Decide whether the list is authoritative or only grants access at first registration.
- Reconcile access at a deliberate event (SAML login, an explicit WP-CLI command, or deployment), rather than on every frontend request.
- If access is revoked automatically, protect against removing the last valid administrator and record an audit event.
- Use `in_array(..., true)` and normalize usernames before comparison.
- Prefer identity-provider group claims over a source-controlled list once the group contract is available.

### 7. Move local-account management out of the `init` hot path

Every request currently looks up the local account, verifies its password, and modifies roles as needed. On non-local Pantheon environments, every request also checks and potentially alters the account.

- Provision/deprovision through activation, deployment, or idempotent WP-CLI commands.
- If runtime reconciliation remains necessary, run it only in an administrative context and cache/version its completed state.
- Confirm multisite behavior explicitly; roles and user membership are site-specific.

### 8. Validate dependency and autoloader availability — Resolved

Bootstrap, activation, and Site Health now validate the WP SAML Auth 2.3.4 API/version. Minimum WordPress 6.4 and PHP 7.4 requirements are documented in plugin and Composer metadata and the README. The Composer autoloader was removed from the runtime path in 0.2.1: the plugin loads its own classes with `require_once`, and `vendor/` is dev-only and not committed (a committed dev-built autoloader caused a fatal error on deployed sites).

The bootstrap silently skips a missing Composer autoloader and then instantiates namespaced classes, which can produce a fatal error. It also assumes the companion plugin is active and compatible.

- Stop initialization cleanly when the autoloader is absent and display an administrator-facing notice.
- Check that required `wp-saml-auth` hooks/classes and a supported version are available.
- Document minimum WordPress, PHP, and `wp-saml-auth` versions in the plugin header, README, and Composer metadata.
- Consider whether production distributions should include Composer's generated autoloader.

## Priority 2: Maintainability and Quality

### 9. Consolidate duplicated SAML configuration — Resolved

Common SAML defaults and the per-environment login policy now live in `SamlConfiguration`; the separate `env/*.php` files were removed. The global callback and obsolete SimpleSAMLphp path options were removed.

The four environment files repeat almost the entire options array and define the same global `wpsax_filter_option()` function. This increases drift risk; the current files already differ in login policy and SimpleSAMLPHP-path configuration.

- Put common defaults in a namespaced configuration class or one shared function.
- Represent environment differences as small overrides, such as entity ID and `permit_wp_login`.
- Remove obsolete SimpleSAMLPHP settings when using the internal connection type.
- Prefix or namespace callbacks to avoid collisions with themes or other plugins.

### 10. Separate environment, SAML, and user-management responsibilities — Partially resolved

Environment resolution and SAML option construction now have dedicated classes. `Plugin` still registers hooks and manages privileged accounts.

- Introduce small components for environment resolution, SAML options, and administrator provisioning.
- Inject WordPress-facing collaborators or wrap global functions so logic can be unit tested.
- Add scalar/property/parameter types where supported by the chosen minimum PHP version.

### 11. Add automated tests and continuous integration — Partially resolved

The repository now has PHPUnit coverage for environment selection, SAML options, dependency results, allowlist behavior, and WordPress API failures, plus a WordPress Coding Standards configuration. Integration tests, static analysis, and CI remain outstanding.

- Add unit tests for environment selection, option overrides, allowlist behavior, and error paths.
- Add WordPress integration tests for hooks, user creation, role changes, and the companion plugin interaction.
- Run PHP syntax checks, PHPUnit, WordPress Coding Standards via PHPCS, and a suitable PHPStan configuration in CI.
- Test the supported PHP and WordPress version matrix.

### 12. Apply WordPress plugin hardening and conventions — Resolved

Runtime PHP files now use direct-access guards, namespaced or prefixed symbols, docblocks, WordPress-style formatting, translated administrator messages, activation validation, and a Site Health prerequisite test.

- Add an `ABSPATH` guard to directly executable PHP entry points.
- Add docblocks and consistent formatting based on WordPress Coding Standards.
- Use namespaced or uniquely prefixed functions and constants.
- Make user-visible administrative messages translatable with the existing text domain.
- Consider activation-time validation and a Site Health diagnostic for SAML prerequisites.

### 13. Improve configuration flexibility without weakening defaults

- Allow endpoints, entity IDs, attribute mappings, and environment policy to be supplied through documented constants or filters.
- Validate all overrides and retain secure defaults (`strict` validation enabled and debug disabled in production).
- Make native WordPress-login policy explicit per environment, including an emergency access procedure that does not depend on a shared credential.

### 14. Improve release and operator documentation

- Keep the corrected Git subtree instructions current.
- Document activation order, Composer packaging, required SAML attributes, Pantheon/DDEV variables, and environment-specific login behavior.
- Add a troubleshooting section for metadata, ACS URL, entity ID, certificate rollover, and account provisioning.
- Maintain a changelog and a repeatable release checklist; keep the plugin header version aligned with releases.
- Remove `.DS_Store` from version control if it is tracked and keep it ignored.

## Suggested Delivery Order

1. Rotate/remove the shared credential and make environment resolution fail closed.
2. Normalize environment variables, validate certificate trust, and add dependency/error handling.
3. Add tests around the current behavior before changing administrator reconciliation.
4. Consolidate configuration and split responsibilities.
5. Add CI, coding standards, diagnostics, and complete operator documentation.
