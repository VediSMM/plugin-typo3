<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

use VediSMM\Typo3\Domain\DraftInput;
use VediSMM\Typo3\Domain\Normalizer;

final class ContentMapper
{
    /**
     * @param array<string, mixed> $page
     * @param array{account_ids?: list<mixed>, group_ids?: list<mixed>, media_ids?: list<mixed>, shorten_links?: mixed, add_source?: mixed, vk_message_button?: mixed} $selection
     */
    public static function fromPage(array $page, array $selection): DraftInput
    {
        $title = Normalizer::text($page['title'] ?? 'TYPO3 page');
        $content = Normalizer::text($page['bodytext'] ?? '') ?: $title;
        $shortenLinks = Normalizer::checkbox($selection['shorten_links'] ?? false);

        return new DraftInput(
            $title,
            $content,
            Normalizer::pageUrl($page['site_url'] ?? '', $page['slug'] ?? ''),
            Normalizer::ids($selection['account_ids'] ?? []),
            Normalizer::ids($selection['group_ids'] ?? []),
            Normalizer::ids($selection['media_ids'] ?? []),
            [
                'cms' => 'typo3',
                'source_table' => 'pages',
                'source_uid' => (string) ($page['uid'] ?? ''),
                'pid' => (string) ($page['pid'] ?? ''),
                'source_version' => (string) ($page['tstamp'] ?? '1'),
            ],
            $shortenLinks,
            $shortenLinks && Normalizer::checkbox($selection['add_source'] ?? false),
            Normalizer::checkbox($selection['vk_message_button'] ?? false),
        );
    }
}
