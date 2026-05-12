<?php

namespace App\Controller;

use App\Entity\Restaurant;
use App\Form\RestaurantType;
use App\Repository\MenuItemRepository;
use App\Repository\MenuRepository;
use App\Repository\RestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/restaurant')]
final class RestaurantController extends AbstractController
{
    #[Route(name: 'app_restaurant_index', methods: ['GET'])]
    public function index(
        RestaurantRepository $restaurantRepository,
        MenuRepository $menuRepository,
        MenuItemRepository $menuItemRepository
    ): Response {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager) {
            $restaurants = $myRestaurant ? [$myRestaurant] : [];
            $totalMenus = count($myRestaurant?->getMenus() ?? []);
            $totalItems = 0;
            if ($myRestaurant) {
                foreach ($myRestaurant->getMenus() as $menu) {
                    $totalItems += count($menu->getMenuItems());
                }
            }
        } else {
            $restaurants = $restaurantRepository->findAll();
            $totalMenus = $menuRepository->count([]);
            $totalItems = $menuItemRepository->count([]);
        }

        return $this->render('restaurant/index.html.twig', [
            'restaurants'        => $restaurants,
            'total_restaurants'  => count($restaurants),
            'total_menus'        => $totalMenus,
            'total_items'        => $totalItems,
        ]);
    }

    #[Route('/new', name: 'app_restaurant_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Only brand admins can create new restaurants.');
        }

        $restaurant = new Restaurant();
        $form = $this->createForm(RestaurantType::class, $restaurant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($restaurant);
            $entityManager->flush();

            $this->addFlash('success', 'Restaurant "' . $restaurant->getName() . '" has been created successfully!');

            return $this->redirectToRoute('app_restaurant_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('restaurant/new.html.twig', [
            'restaurant' => $restaurant,
            'form'       => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_restaurant_show', methods: ['GET'])]
    public function show(Restaurant $restaurant): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $restaurant) {
            throw $this->createAccessDeniedException('You can only view your own restaurant.');
        }

        return $this->render('restaurant/show.html.twig', [
            'restaurant' => $restaurant,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_restaurant_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Restaurant $restaurant, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $restaurant) {
            throw $this->createAccessDeniedException('You can only edit your own restaurant.');
        }

        $form = $this->createForm(RestaurantType::class, $restaurant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Restaurant "' . $restaurant->getName() . '" has been updated successfully!');

            return $this->redirectToRoute('app_restaurant_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('restaurant/edit.html.twig', [
            'restaurant' => $restaurant,
            'form'       => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_restaurant_delete', methods: ['POST'])]
    public function delete(Request $request, Restaurant $restaurant, EntityManagerInterface $entityManager): Response
    {
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Managers cannot delete restaurants.');
        }

        if ($this->isCsrfTokenValid('delete' . $restaurant->getId(), $request->getPayload()->getString('_token'))) {
            $name = $restaurant->getName();
            $entityManager->remove($restaurant);
            $entityManager->flush();
            $this->addFlash('success', 'Restaurant "' . $name . '" has been deleted.');
        }

        return $this->redirectToRoute('app_restaurant_index', [], Response::HTTP_SEE_OTHER);
    }
}
