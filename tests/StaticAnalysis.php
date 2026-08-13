<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$files = [];
foreach (['Classes', 'Configuration', 'Resources', 'tests'] as $directory) {
    $path = $root . '/' . $directory;
    if (!is_dir($path)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
$files[] = $root . '/ext_emconf.php';
sort($files, SORT_STRING);
foreach ($files as $file) {
    exec(PHP_BINARY . ' -l ' . escapeshellarg($file), $output, $exit);
    if ($exit !== 0) {
        echo "Lint failed: {$file}\n";
        exit(1);
    }
}

$sourceChecks = [
    'Classes/Domain/DraftInput.php' => ["'options' => [", "'shorten_links' =>", "'add_source' => \$this->shortenLinks && \$this->addSource"],
    'Classes/Domain/Normalizer.php' => ["in_array(\$value, [true, 1, '1'], true)"],
    'Classes/Service/ContentMapper.php' => ['Normalizer::checkbox', '$shortenLinks && Normalizer::checkbox'],
    'Classes/Service/PageDataProvider.php' => ["getQueryBuilderForTable('pages')", "getQueryBuilderForTable('tt_content')", 'getSiteByPageId'],
    'Classes/Service/Typo3Transport.php' => ['RequestFactory', '->request(', "'json' =>"],
    'Classes/Service/VediSMMServiceFactory.php' => ['ExtensionConfiguration', 'RequestFactory', 'vedismm_token_not_configured', 'createGateway(', 'createSubmissionService('],
    'Classes/Controller/SubmissionController.php' => ['PageDataProvider', '?PageDataProvider $pageDataProvider = null', "['page_id']", '->load('],
    'Classes/Controller/TrackingOptionsController.php' => ['getQueryParams()', "assign('pageId'"],
    'Configuration/Backend/Routes.php' => ["'methods' => ['POST']"],
    'Configuration/Backend/Modules.php' => ['TrackingOptionsController::class', "'access' => 'admin'"],
    'Configuration/Services.yaml' => ['VediSMMServiceFactory', 'ExtensionConfiguration', 'RequestFactory', "'../Classes/Domain/*'", "'../Classes/Service/Typo3Transport.php'", 'createGateway', 'createSubmissionService'],
    'Resources/Private/Templates/Submission/TrackingOptions.html' => ['name="page_id"', 'value="{pageId}"', 'name="selection[shorten_links]"', 'name="selection[add_source]"', 'aria-describedby=', 'disabled'],
    'Resources/Private/Language/locallang.xlf' => ['If utm_source is absent', 'preserve existing utm_term', 'If utm_source exists', 'replace or add one utm_term'],
    'Resources/Private/Language/ru.locallang.xlf' => ['Если utm_source отсутствует', 'сохранить существующий utm_term', 'Если utm_source уже есть', 'заменить либо добавить один utm_term'],
    'Resources/Public/JavaScript/TrackingOptions.js' => ['source.checked = false', 'source.disabled = !shorten.checked'],
    'docs/en/guide.md' => ['If `utm_source`', 'replaces every existing `utm_term`'],
    'docs/ru/guide.md' => ['Если `utm_source`', 'все существующие `utm_term` заменяются'],
];

foreach ($sourceChecks as $relativePath => $needles) {
    $source = (string) file_get_contents($root . '/' . $relativePath);
    foreach ($needles as $needle) {
        if (!str_contains($source, $needle)) {
            echo "Static contract check failed: {$relativePath} misses {$needle}\n";
            exit(1);
        }
    }
}

echo 'Static analysis checked ' . count($files) . " PHP files.\n";
