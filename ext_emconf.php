<?php

declare(strict_types=1);

$EM_CONF[$_EXTKEY] = [
    'title' => 'VediSMM',
    'description' => 'Create a VediSMM draft from a saved TYPO3 page.',
    'category' => 'module',
    'author' => 'VediSMM',
    'author_email' => 'support@vedismm.ru',
    'state' => 'stable',
    'clearCacheOnLoad' => true,
    'version' => '1.3.0',
    'constraints' => [
        'depends' => [
            'typo3' => '12.4.0-13.4.99',
            'php' => '8.1.0-8.4.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
