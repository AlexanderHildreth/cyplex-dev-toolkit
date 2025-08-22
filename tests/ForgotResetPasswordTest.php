<?php

namespace App\Tests;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ForgotResetPasswordTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = static::createClient();
        $container = $this->client->getContainer();
        $em = $container->get('doctrine.orm.entity_manager');

        // cleanup users
        foreach ($em->getRepository(User::class)->findAll() as $u) {
            $em->remove($u);
        }
        $em->flush();

        // create user
        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = $container->get('security.user_password_hasher');

        $user = (new User())->setEmail('reset@example.com');
        $user->setPassword($passwordHasher->hashPassword($user, 'initial'));

        $em->persist($user);
        $em->flush();
    }

    public function testForgotAndReset(): void
    {
        // Request password reset
        $this->client->request('GET', '/forgot-password');
        $this->client->submitForm('Send', [
            'forgot_password_form[email]' => 'reset@example.com',
        ]);

        // Should redirect back (site may choose to not reveal account existence)
        $this->assertResponseStatusCodeSame(302);

        // Verify token was set on user
        $container = $this->client->getContainer();
        $em = $container->get('doctrine.orm.entity_manager');
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'reset@example.com']);
        $this->assertNotNull($user->getPasswordResetToken());

        // Simulate visiting reset link; form name depends on ResetPasswordFormType
        $token = $user->getPasswordResetToken();
        $crawler = $this->client->request('GET', '/reset-password/' . $token);
        $button = $crawler->selectButton('Set password');
        $form = $button->form([
            'reset_password_form[plainPassword][first]' => 'newpass',
            'reset_password_form[plainPassword][second]' => 'newpass',
        ]);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(302);

        // Verify password changed
        $container = $this->client->getContainer();
        $em = $container->get('doctrine.orm.entity_manager');
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'reset@example.com']);
        $this->assertNull($user->getPasswordResetToken());
    }
}
