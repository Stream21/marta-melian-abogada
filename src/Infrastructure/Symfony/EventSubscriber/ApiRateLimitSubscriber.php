<?php

declare(strict_types=1);

namespace App\Infrastructure\Symfony\EventSubscriber;

use App\Infrastructure\Security\SimpleRateLimiter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class ApiRateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(private SimpleRateLimiter $limiter)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 100]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();
        $ip = $request->getClientIp() ?? 'unknown';

        if (str_starts_with($path, '/api/auth/login') && 'POST' === $request->getMethod()) {
            if (!$this->limiter->consume('login:' . $ip, 20, 300)) {
                $event->setResponse(new JsonResponse(['message' => 'Demasiados intentos de login. Espere unos minutos.'], 429));
            }

            return;
        }

        if (str_starts_with($path, '/api/acceso/')) {
            $bucket = 'acceso:' . $ip . ':' . substr($path, 0, 64);
            if (!$this->limiter->consume($bucket, 120, 60)) {
                $event->setResponse(new JsonResponse(['message' => 'Demasiadas peticiones al portal. Espere un momento.'], 429));
            }
        }
    }
}
