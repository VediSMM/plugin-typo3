<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

use RuntimeException;
use VediSMM\Typo3\Domain\Idempotency;

final class SubmissionService
{
    public function __construct(
        private readonly VediSMMGateway $gateway,
        private readonly string $installId,
    ) {
    }

    /**
     * @param array<string, mixed> $page
     * @param array{account_ids?: list<mixed>, group_ids?: list<mixed>, media_ids?: list<mixed>, shorten_links?: mixed, add_source?: mixed, vk_message_button?: mixed} $selection
     * @param array{has_permission?: bool, csrf_valid?: bool, action?: string} $context
     * @return array<string, mixed>
     */
    public function submitPage(array $page, array $selection, array $context): array
    {
        $this->assertAuthorized($context);
        $uid = (int) ($page['uid'] ?? 0);
        $version = (int) ($page['tstamp'] ?? 1);
        $input = ContentMapper::fromPage($page, $selection)->toArray();
        $draftResponse = $this->gateway->createDraft(
            $input,
            Idempotency::forAction($this->installId, 'pages', $uid, $version, 'draft')
                . (!empty($input['vk_message_button']) ? ':vk-message' : ''),
        );
        $data = $draftResponse['body']['data'] ?? [];
        $postId = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$postId || ($data['status'] ?? '') !== 'draft') {
            throw new RuntimeException('vedismm_invalid_response');
        }
        $postVersion = (int) ($draftResponse['body']['data']['version'] ?? 1);
        $auditRequestId = $draftResponse['headers']['Request-Id'] ?? null;
        $result = [
            'post_id' => $postId,
            'status' => $draftResponse['body']['data']['status'] ?? 'draft',
            'audit' => ['request_id' => $auditRequestId],
        ];

        if (($context['action'] ?? 'draft') === 'publish') {
            $publishResponse = $this->gateway->publish($postId, $postVersion, Idempotency::forAction($this->installId, 'pages', $uid, $version, 'publish'));
            $result['job_id'] = (int) ($publishResponse['body']['data']['id'] ?? 0);
            $result['status'] = $publishResponse['body']['data']['status'] ?? 'queued';
            $result['audit']['request_id'] = $publishResponse['headers']['Request-Id'] ?? $auditRequestId;
        }

        return $result;
    }

    /**
     * @param array{has_permission?: bool, csrf_valid?: bool} $context
     */
    private function assertAuthorized(array $context): void
    {
        if (($context['has_permission'] ?? false) !== true) {
            throw new RuntimeException('vedismm_permission_denied');
        }
        if (($context['csrf_valid'] ?? false) !== true) {
            throw new RuntimeException('vedismm_invalid_csrf');
        }
    }
}
