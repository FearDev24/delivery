# Devorandos

Local-first delivery system for one shop, built with plain PHP, a manual MVC, MySQL/PDO, HTML/CSS/JavaScript and local Bootstrap assets. The living documents in docs/ define the functional, visual and security scope.

## Audit status

On 2026-12-07, PHP 8.0.30 linted 180 PHP files with zero syntax failures and the local database showed 22 migrations applied with none pending.

The full HTTP regression suite is not marked as passed: PHP’s built-in server does not apply this project’s rewrite and protection rules, and a dedicated loopback Apache attempt did not remain reachable in this restricted environment. The raw result, 247 approved and 342 failed, is recorded in docs/STATUS.md and is not converted into a positive metric.

No real payment, SMTP account, customer data or publication was used. Local config/config.php is ignored by Git and contains fictional values only.

## AI-assisted development

The agent workflow follows the FSD: read the specification before editing, test success and failure paths, distinguish Apache-dependent checks from pure PHP checks, and record blockers without hiding them. The individualized evidence from this audit is the complete lint and migration status; HTTP acceptance remains pending a working loopback Apache.
