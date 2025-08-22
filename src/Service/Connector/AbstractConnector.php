<?php

namespace App\Service\Connector;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Service\Connector\Exception\ConnectorException;

abstract class AbstractConnector implements ConnectorInterface
{
    protected HttpClientInterface $http;
    protected ?LoggerInterface $logger;
    protected array $options = [];

    public function __construct(
        HttpClientInterface $http,
        ?LoggerInterface $logger = null,
        array $options = []
    ) {
        $this->http = $http;
        $this->logger = $logger;
        $this->options = $options;
    }

    protected function requestJson(
        string $method,
        string $url,
        array $opts = []
    ): ?array {
        $response = $this->request($method, $url, $opts);

        try {
            $content = $response->getContent();

            return json_decode($content, true);
        } catch (\Throwable $e) {
            if ($this->logger) {
                $this->logger->error('Failed to decode JSON response: '.$e->getMessage(), ['url' => $url]);
            }

            throw new ConnectorException('Invalid JSON response: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Perform an HTTP request and return the response. Logs rate-limit info.
     * Throws ConnectorException on non-2xx responses.
     *
     * @throws ConnectorException
     */
    protected function request(string $method, string $url, array $opts = []): ResponseInterface
    {
        try {
            $response = $this->http->request($method, $url, $opts + ($this->options['http'] ?? []));
            $status = $response->getStatusCode();

            // Log rate limit headers when present
            try {
                $remaining = $response->getHeaders(false)['x-ratelimit-remaining'][0] ?? null;
                $reset = $response->getHeaders(false)['x-ratelimit-reset'][0] ?? null;
                if ($this->logger && $remaining !== null) {
                    $this->logger->info(sprintf('Rate limit remaining: %s (reset %s)', $remaining, $reset));
                }
            } catch (\Throwable $e) {
                // ignore header parsing errors
            }

            if ($status >= 200 && $status < 300) {
                return $response;
            }

            if ($this->logger) {
                $this->logger->warning(sprintf('Connector request to %s returned status %d', $url, $status));
            }

            if ($status === 404) {
                throw new ConnectorException('Not found: '.$url);
            }

            throw new ConnectorException(sprintf('Unexpected status %d from %s', $status, $url));
        } catch (\Throwable $e) {
            if ($this->logger) {
                $this->logger->error('Connector request failed: '.$e->getMessage(), ['url' => $url]);
            }

            throw new ConnectorException('Request failed: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Merge headers with token if provided in options
     */
    protected function mergeHeaders(array $headers = []): array
    {
        $result = $headers;

        $token = $this->options['token'] ?? null;
        if ($token) {
            $result['Authorization'] = 'Bearer '.$token;
        }

        return $result;
    }

    /**
     * Return a copy of this connector configured with the provided token.
     */
    public function withToken(?string $token): ConnectorInterface
    {
        $clone = clone $this;
        $clone->options = $this->options;
        $clone->options['token'] = $token;

        return $clone;
    }
}
