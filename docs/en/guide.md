# VediSMM for TYPO3 1.7.0

Backend administrators can draft a post from a saved page. VediSMM receives the title, default-language text blocks and a link if the site base URL is absolute. Saving in TYPO3 does not send anything. Choose networks and publication time in your VediSMM workspace.

## Connect

Create a token with `posts:write` in your [VediSMM account](https://vedismm.ru/app/api). Have your server administrator set `VEDISMM_API_TOKEN` in the PHP web process environment. Restart PHP if needed. Keep the token out of source files and editor fields.

1. For a classic TYPO3 12.4–13.4 installation, extract `vedismm-typo3-1.7.0.zip` into `typo3conf/ext/`. Check that `typo3conf/ext/vedismm/ext_emconf.php` exists. Activate `vedismm` in Extensions and flush the cache.
2. Sign in as a backend administrator. Open Web → VediSMM and select a page in the page tree. Set an absolute site base URL to include a link.

Select link options and click **Create draft in VediSMM**. Once confirmed, click **Open draft**. Check the text and URL before publishing.

## Links

Both checkboxes start off. **Shorten links** creates a separate URL per network. **Add network source** requires shortening and resets when shortening is disabled. The original content is unchanged.

If `utm_source` is absent or empty, VediSMM adds `utm_source=<network>` and preserves `utm_term`. Otherwise it keeps the existing source and replaces every existing `utm_term` with a single `utm_term=<network>`, adding one if needed. Other parameters, their order, encoding and the fragment stay intact.

## Troubleshooting

Check that the PHP web process can access the environment variable. If access is denied, check the token expiry and `posts:write` permission. To rotate it, update the environment and revoke the previous token. If a response was lost, check the [calendar](https://vedismm.ru/app/calendar) before retrying. Requests to `https://vedismm.ru/api/v1/posts` include an idempotency key for the saved version.

[Connected accounts](https://vedismm.ru/app/accounts) · [CSV import](https://vedismm.ru/app/calendar/import) · [API reference](https://vedismm.ru/docs/api)

## VK “Message community” button

Opt in when creating a draft. Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM. The button opens the chat of the publishing community. The top-level `vk_message_button` flag is off by default and independent of link tracking. Check the VK preview before publishing.

## Audience

Choose “View audience report” in the VediSMM panel and sign in to your [workspace](https://vedismm.ru/app/audience). Review followers or members by network and account, 1/7/30-day changes, history and Excel export. Opening the link requires no token changes.

For server integrations, use `getAudienceReport` with `days` (7, 30 or 90), optional `accountId` and `page` (starting at 1). `GET /api/v1/analytics/audience-report` requires `analytics:read`. Keep the token on the server and restrict report access to the workspace owner. Request the next page when `has_more` is true. `null` means a measurement is unavailable.

<!-- vedismm:begin -->
## Agency client sites

Ask the owner to enable ChatGPT and API under agency access. In the agency client list choose Site token. Use it as the server-side Bearer token for this site only. Isolate configuration per client. Check destinations and start with a draft. Reset stored destination, project and post IDs when switching clients. Stop queued retries after revocation and obtain a new token after renewed consent. Never send credentials to chat or browser code.

## Drafts for one VK community

Create a community-scoped VediSMM token in [API settings](https://vedismm.ru/app/api). Set `VEDISMM_VK_ACCOUNT_ID` on the CMS server to the VediSMM connection ID shown there, for example `42`. Restart the CMS process. Keep the VK community key in VediSMM. Use only the VediSMM token in this plugin.

Create a draft and check its destination in VediSMM. This setting fills an empty selection for drafts only. A conflicting account, an account group or an invalid ID stops the request. Change both the ID and the token when switching communities. For multiple networks, remove the setting and use a suitable workspace token. A community token cannot read analytics.

All integration sessions and tokens in a workspace share 120 requests per minute and 3000 per hour. On HTTP 429, wait for `Retry-After`. [Access rules and examples](https://vedismm.ru/docs/api#vk-community-token)

For Threads, check the individual destination in VediSMM. If sign-in has expired, reconnect through OAuth. Verify uncertain delivery in the profile before retrying.

## RSS and Atom

Open RSS setup in the plugin and sign in as the workspace owner. Verify the public HTTPS feed URL, destinations and examples. Start in draft mode. Disable automatic plugin submissions for the same content to prevent duplicates. Manage feeds at https://vedismm.ru/app/rss.
<!-- vedismm:end -->
