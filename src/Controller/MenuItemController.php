<?php

namespace App\Controller;

use App\Entity\MenuItem;
use App\Form\MenuItemType;
use App\Repository\MenuItemRepository;
use App\Repository\MenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/menu-item')]
final class MenuItemController extends AbstractController
{
    #[Route(name: 'app_menu_item_index', methods: ['GET'])]
    public function index(MenuItemRepository $menuItemRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant) {
            $menuItems = [];
            foreach ($myRestaurant->getMenus() as $menu) {
                foreach ($menu->getMenuItems() as $item) {
                    $menuItems[] = $item;
                }
            }
        } else {
            $menuItems = $menuItemRepository->findAll();
        }

        return $this->render('menu_item/index.html.twig', [
            'menu_items' => $menuItems,
        ]);
    }

    #[Route('/new', name: 'app_menu_item_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, MenuRepository $menuRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        $menuItem = new MenuItem();

        $menuId = $request->query->get('menu');
        if ($menuId) {
            $menu = $menuRepository->find($menuId);
            if ($menu) {
                if ($isManager && $menu->getRestaurant() !== $myRestaurant) {
                    throw $this->createAccessDeniedException('You can only add items to menus from your own restaurant.');
                }
                $menuItem->setMenu($menu);
            }
        }

        $form = $this->createForm(MenuItemType::class, $menuItem, [
            'restaurant' => $isManager ? $myRestaurant : null,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($isManager && $menuItem->getMenu()?->getRestaurant() !== $myRestaurant) {
                throw $this->createAccessDeniedException('You can only add items to menus from your own restaurant.');
            }

            $entityManager->persist($menuItem);
            $entityManager->flush();

            $this->addFlash('success', 'Item "' . $menuItem->getName() . '" added successfully!');

            return $this->redirectToRoute('app_menu_show', ['id' => $menuItem->getMenu()->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu_item/new.html.twig', [
            'menu_item' => $menuItem,
            'form'      => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_menu_item_show', methods: ['GET'])]
    public function show(MenuItem $menuItem): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $menuItem->getMenu()?->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only view items from your own restaurant.');
        }

        return $this->render('menu_item/show.html.twig', [
            'menu_item' => $menuItem,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_menu_item_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, MenuItem $menuItem, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant !== $menuItem->getMenu()?->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only edit items from your own restaurant.');
        }

        $form = $this->createForm(MenuItemType::class, $menuItem, [
            'restaurant' => $isManager ? $myRestaurant : null,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($isManager && $menuItem->getMenu()?->getRestaurant() !== $myRestaurant) {
                throw $this->createAccessDeniedException('You can only assign items to menus from your own restaurant.');
            }

            $entityManager->flush();

            $this->addFlash('success', 'Item "' . $menuItem->getName() . '" updated successfully!');

            return $this->redirectToRoute('app_menu_show', ['id' => $menuItem->getMenu()->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu_item/edit.html.twig', [
            'menu_item' => $menuItem,
            'form'      => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_menu_item_delete', methods: ['POST'])]
    public function delete(Request $request, MenuItem $menuItem, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN') && $user?->getEmployer()?->getRestaurant() !== $menuItem->getMenu()?->getRestaurant()) {
            throw $this->createAccessDeniedException('You can only delete items from your own restaurant.');
        }

        $menuId = $menuItem->getMenu()?->getId();

        if ($this->isCsrfTokenValid('delete' . $menuItem->getId(), $request->getPayload()->getString('_token'))) {
            $name = $menuItem->getName();
            $entityManager->remove($menuItem);
            $entityManager->flush();
            $this->addFlash('success', 'Item "' . $name . '" deleted.');
        }

        if ($menuId) {
            return $this->redirectToRoute('app_menu_show', ['id' => $menuId], Response::HTTP_SEE_OTHER);
        }

        return $this->redirectToRoute('app_menu_item_index', [], Response::HTTP_SEE_OTHER);
    }
}
