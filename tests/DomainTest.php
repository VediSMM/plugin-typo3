<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$root = dirname(__DIR__);
$requiredFiles = [
    'ext_emconf.php',
    'Configuration/Services.yaml',
    'Configuration/Backend/Modules.php',
    'Configuration/Backend/Routes.php',
    'Configuration/JavaScriptModules.php',
    'Classes/Controller/SubmissionController.php',
    'Classes/Controller/TrackingOptionsController.php',
    'Resources/Private/Language/locallang.xlf',
    'Resources/Private/Language/ru.locallang.xlf',
    'Resources/Private/Templates/Submission/TrackingOptions.html',
    'Resources/Public/JavaScript/TrackingOptions.js',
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
    && $mapped['group_ids'] === [201]);

typo3_check('tracking options default to explicit false values',
    ($mapped['options']['tracking'] ?? null) === [
        'shorten_links' => false,
        'add_source' => false,
    ]);
typo3_check('TYPO3 request body contains only canonical PostCreateRequest fields',
    array_keys($mapped) === [
        'title', 'content', 'link', 'account_ids', 'group_ids', 'media_ids', 'options',
    ],
    array_keys($mapped));

$direct = new \VediSMM\Typo3\Domain\DraftInput(
    'Title',
    'Body',
    'https://example.test/original?utm_source=editor',
    [],
    [],
    [],
    [],
    true,
    true,
);
$directPayload = $direct->toArray();
typo3_check('direct DraftInput exposes nested tracking options without rewriting its link',
    ($directPayload['options']['tracking'] ?? null) === [
        'shorten_links' => true,
        'add_source' => true,
    ]
    && $directPayload['link'] === 'https://example.test/original?utm_source=editor'
    && !array_key_exists('shorten_links', $directPayload)
    && !array_key_exists('add_source', $directPayload));

$clamped = new \VediSMM\Typo3\Domain\DraftInput('Title', 'Body', null, [], [], [], [], false, true);
typo3_check('DraftInput clamps source attribution when shortening is off',
    ($clamped->toArray()['options']['tracking'] ?? null) === [
        'shorten_links' => false,
        'add_source' => false,
    ]);

$acceptedTrueValues = [true, 1, '1'];
foreach ($acceptedTrueValues as $value) {
    $tracking = \VediSMM\Typo3\Service\ContentMapper::fromPage(
        ['uid' => 42, 'title' => 'Title'],
        ['shorten_links' => $value, 'add_source' => $value],
    )->toArray()['options']['tracking'] ?? null;
    typo3_check('mapper accepts the native checked value ' . var_export($value, true), $tracking === [
        'shorten_links' => true,
        'add_source' => true,
    ]);
}

$rejectedTruthyValues = ['true', 'on', 'yes', 2, '0', false, null];
foreach ($rejectedTruthyValues as $value) {
    $tracking = \VediSMM\Typo3\Service\ContentMapper::fromPage(
        ['uid' => 42, 'title' => 'Title'],
        ['shorten_links' => $value, 'add_source' => true],
    )->toArray()['options']['tracking'] ?? null;
    typo3_check('mapper rejects non-native truthy value ' . var_export($value, true), $tracking === [
        'shorten_links' => false,
        'add_source' => false,
    ]);
}

typo3_check('idempotency key uses TYPO3 table uid and tstamp',
    \VediSMM\Typo3\Domain\Idempotency::forAction('install-abc', 'pages', 42, 1784595600, 'draft') === 'cms:install-abc:pages:42:1784595600:draft');

$controllerSource = (string) file_get_contents($root . '/Classes/Controller/SubmissionController.php');
$formControllerSource = (string) file_get_contents($root . '/Classes/Controller/TrackingOptionsController.php');
typo3_check('controller leaves CSRF validation to TYPO3 backend routing',
    str_contains($controllerSource, '->isAdmin()')
    && str_contains($controllerSource, 'BackendUserAuthentication')
    && str_contains($formControllerSource, "buildUriFromRoute('vedismm_submit_page')")
    && !str_contains($controllerSource, 'csrfToken'));

$buttonDraft = \VediSMM\Typo3\Service\ContentMapper::fromPage([], ['vk_message_button' => '1'])->toArray();
$plainDraft = \VediSMM\Typo3\Service\ContentMapper::fromPage([], ['vk_message_button' => '0'])->toArray();
typo3_check('VK community button is opt-in, top-level and independent of link tracking',
    ($buttonDraft['vk_message_button'] ?? false) === true && !isset($plainDraft['vk_message_button'])
    && !isset($buttonDraft['options']['tracking']['vk_message_button'])
    && $buttonDraft['options'] === $plainDraft['options']);

typo3_finish();
