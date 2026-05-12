<?php

namespace App\Controller;

use App\Entity\StockItem;
use App\Form\StockItemType;
use App\Repository\StockItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/inventory')]
#[IsGranted('ROLE_MANAGER')]
class ManagerStockItemController extends AbstractController
{
    #[Route('/', name: 'app_manager_stock_index', methods: ['GET'])]
    public function index(StockItemRepository $stockItemRepository): Response
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $restaurant = $this->getUser()?->getEmployer()?->getRestaurant();
        
        if (!$isAdmin && !$restaurant) {
            throw $this->createAccessDeniedException('You must be assigned to a restaurant.');
        }

        $stockItems = $isAdmin ? $stockItemRepository->findAll() : $stockItemRepository->findBy(['restaurant' => $restaurant]);

        return $this->render('manager/stock_item/index.html.twig', [
            'stock_items' => $stockItems,
            'is_admin' => $isAdmin,
        ]);
    }

    #[Route('/new', name: 'app_manager_stock_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $stockItem = new StockItem();
        $restaurant = $this->getUser()?->getEmployer()?->getRestaurant();
        
        if (!$isAdmin && !$restaurant) {
            throw $this->createAccessDeniedException('You must be assigned to a restaurant.');
        }
        
        if (!$isAdmin) {
            $stockItem->setRestaurant($restaurant);
        }

        $form = $this->createForm(StockItemType::class, $stockItem, ['is_admin' => $isAdmin]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($stockItem);
            $entityManager->flush();

            $this->addFlash('success', 'Stock item added successfully.');
            return $this->redirectToRoute('app_manager_stock_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('manager/stock_item/new.html.twig', [
            'stock_item' => $stockItem,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_manager_stock_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, StockItem $stockItem, EntityManagerInterface $entityManager): Response
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $restaurant = $this->getUser()?->getEmployer()?->getRestaurant();
        
        if (!$isAdmin && $stockItem->getRestaurant() !== $restaurant) {
            throw $this->createAccessDeniedException('You cannot edit this item.');
        }

        $form = $this->createForm(StockItemType::class, $stockItem, ['is_admin' => $isAdmin]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Stock item updated successfully.');
            return $this->redirectToRoute('app_manager_stock_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('manager/stock_item/edit.html.twig', [
            'stock_item' => $stockItem,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_manager_stock_delete', methods: ['POST'])]
    public function delete(Request $request, StockItem $stockItem, EntityManagerInterface $entityManager): Response
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $restaurant = $this->getUser()?->getEmployer()?->getRestaurant();
        
        if (!$isAdmin && $stockItem->getRestaurant() !== $restaurant) {
            throw $this->createAccessDeniedException('You cannot delete this item.');
        }

        if ($this->isCsrfTokenValid('delete'.$stockItem->getId(), $request->request->get('_token'))) {
            $entityManager->remove($stockItem);
            $entityManager->flush();
            $this->addFlash('success', 'Stock item deleted successfully.');
        }

        return $this->redirectToRoute('app_manager_stock_index', [], Response::HTTP_SEE_OTHER);
    }
}
