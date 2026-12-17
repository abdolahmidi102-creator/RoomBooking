<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ValidatorInterface $validator): Response
    {
        if ($this->getUser()) return $this->redirectToRoute('app_rooms');
        $data = $request->request->all();
        $errors = [];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('register', (string) ($data['_token'] ?? ''))) $errors[] = 'Your form expired. Please try again.';
            $user = (new User())->setFirstName((string) ($data['firstName'] ?? ''))->setLastName((string) ($data['lastName'] ?? ''))->setEmail((string) ($data['email'] ?? ''));
            $password = (string) ($data['password'] ?? '');
            if (strlen($password) < 8) $errors[] = 'Choose a password with at least 8 characters.';
            foreach ($validator->validate($user) as $violation) $errors[] = $violation->getMessage();
            if ($em->getRepository(User::class)->findOneBy(['email' => $user->getEmail()])) $errors[] = 'An account already uses that email address.';
            if (!$errors) {
                $user->setRoles(['ROLE_USER'])->setPassword($hasher->hashPassword($user, $password));
                $em->persist($user); $em->flush();
                $this->addFlash('success', 'Your account is ready. Sign in to continue.');
                return $this->redirectToRoute('app_login');
            }
        }
        return $this->render('registration/register.html.twig', ['errors' => array_unique($errors), 'data' => $data]);
    }
}
