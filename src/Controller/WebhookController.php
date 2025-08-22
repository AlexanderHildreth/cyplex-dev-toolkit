<?php

namespace App\Controller;

use App\Service\Connector\ConnectorRegistry;
use App\Service\Connector\ConnectorWebhookInterface;
use App\Service\Connector\GithubAppService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class WebhookController extends AbstractController
{
    public function __construct(
        private ConnectorRegistry $registry,
        private LoggerInterface $logger
    ) {
    }

    #[Route('/webhooks/github', name: 'webhook_github', methods: ['POST'])]
    public function github(Request $request): Response
    {
        $payloadRaw = $request->getContent();
        $event = $request->headers->get('X-GitHub-Event', '');
        $sig256 = $request->headers->get('X-Hub-Signature-256');
        $sig = $sig256 ?: $request->headers->get('X-Hub-Signature');

        $payload = [];
        if ($payloadRaw) {
            try {
                $payload = json_decode($payloadRaw, true, 512, JSON_THROW_ON_ERROR);
            } catch (\Throwable $e) {
                $this->logger->warning('Webhook payload is not valid JSON: '.$e->getMessage());
                return new Response('Invalid JSON', 400);
            }
        }

        $headers = [];
        foreach ($request->headers->all() as $k => $v) {
            $headers[$k] = implode(', ', $v);
        }

        $connectors = $this->registry->all();
        foreach ($connectors as $id => $connector) {
            if ($connector instanceof ConnectorWebhookInterface) {
                $secret = $connector->getWebhookSecret();

                if ($secret) {
                    if (!GithubAppService::verifyWebhookSignature($secret, $payloadRaw, $sig)) {
                        $this->logger->warning(sprintf('Webhook signature invalid for connector %s', $id));

                        continue;
                    }
                }

                try {
                    $connector->handleWebhook($payload, $event, $headers);
                } catch (\Throwable $e) {
                    $this->logger->error(sprintf('Connector %s webhook handler failed: %s', $id, $e->getMessage()));
                }
            }
        }

        return new Response('', 204);
    }
}
