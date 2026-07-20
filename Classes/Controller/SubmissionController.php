<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use VediSMM\Typo3\Service\SubmissionService;

final class SubmissionController
{
    public function __construct(private readonly SubmissionService $submissionService)
    {
    }

    public function submitPageAction(ServerRequestInterface $request): ResponseInterface
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        $payload = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $this->assertBackendAccess($backendUser, (string) ($payload['csrfToken'] ?? ''));

        $result = $this->submissionService->submitPage(
            is_array($payload['page'] ?? null) ? $payload['page'] : [],
            is_array($payload['selection'] ?? null) ? $payload['selection'] : [],
            ['has_permission' => true, 'csrf_valid' => true, 'action' => (string) ($payload['action'] ?? 'draft')],
        );

        return new JsonResponse($result);
    }

    private function assertBackendAccess(mixed $backendUser, string $csrfToken): void
    {
        if (!$backendUser instanceof BackendUserAuthentication || !$backendUser->isAdmin()) {
            throw new RuntimeException('vedismm_permission_denied');
        }
        if ($csrfToken === '') {
            throw new RuntimeException('vedismm_invalid_csrf');
        }
    }
}
