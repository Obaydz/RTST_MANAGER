<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Form\MenuType;
use App\Repository\MenuRepository;
use App\Repository\RestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/menu')]
final class MenuController extends AbstractController
{
    #[Route(name: 'app_menu_index', methods: ['GET'])]
    public function index(MenuRepository $menuRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant) {
            $menus = $menuRepository->findBy(['restaurant' => $myRestaurant]);
        } else {
            $menus = $menuRepository->findAll();
        }

        return $this->render('menu/index.html.twig', [
            'menus' => $menus,
        ]);
    }

    #[Route('/new', name: 'app_menu_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, RestaurantRepository $restaurantRepository): Response
    {
        $menu = new Menu();

        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant) {
            $menu->setRestaurant($myRestaurant);
        } else {
            $restaurantId = $request->query->get('restaurant');
            if ($restaurantId) {
                $restaurant = $restaurantRepository->find($restaurantId);
                if ($restaurant) {
                    $menu->setRestaurant($restaurant);
                }
            }
        }

        $form = $this->createForm(MenuType::class, $menu, [
            'is_manager' => $isManager,
        ]);
        
        // If manager, we could theoretically disable the restaurant field, but since we set it, the easiest is to just let the backend override it anyway on persist, or verify it.
        // Even better, when processing the form, override it again just in case they tampered with it.
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($isManager && $myRestaurant) {
                $menu->setRestaurant($myRestaurant);
            }

            $entityManager->persist($menu);
            $entityManager->flush();

            $this->addFlash('success', 'Menu "' . $menu->getName() . '" created successfully!');

            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu/new.html.twig', [
            'menu' => $menu,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_menu_show', methods: ['GET'])]
    public function show(Menu $menu): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $menu->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only view menus from your own restaurant.');
        }

        return $this->render('menu/show.html.twig', [
            'menu' => $menu,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_menu_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Menu $menu, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant !== $menu->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only edit menus from your own restaurant.');
        }

        $form = $this->createForm(MenuType::class, $menu, [
            'is_manager' => $isManager,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($isManager && $myRestaurant) {
                $menu->setRestaurant($myRestaurant);
            }
            $entityManager->flush();

            $this->addFlash('success', 'Menu "' . $menu->getName() . '" updated successfully!');

            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu/edit.html.twig', [
            'menu' => $menu,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_menu_delete', methods: ['POST'])]
    public function delete(Request $request, Menu $menu, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $menu->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only delete menus from your own restaurant.');
        }

        $restaurantId = $menu->getRestaurant()?->getId();

        if ($this->isCsrfTokenValid('delete' . $menu->getId(), $request->getPayload()->getString('_token'))) {
            $name = $menu->getName();
            $entityManager->remove($menu);
            $entityManager->flush();
            $this->addFlash('success', 'Menu "' . $name . '" deleted.');
        }

        if ($restaurantId) {
            return $this->redirectToRoute('app_restaurant_show', ['id' => $restaurantId], Response::HTTP_SEE_OTHER);
        }

        return $this->redirectToRoute('app_menu_index', [], Response::HTTP_SEE_OTHER);
    }
}
