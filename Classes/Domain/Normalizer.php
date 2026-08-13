<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Domain;

final class Normalizer
{
    public static function checkbox(mixed $value): bool
    {
        return in_array($value, [true, 1, '1'], true);
    }

    public static function text(mixed $value): string
    {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * @param list<mixed> $values
     * @return list<int>
     */
    public static function ids(array $values): array
    {
        $ids = [];
        foreach ($values as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids, SORT_NUMERIC));
    }

    public static function pageUrl(mixed $siteUrl, mixed $slug): ?string
    {
        $base = rtrim((string) $siteUrl, '/');
        $path = '/' . ltrim((string) $slug, '/');
        $url = $base . $path;

        return filter_var($url, FILTER_VALIDATE_URL) === false ? null : $url;
    }
}
