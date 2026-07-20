<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

final class SettingsStore
{
    public function saveApiToken(string $token): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['vedismm']['apiToken'] = $token;
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public function redactTokenForExport(array $settings): array
    {
        unset($settings['apiToken'], $settings['token']);

        return $settings;
    }
}
