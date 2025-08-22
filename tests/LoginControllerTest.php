<?php

namespace App\Tests;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LoginControllerTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = static::createClient();
        $container = $this->client->getContainer();
        $em = $container->get('doctrine.orm.entity_manager');
        $userRepository = $em->getRepository(User::class);

        // Clean test users
        foreach ($userRepository->findAll() as $user) {
            $em->remove($user);
        }
        $em->flush();

        // Create a test user
        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = $container->get('security.user_password_hasher');

        $user = (new User())->setEmail('email@example.com');
        $user->setPassword($passwordHasher->hashPassword($user, 'password'));

        $em->persist($user);
        $em->flush();
    }

    public function testLoginFlow(): void
    {
        // Visit login page
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        // Invalid user
        $crawler = $this->client->request('GET', '/login');
        $emailName = $crawler->filter('input[type="email"]')->attr('name');
        $passwordName = $crawler->filter('input[type="password"]')->attr('name');
        $button = $crawler->selectButton('Sign in');
        $form = $button->form([
            $emailName => 'noone@example.com',
            $passwordName => 'password',
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.bt-flash.bt-flash-error', 'Invalid credentials.');

        // Bad password
        $crawler = $this->client->request('GET', '/login');
        $emailName = $crawler->filter('input[type="email"]')->attr('name');
        $passwordName = $crawler->filter('input[type="password"]')->attr('name');
        $button = $crawler->selectButton('Sign in');
        $form = $button->form([
            $emailName => 'email@example.com',
            $passwordName => 'bad-password',
        ]);

        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.bt-flash.bt-flash-error', 'Invalid credentials.');

        // Successful login
        $crawler = $this->client->request('GET', '/login');
        $emailName = $crawler->filter('input[type="email"]')->attr('name');
        $passwordName = $crawler->filter('input[type="password"]')->attr('name');
        $button = $crawler->selectButton('Sign in');
        $form = $button->form([
            $emailName => 'email@example.com',
            $passwordName => 'password',
        ]);

        $this->client->submit($form);

        // After login, should redirect to dashboard (root path)
        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        // Logout and test remember-me: submit with remember me checked
        $this->client->request('GET', '/logout');

        $crawler = $this->client->request('GET', '/login');
        $emailName = $crawler->filter('input[type="email"]')->attr('name');
        $passwordName = $crawler->filter('input[type="password"]')->attr('name');

        // remember may be checkbox; find checkbox name if present
        $rememberName = null;
        $checkboxes = $crawler->filter('input[type="checkbox"]');
        if ($checkboxes->count()) {
            $rememberName = $checkboxes->first()->attr('name');
        }

        $button = $crawler->selectButton('Sign in');
        $formValues = [
            $emailName => 'email@example.com',
            $passwordName => 'password',
        ];

        if ($rememberName) {
            $formValues[$rememberName] = 'on';
        }

        $form = $button->form($formValues);
        $this->client->submit($form);

        self::assertResponseRedirects('/');

        // Ensure remember-me cookie has been set on the response
        $cookieJar = $this->client->getCookieJar();
        $cookies = $cookieJar->all();
        $hasRemember = false;
        foreach ($cookies as $c) {
            if (strpos($c->getName(), 'REMEMBERME') !== false || $c->getName() === 'REMEMBERME') {
                // check expiry is in the future
                $hasRemember = $c->getExpiresTime() > time();
                break;
            }
        }

        self::assertTrue($hasRemember, 'Remember-me cookie should be present and not expired');
    }
}
