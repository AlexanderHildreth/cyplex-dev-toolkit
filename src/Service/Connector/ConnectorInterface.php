<?php

namespace App\Service\Connector;

interface ConnectorInterface
{
    public function getId(): string;

    public function fetchUserProfile(string $username): ?array;

    public function listUserRepositories(string $username): iterable;

    public function readRepositoryFile(string $owner, string $repo, string $path, string $ref = 'main'): ?string;

    /**
     * Return a connector instance configured to use the given token for requests.
     * Implementations may clone the service and return a copy with the token set.
     */
    public function withToken(?string $token): ConnectorInterface;
}
