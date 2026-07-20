<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$root = dirname(__DIR__);
$requiredFiles = [
    'ext_emconf.php',
    'Configuration/Services.yaml',
    'Configuration/Backend/Routes.php',
    'Classes/Controller/SubmissionController.php',
    'Resources/Private/Language/locallang.xlf',
    'Resources/Private/Language/ru.locallang.xlf',
];
foreach ($requiredFiles as $file) {
    typo3_check("{$file} exists", is_file($root . '/' . $file));
}

$composer = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
typo3_check('composer declares typo3 extension key',
    ($composer['type'] ?? '') === 'typo3-cms-extension'
    && ($composer['extra']['typo3/cms']['extension-key'] ?? '') === 'vedismm');

$classes = [
    'VediSMM\\Typo3\\Domain\\DraftInput',
    'VediSMM\\Typo3\\Domain\\Idempotency',
    'VediSMM\\Typo3\\Domain\\Normalizer',
    'VediSMM\\Typo3\\Service\\ContentMapper',
    'VediSMM\\Typo3\\Service\\SubmissionService',
    'VediSMM\\Typo3\\Service\\VediSMMGateway',
];
foreach ($classes as $class) {
    typo3_check("{$class} exists", class_exists($class));
}
if (array_filter($classes, static fn (string $class): bool => !class_exists($class)) !== []) {
    typo3_finish();
}

$mapped = \VediSMM\Typo3\Service\ContentMapper::fromPage([
    'uid' => 42,
    'pid' => 1,
    'title' => '  TYPO3 &amp; VediSMM  ',
    'bodytext' => '<p>Hello&nbsp;<strong>TYPO3</strong></p>',
    'slug' => '/news/typo3-vedismm',
    'site_url' => 'https://example.test',
    'tstamp' => 1784595600,
], ['account_ids' => ['101', '101'], 'group_ids' => ['201'], 'media_ids' => []])->toArray();

typo3_check('page mapper normalizes DraftInput',
    $mapped['title'] === 'TYPO3 & VediSMM'
    && $mapped['content'] === 'Hello TYPO3'
    && $mapped['link'] === 'https://example.test/news/typo3-vedismm'
    && $mapped['account_ids'] === [101]
    && $mapped['group_ids'] === [201]
    && $mapped['metadata']['cms'] === 'typo3'
    && $mapped['metadata']['source_table'] === 'pages');

typo3_check('idempotency key uses TYPO3 table uid and tstamp',
    \VediSMM\Typo3\Domain\Idempotency::forAction('install-abc', 'pages', 42, 1784595600, 'draft') === 'cms:install-abc:pages:42:1784595600:draft');

$controllerSource = (string) file_get_contents($root . '/Classes/Controller/SubmissionController.php');
typo3_check('controller uses backend permission and request token checks',
    str_contains($controllerSource, 'assertBackendAccess')
    && str_contains($controllerSource, 'csrfToken')
    && str_contains($controllerSource, 'BackendUserAuthentication'));

typo3_finish();
