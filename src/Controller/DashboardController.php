<?php

namespace App\Controller;

use App\Repository\EmployerRepository;
use App\Repository\RestaurantOrderRepository;
use App\Repository\TaskRepository;
use App\Repository\StockItemRepository;
use App\Repository\StockRequestRepository;
use App\Entity\StockItem;
use App\Entity\StockRequest;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
    #[Route('/manager', name: 'app_manager_dashboard')]
    #[IsGranted('ROLE_MANAGER')]
    public function manager(
        EmployerRepository $employerRepository,
        TaskRepository $taskRepository,
        RestaurantOrderRepository $orderRepository
    ): Response {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $employer = $user?->getEmployer();

        if (!$employer) {
            throw $this->createAccessDeniedException('You are not associated with any employer profile.');
        }

        $restaurant = $employer->getRestaurant();

        // Staff
        $staff = $employerRepository->findBy(['restaurant' => $restaurant]);

        // Tasks scoped to restaurant
        $allTasks = $taskRepository->findAll();
        $tasks = array_filter($allTasks, fn($t) => $t->getEmployer()?->getRestaurant() === $restaurant);
        $pendingTasks  = array_filter($tasks, fn($t) => $t->getStatus() === 'pending');
        $doneTasks     = array_filter($tasks, fn($t) => $t->getStatus() === 'done');

        // Orders
        $orders = $orderRepository->findBy(['restaurant' => $restaurant], ['createdAt' => 'DESC'], 8);
        $allOrders = $orderRepository->findBy(['restaurant' => $restaurant]);

        // Today revenue
        $todayRevenue = 0;
        $today = new \DateTimeImmutable('today');
        foreach ($allOrders as $order) {
            if ($order->getCreatedAt() >= $today && $order->getStatus() === 'completed') {
                $todayRevenue += $order->getTotalPrice();
            }
        }

        // Menus
        $menus = $restaurant->getMenus();
        $totalItems = 0;
        foreach ($menus as $menu) {
            $totalItems += count($menu->getMenuItems());
        }

        // Role breakdown
        $roleBreakdown = [];
        foreach ($staff as $emp) {
            $role = $emp->getRole() ?? 'Other';
            $roleBreakdown[$role] = ($roleBreakdown[$role] ?? 0) + 1;
        }

        return $this->render('dashboard/manager.html.twig', [
            'manager'      => $employer,
            'restaurant'   => $restaurant,
            'staff'        => $staff,
            'staffCount'   => count($staff),
            'menuCount'    => count($menus),
            'totalItems'   => $totalItems,
            'tasks'        => array_values($tasks),
            'pendingTasks' => array_values($pendingTasks),
            'doneTasks'    => array_values($doneTasks),
            'recentOrders' => $orders,
            'todayRevenue' => $todayRevenue,
            'roleBreakdown'=> $roleBreakdown,
        ]);
    }

    #[Route('/cashier', name: 'app_cashier_dashboard')]
    #[IsGranted('ROLE_CASHIER')]
    public function cashier(RestaurantOrderRepository $orderRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $employer = $user?->getEmployer();

        if (!$employer) {
            throw $this->createAccessDeniedException('You are not associated with any employer profile.');
        }

        $orders = $orderRepository->findBy(['restaurant' => $employer->getRestaurant()], ['createdAt' => 'DESC']);

        $menuItems = [];
        foreach ($employer->getRestaurant()->getMenus() as $menu) {
            foreach ($menu->getMenuItems() as $item) {
                $menuItems[] = $item;
            }
        }

        return $this->render('dashboard/cashier.html.twig', [
            'employer' => $employer,
            'orders' => $orders,
            'menuItems' => $menuItems,
        ]);
    }

    #[Route('/chef', name: 'app_chef_dashboard')]
    #[IsGranted('ROLE_CHEF')]
    public function chef(RestaurantOrderRepository $orderRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $employer = $user?->getEmployer();

        if (!$employer) {
            throw $this->createAccessDeniedException('You are not associated with any employer profile.');
        }

        $restaurant = $employer->getRestaurant();

        $pendingOrders = $orderRepository->findBy([
            'restaurant' => $restaurant,
            'status'     => 'pending',
        ], ['createdAt' => 'ASC']);

        $preparingOrders = $orderRepository->findBy([
            'restaurant' => $restaurant,
            'status'     => 'preparing',
        ], ['createdAt' => 'ASC']);

        $readyOrders = $orderRepository->findBy([
            'restaurant' => $restaurant,
            'status'     => 'ready',
        ], ['createdAt' => 'ASC']);

        $today = new \DateTimeImmutable('today');
        $allOrders = $orderRepository->findBy(['restaurant' => $restaurant]);
        $completedToday = 0;
        foreach ($allOrders as $order) {
            if ($order->getStatus() === 'completed' && $order->getCreatedAt() >= $today) {
                $completedToday++;
            }
        }

        return $this->render('dashboard/chef.html.twig', [
            'employer'        => $employer,
            'restaurant'      => $restaurant,
            'pendingOrders'   => $pendingOrders,
            'preparingOrders' => $preparingOrders,
            'readyOrders'     => $readyOrders,
            'completedToday'  => $completedToday,
        ]);
    }


    // New method: Chef stock view
    #[Route('/chef/stock', name: 'app_chef_stock')]
    #[IsGranted('ROLE_CHEF')]
    public function chefStock(StockItemRepository $stockItemRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $employer = $user?->getEmployer();
        if (!$employer) {
            throw $this->createAccessDeniedException('You are not associated with any employer profile.');
        }
        $restaurant = $employer->getRestaurant();
        $stockItems = $stockItemRepository->findBy(['restaurant' => $restaurant]);
        return $this->render('chef/stock.html.twig', [
            'stockItems' => $stockItems,
        ]);
    }

    // New method: Chef request restock
    #[Route('/chef/request-restock/{id}', name: 'app_chef_request_restock', methods: ['POST'])]
    #[IsGranted('ROLE_CHEF')]
    public function requestRestock(int $id, Request $request, StockItemRepository $stockItemRepository, EntityManagerInterface $em): Response
    {
        $stockItem = $stockItemRepository->find($id);
        if (!$stockItem) {
            throw $this->createNotFoundException('Stock item not found');
        }
        
        $quantity = (float) $request->request->get('quantity', 5); // get from form or fallback

        $stockRequest = new StockRequest();
        $stockRequest->setStockItem($stockItem);
        $stockRequest->setQuantityRequested($quantity);
        $stockRequest->setStatus('pending');
        $stockRequest->setChef($this->getUser());
        
        $em->persist($stockRequest);
        $em->flush();
        $this->addFlash('success', 'Restock request sent.');
        return $this->redirectToRoute('app_chef_stock');
    }


    #[Route('/tasks', name: 'app_employer_dashboard')]
    #[IsGranted('ROLE_EMPLOYER')]
    public function tasks(): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $employer = $user?->getEmployer();

        if (!$employer) {
            throw $this->createAccessDeniedException('You are not associated with any employer profile.');
        }

        $tasks = $employer->getTasks();

        return $this->render('dashboard/employer.html.twig', [
            'employer' => $employer,
            'tasks' => $tasks,
        ]);
    }
}
