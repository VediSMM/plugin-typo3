<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Service;

use RuntimeException;

final class VediSMMGateway
{
    /**
     * @param null|callable(array{method: string, path: string, headers: array<string, string>, body?: array<string, mixed>, base_url: string}): array{headers?: array<string, string>, body?: array<string, mixed>} $transport
     */
    public function __construct(
        private readonly string $token,
        private readonly string $baseUrl = 'https://vedismm.ru/api/v1',
        private readonly mixed $transport = null,
    ) {
    }

    /**
     * @param array<string, mixed> $draftInput
     * @return array{headers?: array<string, string>, body?: array<string, mixed>}
     */
    public function createDraft(array $draftInput, string $idempotencyKey): array
    {
        return $this->request('POST', '/posts', $draftInput, $idempotencyKey);
    }

    /**
     * @return array{headers?: array<string, string>, body?: array<string, mixed>}
     */
    public function publish(int $postId, int $version, string $idempotencyKey): array
    {
        return $this->request('POST', '/posts/' . $postId . '/publish', ['version' => $version], $idempotencyKey);
    }

    /**
     * @param array<string, mixed> $body
     * @return array{headers?: array<string, string>, body?: array<string, mixed>}
     */
    private function request(string $method, string $path, array $body, string $idempotencyKey): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type' => 'application/json',
            'X-VediSMM-Client' => 'plugin-typo3',
            ...($method === 'POST' ? ['Idempotency-Key' => $idempotencyKey] : []),
        ];
        $request = [
            'method' => $method,
            'path' => $path,
            'headers' => $headers,
            'body' => $body,
            'base_url' => rtrim($this->baseUrl, '/'),
        ];

        if (is_callable($this->transport)) {
            $response = ($this->transport)($request);
            self::requireSuccess($response);

            return $response;
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", array_map(
                    static fn (string $name, string $value): string => $name . ': ' . $value,
                    array_keys($headers),
                    $headers,
                )),
                ...($method === 'POST' ? ['content' => json_encode($body, JSON_THROW_ON_ERROR)] : []),
                'ignore_errors' => true,
                'follow_location' => 0,
                'timeout' => 15,
            ],
        ]);
        $response = file_get_contents(rtrim($this->baseUrl, '/') . $path, false, $context);
        if ($response === false) {
            throw new RuntimeException('vedismm_transport_failed');
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('vedismm_invalid_response');
        }

        $status = null;
        foreach ((function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? [])) ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+([0-9]{3})/', $header, $matches) === 1) {
                $status = (int) $matches[1];
            }
        }
        $result = ['status' => $status ?? $decoded['status'] ?? (is_array($decoded['data'] ?? null) ? 200 : 502), 'headers' => [], 'body' => $decoded];
        self::requireSuccess($result);

        return $result;
    }

    /** @param array<string,mixed> $response */
    private static function requireSuccess(array $response): void
    {
        $body = is_array($response['body'] ?? null) ? $response['body'] : [];
        $status = (int) ($response['status'] ?? $body['status'] ?? 200);
        if ($status >= 200 && $status < 300) {
            return;
        }

        $message = match (true) {
            ($body['code'] ?? null) === 'inactive_account' =>
                'VediSMM requires attention for a connected social account. Check or reconnect it at https://vedismm.ru/app/accounts.',
            $status === 401 => 'VediSMM rejected the API token. Update it in the integration settings.',
            $status === 429 => 'VediSMM request limit reached. Pause requests and check https://vedismm.ru/app/api.',
            $status === 403 => 'VediSMM denied the operation. Check the API token permissions.',
            ($body['code'] ?? null) === 'provider_unavailable' =>
                'VediSMM could not reach the social network. It is temporarily unavailable.',
            default => "VediSMM rejected the request (HTTP {$status}).",
        };

        throw new RuntimeException($message, $status);
    }

    /** @return array<string,mixed> */
    public function getAudienceReport(int $days = 30, ?int $accountId = null, int $page = 1): array
    {
        if (!in_array($days, [7, 30, 90], true) || $page < 1 || $page > 1000000
            || ($accountId !== null && ($accountId < 1 || $accountId > 9999999999))) {
            throw new \InvalidArgumentException('invalid_audience_filter');
        }
        $path = '/analytics/audience-report?' . http_build_query(['days' => $days, 'page' => $page, 'account_id' => $accountId], '', '&');

        return $this->request('GET', $path, [], '');
    }
}
