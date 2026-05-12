<?php

namespace App\Controller;

use App\Entity\Task;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/task')]
final class TaskController extends AbstractController
{
    #[Route(name: 'app_task_index', methods: ['GET'])]
    public function index(TaskRepository $taskRepository): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        if ($isManager && $myRestaurant) {
            $tasks = [];
            foreach ($taskRepository->findAll() as $task) {
                if ($task->getEmployer()?->getRestaurant() === $myRestaurant) {
                    $tasks[] = $task;
                }
            }
        } else {
            $tasks = $taskRepository->findAll();
        }

        return $this->render('task/index.html.twig', [
            'tasks' => $tasks,
        ]);
    }

    #[Route('/new', name: 'app_task_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        $isManager = $this->isGranted('ROLE_MANAGER') && !$this->isGranted('ROLE_ADMIN');
        $myRestaurant = $isManager ? $user?->getEmployer()?->getRestaurant() : null;

        $task = new Task();
        $form = $this->createForm(TaskType::class, $task, [
            'restaurant' => $isManager ? $myRestaurant : null,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($isManager && $task->getEmployer()?->getRestaurant() !== $myRestaurant) {
                throw $this->createAccessDeniedException('You can only assign tasks to employers from your own restaurant.');
            }

            $entityManager->persist($task);
            $entityManager->flush();

            $this->addFlash('success', 'Task added successfully.');
            return $this->redirectToRoute('app_task_index');
        }

        return $this->render('task/new.html.twig', [
            'task' => $task,
            'form' => $form,
        ]);
    }
}
