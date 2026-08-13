<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

use RuntimeException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\RequestFactory;

final class VediSMMServiceFactory
{
    public function __construct(
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly RequestFactory $requestFactory,
    ) {
    }

    public function createGateway(): VediSMMGateway
    {
        $settings = $this->settings();
        $token = trim((string) ($settings['apiToken'] ?? ''));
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
        $settings = $this->extensionConfiguration->get('vedismm');

        return is_array($settings) ? $settings : [];
    }
}
