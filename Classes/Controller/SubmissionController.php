<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use VediSMM\Typo3\Service\PageDataProvider;
use VediSMM\Typo3\Service\SubmissionService;

final class SubmissionController
{
    public function __construct(
        private readonly SubmissionService $submissionService,
        private readonly ?PageDataProvider $pageDataProvider = null,
    ) {
    }

    public function submitPageAction(ServerRequestInterface $request): ResponseInterface
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        $payload = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $this->assertBackendAccess($backendUser);

        $page = $this->pageDataProvider !== null
            ? $this->pageDataProvider->load((int) ($payload['page_id'] ?? 0))
            : (is_array($payload['page'] ?? null) ? $payload['page'] : []);
        $result = $this->submissionService->submitPage(
            $page,
            is_array($payload['selection'] ?? null) ? $payload['selection'] : [],
            ['has_permission' => true, 'csrf_valid' => true, 'action' => (string) ($payload['action'] ?? 'draft')],
        );

        return new JsonResponse($result);
    }

    private function assertBackendAccess(mixed $backendUser): void
    {
        if (!$backendUser instanceof BackendUserAuthentication || !$backendUser->isAdmin()) {
            throw new RuntimeException('vedismm_permission_denied');
        }
    }
}
