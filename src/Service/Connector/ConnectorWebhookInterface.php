<?php

namespace App\Service\Connector;

interface ConnectorWebhookInterface
{
    /**
     * Handle an incoming webhook payload.
     *
     * @param array $payload Parsed JSON payload from the webhook
     * @param string $event Name of the event (e.g. 'installation', 'push')
     * @param array $headers All request headers (for signature verification)
     *
     * @return mixed Optional return value for debugging; controller will normally return 204
     */
    public function handleWebhook(array $payload, string $event, array $headers);

    /**
     * If the connector supports webhook signature verification, return the secret
     * otherwise return null.
     */
    public function getWebhookSecret(): ?string;
}
