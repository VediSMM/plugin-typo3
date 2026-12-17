<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

use RuntimeException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\RequestFactory;

final class VediSMMServiceFactory
{
    public function __construct(
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly RequestFactory $requestFactory,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->token() !== '';
    }

    private function token(): string
    {
        return trim((string) (getenv('VEDISMM_API_TOKEN') ?: ($this->settings()['apiToken'] ?? '')));
    }

    public function createGateway(): VediSMMGateway
    {
        $settings = $this->settings();
        $token = $this->token();
        if ($token === '') {
            throw new RuntimeException('vedismm_token_not_configured');
        }
        $baseUrl = trim((string) ($settings['apiBaseUrl'] ?? ''));
        if ($baseUrl === '') {
            $baseUrl = getenv('VEDISMM_API_BASE_URL') ?: 'https://vedismm.ru/api/v1';
        }

        return new VediSMMGateway(
            $token,
            $baseUrl,
            new Typo3Transport($this->requestFactory, $baseUrl),
        );
    }

    public function createSubmissionService(VediSMMGateway $gateway): SubmissionService
    {
        $settings = $this->settings();
        $installationId = trim((string) ($settings['installationId'] ?? ''));

        return new SubmissionService($gateway, $installationId !== '' ? $installationId : 'typo3');
    }

    /** @return array<string,mixed> */
    private function settings(): array
    {
        try {
            $settings = $this->extensionConfiguration->get('vedismm');
        } catch (ExtensionConfigurationExtensionNotConfiguredException) {
            return [];
        }

        return is_array($settings) ? $settings : [];
    }
}
