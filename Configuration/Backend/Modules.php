<?php

declare(strict_types=1);

use VediSMM\Typo3\Controller\TrackingOptionsController;

return [
    'web_vedismm' => [
        'parent' => 'web',
        'position' => ['after' => 'web_list'],
        'access' => 'admin',
        'path' => '/module/web/vedismm',
        'icon' => 'EXT:vedismm/Resources/Public/Icons/Extension.png',
        'labels' => [
            'title' => 'LLL:EXT:vedismm/Resources/Private/Language/locallang.xlf:module.title',
            'description' => 'LLL:EXT:vedismm/Resources/Private/Language/locallang.xlf:module.description',
        ],
        'routes' => [
            '_default' => [
                'target' => TrackingOptionsController::class . '::formAction',
            ],
        ],
    ],
];
