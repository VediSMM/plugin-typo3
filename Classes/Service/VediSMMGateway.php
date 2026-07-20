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
            'Idempotency-Key' => $idempotencyKey,
        ];
        $request = [
            'method' => $method,
            'path' => $path,
            'headers' => $headers,
            'body' => $body,
            'base_url' => rtrim($this->baseUrl, '/'),
        ];

        if (is_callable($this->transport)) {
            return ($this->transport)($request);
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", array_map(
                    static fn (string $name, string $value): string => $name . ': ' . $value,
                    array_keys($headers),
                    $headers,
                )),
                'content' => json_encode($body, JSON_THROW_ON_ERROR),
                'ignore_errors' => true,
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

        return ['headers' => [], 'body' => $decoded];
    }
}
