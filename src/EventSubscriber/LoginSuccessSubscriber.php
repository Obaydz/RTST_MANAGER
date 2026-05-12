<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class LoginSuccessSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (in_array('ROLE_CASHIER', $user->getRoles(), true)) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_cashier_dashboard')));
        } elseif (in_array('ROLE_CHEF', $user->getRoles(), true)) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_chef_dashboard')));
        } elseif (in_array('ROLE_MANAGER', $user->getRoles(), true)) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_manager_dashboard')));
        } else {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_restaurant_index')));
        }
    }
}
