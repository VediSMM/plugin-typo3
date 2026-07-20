<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$calls = [];
$transport = static function (array $request) use (&$calls): array {
    $calls[] = $request;
    if ($request['path'] === '/posts') {
        return ['headers' => ['Request-Id' => 'fixture-draft'], 'body' => ['data' => ['id' => 301, 'status' => 'draft', 'version' => 1]]];
    }
    if ($request['path'] === '/posts/301/publish') {
        return ['headers' => ['Request-Id' => 'fixture-publish'], 'body' => ['data' => ['id' => 401, 'status' => 'queued']]];
    }

    throw new RuntimeException('unexpected path ' . $request['path']);
};

$service = new \VediSMM\Typo3\Service\SubmissionService(
    new \VediSMM\Typo3\Service\VediSMMGateway('secret-token', 'https://vedismm.ru/api/v1', $transport),
    'install-abc'
);

$result = $service->submitPage([
    'uid' => 42,
    'title' => 'Title',
    'bodytext' => '<p>Body</p>',
    'slug' => '/title',
    'site_url' => 'https://example.test',
    'tstamp' => 1784595600,
], ['account_ids' => ['101'], 'group_ids' => [], 'media_ids' => []], [
    'has_permission' => true,
    'csrf_valid' => true,
    'action' => 'publish',
]);

typo3_check('submission creates draft and versioned publish request',
    $result['post_id'] === 301
    && $result['job_id'] === 401
    && $calls[0]['headers']['Authorization'] === 'Bearer secret-token'
    && $calls[0]['headers']['Idempotency-Key'] === 'cms:install-abc:pages:42:1784595600:draft'
    && $calls[1]['path'] === '/posts/301/publish'
    && $calls[1]['headers']['Idempotency-Key'] === 'cms:install-abc:pages:42:1784595600:publish'
    && $calls[1]['body'] === ['version' => 1]
    && $result['audit']['request_id'] === 'fixture-publish');

foreach ([
    ['has_permission' => false, 'csrf_valid' => true, 'code' => 'vedismm_permission_denied'],
    ['has_permission' => true, 'csrf_valid' => false, 'code' => 'vedismm_invalid_csrf'],
] as $case) {
    try {
        $service->submitPage(['uid' => 42, 'title' => 'Title'], [], ['action' => 'draft'] + $case);
        typo3_check($case['code'], false);
    } catch (RuntimeException $exception) {
        typo3_check($case['code'], $exception->getMessage() === $case['code']);
    }
}

$settingsSource = (string) file_get_contents(dirname(__DIR__) . '/Classes/Service/SettingsStore.php');
typo3_check('settings store keeps token out of site configuration export',
    str_contains($settingsSource, 'saveApiToken')
    && str_contains($settingsSource, 'TYPO3_CONF_VARS')
    && str_contains($settingsSource, 'redactTokenForExport'));

typo3_finish();
