<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $em): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $user->setPassword($passwordHasher->hashPassword($user, $form->get('plainPassword')->getData()));
                $em->persist($user);
                $em->flush();

                $this->addFlash('success', 'Registration successful — you can now sign in.');

                return $this->redirectToRoute('app_login');
            } else {
                $errors = [];
                foreach ($form->getErrors(true, true) as $error) {
                    $origin = $error->getOrigin();

                    // If the error is coming from a RepeatedType child it will be named 'first' or 'second'.
                    // In that case do not prefix with the child name (user sees "first: ..."); instead
                    // show the message only. For other fields keep the "field: message" style.
                    if ($origin) {
                        $name = $origin->getName();
                        if ($name === 'first' || $name === 'second') {
                            $errors[] = $error->getMessage();
                            continue;
                        }
                        $errors[] = sprintf('%s: %s', $name, $error->getMessage());
                    } else {
                        $errors[] = $error->getMessage();
                    }
                }

                if (count($errors) > 0) {
                    foreach ($errors as $message) {
                        $this->addFlash('error', $message);
                    }
                } else {
                    // Generic message if no specific errors are found
                    $this->addFlash('error', 'Please correct the errors in the form.');
                }
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }
}
