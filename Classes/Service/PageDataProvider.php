<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

use Doctrine\DBAL\ParameterType;
use RuntimeException;
use Throwable;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use VediSMM\Typo3\Domain\Normalizer;

final class PageDataProvider
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly SiteFinder $siteFinder,
    ) {
    }

    /** @return array<string,mixed> */
    public function load(int $pageId): array
    {
        if ($pageId <= 0) {
            throw new RuntimeException('vedismm_page_not_found');
        }

        $pageQuery = $this->connectionPool->getQueryBuilderForTable('pages');
        $page = $pageQuery
            ->select('uid', 'pid', 'title', 'slug', 'tstamp')
            ->from('pages')
            ->where($pageQuery->expr()->eq(
                'uid',
                $pageQuery->createNamedParameter($pageId, ParameterType::INTEGER),
            ))
            ->executeQuery()
            ->fetchAssociative();
        if (!is_array($page)) {
            throw new RuntimeException('vedismm_page_not_found');
        }

        $contentQuery = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $contentRows = $contentQuery
            ->select('header', 'bodytext', 'tstamp')
            ->from('tt_content')
            ->where($contentQuery->expr()->eq(
                'pid',
                $contentQuery->createNamedParameter($pageId, ParameterType::INTEGER),
            ), $contentQuery->expr()->eq('sys_language_uid', $contentQuery->createNamedParameter(0, ParameterType::INTEGER)))
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchAllAssociative();

        $sections = [];
        $timestamp = (int) ($page['tstamp'] ?? 1);
        foreach ($contentRows as $contentRow) {
            if (!is_array($contentRow)) {
                continue;
            }
            $timestamp = max($timestamp, (int) ($contentRow['tstamp'] ?? 0));
            $section = array_filter([
                Normalizer::text($contentRow['header'] ?? ''),
                Normalizer::text($contentRow['bodytext'] ?? ''),
            ], static fn (string $value): bool => $value !== '');
            if ($section !== []) {
                $sections[] = implode("\n", $section);
            }
        }

        try {
            $siteUrl = (string) $this->siteFinder->getSiteByPageId($pageId)->getBase();
        } catch (Throwable) {
            $siteUrl = '';
        }

        return [
            'uid' => (int) ($page['uid'] ?? $pageId),
            'pid' => (int) ($page['pid'] ?? 0),
            'title' => (string) ($page['title'] ?? ''),
            'slug' => (string) ($page['slug'] ?? ''),
            'tstamp' => $timestamp,
            'bodytext' => implode("\n\n", $sections),
            'site_url' => $siteUrl,
        ];
    }
}
