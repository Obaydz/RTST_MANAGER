<?php

namespace App\Controller;

use App\Entity\Employer;
use App\Entity\User;
use App\Form\EmployerType;
use App\Repository\EmployerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/employer')]
final class EmployerController extends AbstractController
{
    #[Route(name: 'employer_index', methods: ['GET'])]
    public function index(EmployerRepository $er): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant) {
            $employers = $er->findBy(['restaurant' => $myRestaurant]);
        } else {
            $employers = $er->findAll();
        }

        return $this->render('employer/index.html.twig', [
            'employers' => $employers,
        ]);
    }

    #[Route('/new', name: 'app_employer_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $userPasswordHasher): Response
    {
        $emp = new Employer();

        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant) {
            $emp->setRestaurant($myRestaurant);
        }

        $form = $this->createForm(EmployerType::class, $emp, [
            'is_manager' => $isManager,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($isManager && $myRestaurant) {
                $emp->setRestaurant($myRestaurant);
            }

            $newUser = new User();
            $newUser->setEmail($form->get('email')->getData());
            $newUser->setPassword(
                $userPasswordHasher->hashPassword(
                    $newUser,
                    $form->get('plainPassword')->getData()
                )
            );
            $symfonyRole = 'ROLE_EMPLOYER';
            switch ($emp->getRole()) {
                case 'Cashier':
                    $symfonyRole = 'ROLE_CASHIER';
                    break;
                case 'Chef':
                    $symfonyRole = 'ROLE_CHEF';
                    break;
                case 'Manager':
                    $symfonyRole = 'ROLE_MANAGER';
                    break;
            }
            $newUser->setRoles([$symfonyRole]);

            $emp->setUser($newUser);

            $entityManager->persist($newUser);
            $entityManager->persist($emp);
            $entityManager->flush();

            $this->addFlash('success', 'Employer "' . $emp->getFirstName() . '" added successfully!');

            return $this->redirectToRoute('employer_index');
        }

        return $this->render('employer/new.html.twig', [
            'emp' => $emp,
            'form'      => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_employer_show', methods: ['GET'])]
    public function show(Employer $emp): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $emp->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only view employers from your own restaurant.');
        }

        return $this->render('employer/show.html.twig', [
            'emp' => $emp,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_employer_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, EntityManagerInterface $entityManager, Employer $emp, UserPasswordHasherInterface $userPasswordHasher): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant !== $emp->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only edit employers from your own restaurant.');
        }

        $form = $this->createForm(EmployerType::class, $emp, [
            'is_manager' => $isManager,
        ]);
        
        if ($emp->getUser()) {
            $form->get('email')->setData($emp->getUser()->getEmail());
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($isManager && $myRestaurant) {
                $emp->setRestaurant($myRestaurant);
            }

            if ($emp->getUser()) {
                $email = $form->get('email')->getData();
                if ($email) {
                    $emp->getUser()->setEmail($email);
                }

                $plainPassword = $form->get('plainPassword')->getData();
                if ($plainPassword) {
                    $emp->getUser()->setPassword(
                        $userPasswordHasher->hashPassword(
                            $emp->getUser(),
                            $plainPassword
                        )
                    );
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Employer "' . $emp->getFirstName() . '" modified successfully!');

            return $this->redirectToRoute('employer_index');
        }

        return $this->render('employer/edit.html.twig', [
            'emp' => $emp,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_employer_delete', methods: ['POST'])]
    public function delete(Request $request, Employer $emp, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $emp->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only delete employers from your own restaurant.');
        }

        if ($this->isCsrfTokenValid('delete' . $emp->getId(), $request->request->get('_token') ?? $request->getPayload()->getString('_token'))) {
            $name = $emp->getFirstName();
            $entityManager->remove($emp);
            $entityManager->flush();
            $this->addFlash('success', 'Employer "' . $name . '" deleted.');
        }

        return $this->redirectToRoute('employer_index');
    }
}
