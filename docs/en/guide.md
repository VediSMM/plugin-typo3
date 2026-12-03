# VediSMM for TYPO3

VediSMM for TYPO3 sends page content to VediSMM as social media drafts. Editors can reuse TYPO3 page copy and pass it to VediSMM publishing workflows with version-aware idempotency.

## Requirements

- TYPO3 12.4 LTS or TYPO3 13.
- PHP 8.1 or newer.
- A VediSMM account and a personal access token with `posts:write`, `posts:publish`, `accounts:read`, and `groups:read` scopes.

## Installation

1. Build or download `vedismm-typo3-1.1.0.zip`.
2. Install it through Extension Manager or Composer as `vedismm/plugin-typo3`.
3. Configure the API base URL as `https://vedismm.ru/api/v1`.
4. Store the personal access token in extension settings.

Official marketplace: [TYPO3 Extension Repository](https://extensions.typo3.org/).

## Security notes

Backend submit actions require a TYPO3 backend user and CSRF token. API tokens are excluded from site configuration exports via the extension settings store.

## Tracking Links

The VediSMM backend module contains native **Shorten links** and **Add network
source** checkboxes. Both default to off. The source control is disabled and
cleared while shortening is off, and server mapping repeats that dependency
check. Values are sent only under `options.tracking`; the extension neither
rewrites page URLs nor stores generated-link state. The form action is built by
TYPO3's backend `UriBuilder`, and the backend route dispatcher validates its
native route token before the submission controller is invoked.

VediSMM creates a separate short link for each target network. With source
attribution enabled, if a non-empty `utm_source` is absent, VediSMM adds
`utm_source=<network>` and preserves an existing `utm_term`. If `utm_source`
exists, VediSMM preserves it and replaces every existing `utm_term` (or adds
one) with exactly one `utm_term=<network>`. Other query parameters, encoded
values, their order, and the fragment remain unchanged.

## Calendar readiness and CSV import

Use the [VediSMM calendar](https://vedismm.ru/app/calendar) to review which scheduled destinations may need attention. Use [CSV import](https://vedismm.ru/app/calendar/import) for full content plans. This integration continues to send individual CMS entries.

If VediSMM reports an inactive social account, open [Connected accounts](https://vedismm.ru/app/accounts), confirm the affected destination, and reconnect it if requested. Then recheck the calendar or recover only copies that VediSMM confirmed were skipped. An invalid integration API token or missing API scope is corrected in the CMS configuration, while a temporary social-network outage should be checked again later. The integration does not retry already delivered posts.

For a custom batch integration, use the [REST API reference](https://vedismm.ru/docs/api) to preview the calendar import and confirm the validated plan separately.
