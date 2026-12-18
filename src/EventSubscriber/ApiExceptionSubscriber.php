<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onException', -10]];
    }

    public function onException(ExceptionEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();

        if (!preg_match('#^/(?:auth|user|conseil|meteo)(?:/|$)#', $path)) {
            return;
        }

        $exception = $event->getThrowable();
        $status = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : 500;
        $headers = $exception instanceof HttpExceptionInterface
            ? $exception->getHeaders()
            : [];

        $message = match ($status) {
            400 => 'Requête invalide.',
            401 => 'Authentification requise.',
            403 => 'Accès interdit.',
            404 => 'Ressource introuvable.',
            405 => 'Méthode HTTP non autorisée.',
            default => $status >= 500 ? 'Erreur serveur.' : 'La requête a échoué.',
        };

        $event->setResponse(new JsonResponse([
            'code' => $status,
            'message' => $message,
        ], $status, $headers));
    }
}