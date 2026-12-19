# VediSMM for TYPO3 1.4.1

Backend administrators can draft a post from a saved page. VediSMM receives the title, default-language text blocks and a link if the site base URL is absolute. Saving in TYPO3 does not send anything. Choose networks and publication time in your VediSMM workspace.

## Connect

Create a token with `posts:write` in your [VediSMM account](https://vedismm.ru/app/api). Have your server administrator set `VEDISMM_API_TOKEN` in the PHP web process environment. Restart PHP if needed. Keep the token out of source files and editor fields.

1. For a classic TYPO3 12.4–13.4 installation, extract `vedismm-typo3-1.4.1.zip` into `typo3conf/ext/`. Check that `typo3conf/ext/vedismm/ext_emconf.php` exists. Activate `vedismm` in Extensions and flush the cache.
2. Sign in as a backend administrator. Open Web → VediSMM and select a page in the page tree. Set an absolute site base URL to include a link.

Select link options and click **Create draft in VediSMM**. Once confirmed, click **Open draft**. Check the text and URL before publishing.

[Guide and troubleshooting](docs/en/guide.md) · [Русский](README.ru.md)

## Local checks

```sh
composer install
composer test
php tests/ApiProblemTest.php
composer phpstan
bash scripts/package.sh --check
```

## VK “Message community” button

Opt in when creating a draft. Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM. The button opens the chat of the publishing community. The top-level `vk_message_button` flag is off by default and independent of link tracking. Check the VK preview before publishing.

## Request limits

Authenticated requests send `plugin-typo3` in `X-VediSMM-Client`. API, MCP, SDK and plugin requests share a per-user quota. On HTTP 429, wait for the number of seconds in `Retry-After`. Check usage in the [dashboard](https://vedismm.ru/app/api).
