<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Page\PageRenderer;
use VediSMM\Typo3\Service\VediSMMServiceFactory;

final class TrackingOptionsController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly UriBuilder $uriBuilder,
        private readonly PageRenderer $pageRenderer,
        private readonly VediSMMServiceFactory $factory,
    ) {
    }

    public function formAction(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams();
        $pageId = max(0, (int) ($query['id'] ?? 0));
        $this->pageRenderer->loadJavaScriptModule('@vedismm/TrackingOptions.js');
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle($GLOBALS['LANG']->sL('LLL:EXT:vedismm/Resources/Private/Language/locallang.xlf:module.title'));
        $view->assign('configured', $this->factory->isConfigured());
        $view->assign('submitUrl', (string) $this->uriBuilder->buildUriFromRoute('vedismm_submit_page'));
        $view->assign('pageId', $pageId);

        return $view->renderResponse('Submission/TrackingOptions');
    }
}
