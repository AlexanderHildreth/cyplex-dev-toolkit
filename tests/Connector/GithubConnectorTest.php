<?php

namespace App\Tests\Connector;

use App\Service\Connector\GithubConnector;
use App\Service\Connector\Exception\NotFoundException;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Psr\Log\NullLogger;

class GithubConnectorTest extends TestCase
{
    private function mockResponse(int $status, string $content = ''): ResponseInterface
    {
        $res = $this->createMock(ResponseInterface::class);
        $res->method('getStatusCode')->willReturn($status);
        $res->method('getContent')->willReturn($content);

        return $res;
    }

    public function testFetchUserProfileSuccess()
    {
        $http = $this->createMock(HttpClientInterface::class);
        $res = $this->mockResponse(200, json_encode(['login' => 'alice', 'id' => 1]));
        $http->method('request')->willReturn($res);

        $connector = new GithubConnector($http, new NullLogger());
        $data = $connector->fetchUserProfile('alice');
        $this->assertIsArray($data);
        $this->assertEquals('alice', $data['login']);
    }

    public function testFetchUserProfileNotFound()
    {
        $http = $this->createMock(HttpClientInterface::class);
        $res = $this->mockResponse(404, 'Not Found');
        $http->method('request')->willReturn($res);

        $connector = new GithubConnector($http, new NullLogger());

        $this->expectException(NotFoundException::class);
        $connector->fetchUserProfile('doesnotexist');
    }

    public function testListUserRepositories()
    {
        $http = $this->createMock(HttpClientInterface::class);
        $page1 = $this->mockResponse(200, json_encode([['name' => 'r1'], ['name' => 'r2']]));
        $page2 = $this->mockResponse(200, json_encode([]));

        $http->expects($this->exactly(1))->method('request')->willReturnOnConsecutiveCalls($page1);

        $connector = new GithubConnector($http, new NullLogger());
        $repos = iterator_to_array($connector->listUserRepositories('alice'));
        $this->assertCount(2, $repos);
    }

    public function testReadRepositoryFileRaw()
    {
        $http = $this->createMock(HttpClientInterface::class);
        // First request (requestJson) returns array with content
        $res1 = $this->mockResponse(200, json_encode(['content' => base64_encode('hello'), 'encoding' => 'base64']));
        $http->expects($this->once())->method('request')->willReturn($res1);

        $connector = new GithubConnector($http, new NullLogger());
        $content = $connector->readRepositoryFile('owner', 'repo', 'path');
        $this->assertEquals('hello', $content);
    }
}
