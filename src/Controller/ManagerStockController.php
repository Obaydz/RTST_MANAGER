<?php

namespace App\Controller;

use App\Entity\StockOrder;
use App\Repository\StockRequestRepository;
use App\Repository\StockItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager')]
#[IsGranted('ROLE_MANAGER')]
class ManagerStockController extends AbstractController
{
    #[Route('/stock-requests', name: 'app_manager_stock_requests')]
    public function stockRequests(StockRequestRepository $stockRequestRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $employer = $user?->getEmployer();
        
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        
        if (!$isAdmin && !$employer) {
            throw $this->createAccessDeniedException('You are not associated with any employer profile.');
        }
        
        $restaurant = $isAdmin ? null : $employer->getRestaurant();
        
        $allRequests = $stockRequestRepository->findBy(['status' => 'pending']);
        $requests = $isAdmin ? $allRequests : array_filter($allRequests, fn($r) => $r->getStockItem()->getRestaurant() === $restaurant);

        return $this->render('manager/stock_requests.html.twig', [
            'requests' => $requests,
            'is_admin' => $isAdmin,
        ]);
    }

    #[Route('/stock-requests/mark-ordered/{id}', name: 'app_manager_mark_ordered')]
    public function markOrdered(int $id, StockRequestRepository $stockRequestRepository, EntityManagerInterface $em): Response
    {
        $request = $stockRequestRepository->find($id);
        if ($request) {
            $isAdmin = $this->isGranted('ROLE_ADMIN');
            /** @var \App\Entity\User|null $user */
            $user = $this->getUser();
            $restaurant = $user?->getEmployer()?->getRestaurant();
            
            if ($isAdmin || $request->getStockItem()->getRestaurant() === $restaurant) {
                $request->setStatus('ordered');
                
                // Create a Purchase/Stock Order to track expected delivery
                $order = new StockOrder();
                $order->setStockItem($request->getStockItem());
                $order->setQuantity($request->getQuantityRequested());
                $order->setStatus('ordered');
                $order->setManager($user);
                $order->setExpectedAt((new \DateTimeImmutable())->modify('+1 day'));
                
                $em->persist($order);
                $em->flush();
                
                $this->addFlash('success', 'Stock order marked as ordered. Expected to arrive tomorrow.');
            } else {
                $this->addFlash('error', 'Unauthorized action.');
            }
        }
        return $this->redirectToRoute('app_manager_stock_requests');
    }
    #[Route('/stock-orders', name: 'app_manager_stock_orders')]
    public function orders(\App\Repository\StockOrderRepository $stockOrderRepository): Response
    {
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $restaurant = $user?->getEmployer()?->getRestaurant();
        
        if (!$isAdmin && !$restaurant) {
            throw $this->createAccessDeniedException('You are not associated with any restaurant.');
        }

        $allOrders = $stockOrderRepository->findBy([], ['orderedAt' => 'DESC']);
        $orders = $isAdmin ? $allOrders : array_filter($allOrders, fn($o) => $o->getStockItem()->getRestaurant() === $restaurant);

        return $this->render('manager/stock_orders.html.twig', [
            'orders' => $orders,
            'is_admin' => $isAdmin,
        ]);
    }

    #[Route('/stock-orders/mark-received/{id}', name: 'app_manager_mark_received', methods: ['POST'])]
    public function markReceived(int $id, \App\Repository\StockOrderRepository $stockOrderRepository, EntityManagerInterface $em, Request $request): Response
    {
        $order = $stockOrderRepository->find($id);
        if ($order) {
            $isAdmin = $this->isGranted('ROLE_ADMIN');
            /** @var \App\Entity\User|null $user */
            $user = $this->getUser();
            $restaurant = $user?->getEmployer()?->getRestaurant();
            
            if (($isAdmin || $order->getStockItem()->getRestaurant() === $restaurant) && $order->getStatus() !== 'received') {
                if ($this->isCsrfTokenValid('receive'.$order->getId(), $request->request->get('_token'))) {
                    $order->setStatus('received');
                    
                    // Update actual inventory stock quantity
                    $stockItem = $order->getStockItem();
                    $stockItem->setQuantity($stockItem->getQuantity() + $order->getQuantity());
                    
                    $em->flush();
                    $this->addFlash('success', 'Order marked as received and inventory updated.');
                }
            } else {
                $this->addFlash('error', 'Unauthorized action or order already received.');
            }
        }
        return $this->redirectToRoute('app_manager_stock_orders');
    }
}
