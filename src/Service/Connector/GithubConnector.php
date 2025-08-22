<?php

namespace App\Service\Connector;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use App\Service\Connector\Exception\NotFoundException;

class GithubConnector extends AbstractConnector
{
    private string $apiBase = 'https://api.github.com';

    public function getId(): string
    {
        return 'github';
    }

    public function fetchUserProfile(string $username): ?array
    {
        $url = $this->apiBase . '/users/' . rawurlencode($username);
        try {
            return $this->requestJson('GET', $url, [
                'headers' => $this->mergeHeaders([
                    'Accept' => 'application/vnd.github.v3+json',
                    'User-Agent' => 'dev-toolkit-github-connector'
                ])
            ]);
        } catch (\Throwable $e) {
            if (strpos($e->getMessage(), 'Not found') !== false) {
                throw new NotFoundException('User not found: '.$username, 0, $e);
            }

            throw $e;
        }
    }

    public function listUserRepositories(string $username): iterable
    {
        $page = 1;
        $perPage = 20;

        while (true) {
            $url = $this->apiBase . '/users/' . rawurlencode($username) . '/repos?page=' . $page . '&per_page=' . $perPage;
            try {
                $response = $this->request('GET', $url, [
                    'headers' => $this->mergeHeaders([
                        'Accept' => 'application/vnd.github.v3+json',
                        'User-Agent' => 'dev-toolkit-github-connector'
                    ])
                ]);
            } catch (\Throwable $e) {
                return;
            }

            $body = $response->getContent();
            $data = json_decode($body, true);
            if (empty($data)) {
                break;
            }

            foreach ($data as $repo) {
                yield $repo;
            }

            // Parse Link header for next page; if none, stop looping
            $link = $response->getHeaders(false)['link'][0] ?? null;
            if ($link) {
                // Example: <https://api.github.com/user/xyz/repos?page=3>; rel="next", <...>; rel="last"
                $nextUrl = null;
                $parts = explode(',', $link);
                foreach ($parts as $part) {
                    if (strpos($part, 'rel="next"') !== false) {
                        if (preg_match('/<([^>]+)>/', $part, $m)) {
                            $nextUrl = $m[1];
                        }
                    }
                }

                if ($nextUrl) {
                    // follow next link by updating page param (or using the nextUrl)
                    $page++;
                    continue;
                }
            }

            // no next link -> we're done
            break;
        }
    }

    public function readRepositoryFile(string $owner, string $repo, string $path, string $ref = 'main'): ?string
    {
        $url = $this->apiBase . '/repos/' . rawurlencode($owner) . '/' . rawurlencode($repo) . '/contents/' . rawurlencode($path) . '?ref=' . rawurlencode($ref);
        $data = $this->requestJson('GET', $url, [
            'headers' => $this->mergeHeaders([
                'Accept' => 'application/vnd.github.v3.raw',
                'User-Agent' => 'dev-toolkit-github-connector'
            ])
        ]);

        // When using v3.raw accept header, GitHub returns the raw content as a string (not json).
        // But our requestJson expects JSON; fall back to a raw GET when JSON decode fails.
        if ($data !== null) {
            if (isset($data['content']) && isset($data['encoding']) && $data['encoding'] === 'base64') {
                return base64_decode($data['content']);
            }
        }

        try {
            $response = $this->http->request('GET', $url, [
                'headers' => [
                    'Accept' => 'application/vnd.github.v3.raw',
                    'User-Agent' => 'dev-toolkit-github-connector'
                ]
            ] + ($this->options['http'] ?? []));

            if ($response->getStatusCode() >= 200
                && $response->getStatusCode() < 300
            ) {
                return $response->getContent(false);
            }
        } catch (\Throwable $e) {
            if ($this->logger) {
                $this->logger->error('Failed to fetch raw file from GitHub: '.$e->getMessage());
            }

            throw new \RuntimeException('Failed to fetch raw file from GitHub: '.$e->getMessage(), 0, $e);
        }

        return null;
    }
}
