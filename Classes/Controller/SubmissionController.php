<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use VediSMM\Typo3\Service\PageDataProvider;
use VediSMM\Typo3\Service\VediSMMServiceFactory;

final class SubmissionController
{
    public function __construct(
        private readonly VediSMMServiceFactory $factory,
        private readonly PageDataProvider $pageDataProvider,
    ) {
    }

    public function submitPageAction(ServerRequestInterface $request): ResponseInterface
    {
        $payload = $request->getParsedBody();
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof BackendUserAuthentication || !$backendUser->isAdmin()
            || $request->getMethod() !== 'POST' || !is_array($payload)
            || ($payload['action'] ?? 'draft') !== 'draft') {
            return new JsonResponse(['error' => 'denied'], 403);
        }

        try {
            $gateway = $this->factory->createGateway();
            $page = $this->pageDataProvider->load((int) ($payload['page_id'] ?? 0));
            $selection = is_array($payload['selection'] ?? null) ? $payload['selection'] : [];
            $result = $this->factory->createSubmissionService($gateway)->submitPage(
                $page,
                array_intersect_key($selection, ['shorten_links' => true, 'add_source' => true, 'vk_message_button' => true]),
                ['has_permission' => true, 'csrf_valid' => true, 'action' => 'draft'],
            );
            return new JsonResponse(['post_id' => $result['post_id']]);
        } catch (Throwable $exception) {
            $key = match ($exception->getMessage()) {
                'vedismm_token_not_configured' => 'setup',
                'vedismm_page_not_found' => 'page',
                default => match ($exception->getCode()) {
                    401 => 'token',
                    403 => 'scope',
                    422 => 'content',
                    default => 'failed',
                },
            };
            return new JsonResponse(['error' => $key], 400);
        }
    }
}
