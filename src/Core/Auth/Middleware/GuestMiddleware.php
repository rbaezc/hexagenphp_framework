<?php
namespace HexaGen\Core\Auth\Middleware;

use HexaGen\Core\Auth\AuthManager;
use HexaGen\Core\Middleware\MiddlewareInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Only lets unauthenticated users through (e.g. login/register routes). */
class GuestMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        AuthManager::setRequest($request);

        if (AuthManager::check()) {
            return new JsonResponse(['message' => 'You are already authenticated.'], 403);
        }

        return $next($request);
    }
}
