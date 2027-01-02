# Changelog

## 1.7.0

Open RSS and Atom setup in the owner workspace and check for duplicate submissions.

## [1.6.0] - 2026-12-28

- Document client-bound agency credentials for server publishing.

## [1.5.1] - 2026-12-23

- Support draft creation with a VediSMM token scoped to one VK community. Reject conflicting selections before sending a request.

## [1.5.0] - 2026-12-20

- Open the VediSMM audience report and optionally read workspace audience data on the server with analytics:read.

## 1.4.1 - 2026-12-19

- The plugin identifies the CMS in authenticated requests and reports HTTP 429.

## 1.4.0 - 2026-12-17

- Add an optional VK community message button to new drafts.

## [1.3.0] - 2026-12-17

- Render the backend module in the TYPO3 layout and keep draft responses in the form.
- Localize the editor, add the VediSMM icon, and link to confirmed drafts.
- Read VEDISMM_API_TOKEN on the server, limit the form to drafts, and show setup and error guidance.

## [1.2.0] - 2026-12-03

- Link to the VediSMM calendar, CSV import and connected accounts in the CMS documentation.
- Explain inactive social connections, API token problems, and transient provider failures without exposing raw upstream error bodies.

## 1.1.0 - 2026-08-15

- Add explicit nested tracking options with strict TYPO3 form-value normalization.
- Add an accessible backend module form with dependent link-shortening controls and native route-token validation.
- Reload the selected page and its content records server-side before a tracking form submission reaches VediSMM.
- Bind the configured token, API base URL, installation ID, and TYPO3 request
  factory explicitly into the native controller service graph.
- Document the tracking dependency, unchanged-input guarantee, and exact UTM precedence in English and Russian.
- Initialize the independent TYPO3 plugin repository boundary.
- Add distribution, contribution, and security documents.
