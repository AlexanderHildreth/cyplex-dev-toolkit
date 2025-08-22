<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ForgotPasswordFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Uid\Uuid;

class ForgotPasswordController extends AbstractController
{
    #[Route('/forgot-password', name: 'app_forgot_password')]
    public function request(Request $request, EntityManagerInterface $em, MailerInterface $mailer): Response
    {
        $form = $this->createForm(ForgotPasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();
            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

            if ($user) {
                $token = Uuid::v4()->toRfc4122();
                $user->setPasswordResetToken($token);
                $user->setPasswordResetRequestedAt(new \DateTimeImmutable());
                $em->flush();

                $mail = (new Email())
                    ->from('noreply@example.test')
                    ->to($user->getEmail())
                    ->subject('Password reset')
                    ->text(sprintf('Reset link: %s', $this->generateUrl('app_reset_password', ['token' => $token], 0)));

                $mailer->send($mail);
            }

            $this->addFlash('success', 'If an account exists we sent instructions to your email.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/forgot_password.html.twig', [
            'forgotForm' => $form->createView()
        ]);
    }
}
