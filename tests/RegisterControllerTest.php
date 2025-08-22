<?php

namespace App\Tests;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RegisterControllerTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        // Ensure test cache is clean to avoid rmdir issues on kernel boot
        $fs = new \Symfony\Component\Filesystem\Filesystem();
        $cacheDir = dirname(__DIR__, 1).'/var/cache/test';
        if ($fs->exists($cacheDir)) {
            try {
                $fs->remove($cacheDir);
            } catch (\Throwable $e) {
                // ignore cleanup errors (race conditions or perm issues in CI)
            }
        }
        $this->client = static::createClient();
        $container = $this->client->getContainer();
        $em = $container->get('doctrine.orm.entity_manager');
        $userRepository = $em->getRepository(User::class);

        // Clean test users
        foreach ($userRepository->findAll() as $user) {
            $em->remove($user);
        }

        $em->flush();
    }

    public function testRegister(): void
    {
        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        // Submit registration form (adjust field names if your form differs)
        $crawler = $this->client->submitForm('Register', [
            'registration_form[email]' => 'new@example.com',
            'registration_form[username]' => 'newuser',
            'registration_form[plainPassword][first]' => 'password',
            'registration_form[plainPassword][second]' => 'password',
        ]);

        // Expect redirect after successful registration to login route
        if (!$this->client->getResponse()->isRedirect()) {
            // Dump response content to a file for debugging
            $content = $this->client->getResponse()->getContent();
            @file_put_contents(__DIR__ . '/../var/test_registration_response.html', $content ?: '');
        }

        self::assertTrue($this->client->getResponse()->isRedirect());
        $this->client->followRedirect();
        // Should arrive on the login page
        self::assertStringContainsString('/login', $this->client->getRequest()->getPathInfo());

        // Verify the user was persisted
        $container = $this->client->getContainer();
        $em = $container->get('doctrine.orm.entity_manager');
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'new@example.com']);
        self::assertNotNull($user, 'User should be persisted after registration');
    }
}
