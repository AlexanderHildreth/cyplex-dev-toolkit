<?php

namespace App\Controller;

use App\Service\Connector\ConnectorRegistry;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Annotation\Route;

class ConnectorController extends AbstractController
{
    public function __construct(private ConnectorRegistry $registry, private ManagerRegistry $doctrine) {}

    #[Route('/connectors/github/{username}', name: 'connector_github_profile')]
    public function githubProfile(string $username): Response
    {
        $connector = $this->registry->get('github');
        if (!$connector) {
            throw $this->createNotFoundException('Connector not found');
        }

        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($user) {
            try {
                $org = method_exists($user, 'getOrganization') ? $user->getOrganization() : null;
                if ($org) {
                    $oauth = $this->doctrine->getRepository(\App\Entity\OAuthClient::class)->findOneBy(['organization' => $org, 'provider' => 'github']);
                    if ($oauth) {
                        $connector = $connector->withToken($oauth->getAccessToken());
                    }
                }
            } catch (\Throwable $e) {
                // ignore if relations not configured yet
            }
        }

        $profile = $connector->fetchUserProfile($username);
        $repos = iterator_to_array($connector->listUserRepositories($username));

        return $this->render('connectors/github.html.twig', [
            'profile' => $profile,
            'repos' => $repos,
        ]);
    }

    #[Route('/connectors/github/connect', name: 'connector_github_connect')]
    public function connect(HttpClientInterface $http, Request $request): Response
    {
        $clientId = $_ENV['GITHUB_OAUTH_CLIENT_ID'] ?? null;
        if (!$clientId) {
            $this->addFlash('error', 'GitHub OAuth is not configured (GITHUB_OAUTH_CLIENT_ID missing).');
            return $this->redirectToRoute('connector_github_setup');
        }
        $redirect = $this->generateUrl('connector_github_callback', [], true);
        $state = bin2hex(random_bytes(16));
        $request->getSession()->set('github_oauth_state', $state);

        $url = 'https://github.com/login/oauth/authorize?client_id=' . urlencode($clientId)
            . '&redirect_uri=' . urlencode($redirect)
            . '&scope=repo%20read:user%20user:email'
            . '&state=' . urlencode($state);

        return $this->redirect($url);
    }

    #[Route('/connectors/github/setup', name: 'connector_github_setup')]
    public function setup(): Response
    {
        return $this->render('connectors/setup.html.twig');
    }

    #[Route('/connectors/github/preview', name: 'connector_github_preview')]
    public function preview(Request $request): Response
    {
        $username = (string) $request->query->get('username', '');
        if (!$username) {
            $this->addFlash('error', 'Please provide a GitHub username or organization.');
            return $this->redirectToRoute('connector_github_setup');
        }

        return $this->redirectToRoute('connector_github_profile', ['username' => $username]);
    }

    #[Route('/connectors/github/callback', name: 'connector_github_callback')]
    public function callback(Request $request, HttpClientInterface $http, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $state = $session->get('github_oauth_state');
        $code = $request->query->get('code');
        $returnedState = $request->query->get('state');

        if (!$code
            || !$returnedState
            || $returnedState !== $state
        ) {
            return $this->redirectToRoute('connector_github_profile', ['username' => $this->getUser()?->getUsername() ?? '']);
        }

        $clientId = $_ENV['GITHUB_OAUTH_CLIENT_ID'] ?? null;
        $clientSecret = $_ENV['GITHUB_OAUTH_CLIENT_SECRET'] ?? null;

        if (!$clientId || !$clientSecret) {
            $this->addFlash('error', 'GitHub OAuth is not configured (client id/secret missing).');
            return $this->redirectToRoute('connector_github_profile', ['username' => $this->getUser()?->getUsername() ?? '']);
        }

        try {
            $resp = $http->request('POST', 'https://github.com/login/oauth/access_token', [
                'headers' => ['Accept' => 'application/json'],
                'body' => [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'code' => $code,
                ],
            ]);

            $data = $resp->toArray();
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Failed to request access token from GitHub: ' . $e->getMessage());
            return $this->redirectToRoute('connector_github_profile', ['username' => $this->getUser()?->getUsername() ?? '']);
        }
        $accessToken = $data['access_token'] ?? null;
        if (!$accessToken) {
            $this->addFlash('error', 'Failed to obtain GitHub access token.');
            return $this->redirectToRoute('connector_github_profile', ['username' => $this->getUser()?->getUsername() ?? '']);
        }

        if (!$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', 'Only admins can connect GitHub for this organization.');
            return $this->redirectToRoute('connector_github_profile', ['username' => $this->getUser()?->getUsername() ?? '']);
        }

        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('error', 'You must be logged in to connect GitHub.');
            return $this->redirectToRoute('app_login');
        }

        $org = null;
        if (method_exists($user, 'getOrganization')
            && $user->getOrganization()
        ) {
            $org = $user->getOrganization();
        } else {
            $orgRepo = $this->doctrine->getRepository(\App\Entity\Organization::class);
            $org = $orgRepo->findOneBy(['name' => $user->getUsername()]);
            if (!$org) {
                $org = new \App\Entity\Organization();
                $org->setName($user->getUsername());
                $em->persist($org);
                $em->flush();
            }
        }

        $oauthRepo = $this->doctrine->getRepository(\App\Entity\OAuthClient::class);
        $existing = $oauthRepo->findOneBy(['organization' => $org, 'provider' => 'github']);
        if (!$existing) {
            $existing = new \App\Entity\OAuthClient();
            $existing->setOrganization($org);
            $existing->setProvider('github');
            $existing->setUser($user);
            $em->persist($existing);
        }

        $existing->setAccessToken($accessToken);
        $em->flush();

        $this->addFlash('success', 'GitHub connected.');

        return $this->redirectToRoute('connector_github_profile', ['username' => $user->getUsername()]);
    }

}
