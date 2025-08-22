<?php

namespace App\Service\Connector;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;
use App\Service\Connector\Exception\ConnectorException;

/**
 * Lightweight helper for GitHub App operations (JWT creation, installation tokens).
 * This is intentionally small — we only implement what's needed to request an
 * installation access token. The real app uses a PEM private key stored in
 * GITHUB_APP_PRIVATE_KEY (PEM string) and the numeric GITHUB_APP_ID.
 */
class GithubAppService
{
    public function __construct(
        private HttpClientInterface $http,
        private ?LoggerInterface $logger = null
    ) {
    }

    public function getJwt(): string
    {
        $appId = $_ENV['GITHUB_APP_ID'] ?? null;
        $pem = $_ENV['GITHUB_APP_PRIVATE_KEY'] ?? null;

        if (!$appId || !$pem) {
            throw new ConnectorException('GitHub App credentials (GITHUB_APP_ID / GITHUB_APP_PRIVATE_KEY) not configured');
        }

        $now = time();
        $payload = [
            'iat' => $now - 60,
            'exp' => $now + (9 * 60), // 9 minutes expiration (must be <= 10)
            'iss' => (int) $appId,
        ];

        return $this->signJwt($payload, $pem);
    }

    private function signJwt(array $payload, string $privateKeyPem): string
    {
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $segments = [];
        $segments[] = $this->base64UrlEncode(json_encode($header));
        $segments[] = $this->base64UrlEncode(json_encode($payload));
        $signingInput = implode('.', $segments);

        $pkey = openssl_pkey_get_private($privateKeyPem);
        if (!$pkey) {
            throw new ConnectorException('Invalid GitHub App private key');
        }

        $sig = '';
        $ok = openssl_sign($signingInput, $sig, $pkey, OPENSSL_ALGO_SHA256);
        openssl_free_key($pkey);

        if (!$ok) {
            throw new ConnectorException('Failed to sign JWT');
        }

        $segments[] = $this->base64UrlEncode($sig);

        return implode('.', $segments);
    }

    private function base64UrlEncode(string $input): string
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }

    /**
     * Request an installation access token for the given installation id.
     * Returns the token string on success.
     */
    public function getInstallationToken(int $installationId): string
    {
        $jwt = $this->getJwt();

        try {
            $resp = $this->http->request('POST', sprintf('https://api.github.com/app/installations/%d/access_tokens', $installationId), [
                'headers' => [
                    'Authorization' => 'Bearer '.$jwt,
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'dev-toolkit-github-app'
                ],
            ]);

            $data = $resp->toArray();
            if (!isset($data['token'])) {
                throw new ConnectorException('No token returned from GitHub installation token request');
            }

            return $data['token'];
        } catch (\Throwable $e) {
            if ($this->logger) {
                $this->logger->error('Failed to obtain installation token: '.$e->getMessage());
            }

            throw new ConnectorException('Failed to obtain installation token: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Verify X-Hub-Signature-256 header (sha256) or legacy X-Hub-Signature (sha1).
     */
    public static function verifyWebhookSignature(?string $secret, string $payloadRaw, ?string $signatureHeader): bool
    {
        if (!$secret) {
            return true;
        }

        if (!$signatureHeader) {
            return false;
        }

        // header can be like "sha256=..." or "sha1=..."
        if (strpos($signatureHeader, 'sha256=') === 0) {
            $sig = substr($signatureHeader, 7);
            $expected = hash_hmac('sha256', $payloadRaw, $secret);

            return hash_equals($expected, $sig);
        }

        if (strpos($signatureHeader, 'sha1=') === 0) {
            $sig = substr($signatureHeader, 5);
            $expected = hash_hmac('sha1', $payloadRaw, $secret);

            return hash_equals($expected, $sig);
        }

        return false;
    }
}
