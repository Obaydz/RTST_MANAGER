<?php

namespace App\Controller;

use App\Entity\OrderItem;
use App\Entity\RestaurantOrder;
use App\Repository\MenuItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/order')]
class OrderController extends AbstractController
{
    #[Route('/create', name: 'app_order_create', methods: ['POST'])]
    #[IsGranted('ROLE_CASHIER')]
    public function create(Request $request, EntityManagerInterface $em, MenuItemRepository $menuItemRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $employer = $user?->getEmployer();

        if (!$employer) {
            throw $this->createAccessDeniedException();
        }

        $tableNumber = $request->request->get('tableNumber');
        $itemIds = $request->request->all('items'); // array of item_id => quantity
        
        $order = new RestaurantOrder();
        $order->setRestaurant($employer->getRestaurant());
        $order->setTableNumber($tableNumber ?: 'Takeaway');
        
        $totalPrice = 0;

        foreach ($itemIds as $id => $quantity) {
            $qty = (int)$quantity;
            if ($qty > 0) {
                $menuItem = $menuItemRepository->find($id);
                if ($menuItem) {
                    $orderItem = new OrderItem();
                    $orderItem->setMenuItem($menuItem);
                    $orderItem->setQuantity($qty);
                    $orderItem->setRestaurantOrder($order);
                    $em->persist($orderItem);
                    
                    $totalPrice += ((float)$menuItem->getPrice() * $qty);
                }
            }
        }

        $order->setTotalPrice((string)$totalPrice);
        $em->persist($order);
        $em->flush();

        $this->addFlash('success', 'Order created successfully! Total: $' . number_format($totalPrice, 2));
        return $this->redirectToRoute('app_cashier_dashboard');
    }

    #[Route('/{id}/status/{status}', name: 'app_order_status', methods: ['POST', 'GET'])]
    public function updateStatus(RestaurantOrder $order, string $status, EntityManagerInterface $em): Response
    {
        if (!in_array($status, ['pending', 'preparing', 'ready', 'completed', 'cancelled'])) {
            throw $this->createNotFoundException('Invalid status');
        }

        $order->setStatus($status);
        $em->flush();

        $this->addFlash('success', 'Order status updated to ' . $status);

        if ($this->isGranted('ROLE_CHEF')) {
            return $this->redirectToRoute('app_chef_dashboard');
        } elseif ($this->isGranted('ROLE_CASHIER')) {
            return $this->redirectToRoute('app_cashier_dashboard');
        }

        return $this->redirectToRoute('app_restaurant_index');
    }
}
