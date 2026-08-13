<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

use RuntimeException;
use TYPO3\CMS\Core\Http\RequestFactory;

final class Typo3Transport
{
    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly string $baseUrl,
    ) {
    }

    /** @param array<string,mixed> $request @return array<string,mixed> */
    public function __invoke(array $request): array
    {
        $response = $this->requestFactory->request(
            rtrim($this->baseUrl, '/') . '/' . ltrim((string) ($request['path'] ?? ''), '/'),
            (string) ($request['method'] ?? 'POST'),
            [
                'headers' => is_array($request['headers'] ?? null) ? $request['headers'] : [],
                'json' => is_array($request['body'] ?? null) ? $request['body'] : [],
                'http_errors' => false,
                'timeout' => 15,
            ],
        );
        $status = (int) $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('vedismm_http_error_' . $status);
        }
        $decoded = json_decode((string) $response->getBody(), true);

        return [
            'headers' => self::headers($response->getHeaders()),
            'body' => is_array($decoded) ? $decoded : [],
        ];
    }

    /** @return array<string,string> */
    private static function headers(mixed $headers): array
    {
        if (!is_array($headers)) {
            return [];
        }
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[(string) $name] = is_array($value) ? implode(', ', $value) : (string) $value;
        }

        return $normalized;
    }
}
