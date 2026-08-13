<?php

declare(strict_types=1);

if (!class_exists('Doctrine\\DBAL\\ParameterType')) {
    eval(<<<'PHP'
namespace Doctrine\DBAL;
final class ParameterType
{
    public const INTEGER = 1;
}
PHP);
}

if (!class_exists('TYPO3\\CMS\\Core\\Database\\ConnectionPool')) {
    eval(<<<'PHP'
namespace TYPO3\CMS\Core\Database;
class ConnectionPool
{
    /** @param array<string,array<int,array<string,mixed>>> $rows */
    public function __construct(private array $rows = []) {}
    public function getQueryBuilderForTable(string $table): object
    {
        return new \Typo3TestQueryBuilder($this->rows[$table] ?? []);
    }
}
PHP);
}

if (!class_exists('TYPO3\\CMS\\Core\\Site\\SiteFinder')) {
    eval(<<<'PHP'
namespace TYPO3\CMS\Core\Site;
class SiteFinder
{
    public function __construct(private string $base = '') {}
    public function getSiteByPageId(int $pageId): object
    {
        return new \Typo3TestSite($this->base);
    }
}
PHP);
}

final class Typo3TestQueryBuilder
{
    /** @param array<int,array<string,mixed>> $rows */
    public function __construct(private readonly array $rows) {}
    public function select(string ...$fields): static { return $this; }
    public function from(string $table): static { return $this; }
    public function where(mixed ...$predicates): static { return $this; }
    public function orderBy(string $field): static { return $this; }
    public function createNamedParameter(mixed $value, mixed $type = null): mixed { return $value; }
    public function expr(): object
    {
        return new class {
            public function eq(string $field, mixed $value): array { return [$field, $value]; }
        };
    }
    public function executeQuery(): object
    {
        $rows = $this->rows;
        return new class($rows) {
            /** @param array<int,array<string,mixed>> $rows */
            public function __construct(private readonly array $rows) {}
            /** @return array<string,mixed>|false */
            public function fetchAssociative(): array|false { return $this->rows[0] ?? false; }
            /** @return array<int,array<string,mixed>> */
            public function fetchAllAssociative(): array { return $this->rows; }
        };
    }
}

final class Typo3TestSite
{
    public function __construct(private readonly string $base) {}
    public function getBase(): object
    {
        $base = $this->base;
        return new class($base) {
            public function __construct(private readonly string $base) {}
            public function __toString(): string { return $this->base; }
        };
    }
}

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
], [
    'account_ids' => ['101'],
    'group_ids' => [],
    'media_ids' => [],
    'shorten_links' => '1',
    'add_source' => '1',
], [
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

typo3_check('gateway receives only nested tracking fields',
    ($calls[0]['body']['options']['tracking'] ?? null) === [
        'shorten_links' => true,
        'add_source' => true,
    ]
    && !array_key_exists('shorten_links', $calls[0]['body'])
    && !array_key_exists('add_source', $calls[0]['body']));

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

$pageProviderClass = 'VediSMM\\Typo3\\Service\\PageDataProvider';
typo3_check('page data provider exists', class_exists($pageProviderClass));
if (class_exists($pageProviderClass)) {
    $pageProvider = new $pageProviderClass(
        new \TYPO3\CMS\Core\Database\ConnectionPool([
            'pages' => [[
                'uid' => 42,
                'pid' => 1,
                'title' => 'Selected page',
                'slug' => '/selected-page',
                'tstamp' => 1784595600,
            ]],
            'tt_content' => [
                ['header' => 'First section', 'bodytext' => '<p>First body</p>'],
                ['header' => '', 'bodytext' => '<p>Second body</p>'],
            ],
        ]),
        new \TYPO3\CMS\Core\Site\SiteFinder('https://example.test/'),
    );
    $loadedPage = $pageProvider->load(42);
    typo3_check('provider loads selected page, ordered content and site base',
        $loadedPage === [
            'uid' => 42,
            'pid' => 1,
            'title' => 'Selected page',
            'slug' => '/selected-page',
            'tstamp' => 1784595600,
            'bodytext' => "First section\nFirst body\n\nSecond body",
            'site_url' => 'https://example.test/',
        ],
        $loadedPage);
}

$modulePath = dirname(__DIR__) . '/Configuration/Backend/Modules.php';
$module = is_file($modulePath) ? require $modulePath : [];
$routes = require dirname(__DIR__) . '/Configuration/Backend/Routes.php';
$templatePath = dirname(__DIR__) . '/Resources/Private/Templates/Submission/TrackingOptions.html';
$scriptPath = dirname(__DIR__) . '/Resources/Public/JavaScript/TrackingOptions.js';
$template = is_file($templatePath) ? (string) file_get_contents($templatePath) : '';
$script = is_file($scriptPath) ? (string) file_get_contents($scriptPath) : '';
typo3_check('native backend module exposes accessible dependent tracking checkboxes',
    isset($module['web_vedismm']['routes']['_default'])
    && str_contains($template, 'name="selection[shorten_links]"')
    && str_contains($template, 'name="selection[add_source]"')
    && substr_count($template, 'value="1"') === 2
    && substr_count($template, 'aria-describedby=') === 2
    && str_contains($template, 'disabled')
    && str_contains($script, 'source.checked = false')
    && str_contains($script, 'source.disabled = !shorten.checked'));

$formControllerSource = (string) file_get_contents(dirname(__DIR__) . '/Classes/Controller/TrackingOptionsController.php');
typo3_check('backend form carries the selected page UID into submission',
    str_contains($formControllerSource, "getQueryParams()")
    && str_contains($formControllerSource, "assign('pageId'")
    && str_contains($template, 'name="page_id"')
    && str_contains($template, 'value="{pageId}"'));

$controllerSource = (string) file_get_contents(dirname(__DIR__) . '/Classes/Controller/SubmissionController.php');
typo3_check('submit endpoint uses TYPO3 native route token and POST boundary',
    ($routes['vedismm_submit_page']['methods'] ?? null) === ['POST']
    && !isset($routes['vedismm_submit_page']['access'])
    && !str_contains($controllerSource, 'csrfToken'));
typo3_check('submit endpoint reloads page data instead of trusting hidden content',
    str_contains($controllerSource, 'PageDataProvider')
    && str_contains($controllerSource, "['page_id']")
    && str_contains($controllerSource, '->load('));

typo3_finish();
