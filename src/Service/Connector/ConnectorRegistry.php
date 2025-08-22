<?php

namespace App\Service\Connector;

use Psr\Log\LoggerInterface;

class ConnectorRegistry
{
    /** @var ConnectorInterface[] */
    private array $connectors = [];

    public function __construct(iterable $connectors = [])
    {
        foreach ($connectors as $conn) {
            if ($conn instanceof ConnectorInterface) {
                $this->connectors[$conn->getId()] = $conn;
            }
        }
    }

    public function get(string $id): ?ConnectorInterface
    {
        return $this->connectors[$id] ?? null;
    }

    public function all(): array
    {
        return $this->connectors;
    }
}
