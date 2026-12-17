<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Domain;

final class DraftInput
{
    /**
     * @param list<int> $accountIds
     * @param list<int> $groupIds
     * @param list<int> $mediaIds
     * @param array<string, scalar|null> $metadata
     */
    public function __construct(
        private readonly string $title,
        private readonly string $content,
        private readonly ?string $link,
        private readonly array $accountIds,
        private readonly array $groupIds,
        private readonly array $mediaIds,
        private readonly array $metadata,
        private readonly bool $shortenLinks = false,
        private readonly bool $addSource = false,
        private readonly bool $vkMessageButton = false,
    ) {
    }

    /**
     * @return array{title: string, content: string, link: string|null, account_ids: list<int>, group_ids: list<int>, media_ids: list<int>, vk_message_button?: bool, options: array{tracking: array{shorten_links: bool, add_source: bool}}}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'content' => $this->content,
            'link' => $this->link,
            'account_ids' => $this->accountIds,
            'group_ids' => $this->groupIds,
            'media_ids' => $this->mediaIds,
            ...($this->vkMessageButton ? ['vk_message_button' => true] : []),
            'options' => [
                'tracking' => [
                    'shorten_links' => $this->shortenLinks,
                    'add_source' => $this->shortenLinks && $this->addSource,
                ],
            ],
        ];
    }
}
