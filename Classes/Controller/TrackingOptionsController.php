<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Page\PageRenderer;

final class TrackingOptionsController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly UriBuilder $uriBuilder,
        private readonly PageRenderer $pageRenderer,
    ) {
    }

    public function formAction(ServerRequestInterface $request): ResponseInterface
    {
        $this->pageRenderer->loadJavaScriptModule('@vedismm/TrackingOptions.js');
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle('VediSMM');
        $view->assign('submitUrl', (string) $this->uriBuilder->buildUriFromRoute('vedismm_submit_page'));

        return $view->renderResponse('Submission/TrackingOptions');
    }
}
